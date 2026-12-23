<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('view_reports');
$portalType = 'employee';
$pageTitle = 'Reports & Exports';
$pdo = db();

$type = clean_str($_GET['export'] ?? '', 40);
$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';

$exports = [
    'registrations' => ['perm' => 'approve_registrations', 'label' => 'Student Registration Report'],
    'enrollments'   => ['perm' => 'manage_students', 'label' => 'Course Enrollment Report'],
    'internships'   => ['perm' => 'manage_internships', 'label' => 'Internship Application Report'],
    'attendance'    => ['perm' => 'manage_attendance', 'label' => 'Attendance Report'],
    'quizzes'       => ['perm' => 'manage_quizzes', 'label' => 'Quiz Performance Report'],
    'assignments'   => ['perm' => 'manage_assignments', 'label' => 'Assignment Report'],
    'enquiries'     => ['perm' => 'manage_enquiries', 'label' => 'Client Enquiry Report'],
];

if ($type !== '' && isset($exports[$type]) && has_permission($exports[$type]['perm'], $user)) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="technohacks-' . $type . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'registrations') {
        fputcsv($out, ['ID', 'Student', 'Email', 'Course', 'Status', 'Remarks', 'Date']);
        foreach ($pdo->query("SELECT cr.id, u.full_name, u.email, c.title, cr.status, cr.remarks, cr.created_at FROM course_registrations cr JOIN users u ON u.id=cr.student_id JOIN courses c ON c.id=cr.course_id ORDER BY cr.created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'enrollments') {
        fputcsv($out, ['Student', 'Email', 'Course', 'Status', 'Progress %', 'Enrolled At']);
        foreach ($pdo->query("SELECT u.full_name, u.email, c.title, e.status, e.progress_percent, e.enrolled_at FROM enrollments e JOIN users u ON u.id=e.student_id JOIN courses c ON c.id=e.course_id WHERE e.course_id IN ({$in}) ORDER BY e.enrolled_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'internships') {
        fputcsv($out, ['Student', 'Email', 'Internship', 'Department', 'Status', 'Applied At']);
        foreach ($pdo->query("SELECT u.full_name, u.email, ip.title, ip.department, ia.status, ia.created_at FROM internship_applications ia JOIN users u ON u.id=ia.student_id JOIN internship_programs ip ON ip.id=ia.internship_id ORDER BY ia.created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'attendance') {
        fputcsv($out, ['Date', 'Course', 'Student', 'Status', 'Remarks']);
        foreach ($pdo->query("SELECT a.attendance_date, c.title, u.full_name, a.status, a.remarks FROM attendance a JOIN courses c ON c.id=a.course_id JOIN users u ON u.id=a.student_id WHERE a.course_id IN ({$in}) ORDER BY a.attendance_date DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'quizzes') {
        fputcsv($out, ['Quiz', 'Course', 'Student', 'Score', 'Total', 'Percentage', 'Passed', 'Submitted']);
        foreach ($pdo->query("SELECT q.title, c.title, u.full_name, qa.score, qa.total_marks, qa.percentage, IF(qa.passed=1,'Yes','No'), qa.submitted_at FROM quiz_attempts qa JOIN quizzes q ON q.id=qa.quiz_id JOIN courses c ON c.id=q.course_id JOIN users u ON u.id=qa.student_id WHERE q.course_id IN ({$in}) ORDER BY qa.submitted_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'assignments') {
        fputcsv($out, ['Assignment', 'Course', 'Student', 'Status', 'Marks', 'Submitted']);
        foreach ($pdo->query("SELECT a.title, c.title, u.full_name, s.status, s.marks, s.submitted_at FROM assignment_submissions s JOIN assignments a ON a.id=s.assignment_id JOIN courses c ON c.id=a.course_id JOIN users u ON u.id=s.student_id WHERE a.course_id IN ({$in}) ORDER BY s.submitted_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    } elseif ($type === 'enquiries') {
        fputcsv($out, ['Ref No', 'Client', 'Company', 'Email', 'Phone', 'Project', 'Budget', 'Status', 'Created']);
        foreach ($pdo->query("SELECT reference_no, full_name, company_name, email, phone, project_title, estimated_budget, status, created_at FROM client_enquiries ORDER BY created_at DESC")->fetchAll(PDO::FETCH_NUM) as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3">
  <?php foreach ($exports as $key => $meta): ?>
    <?php if (!has_permission($meta['perm'], $user)) continue; ?>
    <div class="col-md-6 col-xl-4">
      <div class="th-kpi-card d-flex flex-column">
        <div class="th-kpi-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-file-earmark-spreadsheet"></i></div>
        <h6 class="fw-bold mb-1"><?= e($meta['label']) ?></h6>
        <p class="small text-secondary flex-grow-1 mb-3">Download live CSV data scoped to your permissions.</p>
        <a href="?export=<?= e($key) ?>" class="btn btn-sm btn-outline-primary align-self-start"><i class="bi bi-download me-1"></i>Download CSV</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
