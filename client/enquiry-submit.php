<?php
/**
 * Public Client Service Enquiry Submission Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('services.php#enquiry-form');
}

require_csrf();

$fullName    = clean_str($_POST['full_name'] ?? '', 150);
$companyName = clean_str($_POST['company_name'] ?? '', 180);
$email       = clean_str($_POST['email'] ?? '', 190);
$phone       = clean_str($_POST['phone'] ?? '', 40);
$serviceRaw  = clean_str($_POST['service_id'] ?? '', 30);
$serviceOther = clean_str($_POST['service_name_other'] ?? '', 150);
$projectTitle = clean_str($_POST['project_title'] ?? '', 200);
$projectDesc  = clean_str($_POST['project_description'] ?? '', 5000);
$budget       = clean_str($_POST['estimated_budget'] ?? '', 100);
$timeline     = clean_str($_POST['expected_timeline'] ?? '', 100);
$contactMethod = validate_enum($_POST['preferred_contact_method'] ?? 'email', ['email', 'phone', 'whatsapp', 'video_call'], 'email');

$errors = [];
if ($fullName === '') $errors[] = 'Full name is required.';
if (!is_valid_email($email)) $errors[] = 'Valid email address is required.';
if (!is_valid_phone($phone)) $errors[] = 'Valid phone number is required.';
if ($projectTitle === '') $errors[] = 'Project title is required.';
if (mb_strlen($projectDesc) < 15) $errors[] = 'Please describe your project (at least 15 characters).';

$serviceId = null;
if ($serviceRaw !== '' && $serviceRaw !== 'other' && ctype_digit($serviceRaw)) {
    $sCheck = db()->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1');
    $sCheck->execute([(int)$serviceRaw]);
    if ($sCheck->fetchColumn()) {
        $serviceId = (int)$serviceRaw;
    }
}

$attachmentPath = null;
$attachmentOrig = null;
if (!empty($_FILES['attachment']['name'])) {
    $up = handle_secure_upload(
        $_FILES['attachment'],
        'enquiries',
        ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'],
        [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/png',
            'image/jpeg',
        ]
    );
    if (!$up['ok']) {
        $errors[] = $up['error'];
    } else {
        $attachmentPath = $up['relative_path'];
        $attachmentOrig = $up['original_name'];
    }
}

if (!empty($errors)) {
    if ($attachmentPath) {
        delete_uploaded_file($attachmentPath);
    }
    set_flash('danger', implode(' ', $errors));
    redirect('services.php#enquiry-form');
}

$pdo = db();
$refNo = generate_reference_code('TH-ENQ', 'client_enquiries', 'reference_no');

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO client_enquiries
         (reference_no, full_name, company_name, email, phone, service_id, service_name_other, project_title, project_description, estimated_budget, expected_timeline, preferred_contact_method, attachment_path, attachment_original_name, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $refNo,
        $fullName,
        $companyName ?: null,
        $email,
        $phone,
        $serviceId,
        $serviceId === null ? ($serviceOther ?: 'Other Technology Service') : null,
        $projectTitle,
        $projectDesc,
        $budget ?: null,
        $timeline ?: null,
        $contactMethod,
        $attachmentPath,
        $attachmentOrig,
        'new',
    ]);
    $enquiryId = (int)$pdo->lastInsertId();

    $hStmt = $pdo->prepare('INSERT INTO enquiry_status_history (enquiry_id, old_status, new_status, remarks) VALUES (?, NULL, ?, ?)');
    $hStmt->execute([$enquiryId, 'new', 'Submitted via public website service enquiry form.']);
    $pdo->commit();

    log_activity('enquiry_submitted', 'client_enquiry', $enquiryId, "Client enquiry {$refNo} submitted by {$email}");
    notify_permission_holders(
        'manage_enquiries',
        'New Client Enquiry: ' . $refNo,
        "{$fullName}" . ($companyName ? " ({$companyName})" : '') . " submitted: {$projectTitle}",
        'info',
        url('employee/enquiries.php?view=' . $enquiryId)
    );

    redirect('services.php?ref=' . urlencode($refNo) . '#enquiry-form');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($attachmentPath) {
        delete_uploaded_file($attachmentPath);
    }
    error_log('Enquiry submission failed: ' . $e->getMessage());
    set_flash('danger', 'Unable to submit enquiry right now. Please try again.');
    redirect('services.php#enquiry-form');
}
