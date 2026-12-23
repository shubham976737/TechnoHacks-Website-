<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'System Reports & Exports';
$pdo = db();

$type = clean_str($_GET['export'] ?? '', 40);
$exports = [
    'students'      => 'All Students Report',
    'registrations' => 'Course Registrations Report',
    'enrollments'   => 'Course Enrollments Report',
    'internships'   => 'Internship Applications Report',
    'attendance'    => 'Attendance Records Report',
    'quizzes'       => 'Quiz Performance Report',
    'enquiries'     => 'Client Enquiries CRM Report',
    'certificates'  => 'Issued Certificates Report',
];

if ($type !== '' && isset($exports[$type])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="technohacks-admin-' . $type . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'students') {
        fputcsv($out, ['ID', 'Student Code', 'Full Name', 'Email', 'Phone', 'City', 'State', 'Education', 'Active', 'Registered']);
        foreach ($pdo->query("SELECT u.id, sp.student_code, u.full_name, u.email, u.phone, sp.city, sp.state, sp.education_level, u.is_active, u.created_at FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id WHERE u.user_type='student' ORDER BY u.created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'registrations') {
        fputcsv($out, ['ID', 'Student', 'Course', 'Status', 'Remarks', 'Created']);
        foreach ($pdo->query("SELECT cr.id, u.full_name, c.title, cr.status, cr.remarks, cr.created_at FROM course_registrations cr JOIN users u ON u.id=cr.student_id JOIN courses c ON c.id=cr.course_id ORDER BY cr.created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'enrollments') {
        fputcsv($out, ['Student', 'Course', 'Status', 'Progress %', 'Enrolled']);
        foreach ($pdo->query("SELECT u.full_name, c.title, e.status, e.progress_percent, e.enrolled_at FROM enrollments e JOIN users u ON u.id=e.student_id JOIN courses c ON c.id=e.course_id ORDER BY e.enrolled_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'internships') {
        fputcsv($out, ['Student', 'Internship', 'Department', 'Status', 'Applied']);
        foreach ($pdo->query("SELECT u.full_name, ip.title, ip.department, ia.status, ia.created_at FROM internship_applications ia JOIN users u ON u.id=ia.student_id JOIN internship_programs ip ON ip.id=ia.internship_id ORDER BY ia.created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'attendance') {
        fputcsv($out, ['Date', 'Student', 'Course', 'Status', 'Remarks']);
        foreach ($pdo->query("SELECT a.attendance_date, u.full_name, c.title, a.status, a.remarks FROM attendance a JOIN users u ON u.id=a.student_id JOIN courses c ON c.id=a.course_id ORDER BY a.attendance_date DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'quizzes') {
        fputcsv($out, ['Quiz', 'Course', 'Student', 'Score', 'Total', 'Percentage', 'Passed', 'Date']);
        foreach ($pdo->query("SELECT q.title, c.title, u.full_name, qa.score, qa.total_marks, qa.percentage, IF(qa.passed=1,'Yes','No'), qa.submitted_at FROM quiz_attempts qa JOIN quizzes q ON q.id=qa.quiz_id JOIN courses c ON c.id=q.course_id JOIN users u ON u.id=qa.student_id ORDER BY qa.submitted_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'enquiries') {
        fputcsv($out, ['Ref No', 'Name', 'Company', 'Email', 'Phone', 'Project', 'Budget', 'Status', 'Created']);
        foreach ($pdo->query("SELECT reference_no, full_name, company_name, email, phone, project_title, estimated_budget, status, created_at FROM client_enquiries ORDER BY created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'certificates') {
        fputcsv($out, ['Certificate ID', 'Student', 'Course', 'Issue Date', 'Status']);
        foreach ($pdo->query("SELECT certificate_code, student_name_snapshot, course_name_snapshot, issue_date, status FROM certificates ORDER BY issue_date DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3">
  <?php foreach ($exports as $key => $label): ?>
    <div class="col-md-6 col-xl-3">
      <div class="th-kpi-card d-flex flex-column">
        <div class="th-kpi-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-file-earmark-spreadsheet"></i></div>
        <h6 class="fw-bold small mb-2"><?= e($label) ?></h6>
        <a href="?export=<?= e($key) ?>" class="btn btn-sm btn-outline-primary mt-auto"><i class="bi bi-download me-1"></i>Export CSV</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
