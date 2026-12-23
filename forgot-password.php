<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Forgot Password';

$notice = '';
$devLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(clean_str($_POST['email'] ?? '', 190));
    if (!is_valid_email($email)) {
        set_flash('danger', 'Please enter a valid email address.');
    } else {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $rawToken = bin2hex(random_bytes(32));
            $hash = hash('sha256', $rawToken);
            $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$user['id'], $hash]);
            $resetUrl = rtrim(get_setting('company_website', 'http://localhost/technohacks/'), '/') . '/reset-password.php?token=' . $rawToken;
            $mail = send_platform_email($email, 'Password Reset Request', "<p>Hello " . e($user['full_name']) . ",</p><p>Reset your password here (valid for 1 hour): <a href='" . e($resetUrl) . "'>" . e($resetUrl) . "</a></p>");
            log_activity('password_reset_requested', 'user', (int)$user['id'], 'Password reset token generated.', null, (int)$user['id']);
            if ($mail['sent']) {
                $notice = 'A password reset link has been sent to your email address.';
            } else {
                $notice = 'Email delivery is not configured on this server (SMTP disabled). No email was sent.';
                if (defined('APP_ENV') && APP_ENV === 'development') {
                    $devLink = $resetUrl;
                }
            }
        } else {
            // Avoid account enumeration
            $notice = 'If that email belongs to an active account and SMTP is configured, a password reset link will be sent.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-auth-wrapper d-flex align-items-center py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <?= render_flashes() ?>
        <div class="th-auth-card p-4 p-md-5">
          <h3 class="fw-bold mb-1">Forgot Password</h3>
          <p class="small text-secondary mb-4">Enter your account email to generate a secure password reset link.</p>
          <?php if ($notice !== ''): ?>
            <div class="alert alert-info small border-0"><?= e($notice) ?></div>
          <?php endif; ?>
          <?php if ($devLink !== ''): ?>
            <div class="alert alert-warning small border-0">
              <strong>Local Development Reset Link:</strong><br>
              <a href="<?= e($devLink) ?>" class="text-break"><?= e($devLink) ?></a>
            </div>
          <?php endif; ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Registered Email Address</label>
              <input type="email" name="email" class="form-control" required placeholder="you@example.com">
            </div>
            <button type="submit" class="btn btn-th-primary w-100">Request Reset Link</button>
          </form>
          <div class="text-center small mt-4"><a href="<?= e(url('login.php')) ?>" class="text-decoration-none">Back to Login</a></div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
