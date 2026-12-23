<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Student Dashboard';
$pdo = db();

// Enrolled courses with live metrics
$eStmt = $pdo->prepare(
    "SELECT e.*, c.title, c.duration, c.level, c.thumbnail, cb.batch_name, u.full_name AS instructor_name
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     LEFT JOIN course_batches cb ON cb.id = e.batch_id
     LEFT JOIN users u ON u.id = cb.instructor_id
     WHERE e.student_id = ? AND e.status IN ('active','completed')
     ORDER BY e.enrolled_at DESC"
);
$eStmt->execute([$user['id']]);
$enrollments = $eStmt->fetchAll();

// Update metrics quickly
foreach ($enrollments as &$en) {
    $m = calculate_student_course_metrics((int)$user['id'], (int)$en['course_id']);
    $en['progress_percent'] = $m['progress_percent'];
    $en['attendance_percent'] = $m['attendance_percent'];
}
unset($en);

$pendingRegs = (int)$pdo->query("SELECT COUNT(*) FROM course_registrations WHERE student_id = " . (int)$user['id'] . " AND status = 'pending'")->fetchColumn();
$activeInternApps = (int)$pdo->query("SELECT COUNT(*) FROM internship_applications WHERE student_id = " . (int)$user['id'] . " AND status NOT IN ('withdrawn','rejected')")->fetchColumn();
$certCount = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE student_id = " . (int)$user['id'] . " AND status = 'issued'")->fetchColumn();

// Upcoming quizzes for enrolled courses
$qStmt = $pdo->prepare(
    "SELECT q.*, c.title AS course_title,
        (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? AND qa.status = 'submitted') AS attempts_used
     FROM quizzes q
     JOIN enrollments e ON e.course_id = q.course_id AND e.student_id = ? AND e.status IN ('active','completed')
     JOIN courses c ON c.id = q.course_id
     WHERE q.is_published = 1
     ORDER BY q.created_at DESC
     LIMIT 5"
);
$qStmt->execute([$user['id'], $user['id']]);
$quizzes = $qStmt->fetchAll();

// Upcoming assignments
$aStmt = $pdo->prepare(
    "SELECT a.*, c.title AS course_title, s.status AS sub_status, s.marks
     FROM assignments a
     JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status IN ('active','completed')
     JOIN courses c ON c.id = a.course_id
     LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE a.is_published = 1
     ORDER BY a.due_date ASC, a.created_at DESC
     LIMIT 5"
);
$aStmt->execute([$user['id'], $user['id']]);
$assignments = $aStmt->fetchAll();

// Announcements
$annStmt = $pdo->prepare(
    "SELECT DISTINCT a.* FROM announcements a
     LEFT JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status IN ('active','completed')
     WHERE a.is_published = 1 AND (a.audience IN ('all','students') OR (a.audience = 'course' AND e.id IS NOT NULL))
     ORDER BY a.is_pinned DESC, a.created_at DESC
     LIMIT 4"
);
$annStmt->execute([$user['id']]);
$announcements = $annStmt->fetchAll();

$recentNotifs = get_user_notifications((int)$user['id'], 5);

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="th-kpi-card d-flex align-items-center gap-3">
      <div class="th-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-journal-bookmark"></i></div>
      <div><div class="fs-4 fw-bold lh-1"><?= count($enrollments) ?></div><div class="small text-muted mt-1">Enrolled Courses</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-kpi-card d-flex align-items-center gap-3">
      <div class="th-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="fs-4 fw-bold lh-1"><?= $pendingRegs ?></div><div class="small text-muted mt-1">Pending Registrations</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-kpi-card d-flex align-items-center gap-3">
      <div class="th-kpi-icon bg-info-subtle text-info"><i class="bi bi-briefcase"></i></div>
      <div><div class="fs-4 fw-bold lh-1"><?= $activeInternApps ?></div><div class="small text-muted mt-1">Internship Apps</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-kpi-card d-flex align-items-center gap-3">
      <div class="th-kpi-icon bg-success-subtle text-success"><i class="bi bi-award"></i></div>
      <div><div class="fs-4 fw-bold lh-1"><?= $certCount ?></div><div class="small text-muted mt-1">Certificates Issued</div></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <div class="th-panel mb-4">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-journal-check text-primary me-2"></i>My Enrolled Courses</h6>
        <a href="courses.php" class="btn btn-sm btn-outline-primary">Browse / Register</a>
      </div>
      <div class="th-panel-body">
        <?php if (empty($enrollments)): ?>
          <div class="text-center py-4 text-secondary">
            <i class="bi bi-mortarboard fs-1 text-muted d-block mb-2"></i>
            <p class="small mb-3">You are not enrolled in any active courses yet.</p>
            <a href="courses.php" class="btn btn-primary btn-sm">Explore &amp; Register for Courses</a>
          </div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($enrollments as $en): ?>
              <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div class="fw-bold small"><?= e($en['title']) ?></div>
                    <?= status_badge($en['status']) ?>
                  </div>
                  <div class="text-muted mb-2" style="font-size:0.76rem;">
                    <?= e($en['batch_name'] ?: 'General Batch') ?> · <?= e($en['instructor_name'] ?: 'Faculty Assigned') ?>
                  </div>
                  <div class="mb-2 mt-auto">
                    <div class="d-flex justify-content-between small mb-1">
                      <span class="text-muted">Progress</span>
                      <span class="fw-semibold"><?= (float)$en['progress_percent'] ?>%</span>
                    </div>
                    <div class="progress" style="height:7px;">
                      <div class="progress-bar bg-primary" style="width:<?= min(100, (float)$en['progress_percent']) ?>%"></div>
                    </div>
                  </div>
                  <div class="d-flex gap-2 mt-2">
                    <a href="materials.php?course_id=<?= (int)$en['course_id'] ?>" class="btn btn-sm btn-outline-primary flex-fill py-1">Materials</a>
                    <a href="progress.php?course_id=<?= (int)$en['course_id'] ?>" class="btn btn-sm btn-light border flex-fill py-1">Progress</a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-6">
        <div class="th-panel h-100">
          <div class="th-panel-header">
            <h6 class="fw-bold mb-0"><i class="bi bi-patch-question text-primary me-2"></i>Recent Quizzes</h6>
            <a href="quizzes.php" class="small text-decoration-none">View all</a>
          </div>
          <div class="list-group list-group-flush">
            <?php if (empty($quizzes)): ?>
              <div class="p-4 text-center small text-muted">No quizzes available yet.</div>
            <?php else: foreach ($quizzes as $q): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-3">
                <div class="overflow-hidden">
                  <div class="fw-semibold small text-truncate"><?= e($q['title']) ?></div>
                  <div class="text-muted" style="font-size:0.75rem;"><?= e($q['course_title']) ?> · <?= (int)$q['attempts_used'] ?>/<?= (int)$q['max_attempts'] ?> attempts</div>
                </div>
                <?php if ((int)$q['attempts_used'] < (int)$q['max_attempts']): ?>
                  <a href="quiz-attempt.php?id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-primary py-1 px-2 flex-shrink-0">Start</a>
                <?php else: ?>
                  <a href="quizzes.php" class="btn btn-sm btn-outline-secondary py-1 px-2 flex-shrink-0">Done</a>
                <?php endif; ?>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="th-panel h-100">
          <div class="th-panel-header">
            <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-text text-primary me-2"></i>Assignments</h6>
            <a href="assignments.php" class="small text-decoration-none">View all</a>
          </div>
          <div class="list-group list-group-flush">
            <?php if (empty($assignments)): ?>
              <div class="p-4 text-center small text-muted">No assignments posted yet.</div>
            <?php else: foreach ($assignments as $a): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-3">
                <div class="overflow-hidden">
                  <div class="fw-semibold small text-truncate"><?= e($a['title']) ?></div>
                  <div class="text-muted" style="font-size:0.75rem;">Due: <?= e($a['due_date'] ? format_date($a['due_date']) : 'Open') ?></div>
                </div>
                <?= $a['sub_status'] ? status_badge($a['sub_status']) : '<span class="badge bg-warning-subtle text-warning rounded-pill">Pending</span>' ?>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="th-panel mb-4">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-megaphone text-primary me-2"></i>Announcements</h6>
      </div>
      <div class="th-panel-body">
        <?php if (empty($announcements)): ?>
          <p class="small text-muted mb-0">No announcements at this time.</p>
        <?php else: foreach ($announcements as $ann): ?>
          <div class="mb-3 pb-3 border-bottom last-border-0">
            <div class="fw-bold small mb-1"><?= $ann['is_pinned'] ? '<i class="bi bi-pin-angle-fill text-danger me-1"></i>' : '' ?><?= e($ann['title']) ?></div>
            <p class="small text-secondary mb-1"><?= e(mb_substr($ann['content'], 0, 140)) ?></p>
            <div class="text-muted" style="font-size:0.72rem;"><?= e(format_datetime($ann['created_at'])) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="th-panel">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-bell text-primary me-2"></i>Recent Notifications</h6>
        <a href="notifications.php" class="small text-decoration-none">All</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentNotifs)): ?>
          <div class="p-4 text-center small text-muted">You're all caught up!</div>
        <?php else: foreach ($recentNotifs as $n): ?>
          <div class="list-group-item py-2 px-3<?= !$n['is_read'] ? ' bg-primary-subtle bg-opacity-25' : '' ?>">
            <div class="fw-semibold small"><?= e($n['title']) ?></div>
            <div class="text-secondary" style="font-size:0.78rem;"><?= e($n['message']) ?></div>
            <div class="text-muted" style="font-size:0.7rem;"><?= e(format_datetime($n['created_at'])) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
