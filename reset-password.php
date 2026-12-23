<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Reset Password';

$token = clean_str($_GET['token'] ?? $_POST['token'] ?? '', 128);
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT prt.*, u.email FROM password_reset_tokens prt
     JOIN users u ON u.id = prt.user_id
     WHERE prt.token_hash = ? AND prt.used_at IS NULL AND prt.expires_at > NOW()
     LIMIT 1'
);
$stmt->execute([$tokenHash]);
$row = $tokenHash !== '' ? $stmt->fetch() : false;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $row) {
    require_csrf();
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!is_strong_password($pass)) {
        $error = 'Password must be at least 8 characters and include letters and numbers.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['user_id']]);
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?')
            ->execute([$row['id']]);
        $pdo->commit();
        log_activity('password_reset_completed', 'user', (int)$row['user_id'], 'Password updated via reset token.', null, (int)$row['user_id']);
        set_flash('success', 'Your password has been reset. You can now sign in.');
        redirect('login.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-auth-wrapper d-flex align-items-center py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="th-auth-card p-4 p-md-5">
          <h3 class="fw-bold mb-2">Set New Password</h3>
          <?php if (!$row): ?>
            <div class="alert alert-danger small border-0">This password reset link is invalid or has expired.</div>
            <a href="<?= e(url('forgot-password.php')) ?>" class="btn btn-outline-primary btn-sm">Request a New Link</a>
          <?php else: ?>
            <p class="small text-secondary mb-3">Resetting password for <strong><?= e($row['email']) ?></strong></p>
            <?php if ($error !== ''): ?><div class="alert alert-danger small border-0"><?= e($error) ?></div><?php endif; ?>
            <form method="post" data-check-password="1">
              <?= csrf_field() ?>
              <input type="hidden" name="token" value="<?= e($token) ?>">
              <div class="mb-3">
                <label class="form-label small fw-semibold">New Password</label>
                <input type="password" name="password" class="form-control" required minlength="8">
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
              </div>
              <button type="submit" class="btn btn-th-primary w-100">Update Password</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
