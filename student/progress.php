<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Course Progress';
$pdo = db();

$stmt = $pdo->prepare(
    "SELECT e.*, c.title, c.duration FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? ORDER BY e.enrolled_at DESC"
);
$stmt->execute([$user['id']]);
$enrollments = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if (empty($enrollments)): ?>
  <div class="th-panel p-5 text-center text-muted">No enrolled courses to track yet.</div>
<?php else: foreach ($enrollments as $en):
  $m = calculate_student_course_metrics((int)$user['id'], (int)$en['course_id']);
?>
  <div class="th-panel p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h5 class="fw-bold mb-0"><?= e($en['title']) ?></h5>
        <div class="small text-muted">Duration: <?= e($en['duration']) ?> · Enrolled <?= e(format_date($en['enrolled_at'])) ?></div>
      </div>
      <?= $m['eligible'] ? '<span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-award me-1"></i>Eligible for Certificate</span>' : '<span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">In Progress</span>' ?>
    </div>
    <div class="mb-4">
      <div class="d-flex justify-content-between small mb-1"><span class="fw-semibold">Overall Progress</span><span class="fw-bold text-primary"><?= $m['progress_percent'] ?>%</span></div>
      <div class="progress" style="height:10px;"><div class="progress-bar bg-primary" style="width:<?= min(100, $m['progress_percent']) ?>%"></div></div>
    </div>
    <div class="row g-3 small">
      <div class="col-md-4">
        <div class="p-3 rounded-3 border <?= $m['att_ok'] ? 'bg-success-subtle border-success-subtle' : 'bg-light' ?>">
          <div class="fw-bold mb-1">Attendance <?= $m['att_ok'] ? '<i class="bi bi-check-circle-fill text-success float-end"></i>' : '' ?></div>
          <div class="fs-4 fw-bold"><?= $m['attendance_percent'] ?>%</div>
          <div class="text-muted"><?= $m['attended_days'] ?>/<?= $m['total_days'] ?> sessions · Required: <?= $m['req_attendance'] ?>%</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border <?= $m['quiz_ok'] ? 'bg-success-subtle border-success-subtle' : 'bg-light' ?>">
          <div class="fw-bold mb-1">Quiz Average <?= $m['quiz_ok'] ? '<i class="bi bi-check-circle-fill text-success float-end"></i>' : '' ?></div>
          <div class="fs-4 fw-bold"><?= $m['quiz_avg'] ?>%</div>
          <div class="text-muted"><?= $m['attempted_quizzes'] ?>/<?= $m['total_quizzes'] ?> quizzes · Required: <?= $m['req_quiz_avg'] ?>%</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border <?= $m['asg_ok'] ? 'bg-success-subtle border-success-subtle' : 'bg-light' ?>">
          <div class="fw-bold mb-1">Assignments <?= $m['asg_ok'] ? '<i class="bi bi-check-circle-fill text-success float-end"></i>' : '' ?></div>
          <div class="fs-4 fw-bold"><?= $m['submitted_assignments'] ?> / <?= $m['total_assignments'] ?></div>
          <div class="text-muted">Required submissions: <?= $m['req_assignments'] ?></div>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
