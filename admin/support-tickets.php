<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Student Support Tickets';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $tid = (int)($_POST['id'] ?? 0);
    $st = validate_enum($_POST['status'] ?? 'resolved', ['open','in_progress','resolved','closed'], 'resolved');
    $reply = clean_str($_POST['admin_reply'] ?? '', 2000);
    $tStmt = $pdo->prepare('SELECT student_id, subject FROM support_tickets WHERE id = ?');
    $tStmt->execute([$tid]);
    $t = $tStmt->fetch();
    if ($t) {
        $pdo->prepare('UPDATE support_tickets SET status=?, admin_reply=?, replied_by=?, replied_at=NOW() WHERE id=?')->execute([$st, $reply ?: null, $user['id'], $tid]);
        create_notification((int)$t['student_id'], 'Support Ticket Updated', "Reply posted for: {$t['subject']}", 'info', url('student/support.php'));
        set_flash('success', 'Support ticket updated.');
    }
    redirect('admin/support-tickets.php');
}

$tickets = $pdo->query("SELECT st.*, u.full_name, u.email FROM support_tickets st JOIN users u ON u.id=st.student_id ORDER BY FIELD(st.status,'open','in_progress','resolved','closed'), st.created_at DESC")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Support Tickets (<?= count($tickets) ?>)</h6></div>
  <div class="list-group list-group-flush">
    <?php if (empty($tickets)): ?><div class="p-5 text-center text-muted small">No support tickets yet.</div>
    <?php else: foreach ($tickets as $t): ?>
      <div class="list-group-item p-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <div class="fw-bold small"><?= e($t['subject']) ?> <span class="text-muted fw-normal">by <?= e($t['full_name']) ?> (<?= e($t['email']) ?>)</span></div>
          <?= status_badge($t['status']) ?>
        </div>
        <p class="small text-secondary mb-2"><?= nl2br(e($t['message'])) ?></p>
        <form method="post" class="row g-2 align-items-center">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <div class="col-md-7"><input type="text" name="admin_reply" class="form-control form-control-sm" value="<?= e($t['admin_reply'] ?? '') ?>" placeholder="Write reply to student..."></div>
          <div class="col-md-3"><select name="status" class="form-select form-select-sm"><option value="open"<?= $t['status']==='open'?' selected':'' ?>>Open</option><option value="in_progress"<?= $t['status']==='in_progress'?' selected':'' ?>>In Progress</option><option value="resolved"<?= $t['status']==='resolved'?' selected':'' ?>>Resolved</option><option value="closed"<?= $t['status']==='closed'?' selected':'' ?>>Closed</option></select></div>
          <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Update</button></div>
        </form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
