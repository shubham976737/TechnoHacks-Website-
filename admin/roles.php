<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_roles');
$portalType = 'admin';
$pageTitle = 'Roles Management';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $name = clean_str($_POST['name'] ?? '', 100);
        $slug = slugify($name);
        $desc = clean_str($_POST['description'] ?? '', 255);
        if ($name !== '') {
            $pdo->prepare('INSERT IGNORE INTO roles (slug, name, description, is_system) VALUES (?, ?, ?, 0)')->execute([$slug, $name, $desc ?: null]);
            log_activity('role_created', 'role', null, "Created role {$name}");
            set_flash('success', "Role \"{$name}\" added.");
        }
    } elseif ($act === 'delete') {
        $rid = (int)($_POST['role_id'] ?? 0);
        $pdo->prepare('DELETE FROM roles WHERE id = ? AND is_system = 0')->execute([$rid]);
        set_flash('info', 'Custom role deleted.');
    }
    redirect('admin/roles.php');
}

$roles = $pdo->query("SELECT r.*, (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id=r.id) AS user_count, (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id=r.id) AS perm_count FROM roles r ORDER BY r.id")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Create Custom Role</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="col-md-4"><label class="form-label small fw-semibold">Role Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add Role</button></div>
    </form>
  </div>
</div>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">System &amp; Custom Roles</h6><a href="permissions.php" class="btn btn-sm btn-outline-primary">Configure Permissions Matrix</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Role</th><th>Slug</th><th>Users</th><th>Permissions</th><th>Type</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($roles as $r): ?>
          <tr>
            <td class="fw-semibold small"><?= e($r['name']) ?><div class="text-muted fw-normal" style="font-size:0.74rem;"><?= e($r['description']) ?></div></td>
            <td><code><?= e($r['slug']) ?></code></td>
            <td class="small"><?= (int)$r['user_count'] ?></td>
            <td class="small"><?= (int)$r['perm_count'] ?></td>
            <td><?= $r['is_system'] ? '<span class="badge bg-dark">System</span>' : '<span class="badge bg-info text-dark">Custom</span>' ?></td>
            <td><?php if (!$r['is_system']): ?><form method="post" data-confirm="Delete custom role?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="role_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Delete</button></form><?php else: ?><span class="small text-muted">Protected</span><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
