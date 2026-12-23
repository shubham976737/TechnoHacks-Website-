<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_employee_portal();
$portalType = 'employee';
$pageTitle = 'Employee Dashboard';
$pdo = db();

$courseIds = accessible_course_ids($user);
$inClause = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';

$assignedCoursesCount = count($courseIds);
$assignedStudentsCount = (int)$pdo->query("SELECT COUNT(DISTINCT student_id) FROM enrollments WHERE course_id IN ({$inClause}) AND status IN ('active','completed')")->fetchColumn();
$activeBatches = (int)$pdo->query("SELECT COUNT(*) FROM course_batches WHERE course_id IN ({$inClause}) AND status IN ('active','upcoming')")->fetchColumn();
$pendingRegs = has_permission('approve_registrations', $user) ? (int)$pdo->query("SELECT COUNT(*) FROM course_registrations WHERE status = 'pending'")->fetchColumn() : 0;
$pendingInterns = has_permission('manage_internships', $user) ? (int)$pdo->query("SELECT COUNT(*) FROM internship_applications WHERE status = 'pending'")->fetchColumn() : 0;
$totalQuizzes = (int)$pdo->query("SELECT COUNT(*) FROM quizzes WHERE course_id IN ({$inClause})")->fetchColumn();
$pendingSubs = (int)$pdo->query("SELECT COUNT(*) FROM assignment_submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.course_id IN ({$inClause}) AND s.status = 'submitted'")->fetchColumn();

$enqCount = 0;
$followups = [];
if (has_permission('manage_enquiries', $user)) {
    if (is_super_admin($user) || has_role('admin', $user) || has_role('client_enquiry_manager', $user)) {
        $enqCount = (int)$pdo->query("SELECT COUNT(*) FROM client_enquiries WHERE status IN ('new','under_review','contacted','quotation_sent')")->fetchColumn();
    } else {
        $eStmt = $pdo->prepare("SELECT COUNT(*) FROM client_enquiries WHERE assigned_to = ? AND status IN ('new','under_review','contacted','quotation_sent')");
        $eStmt->execute([$user['id']]);
        $enqCount = (int)$eStmt->fetchColumn();
    }
    $fStmt = $pdo->prepare(
        "SELECT f.*, ce.reference_no, ce.full_name AS client_name
         FROM enquiry_followups f
         JOIN client_enquiries ce ON ce.id = f.enquiry_id
         WHERE f.employee_id = ? AND f.status = 'pending'
         ORDER BY f.followup_date ASC LIMIT 5"
    );
    $fStmt->execute([$user['id']]);
    $followups = $fStmt->fetchAll();
}

$attStmt = $pdo->query("SELECT COUNT(*) AS tot, SUM(CASE WHEN status IN ('present','late','excused') THEN 1 ELSE 0 END) AS att FROM attendance WHERE course_id IN ({$inClause})");
$attRow = $attStmt->fetch();
$attRate = ((int)($attRow['tot'] ?? 0) > 0) ? round(((int)$attRow['att'] / (int)$attRow['tot']) * 100, 1) : 0;

$notifs = get_user_notifications((int)$user['id'], 6);
$announcements = $pdo->query("SELECT * FROM announcements WHERE is_published = 1 AND audience IN ('all','employees') ORDER BY is_pinned DESC, created_at DESC LIMIT 3")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $assignedStudentsCount ?></div><div class="small text-muted mt-1">Assigned Students</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-info-subtle text-info"><i class="bi bi-book"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $assignedCoursesCount ?></div><div class="small text-muted mt-1">Assigned Courses</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-person-check"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $pendingRegs ?></div><div class="small text-muted mt-1">Pending Registrations</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-danger-subtle text-danger"><i class="bi bi-briefcase"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $pendingInterns ?></div><div class="small text-muted mt-1">Pending Internships</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-success-subtle text-success"><i class="bi bi-calendar2-check"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $attRate ?>%</div><div class="small text-muted mt-1">Attendance Rate</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-secondary-subtle text-secondary"><i class="bi bi-patch-question"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $totalQuizzes ?></div><div class="small text-muted mt-1">Quizzes</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-clipboard-check"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $pendingSubs ?></div><div class="small text-muted mt-1">Ungraded Assignments</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="th-kpi-card d-flex align-items-center gap-3"><div class="th-kpi-icon bg-info-subtle text-info"><i class="bi bi-inbox"></i></div><div><div class="fs-4 fw-bold lh-1"><?= $enqCount ?></div><div class="small text-muted mt-1">Active Enquiries</div></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="th-panel mb-4">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Quick Actions</h6></div>
      <div class="th-panel-body d-flex flex-wrap gap-2">
        <?php if (has_permission('manage_materials', $user)): ?><a href="courses.php" class="btn btn-sm btn-primary"><i class="bi bi-journal-text me-1"></i>Syllabus &amp; Lessons</a><a href="materials.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-folder2-open me-1"></i>Materials</a><?php endif; ?>
        <?php if (has_permission('manage_quizzes', $user)): ?><a href="quiz-create.php" class="btn btn-sm btn-outline-dark"><i class="bi bi-plus-circle me-1"></i>Set Daily Quiz</a><?php endif; ?>
        <?php if (has_permission('manage_assignments', $user)): ?><a href="assignments.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clipboard-check me-1"></i>Assignments</a><?php endif; ?>
        <?php if (has_permission('manage_attendance', $user)): ?><a href="attendance.php" class="btn btn-sm btn-outline-success"><i class="bi bi-calendar2-check me-1"></i>Mark Attendance</a><?php endif; ?>
        <?php if (has_permission('approve_registrations', $user)): ?><a href="registrations.php" class="btn btn-sm btn-outline-warning"><i class="bi bi-person-check me-1"></i>Registrations</a><?php endif; ?>
        <?php if (has_permission('manage_internships', $user)): ?><a href="internships.php" class="btn btn-sm btn-outline-info"><i class="bi bi-briefcase me-1"></i>Internships</a><?php endif; ?>
        <?php if (has_permission('manage_enquiries', $user)): ?><a href="enquiries.php" class="btn btn-sm btn-outline-info"><i class="bi bi-inbox me-1"></i>Client Enquiries</a><?php endif; ?>
      </div>
    </div>

    <?php if (has_permission('manage_enquiries', $user)): ?>
    <div class="th-panel mb-4">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-telephone-forward text-primary me-2"></i>Upcoming Follow-up Tasks</h6>
        <a href="followups.php" class="small text-decoration-none">View all</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($followups)): ?>
          <div class="p-4 text-center small text-muted">No pending follow-ups scheduled.</div>
        <?php else: foreach ($followups as $f): ?>
          <div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold small"><?= e($f['reference_no']) ?> — <?= e($f['client_name']) ?></div>
              <div class="text-secondary" style="font-size:0.78rem;"><?= e($f['summary']) ?></div>
            </div>
            <span class="badge bg-warning-subtle text-warning"><?= e(format_datetime($f['followup_date'], 'd M, h:i A')) ?></span>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="th-panel">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Staff Announcements</h6></div>
      <div class="th-panel-body">
        <?php if (empty($announcements)): ?>
          <div class="small text-muted">No announcements.</div>
        <?php else: foreach ($announcements as $a): ?>
          <div class="mb-3 pb-2 border-bottom"><div class="fw-bold small"><?= e($a['title']) ?></div><div class="small text-secondary"><?= e($a['content']) ?></div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="th-panel">
      <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-bell text-primary me-2"></i>Recent Notifications</h6><a href="notifications.php" class="small text-decoration-none">All</a></div>
      <div class="list-group list-group-flush">
        <?php if (empty($notifs)): ?>
          <div class="p-4 text-center small text-muted">No notifications yet.</div>
        <?php else: foreach ($notifs as $n): ?>
          <div class="list-group-item py-2 px-3<?= !$n['is_read'] ? ' bg-primary-subtle bg-opacity-25' : '' ?>">
            <div class="fw-semibold small"><?= e($n['title']) ?></div>
            <div class="text-secondary" style="font-size:0.78rem;"><?= e($n['message']) ?></div>
            <div class="text-muted" style="font-size:0.72rem;"><?= e(format_datetime($n['created_at'])) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
