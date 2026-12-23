<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_quizzes');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pdo = db();

$quizId = (int)($_GET['id'] ?? $_POST['quiz_id'] ?? 0);
$quiz = null;
if ($quizId > 0) {
    $st = $pdo->prepare('SELECT * FROM quizzes WHERE id = ?');
    $st->execute([$quizId]);
    $quiz = $st->fetch();
    if (!$quiz || !can_manage_course($user, (int)$quiz['course_id'])) {
        set_flash('danger', 'Quiz not found or unauthorized.');
        redirect('employee/quizzes.php');
    }
}

// Save quiz details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_quiz') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $desc = clean_str($_POST['description'] ?? '', 1000);
    $quizDate = clean_str($_POST['quiz_date'] ?? '', 20);
    $timeLimit = max(0, (int)($_POST['time_limit_minutes'] ?? 0));
    $passMarks = max(0, (float)($_POST['passing_marks'] ?? 0));
    $maxAttempts = max(1, (int)($_POST['max_attempts'] ?? 1));
    $release = isset($_POST['release_results']) ? 1 : 0;
    $showAns = isset($_POST['show_answers_after_release']) ? 1 : 0;
    $publish = isset($_POST['is_published']) ? 1 : 0;

    if (!can_manage_course($user, $courseId) || $title === '') {
        set_flash('danger', 'Please select an assigned course and enter a quiz title.');
    } elseif ($quizId > 0) {
        $pdo->prepare(
            'UPDATE quizzes SET course_id=?, title=?, description=?, quiz_date=?, time_limit_minutes=?, passing_marks=?, max_attempts=?, release_results=?, show_answers_after_release=?, is_published=? WHERE id=?'
        )->execute([$courseId, $title, $desc ?: null, $quizDate ?: null, $timeLimit, $passMarks, $maxAttempts, $release, $showAns, $publish, $quizId]);
        set_flash('success', 'Quiz details updated.');
        redirect('employee/quiz-create.php?id=' . $quizId);
    } else {
        $pdo->prepare(
            'INSERT INTO quizzes (course_id, title, description, quiz_date, time_limit_minutes, passing_marks, max_attempts, release_results, show_answers_after_release, is_published, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$courseId, $title, $desc ?: null, $quizDate ?: null, $timeLimit, $passMarks, $maxAttempts, $release, $showAns, $publish, $user['id']]);
        $newId = (int)$pdo->lastInsertId();
        set_flash('success', 'Quiz created! Now add MCQ questions below.');
        redirect('employee/quiz-create.php?id=' . $newId);
    }
}

// Add MCQ question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_question' && $quiz) {
    require_csrf();
    $qText = clean_str($_POST['question_text'] ?? '', 2000);
    $marks = max(0.5, (float)($_POST['marks'] ?? 1));
    $expl = clean_str($_POST['explanation'] ?? '', 1000);
    $opts = $_POST['options'] ?? [];
    $correctIdx = (int)($_POST['correct_option'] ?? 0);

    $cleanOpts = array_values(array_filter(array_map(fn($v) => clean_str((string)$v, 500), is_array($opts) ? $opts : [])));
    if ($qText === '' || count($cleanOpts) < 2) {
        set_flash('danger', 'Question text and at least 2 answer options are required.');
    } else {
        $pdo->beginTransaction();
        $ord = (int)$pdo->query("SELECT COALESCE(MAX(question_order),0)+1 FROM quiz_questions WHERE quiz_id = {$quizId}")->fetchColumn();
        $pdo->prepare('INSERT INTO quiz_questions (quiz_id, question_text, question_order, marks, explanation) VALUES (?, ?, ?, ?, ?)')
            ->execute([$quizId, $qText, $ord, $marks, $expl ?: null]);
        $qqId = (int)$pdo->lastInsertId();
        $oIns = $pdo->prepare('INSERT INTO quiz_options (question_id, option_text, is_correct, option_order) VALUES (?, ?, ?, ?)');
        foreach ($cleanOpts as $idx => $txt) {
            $oIns->execute([$qqId, $txt, ($idx === $correctIdx ? 1 : 0), $idx + 1]);
        }
        $pdo->prepare('UPDATE quizzes SET total_marks = (SELECT COALESCE(SUM(marks),0) FROM quiz_questions WHERE quiz_id = ?) WHERE id = ?')->execute([$quizId, $quizId]);
        $pdo->commit();
        set_flash('success', 'MCQ question added.');
        redirect('employee/quiz-create.php?id=' . $quizId);
    }
}

// Delete question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_question' && $quiz) {
    require_csrf();
    $qqId = (int)($_POST['question_id'] ?? 0);
    $pdo->prepare('DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?')->execute([$qqId, $quizId]);
    $pdo->prepare('UPDATE quizzes SET total_marks = (SELECT COALESCE(SUM(marks),0) FROM quiz_questions WHERE quiz_id = ?) WHERE id = ?')->execute([$quizId, $quizId]);
    set_flash('info', 'Question removed.');
    redirect('employee/quiz-create.php?id=' . $quizId);
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query("SELECT id, title FROM courses WHERE id IN ({$in}) ORDER BY title")->fetchAll();

$questions = [];
if ($quiz) {
    $qs = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY question_order, id');
    $qs->execute([$quizId]);
    $questions = $qs->fetchAll();
    $os = $pdo->prepare('SELECT * FROM quiz_options WHERE question_id = ? ORDER BY option_order, id');
    foreach ($questions as &$q) {
        $os->execute([$q['id']]);
        $q['options'] = $os->fetchAll();
    }
    unset($q);
}

$pageTitle = $quiz ? 'Edit Quiz: ' . $quiz['title'] : 'Create New Quiz';
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="mb-3"><a href="quizzes.php" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Quizzes</a></div>

<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><?= $quiz ? 'Quiz Settings' : 'New Quiz Details' ?></h6><?php if ($quiz): ?><span class="badge bg-primary">Total Marks: <?= (float)$quiz['total_marks'] ?></span><?php endif; ?></div>
  <div class="th-panel-body">
    <form method="post" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_quiz"><input type="hidden" name="quiz_id" value="<?= (int)$quizId ?>">
      <div class="col-md-4"><label class="form-label small fw-semibold">Course *</label><select name="course_id" class="form-select" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)($quiz['course_id'] ?? 0) === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-5"><label class="form-label small fw-semibold">Quiz Title *</label><input type="text" name="title" class="form-control" value="<?= e($quiz['title'] ?? '') ?>" required></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Quiz Date</label><input type="date" name="quiz_date" class="form-control" value="<?= e($quiz['quiz_date'] ?? date('Y-m-d')) ?>"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Time Limit (minutes, 0 = untimed)</label><input type="number" name="time_limit_minutes" class="form-control" value="<?= (int)($quiz['time_limit_minutes'] ?? 15) ?>" min="0"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Passing Marks</label><input type="number" step="0.5" name="passing_marks" class="form-control" value="<?= (float)($quiz['passing_marks'] ?? 1) ?>" min="0"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Max Attempts</label><input type="number" name="max_attempts" class="form-control" value="<?= (int)($quiz['max_attempts'] ?? 1) ?>" min="1"></div>
      <div class="col-12"><label class="form-label small fw-semibold">Description / Instructions</label><textarea name="description" class="form-control" rows="2"><?= e($quiz['description'] ?? '') ?></textarea></div>
      <div class="col-12 d-flex flex-wrap gap-4">
        <div class="form-check"><input class="form-check-input" type="checkbox" name="release_results" id="relRes"<?= (!isset($quiz) || $quiz['release_results']) ? ' checked' : '' ?>><label class="form-check-label small" for="relRes">Release results immediately</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="show_answers_after_release" id="showAns"<?= (!isset($quiz) || $quiz['show_answers_after_release']) ? ' checked' : '' ?>><label class="form-check-label small" for="showAns">Show correct answers &amp; explanations after release</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="is_published" id="isPub"<?= !empty($quiz['is_published']) ? ' checked' : '' ?>><label class="form-check-label small" for="isPub">Publish quiz to students</label></div>
      </div>
      <div class="col-12"><button class="btn btn-primary px-4"><?= $quiz ? 'Update Quiz Settings' : 'Create Quiz & Add Questions' ?></button></div>
    </form>
  </div>
</div>

<?php if ($quiz): ?>
  <div class="th-panel mb-4">
    <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Add MCQ Question</h6></div>
    <div class="th-panel-body">
      <form method="post" class="row g-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_question"><input type="hidden" name="quiz_id" value="<?= (int)$quizId ?>">
        <div class="col-md-9"><label class="form-label small fw-semibold">Question Text *</label><input type="text" name="question_text" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Marks</label><input type="number" step="0.5" name="marks" class="form-control" value="1" min="0.5" required></div>
        <?php for ($i = 0; $i < 4; $i++): ?>
          <div class="col-md-6">
            <div class="input-group input-group-sm">
              <div class="input-group-text"><input class="form-check-input mt-0" type="radio" name="correct_option" value="<?= $i ?>"<?= $i === 0 ? ' checked' : '' ?> title="Mark as correct"></div>
              <input type="text" name="options[]" class="form-control" placeholder="Option <?= chr(65 + $i) ?><?= $i < 2 ? ' *' : '' ?>"<?= $i < 2 ? ' required' : '' ?>>
            </div>
          </div>
        <?php endfor; ?>
        <div class="col-12"><label class="form-label small fw-semibold">Explanation (shown only after release)</label><input type="text" name="explanation" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-sm btn-success px-4">Add Question</button> <span class="small text-muted ms-2">Select the radio button next to the correct answer.</span></div>
      </form>
    </div>
  </div>

  <div class="th-panel">
    <div class="th-panel-header"><h6 class="fw-bold mb-0">Questions (<?= count($questions) ?>)</h6></div>
    <div class="list-group list-group-flush">
      <?php if (empty($questions)): ?><div class="p-4 text-center text-muted small">No questions added yet.</div>
      <?php else: foreach ($questions as $idx => $q): ?>
        <div class="list-group-item p-3">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div class="fw-bold small">Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?> <span class="badge bg-light text-dark border ms-1"><?= (float)$q['marks'] ?> marks</span></div>
            <form method="post" data-confirm="Remove this question?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_question"><input type="hidden" name="quiz_id" value="<?= (int)$quizId ?>"><input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
          </div>
          <ul class="list-unstyled small mb-1">
            <?php foreach ($q['options'] as $o): ?>
              <li class="<?= $o['is_correct'] ? 'text-success fw-semibold' : 'text-secondary' ?>"><i class="bi <?= $o['is_correct'] ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i><?= e($o['option_text']) ?></li>
            <?php endforeach; ?>
          </ul>
          <?php if ($q['explanation']): ?><div class="small text-muted fst-italic">Explanation: <?= e($q['explanation']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
