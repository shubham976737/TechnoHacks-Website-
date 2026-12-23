<?php
/**
 * One-Time Secure Super Admin Setup Script
 * Runs ONLY when zero Super Admin accounts exist in the database.
 */
require_once dirname(__DIR__) . '/config/app.php';

$superAdminCount = get_super_admin_count();
$errors = [];

if ($superAdminCount === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = clean_str($_POST['full_name'] ?? '', 150);
    $email    = strtolower(clean_str($_POST['email'] ?? '', 190));
    $phone    = clean_str($_POST['phone'] ?? '', 30);
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 2) $errors[] = 'Full name is required.';
    if (!is_valid_email($email)) $errors[] = 'Valid email address is required.';
    if (!is_strong_password($password)) $errors[] = 'Password must be at least 8 characters and contain letters and numbers.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    $pdo = db();
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            $errors[] = 'Email address is already in use.';
        }
    }

    if (empty($errors)) {
        $rStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = 'super_admin' LIMIT 1");
        $rStmt->execute();
        $roleId = (int)$rStmt->fetchColumn();
        if ($roleId <= 0) {
            $errors[] = 'System role "super_admin" not found. Please import database/technohacks_db.sql first.';
        } else {
            try {
                $pdo->beginTransaction();
                $uStmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, phone, password_hash, user_type, is_active, email_verified_at)
                     VALUES (?, ?, ?, ?, 'admin', 1, NOW())"
                );
                $uStmt->execute([$fullName, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
                $uid = (int)$pdo->lastInsertId();

                $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$uid, $roleId]);
                $pdo->prepare(
                    "INSERT INTO employee_profiles (user_id, employee_code, designation, department, joining_date, employment_status)
                     VALUES (?, ?, 'Super Administrator', 'Executive Leadership', CURDATE(), 'active')"
                )->execute([$uid, 'TH-EMP-' . str_pad((string)$uid, 4, '0', STR_PAD_LEFT)]);

                $pdo->commit();
                log_activity('super_admin_initialized', 'user', $uid, 'Initial Super Admin created via setup script.', null, $uid);
                set_flash('success', 'Super Admin account created successfully! Please sign in and consider removing or restricting setup/create-admin.php.');
                redirect('login.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Admin setup failed: ' . $e->getMessage());
                $errors[] = 'Setup failed. Check database logs.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Initial Super Admin Setup — TechnoHacks</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="th-auth-wrapper d-flex align-items-center py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="th-auth-card p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="<?= e(url('assets/images/logo.png')) ?>" alt="TechnoHacks — Let's Grow Together" height="68" style="width:auto;" class="mb-3">
            <h3 class="fw-bold mb-1">Super Admin Setup</h3>
            <p class="small text-secondary mb-0">TechnoHacks Solutions Pvt. Ltd.</p>
          </div>
          <?php if ($superAdminCount > 0): ?>
            <div class="alert alert-warning border-0 small">
              <i class="bi bi-shield-lock-fill me-1"></i>
              <strong>Setup Locked:</strong> A Super Admin account already exists. For security, this script cannot create additional administrators.
            </div>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-th-primary w-100">Go to Portal Login</a>
          <?php else: ?>
            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger border-0 small"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Admin Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Phone Number</label>
                <input type="text" name="phone" class="form-control">
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Strong Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min 8 chars, letters & numbers">
              </div>
              <div class="mb-4">
                <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
              </div>
              <button type="submit" class="btn btn-th-primary w-100">Create Super Admin Account</button>
            </form>
            <div class="small text-muted text-center mt-3">After setup, delete or disable <code>setup/create-admin.php</code> in production.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
