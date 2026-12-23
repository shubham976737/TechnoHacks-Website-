<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pdo = db();

$quizId = (int)($_GET['id'] ?? $_POST['quiz_id'] ?? 0);
$qStmt = $pdo->prepare('SELECT q.*, c.title AS course_title FROM quizzes q JOIN courses c ON c.id = q.course_id WHERE q.id = ? AND q.is_published = 1 LIMIT 1');
$qStmt->execute([$quizId]);
$quiz = $qStmt->fetch();

if (!$quiz || !is_student_enrolled((int)$user['id'], (int)$quiz['course_id'])) {
    set_flash('danger', 'This quiz is not available for your account.');
    redirect('student/quizzes.php');
}

// Availability window check
$now = time();
if ((!empty($quiz['available_from']) && strtotime($quiz['available_from']) > $now)
    || (!empty($quiz['available_until']) && strtotime($quiz['available_until']) < $now)) {
    set_flash('warning', 'This quiz is outside its availability window.');
    redirect('student/quizzes.php');
}

// Attempt count check
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND status = 'submitted'");
$cntStmt->execute([$quizId, $user['id']]);
$usedAttempts = (int)$cntStmt->fetchColumn();
if ($usedAttempts >= (int)$quiz['max_attempts']) {
    set_flash('warning', 'You have already reached the maximum attempt limit for this quiz.');
    redirect('student/quizzes.php');
}

// Fetch questions (DO NOT expose is_correct to HTML!)
$qsStmt = $pdo->prepare('SELECT id, question_text, marks, question_order FROM quiz_questions WHERE quiz_id = ? ORDER BY question_order ASC, id ASC');
$qsStmt->execute([$quizId]);
$questions = $qsStmt->fetchAll();

if (empty($questions)) {
    set_flash('warning', 'This quiz has no questions yet.');
    redirect('student/quizzes.php');
}

$optStmt = $pdo->prepare('SELECT id, question_id, option_text FROM quiz_options WHERE question_id = ? ORDER BY option_order ASC, id ASC');
foreach ($questions as &$q) {
    $optStmt->execute([$q['id']]);
    $q['options'] = $optStmt->fetchAll();
}
unset($q);

// Handle submission & automatic MCQ grading
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $answers = $_POST['answers'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    try {
        $pdo->beginTransaction();
        $attemptNumber = $usedAttempts + 1;
        $totalMarks = 0.0;
        $score = 0.0;

        $attIns = $pdo->prepare(
            "INSERT INTO quiz_attempts (quiz_id, student_id, attempt_number, started_at, submitted_at, status)
             VALUES (?, ?, ?, NOW(), NOW(), 'submitted')"
        );
        $attIns->execute([$quizId, $user['id'], $attemptNumber]);
        $attemptId = (int)$pdo->lastInsertId();

        $checkOpt = $pdo->prepare('SELECT id, is_correct FROM quiz_options WHERE id = ? AND question_id = ? LIMIT 1');
        $ansIns = $pdo->prepare('INSERT INTO quiz_answers (attempt_id, question_id, selected_option_id, is_correct, marks_awarded) VALUES (?, ?, ?, ?, ?)');

        foreach ($questions as $q) {
            $qMarks = (float)$q['marks'];
            $totalMarks += $qMarks;
            $selectedId = isset($answers[$q['id']]) ? (int)$answers[$q['id']] : 0;
            $isCorrect = 0;
            $awarded = 0.0;
            $validOptId = null;

            if ($selectedId > 0) {
                $checkOpt->execute([$selectedId, $q['id']]);
                $opt = $checkOpt->fetch();
                if ($opt) {
                    $validOptId = (int)$opt['id'];
                    if ((int)$opt['is_correct'] === 1) {
                        $isCorrect = 1;
                        $awarded = $qMarks;
                        $score += $qMarks;
                    }
                }
            }
            $ansIns->execute([$attemptId, $q['id'], $validOptId, $isCorrect, $awarded]);
        }

        $percentage = $totalMarks > 0 ? round(($score / $totalMarks) * 100, 2) : 0.0;
        $passed = ($score >= (float)$quiz['passing_marks']) ? 1 : 0;

        $pdo->prepare('UPDATE quiz_attempts SET score = ?, total_marks = ?, percentage = ?, passed = ? WHERE id = ?')
            ->execute([$score, $totalMarks, $percentage, $passed, $attemptId]);

        $pdo->commit();

        calculate_student_course_metrics((int)$user['id'], (int)$quiz['course_id']);
        log_activity('quiz_submitted', 'quiz_attempt', $attemptId, "Student submitted quiz {$quiz['title']} (Attempt #{$attemptNumber}).");
        set_flash('success', 'Quiz submitted successfully!');
        redirect('student/quiz-result.php?attempt=' . $attemptId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Quiz submission failed: ' . $e->getMessage());
        set_flash('danger', 'Could not submit quiz. Please try again.');
        redirect('student/quizzes.php');
    }
}

$pageTitle = 'Attempt Quiz: ' . $quiz['title'];
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h5 class="fw-bold mb-1"><?= e($quiz['title']) ?></h5>
    <div class="small text-muted"><?= e($quiz['course_title']) ?> · Attempt #<?= $usedAttempts + 1 ?> of <?= (int)$quiz['max_attempts'] ?> · Total Marks: <?= (float)$quiz['total_marks'] ?></div>
  </div>
  <?php if ((int)$quiz['time_limit_minutes'] > 0): ?>
    <div class="th-quiz-timer card border-0 shadow-sm px-4 py-2 d-flex flex-row align-items-center gap-2">
      <i class="bi bi-stopwatch text-primary fs-5"></i>
      <span class="fw-bold fs-5 text-primary" id="thQuizTimer" data-seconds="<?= (int)$quiz['time_limit_minutes'] * 60 ?>">--:--</span>
    </div>
  <?php endif; ?>
</div>

<form method="post" id="thQuizForm" data-confirm="Submit your quiz answers now? You cannot modify answers after submission.">
  <?= csrf_field() ?>
  <input type="hidden" name="quiz_id" value="<?= (int)$quizId ?>">
  <?php foreach ($questions as $idx => $q): ?>
    <div class="th-panel p-4 mb-3">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
        <div class="fw-bold">Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?></div>
        <span class="badge bg-light text-dark border flex-shrink-0"><?= (float)$q['marks'] ?> mark<?= (float)$q['marks'] == 1 ? '' : 's' ?></span>
      </div>
      <div class="d-grid gap-2">
        <?php foreach ($q['options'] as $opt): ?>
          <label class="border rounded-3 p-3 d-flex align-items-center gap-2" style="cursor:pointer;">
            <input type="radio" class="form-check-input mt-0" name="answers[<?= (int)$q['id'] ?>]" value="<?= (int)$opt['id'] ?>">
            <span class="small"><?= e($opt['option_text']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary px-5"><i class="bi bi-check2-circle me-1"></i>Submit Quiz</button>
    <a href="quizzes.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
