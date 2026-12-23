<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Quizzes Overview';
$rows = db()->query("SELECT q.*, c.title AS course_title, (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) AS q_cnt, (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=q.id AND qa.status='submitted') AS att_cnt FROM quizzes q JOIN courses c ON c.id=q.course_id ORDER BY q.created_at DESC")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">All Quizzes (<?= count($rows) ?>)</h6><a href="<?= e(url('employee/quiz-create.php')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle me-1"></i>Create Quiz</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Quiz</th><th>Course</th><th>Qs</th><th>Marks</th><th>Attempts</th><th>Status</th><th>Manage</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="7" class="text-center text-muted py-4">No quizzes created yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold small"><?= e($r['title']) ?></td>
            <td class="small"><?= e($r['course_title']) ?></td>
            <td class="small"><?= (int)$r['q_cnt'] ?></td>
            <td class="small"><?= (float)$r['total_marks'] ?></td>
            <td class="small"><?= (int)$r['att_cnt'] ?></td>
            <td><?= $r['is_published'] ? status_badge('published') : status_badge('draft') ?></td>
            <td><a href="<?= e(url('employee/quiz-create.php?id=' . (int)$r['id'])) ?>" class="btn btn-sm btn-outline-primary py-0">Edit</a> <a href="<?= e(url('employee/quiz-results.php?quiz_id=' . (int)$r['id'])) ?>" class="btn btn-sm btn-outline-dark py-0">Scores</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
