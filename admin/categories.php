<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Course Categories';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $name = clean_str($_POST['name'] ?? '', 120);
        $desc = clean_str($_POST['description'] ?? '', 255);
        $icon = clean_str($_POST['icon'] ?? 'bi-code-slash', 60);
        if ($name !== '') {
            $slug = generate_unique_slug('course_categories', $name);
            $pdo->prepare('INSERT INTO course_categories (name, slug, description, icon) VALUES (?, ?, ?, ?)')->execute([$name, $slug, $desc ?: null, $icon]);
            set_flash('success', 'Category created.');
        }
    } elseif ($act === 'toggle') {
        $pdo->prepare('UPDATE course_categories SET is_active = ? WHERE id = ?')->execute([(int)$_POST['is_active'], (int)$_POST['id']]);
        set_flash('success', 'Category status updated.');
    }
    redirect('admin/categories.php');
}

$cats = $pdo->query("SELECT cc.*, (SELECT COUNT(*) FROM courses c WHERE c.category_id=cc.id) AS course_cnt FROM course_categories cc ORDER BY sort_order, name")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Add Category</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="col-md-4"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Bootstrap Icon</label><input type="text" name="icon" class="form-control form-control-sm" value="bi-code-slash"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add</button></div>
    </form>
  </div>
</div>
<div class="th-panel">
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Name</th><th>Slug</th><th>Courses</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($cats as $c): ?>
          <tr>
            <td class="fw-semibold small"><i class="bi <?= e($c['icon']) ?> text-primary me-2"></i><?= e($c['name']) ?></td>
            <td><code><?= e($c['slug']) ?></code></td>
            <td class="small"><?= (int)$c['course_cnt'] ?></td>
            <td><?= $c['is_active'] ? status_badge('active') : status_badge('closed') ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="is_active" value="<?= $c['is_active'] ? 0 : 1 ?>"><button class="btn btn-sm btn-outline-secondary py-0"><?= $c['is_active'] ? 'Disable' : 'Enable' ?></button></form></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
