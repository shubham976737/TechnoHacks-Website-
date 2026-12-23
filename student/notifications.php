<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Notifications';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'mark_all') {
        mark_all_notifications_read((int)$user['id']);
        set_flash('success', 'All notifications marked as read.');
    } elseif (($_POST['action'] ?? '') === 'mark_one') {
        mark_notification_read((int)($_POST['id'] ?? 0), (int)$user['id']);
    }
    redirect('student/notifications.php');
}

$items = get_user_notifications((int)$user['id'], 100);
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Notification History</h6>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all">
      <button type="submit" class="btn btn-sm btn-outline-primary">Mark All as Read</button>
    </form>
  </div>
  <div class="list-group list-group-flush">
    <?php if (empty($items)): ?>
      <div class="p-5 text-center text-muted small">No notifications yet.</div>
    <?php else: foreach ($items as $n): ?>
      <div class="list-group-item p-3 d-flex justify-content-between align-items-start gap-3<?= !$n['is_read'] ? ' bg-primary-subtle bg-opacity-25' : '' ?>">
        <div>
          <div class="fw-bold small"><?= !$n['is_read'] ? '<span class="badge bg-primary me-1" style="font-size:0.62rem;">NEW</span>' : '' ?><?= e($n['title']) ?></div>
          <div class="small text-secondary"><?= e($n['message']) ?></div>
          <div class="text-muted mt-1" style="font-size:0.74rem;"><?= e(format_datetime($n['created_at'])) ?></div>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
          <?php if ($n['link_url']): ?><a href="<?= e($n['link_url']) ?>" class="btn btn-sm btn-outline-secondary py-0">Open</a><?php endif; ?>
          <?php if (!$n['is_read']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="mark_one"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-sm btn-primary py-0">Read</button></form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
