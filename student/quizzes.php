<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Daily Quizzes';
$pdo = db();

$stmt = $pdo->prepare(
    "SELECT q.*, c.title AS course_title,
        (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS q_count,
        (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ? AND qa.status = 'submitted') AS attempts_used
     FROM quizzes q
     JOIN enrollments e ON e.course_id = q.course_id AND e.student_id = ? AND e.status IN ('active','completed')
     JOIN courses c ON c.id = q.course_id
     WHERE q.is_published = 1
     ORDER BY q.created_at DESC"
);
$stmt->execute([$user['id'], $user['id']]);
$quizzes = $stmt->fetchAll();

$attStmt = $pdo->prepare(
    "SELECT qa.*, q.title AS quiz_title, q.release_results, c.title AS course_title
     FROM quiz_attempts qa
     JOIN quizzes q ON q.id = qa.quiz_id
     JOIN courses c ON c.id = q.course_id
     WHERE qa.student_id = ? AND qa.status = 'submitted'
     ORDER BY qa.submitted_at DESC"
);
$attStmt->execute([$user['id']]);
$attempts = $attStmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-patch-question text-primary me-2"></i>Available Quizzes</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Quiz Title</th><th>Course</th><th>Questions</th><th>Marks</th><th>Time Limit</th><th>Attempts</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($quizzes)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No published quizzes available for your enrolled courses.</td></tr>
        <?php else: foreach ($quizzes as $q):
          $now = time();
          $tooEarly = !empty($q['available_from']) && strtotime($q['available_from']) > $now;
          $expired = !empty($q['available_until']) && strtotime($q['available_until']) < $now;
          $limitHit = (int)$q['attempts_used'] >= (int)$q['max_attempts'];
        ?>
          <tr>
            <td class="fw-semibold"><?= e($q['title']) ?><div class="small text-muted"><?= e($q['quiz_date'] ? format_date($q['quiz_date']) : 'Anytime') ?></div></td>
            <td class="small"><?= e($q['course_title']) ?></td>
            <td class="small"><?= (int)$q['q_count'] ?></td>
            <td class="small"><?= (float)$q['total_marks'] ?> (Pass: <?= (float)$q['passing_marks'] ?>)</td>
            <td class="small"><?= (int)$q['time_limit_minutes'] > 0 ? (int)$q['time_limit_minutes'] . ' min' : 'Untimed' ?></td>
            <td class="small"><?= (int)$q['attempts_used'] ?> / <?= (int)$q['max_attempts'] ?></td>
            <td>
              <?php if ((int)$q['q_count'] === 0): ?>
                <span class="badge bg-secondary-subtle text-secondary">No Questions</span>
              <?php elseif ($tooEarly): ?>
                <span class="badge bg-info-subtle text-info">Opens <?= e(format_datetime($q['available_from'], 'd M, h:i A')) ?></span>
              <?php elseif ($expired): ?>
                <span class="badge bg-danger-subtle text-danger">Closed</span>
              <?php elseif ($limitHit): ?>
                <span class="badge bg-secondary-subtle text-secondary">Limit Reached</span>
              <?php else: ?>
                <a href="quiz-attempt.php?id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-primary px-3">Start Quiz</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Previous Quiz Attempts</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Quiz</th><th>Course</th><th>Attempt</th><th>Score</th><th>Result</th><th>Submitted</th><th>Details</th></tr></thead>
      <tbody>
        <?php if (empty($attempts)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">You haven't completed any quiz attempts yet.</td></tr>
        <?php else: foreach ($attempts as $a): ?>
          <tr>
            <td class="fw-semibold small"><?= e($a['quiz_title']) ?></td>
            <td class="small"><?= e($a['course_title']) ?></td>
            <td class="small">#<?= (int)$a['attempt_number'] ?></td>
            <td class="small">
              <?php if ((int)$a['release_results'] === 1): ?>
                <strong><?= (float)$a['score'] ?> / <?= (float)$a['total_marks'] ?></strong> (<?= (float)$a['percentage'] ?>%)
              <?php else: ?>
                <span class="text-muted">Result pending release</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int)$a['release_results'] === 1): ?>
                <?= $a['passed'] ? '<span class="badge bg-success-subtle text-success rounded-pill">Passed</span>' : '<span class="badge bg-danger-subtle text-danger rounded-pill">Not Passed</span>' ?>
              <?php else: ?>
                <span class="badge bg-warning-subtle text-warning rounded-pill">Pending</span>
              <?php endif; ?>
            </td>
            <td class="small"><?= e(format_datetime($a['submitted_at'])) ?></td>
            <td><a href="quiz-result.php?attempt=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-primary py-0">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
