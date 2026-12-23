<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pdo = db();

$attemptId = (int)($_GET['attempt'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT qa.*, q.title, q.passing_marks, q.release_results, q.show_answers_after_release, c.title AS course_title
     FROM quiz_attempts qa
     JOIN quizzes q ON q.id = qa.quiz_id
     JOIN courses c ON c.id = q.course_id
     WHERE qa.id = ? AND qa.student_id = ? LIMIT 1"
);
$stmt->execute([$attemptId, $user['id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    set_flash('danger', 'Quiz attempt not found.');
    redirect('student/quizzes.php');
}

$pageTitle = 'Quiz Result: ' . $attempt['title'];
$details = [];
if ((int)$attempt['release_results'] === 1 && (int)$attempt['show_answers_after_release'] === 1) {
    $dStmt = $pdo->prepare(
        "SELECT qq.question_text, qq.marks, qq.explanation,
                qans.is_correct, qans.marks_awarded,
                sel.option_text AS selected_text,
                cor.option_text AS correct_text
         FROM quiz_questions qq
         LEFT JOIN quiz_answers qans ON qans.question_id = qq.id AND qans.attempt_id = ?
         LEFT JOIN quiz_options sel ON sel.id = qans.selected_option_id
         LEFT JOIN quiz_options cor ON cor.question_id = qq.id AND cor.is_correct = 1
         WHERE qq.quiz_id = ?
         ORDER BY qq.question_order ASC, qq.id ASC"
    );
    $dStmt->execute([$attemptId, $attempt['quiz_id']]);
    $details = $dStmt->fetchAll();
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="mb-3"><a href="quizzes.php" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Quizzes</a></div>

<div class="th-panel p-4 p-md-5 text-center mb-4">
  <h4 class="fw-bold mb-1"><?= e($attempt['title']) ?></h4>
  <div class="small text-muted mb-3"><?= e($attempt['course_title']) ?> · Attempt #<?= (int)$attempt['attempt_number'] ?> · <?= e(format_datetime($attempt['submitted_at'])) ?></div>

  <?php if ((int)$attempt['release_results'] !== 1): ?>
    <div class="alert alert-info d-inline-block border-0 mb-0">
      <i class="bi bi-hourglass-split me-1"></i>Your quiz has been recorded. Results will be visible once released by your instructor.
    </div>
  <?php else: ?>
    <div class="display-4 fw-bold <?= $attempt['passed'] ? 'text-success' : 'text-danger' ?> mb-1">
      <?= (float)$attempt['score'] ?> / <?= (float)$attempt['total_marks'] ?>
    </div>
    <div class="fs-5 text-secondary mb-3"><?= (float)$attempt['percentage'] ?>%</div>
    <?= $attempt['passed']
        ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-4 py-2 fs-6">PASSED</span>'
        : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-4 py-2 fs-6">NOT PASSED (Pass Marks: ' . (float)$attempt['passing_marks'] . ')</span>' ?>
  <?php endif; ?>
</div>

<?php if (!empty($details)): ?>
  <h6 class="fw-bold mb-3">Answer Review &amp; Explanations</h6>
  <?php foreach ($details as $i => $d): ?>
    <div class="th-panel p-4 mb-3">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div class="fw-bold small">Q<?= $i + 1 ?>. <?= e($d['question_text']) ?></div>
        <?= $d['is_correct'] ? '<span class="badge bg-success">Correct (+' . (float)$d['marks_awarded'] . ')</span>' : '<span class="badge bg-danger">Incorrect (0)</span>' ?>
      </div>
      <div class="small mb-1"><strong>Your Answer:</strong> <?= e($d['selected_text'] ?: 'Not answered') ?></div>
      <div class="small text-success mb-2"><strong>Correct Answer:</strong> <?= e($d['correct_text'] ?: '—') ?></div>
      <?php if ($d['explanation']): ?>
        <div class="small bg-light rounded p-2 text-secondary"><strong>Explanation:</strong> <?= e($d['explanation']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
