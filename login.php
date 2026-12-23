<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Login';

if (is_logged_in()) {
    redirect(dashboard_url_for_user());
}

$needsSetup = (get_super_admin_count() === 0);
$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emailValue = clean_str($_POST['email'] ?? '', 190);
    $password = (string)($_POST['password'] ?? '');

    if (!is_valid_email($emailValue) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $res = attempt_login($emailValue, $password);
        if ($res['ok']) {
            set_flash('success', 'Welcome back, ' . $res['user']['full_name'] . '!');
            redirect(dashboard_url_for_user($res['user']));
        }
        $error = $res['error'];
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-auth-wrapper d-flex align-items-center py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-5">
        <?php if ($needsSetup): ?>
          <div class="alert alert-info border-0 shadow-sm mb-3 small">
            <i class="bi bi-info-circle-fill me-1"></i>
            No Super Admin account exists yet. <a href="<?= e(url('setup/create-admin.php')) ?>" class="fw-bold">Complete initial Super Admin setup</a>.
          </div>
        <?php endif; ?>
        <?= render_flashes() ?>
        <div class="th-auth-card p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="<?= e(url('assets/images/logo.png')) ?>" alt="TechnoHacks — Let's Grow Together" height="72" style="width:auto;" class="mb-3">
            <h3 class="fw-bold mb-1">Portal Sign In</h3>
            <p class="small text-secondary mb-0">Unified login for Students, Employees &amp; Administrators</p>
          </div>
          <?php if ($error !== ''): ?>
            <div class="alert alert-danger border-0 small py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($error) ?></div>
          <?php endif; ?>
          <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Email Address</label>
              <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" class="form-control" value="<?= e($emailValue) ?>" placeholder="you@example.com" required autofocus>
              </div>
            </div>
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-semibold mb-0">Password</label>
                <a href="<?= e(url('forgot-password.php')) ?>" class="small text-decoration-none">Forgot password?</a>
              </div>
              <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
              </div>
            </div>
            <button type="submit" class="btn btn-th-primary w-100 mt-2">
              <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
          </form>
          <hr class="my-4">
          <div class="text-center small text-secondary">
            New student? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Create your free account</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
