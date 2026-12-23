<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_enquiries');
$portalType = 'employee';
$pageTitle = 'Client Follow-ups';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fid = (int)($_POST['id'] ?? 0);
    $st = validate_enum($_POST['status'] ?? 'completed', ['completed', 'missed', 'cancelled'], 'completed');
    $pdo->prepare("UPDATE enquiry_followups SET status = ?, completed_at = IF(?='completed', NOW(), completed_at) WHERE id = ? AND employee_id = ?")
        ->execute([$st, $st, $fid, $user['id']]);
    set_flash('success', 'Follow-up updated.');
    redirect('employee/followups.php');
}

$stmt = $pdo->prepare(
    "SELECT f.*, ce.reference_no, ce.full_name AS client_name, ce.phone, ce.project_title
     FROM enquiry_followups f
     JOIN client_enquiries ce ON ce.id = f.enquiry_id
     WHERE f.employee_id = ?
     ORDER BY FIELD(f.status,'pending','missed','completed','cancelled'), f.followup_date ASC"
);
$stmt->execute([$user['id']]);
$followups = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">My Scheduled Follow-ups</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Enquiry</th><th>Client</th><th>Type</th><th>Scheduled For</th><th>Summary</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($followups)): ?><tr><td colspan="7" class="text-center text-muted py-4">No follow-ups scheduled yet.</td></tr>
        <?php else: foreach ($followups as $f): ?>
          <tr>
            <td><a href="enquiries.php?view=<?= (int)$f['enquiry_id'] ?>" class="fw-bold small text-decoration-none"><?= e($f['reference_no']) ?></a></td>
            <td class="small"><?= e($f['client_name']) ?><div class="text-muted"><?= e($f['phone']) ?></div></td>
            <td class="small text-capitalize"><?= e($f['followup_type']) ?></td>
            <td class="small"><?= e(format_datetime($f['followup_date'])) ?></td>
            <td class="small"><?= e($f['summary']) ?></td>
            <td><?= status_badge($f['status']) ?></td>
            <td>
              <?php if ($f['status'] === 'pending'): ?>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="status" value="completed"><button class="btn btn-sm btn-success py-0">Done</button></form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
