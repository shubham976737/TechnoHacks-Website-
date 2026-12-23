<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Assignments Overview';
$rows = db()->query("SELECT a.*, c.title AS course_title, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id) AS sub_cnt FROM assignments a JOIN courses c ON c.id=a.course_id ORDER BY a.created_at DESC")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">All Assignments (<?= count($rows) ?>)</h6><a href="<?= e(url('employee/assignments.php')) ?>" class="btn btn-sm btn-primary">Manage &amp; Grade</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Assignment</th><th>Course</th><th>Due Date</th><th>Max Marks</th><th>Submissions</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="5" class="text-center text-muted py-4">No assignments yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold small"><?= e($r['title']) ?></td>
            <td class="small"><?= e($r['course_title']) ?></td>
            <td class="small"><?= e($r['due_date'] ? format_datetime($r['due_date']) : 'Open') ?></td>
            <td class="small"><?= (float)$r['max_marks'] ?></td>
            <td class="small"><?= (int)$r['sub_cnt'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
