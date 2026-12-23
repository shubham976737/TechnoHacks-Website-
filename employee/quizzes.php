<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_quizzes');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Quiz Management';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $qid = (int)($_POST['quiz_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $qStmt = $pdo->prepare('SELECT course_id, title FROM quizzes WHERE id = ?');
    $qStmt->execute([$qid]);
    $quiz = $qStmt->fetch();
    if ($quiz && can_manage_course($user, (int)$quiz['course_id'])) {
        if ($act === 'toggle_publish') {
            $newState = (int)($_POST['publish'] ?? 0);
            $pdo->prepare('UPDATE quizzes SET is_published = ? WHERE id = ?')->execute([$newState, $qid]);
            if ($newState === 1) {
                $stus = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ? AND status = 'active'");
                $stus->execute([$quiz['course_id']]);
                foreach ($stus->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                    create_notification((int)$sid, 'New Quiz Published', "Quiz available: {$quiz['title']}", 'info', url('student/quizzes.php'));
                }
            }
            log_activity('quiz_publish_toggled', 'quiz', $qid, "Set published={$newState}");
            set_flash('success', $newState ? 'Quiz published.' : 'Quiz unpublished.');
        } elseif ($act === 'toggle_release') {
            $rel = (int)($_POST['release'] ?? 0);
            $pdo->prepare('UPDATE quizzes SET release_results = ? WHERE id = ?')->execute([$rel, $qid]);
            set_flash('success', 'Result release setting updated.');
        } elseif ($act === 'delete') {
            $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$qid]);
            set_flash('info', 'Quiz deleted.');
        }
    }
    redirect('employee/quizzes.php');
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$quizzes = $pdo->query(
    "SELECT q.*, c.title AS course_title,
        (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS q_count,
        (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.status = 'submitted') AS attempt_count
     FROM quizzes q JOIN courses c ON c.id = q.course_id
     WHERE q.course_id IN ({$in})
     ORDER BY q.created_at DESC"
)->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Quizzes (<?= count($quizzes) ?>)</h6>
    <a href="quiz-create.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle me-1"></i>Create New Quiz</a>
  </div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Title</th><th>Course</th><th>Questions</th><th>Marks</th><th>Attempts</th><th>Status</th><th>Results</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($quizzes)): ?><tr><td colspan="8" class="text-center text-muted py-4">No quizzes created yet.</td></tr>
        <?php else: foreach ($quizzes as $q): ?>
          <tr>
            <td class="fw-semibold small"><?= e($q['title']) ?><div class="text-muted" style="font-size:0.74rem;"><?= e($q['quiz_date'] ? format_date($q['quiz_date']) : 'Anytime') ?></div></td>
            <td class="small"><?= e($q['course_title']) ?></td>
            <td class="small"><?= (int)$q['q_count'] ?></td>
            <td class="small"><?= (float)$q['total_marks'] ?> / Pass <?= (float)$q['passing_marks'] ?></td>
            <td class="small"><?= (int)$q['attempt_count'] ?></td>
            <td><?= $q['is_published'] ? '<span class="badge bg-success-subtle text-success rounded-pill">Published</span>' : '<span class="badge bg-secondary-subtle text-secondary rounded-pill">Draft</span>' ?></td>
            <td>
              <form method="post" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="toggle_release"><input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>"><input type="hidden" name="release" value="<?= $q['release_results'] ? 0 : 1 ?>">
                <button class="btn btn-sm py-0 <?= $q['release_results'] ? 'btn-success' : 'btn-outline-secondary' ?>"><?= $q['release_results'] ? 'Released' : 'Hidden' ?></button>
              </form>
            </td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <a href="quiz-create.php?id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-outline-primary py-0">Edit/Qs</a>
                <a href="quiz-results.php?quiz_id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-outline-dark py-0">Scores</a>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_publish"><input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>"><input type="hidden" name="publish" value="<?= $q['is_published'] ? 0 : 1 ?>"><button class="btn btn-sm py-0 <?= $q['is_published'] ? 'btn-outline-warning' : 'btn-success' ?>"><?= $q['is_published'] ? 'Unpub' : 'Pub' ?></button></form>
                <form method="post" class="d-inline" data-confirm="Delete this quiz?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
