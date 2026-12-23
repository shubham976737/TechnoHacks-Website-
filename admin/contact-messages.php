<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Contact Messages';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $st = validate_enum($_POST['status'] ?? 'read', ['new','read','replied','archived'], 'read');
    $notes = clean_str($_POST['reply_notes'] ?? '', 1000);
    $pdo->prepare('UPDATE contact_messages SET status=?, reply_notes=? WHERE id=?')->execute([$st, $notes ?: null, (int)$_POST['id']]);
    set_flash('success', 'Message updated.');
    redirect('admin/contact-messages.php');
}

$msgs = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Public Contact Submissions (<?= count($msgs) ?>)</h6></div>
  <div class="table-responsive"><table class="table th-table">
    <thead><tr><th>From</th><th>Subject &amp; Message</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
    <tbody>
      <?php if (empty($msgs)): ?><tr><td colspan="5" class="text-center text-muted py-4">No contact messages yet.</td></tr>
      <?php else: foreach ($msgs as $m): ?>
        <tr>
          <td class="small fw-semibold"><?= e($m['name']) ?><div class="text-muted fw-normal"><?= e($m['email']) ?><br><?= e($m['phone'] ?: '') ?></div></td>
          <td class="small"><strong><?= e($m['subject']) ?></strong><div class="text-secondary"><?= e(mb_substr($m['message'], 0, 140)) ?></div></td>
          <td><?= status_badge($m['status']) ?></td>
          <td class="small"><?= e(format_date($m['created_at'])) ?></td>
          <td>
            <form method="post" class="d-flex flex-column gap-1" style="min-width:160px;">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <select name="status" class="form-select form-select-sm py-0"><option value="new"<?= $m['status']==='new'?' selected':'' ?>>New</option><option value="read"<?= $m['status']==='read'?' selected':'' ?>>Read</option><option value="replied"<?= $m['status']==='replied'?' selected':'' ?>>Replied</option><option value="archived"<?= $m['status']==='archived'?' selected':'' ?>>Archived</option></select>
              <input type="text" name="reply_notes" class="form-control form-control-sm py-0" value="<?= e($m['reply_notes'] ?? '') ?>" placeholder="Internal note">
              <button class="btn btn-sm btn-outline-primary py-0">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
