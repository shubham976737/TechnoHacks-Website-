<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_certificates');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Certificate Management';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'issue') {
    require_csrf();
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    if (!can_manage_course($user, $courseId)) {
        set_flash('danger', 'Unauthorized course.');
    } else {
        $metrics = calculate_student_course_metrics($studentId, $courseId);
        if (!$metrics['eligible']) {
            set_flash('danger', 'Cannot issue certificate: student has not met configured eligibility requirements yet.');
        } else {
            $uStmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
            $uStmt->execute([$studentId]);
            $sName = (string)$uStmt->fetchColumn();
            $cStmt = $pdo->prepare('SELECT title FROM courses WHERE id = ?');
            $cStmt->execute([$courseId]);
            $cTitle = (string)$cStmt->fetchColumn();
            $eStmt = $pdo->prepare('SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?');
            $eStmt->execute([$studentId, $courseId]);
            $enrollId = (int)$eStmt->fetchColumn();

            $code = generate_reference_code(get_setting('certificate_prefix', 'TH-CERT'), 'certificates', 'certificate_code');
            $pdo->prepare(
                "INSERT INTO certificates (certificate_code, student_id, course_id, enrollment_id, student_name_snapshot, course_name_snapshot, issue_date, authorized_name, authorized_designation, status, issued_by)
                 VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, 'issued', ?)
                 ON DUPLICATE KEY UPDATE status = 'issued', issue_date = CURDATE()"
            )->execute([$code, $studentId, $courseId, $enrollId ?: null, $sName, $cTitle, get_setting('certificate_authority_name', 'Director of Academic Operations'), get_setting('certificate_authority_designation', 'TechnoHacks Solutions Pvt. Ltd.'), $user['id']]);
            $pdo->prepare("UPDATE enrollments SET status = 'completed', completed_at = NOW() WHERE student_id = ? AND course_id = ?")->execute([$studentId, $courseId]);
            create_notification($studentId, 'Certificate Issued!', "Congratulations! Your certificate for {$cTitle} ({$code}) is ready to download.", 'success', url('student/certificates.php'));
            log_activity('certificate_issued', 'certificate', $studentId, "Issued {$code} for {$cTitle}");
            set_flash('success', "Certificate {$code} issued to {$sName}!");
        }
    }
    redirect('employee/certificates.php');
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';

$enrollments = $pdo->query(
    "SELECT e.student_id, e.course_id, u.full_name, u.email, c.title AS course_title, cert.id AS cert_id, cert.certificate_code, cert.status AS cert_status
     FROM enrollments e
     JOIN users u ON u.id = e.student_id
     JOIN courses c ON c.id = e.course_id
     LEFT JOIN certificates cert ON cert.student_id = e.student_id AND cert.course_id = e.course_id
     WHERE e.course_id IN ({$in})
     ORDER BY u.full_name"
)->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Student Eligibility &amp; Issued Certificates</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Course</th><th>Attendance</th><th>Quiz Avg</th><th>Assignments</th><th>Certificate</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($enrollments)): ?><tr><td colspan="7" class="text-center text-muted py-4">No enrolled students found.</td></tr>
        <?php else: foreach ($enrollments as $en):
          $m = calculate_student_course_metrics((int)$en['student_id'], (int)$en['course_id']);
        ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($en['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($en['email']) ?></div></td>
            <td class="small"><?= e($en['course_title']) ?></td>
            <td class="small <?= $m['att_ok'] ? 'text-success fw-semibold' : 'text-danger' ?>"><?= $m['attendance_percent'] ?>% <span class="text-muted">(req <?= $m['req_attendance'] ?>%)</span></td>
            <td class="small <?= $m['quiz_ok'] ? 'text-success fw-semibold' : 'text-danger' ?>"><?= $m['quiz_avg'] ?>% <span class="text-muted">(req <?= $m['req_quiz_avg'] ?>%)</span></td>
            <td class="small <?= $m['asg_ok'] ? 'text-success fw-semibold' : 'text-danger' ?>"><?= $m['submitted_assignments'] ?> <span class="text-muted">(req <?= $m['req_assignments'] ?>)</span></td>
            <td><?php if ($en['certificate_code']): ?><span class="fw-semibold small"><?= e($en['certificate_code']) ?></span><br><?= status_badge($en['cert_status']) ?><?php else: ?><?= $m['eligible'] ? '<span class="badge bg-success-subtle text-success">Eligible</span>' : '<span class="badge bg-secondary-subtle text-secondary">Not Eligible</span>' ?><?php endif; ?></td>
            <td>
              <?php if ($en['cert_id'] && $en['cert_status'] === 'issued'): ?>
                <a href="<?= e(url('certificates/generate.php?id=' . (int)$en['cert_id'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">View</a>
              <?php elseif ($m['eligible']): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="issue"><input type="hidden" name="student_id" value="<?= (int)$en['student_id'] ?>"><input type="hidden" name="course_id" value="<?= (int)$en['course_id'] ?>"><button class="btn btn-sm btn-success py-0">Issue Certificate</button></form>
              <?php else: ?><span class="small text-muted">—</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
