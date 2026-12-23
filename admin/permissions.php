<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_roles');
$portalType = 'admin';
$pageTitle = 'Permission Matrix';
$pdo = db();

$roles = $pdo->query("SELECT * FROM roles WHERE slug NOT IN ('student') ORDER BY id")->fetchAll();
$perms = $pdo->query("SELECT * FROM permissions ORDER BY module, id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $roleId = (int)($_POST['role_id'] ?? 0);
    $permIds = array_map('intval', $_POST['perm_ids'] ?? []);
    $rStmt = $pdo->prepare('SELECT slug, name FROM roles WHERE id = ?');
    $rStmt->execute([$roleId]);
    $role = $rStmt->fetch();
    if ($role && $role['slug'] !== 'super_admin') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
        $ins = $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
        foreach ($permIds as $pid) if ($pid > 0) $ins->execute([$roleId, $pid]);
        $pdo->commit();
        log_activity('permissions_updated', 'role', $roleId, "Updated permissions for {$role['name']}");
        set_flash('success', "Permissions saved for role \"{$role['name']}\".");
    }
    redirect('admin/permissions.php?role_id=' . $roleId);
}

$selRoleId = (int)($_GET['role_id'] ?? ($roles[1]['id'] ?? ($roles[0]['id'] ?? 0)));
$curPerms = [];
$stmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
$stmt->execute([$selRoleId]);
$curPerms = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Role-Permission Configuration</h6>
    <form method="get" class="d-flex gap-2 align-items-center">
      <label class="small fw-semibold">Select Role:</label>
      <select name="role_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>"<?= $selRoleId === (int)$r['id'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="th-panel-body">
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="role_id" value="<?= (int)$selRoleId ?>">
      <div class="row g-3 mb-4">
        <?php foreach ($perms as $p): ?>
          <div class="col-md-6 col-xl-4">
            <label class="border rounded-3 p-3 d-flex align-items-start gap-2 h-100" style="cursor:pointer;">
              <input class="form-check-input mt-1" type="checkbox" name="perm_ids[]" value="<?= (int)$p['id'] ?>"<?= in_array((int)$p['id'], $curPerms, true) ? ' checked' : '' ?>>
              <div>
                <div class="fw-bold small"><?= e($p['name']) ?> <span class="badge bg-light text-muted border ms-1"><?= e($p['module']) ?></span></div>
                <div class="text-secondary" style="font-size:0.75rem;"><?= e($p['description']) ?></div>
              </div>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="btn btn-primary px-4">Save Role Permissions</button>
    </form>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
