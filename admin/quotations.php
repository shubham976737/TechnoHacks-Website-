<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Quotations';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    require_csrf();
    $st = validate_enum($_POST['status'] ?? 'sent', ['draft','sent','accepted','rejected','expired'], 'sent');
    $pdo->prepare('UPDATE quotations SET status = ? WHERE id = ?')->execute([$st, (int)$_POST['id']]);
    set_flash('success', 'Quotation status updated.');
    redirect('admin/quotations.php');
}

$quotes = $pdo->query("SELECT q.*, ce.reference_no, ce.full_name AS client_name FROM quotations q JOIN client_enquiries ce ON ce.id=q.enquiry_id ORDER BY q.created_at DESC")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Client Quotations (<?= count($quotes) ?>)</h6><a href="enquiries.php" class="btn btn-sm btn-outline-primary">Open Enquiries</a></div>
  <div class="table-responsive"><table class="table th-table">
    <thead><tr><th>Quote #</th><th>Enquiry</th><th>Title</th><th>Base</th><th>Tax %</th><th>Total</th><th>Status</th><th>Update</th></tr></thead>
    <tbody>
      <?php if (empty($quotes)): ?><tr><td colspan="8" class="text-center text-muted py-4">No quotations created yet.</td></tr>
      <?php else: foreach ($quotes as $q): ?>
        <tr>
          <td class="fw-bold small"><?= e($q['quotation_no']) ?></td>
          <td class="small"><a href="enquiries.php?view=<?= (int)$q['enquiry_id'] ?>"><?= e($q['reference_no']) ?></a><div class="text-muted"><?= e($q['client_name']) ?></div></td>
          <td class="small"><?= e($q['title']) ?></td>
          <td class="small"><?= e(format_currency($q['amount'], $q['currency'])) ?></td>
          <td class="small"><?= (float)$q['tax_percent'] ?>%</td>
          <td class="fw-bold small"><?= e(format_currency($q['total_amount'], $q['currency'])) ?></td>
          <td><?= status_badge($q['status']) ?></td>
          <td><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><select name="status" class="form-select form-select-sm py-0" style="width:110px;"><?php foreach (['draft','sent','accepted','rejected','expired'] as $s): ?><option value="<?= $s ?>"<?= $q['status']===$s?' selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary py-0">Save</button></form></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
