<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('view_activity_logs');
$portalType = 'admin';
$pageTitle = 'Security & Audit Logs';
$pdo = db();

$search = clean_str($_GET['q'] ?? '', 100);
$where = '1=1';
$params = [];
if ($search !== '') {
    $where = '(al.action LIKE ? OR al.description LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
    $l = '%' . $search . '%';
    array_push($params, $l, $l, $l, $l);
}
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id WHERE {$where}");
$cStmt->execute($params);
$pg = paginate((int)$cStmt->fetchColumn(), 25);

$stmt = $pdo->prepare("SELECT al.*, u.full_name, u.email FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id WHERE {$where} ORDER BY al.created_at DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Audit Trail (<?= $pg['total'] ?> events)</h6>
    <form method="get" class="d-flex gap-2"><input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Filter action, user..."><button class="btn btn-sm btn-primary">Filter</button></form>
  </div>
  <div class="table-responsive"><table class="table th-table">
    <thead><tr><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>Description</th><th>IP</th></tr></thead>
    <tbody>
      <?php if (empty($logs)): ?><tr><td colspan="6" class="text-center text-muted py-4">No audit events recorded.</td></tr>
      <?php else: foreach ($logs as $l): ?>
        <tr>
          <td class="small text-nowrap"><?= e(format_datetime($l['created_at'])) ?></td>
          <td class="small"><?= e($l['full_name'] ?: 'Guest / System') ?><div class="text-muted" style="font-size:0.72rem;"><?= e($l['email'] ?: '') ?></div></td>
          <td><code class="small"><?= e($l['action']) ?></code></td>
          <td class="small"><?= e(($l['entity_type'] ?: '—') . ($l['entity_id'] ? ' #' . $l['entity_id'] : '')) ?></td>
          <td class="small text-secondary"><?= e($l['description'] ?: '—') ?></td>
          <td class="small text-muted"><?= e($l['ip_address'] ?: '—') ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <div class="p-3 border-top"><?= render_pagination($pg) ?></div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
