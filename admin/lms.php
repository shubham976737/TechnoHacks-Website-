<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'LMS Overview — Lessons, Materials & Announcements';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_ann') {
    require_csrf();
    $aud = validate_enum($_POST['audience'] ?? 'all', ['all', 'students', 'employees', 'public'], 'all');
    $title = clean_str($_POST['title'] ?? '', 180);
    $content = clean_str($_POST['content'] ?? '', 3000);
    $pinned = isset($_POST['is_pinned']) ? 1 : 0;
    if ($title !== '' && $content !== '') {
        $pdo->prepare('INSERT INTO announcements (audience, title, content, is_pinned, created_by) VALUES (?, ?, ?, ?, ?)')
            ->execute([$aud, $title, $content, $pinned, $user['id']]);
        set_flash('success', 'Announcement published.');
    }
    redirect('admin/lms.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'del_ann') {
    require_csrf();
    $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([(int)$_POST['id']]);
    set_flash('info', 'Announcement removed.');
    redirect('admin/lms.php');
}

$announcements = $pdo->query('SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC LIMIT 20')->fetchAll();
$materialsCount = (int)$pdo->query('SELECT COUNT(*) FROM course_materials')->fetchColumn();
$lessonsCount = (int)$pdo->query('SELECT COUNT(*) FROM course_lessons')->fetchColumn();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="th-kpi-card"><div class="fs-3 fw-bold"><?= $lessonsCount ?></div><div class="small text-muted">Total Lessons</div></div></div>
  <div class="col-md-4"><div class="th-kpi-card"><div class="fs-3 fw-bold"><?= $materialsCount ?></div><div class="small text-muted">Course Materials</div></div></div>
  <div class="col-md-4"><div class="th-kpi-card d-flex flex-column justify-content-center gap-2"><a href="<?= e(url('employee/materials.php')) ?>" class="btn btn-sm btn-primary">Manage Course Materials</a><a href="<?= e(url('employee/courses.php')) ?>" class="btn btn-sm btn-outline-primary">Manage Lessons</a></div></div>
</div>

<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Publish System Announcement</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_ann">
      <div class="col-md-5"><input type="text" name="title" class="form-control form-control-sm" placeholder="Announcement title *" required></div>
      <div class="col-md-3"><select name="audience" class="form-select form-select-sm"><option value="all">All Users</option><option value="students">Students Only</option><option value="employees">Employees Only</option><option value="public">Public Website Banner</option></select></div>
      <div class="col-md-2 d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_pinned" id="pinA"><label class="form-check-label small" for="pinA">Pin</label></div></div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Publish</button></div>
      <div class="col-12"><textarea name="content" class="form-control form-control-sm" rows="2" placeholder="Announcement message *" required></textarea></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Published Announcements</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Title</th><th>Audience</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($announcements)): ?><tr><td colspan="4" class="text-center text-muted py-4">No announcements yet.</td></tr>
        <?php else: foreach ($announcements as $a): ?>
          <tr>
            <td class="small fw-semibold"><?= $a['is_pinned'] ? '<i class="bi bi-pin-angle-fill text-danger me-1"></i>' : '' ?><?= e($a['title']) ?><div class="text-muted fw-normal"><?= e(mb_substr($a['content'], 0, 90)) ?></div></td>
            <td><span class="badge bg-info-subtle text-info text-capitalize"><?= e($a['audience']) ?></span></td>
            <td class="small"><?= e(format_date($a['created_at'])) ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del_ann"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Delete</button></form></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
