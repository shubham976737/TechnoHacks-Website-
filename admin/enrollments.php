<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Course Enrollments';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    require_csrf();
    $sid = (int)($_POST['student_id'] ?? 0);
    $cid = (int)($_POST['course_id'] ?? 0);
    $bid = (int)($_POST['batch_id'] ?? 0) ?: null;
    if ($sid > 0 && $cid > 0) {
        $pdo->prepare("INSERT INTO enrollments (student_id, course_id, batch_id, status) VALUES (?, ?, ?, 'active') ON DUPLICATE KEY UPDATE batch_id=VALUES(batch_id), status='active'")->execute([$sid, $cid, $bid]);
        create_notification($sid, 'Enrolled in Course', 'An administrator enrolled you in a course.', 'success', url('student/courses.php'));
        set_flash('success', 'Student enrolled.');
    }
    redirect('admin/enrollments.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    require_csrf();
    $pdo->prepare('UPDATE enrollments SET status = ? WHERE id = ?')->execute([validate_enum($_POST['status'] ?? 'active', ['active','completed','dropped','suspended'], 'active'), (int)$_POST['id']]);
    set_flash('success', 'Enrollment status updated.');
    redirect('admin/enrollments.php');
}

$students = $pdo->query("SELECT id, full_name, email FROM users WHERE user_type='student' ORDER BY full_name")->fetchAll();
$courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();
$batches = $pdo->query("SELECT id, batch_name FROM course_batches ORDER BY start_date DESC")->fetchAll();
$rows = $pdo->query("SELECT e.*, u.full_name, u.email, c.title AS course_title, cb.batch_name FROM enrollments e JOIN users u ON u.id=e.student_id JOIN courses c ON c.id=e.course_id LEFT JOIN course_batches cb ON cb.id=e.batch_id ORDER BY e.enrolled_at DESC")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Manual Enrollment</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="col-md-4"><label class="form-label small fw-semibold">Student</label><select name="student_id" class="form-select form-select-sm" required><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?> (<?= e($s['email']) ?>)</option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Course</label><select name="course_id" class="form-select form-select-sm" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Batch</label><select name="batch_id" class="form-select form-select-sm"><option value="">Any</option><?php foreach ($batches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['batch_name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Enroll</button></div>
    </form>
  </div>
</div>
<div class="th-panel">
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Course</th><th>Batch</th><th>Progress</th><th>Status</th><th>Enrolled</th><th>Update</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="7" class="text-center text-muted py-4">No enrollments yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($r['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($r['email']) ?></div></td>
            <td class="small"><?= e($r['course_title']) ?></td>
            <td class="small"><?= e($r['batch_name'] ?: 'General') ?></td>
            <td class="small"><?= (float)$r['progress_percent'] ?>%</td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="small"><?= e(format_date($r['enrolled_at'])) ?></td>
            <td>
              <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><select name="status" class="form-select form-select-sm py-0" style="width:120px;"><option value="active"<?= $r['status']==='active'?' selected':'' ?>>Active</option><option value="completed"<?= $r['status']==='completed'?' selected':'' ?>>Completed</option><option value="dropped"<?= $r['status']==='dropped'?' selected':'' ?>>Dropped</option><option value="suspended"<?= $r['status']==='suspended'?' selected':'' ?>>Suspended</option></select><button class="btn btn-sm btn-outline-primary py-0">Set</button></form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
