<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_employee_portal();
$portalType = 'employee';
$pageTitle = 'My Employee Profile';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'profile';
    if ($action === 'profile') {
        $fullName = clean_str($_POST['full_name'] ?? '', 150);
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $bio = clean_str($_POST['bio'] ?? '', 1000);
        $spec = clean_str($_POST['specialization'] ?? '', 200);
        if ($fullName === '') {
            set_flash('danger', 'Name is required.');
        } else {
            $newAvatar = $user['avatar'];
            if (!empty($_FILES['avatar']['name'])) {
                $up = handle_secure_upload($_FILES['avatar'], 'avatars', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 3);
                if (!$up['ok']) {
                    set_flash('danger', $up['error']);
                    redirect('employee/profile.php');
                }
                if ($user['avatar']) delete_uploaded_file('avatars/' . $user['avatar']);
                $newAvatar = $up['filename'];
            }
            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, avatar = ? WHERE id = ?')->execute([$fullName, $phone ?: null, $newAvatar, $user['id']]);
            $pdo->prepare('UPDATE employee_profiles SET specialization = ?, bio = ? WHERE user_id = ?')->execute([$spec ?: null, $bio ?: null, $user['id']]);
            set_flash('success', 'Employee profile updated.');
            redirect('employee/profile.php');
        }
    } elseif ($action === 'password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $newP = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $h = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $h->execute([$user['id']]);
        if (!password_verify($curr, (string)$h->fetchColumn())) set_flash('danger', 'Current password incorrect.');
        elseif (!is_strong_password($newP) || $newP !== $conf) set_flash('danger', 'New password must be 8+ chars with letters & numbers and match confirmation.');
        else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newP, PASSWORD_DEFAULT), $user['id']]);
            log_activity('password_changed', 'user', (int)$user['id'], 'Employee changed password.');
            set_flash('success', 'Password updated.');
            redirect('employee/profile.php');
        }
    }
}

$user = current_user(true);
$epStmt = $pdo->prepare('SELECT * FROM employee_profiles WHERE user_id = ?');
$epStmt->execute([$user['id']]);
$ep = $epStmt->fetch() ?: [];

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="th-panel">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Profile Information</h6><span class="badge bg-primary-subtle text-primary"><?= e($ep['employee_code'] ?? 'STAFF') ?></span></div>
      <div class="th-panel-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3 border">
            <img src="<?= e(avatar_url($user['avatar'])) ?>" id="empAv" width="72" height="72" class="rounded-circle object-fit-cover border">
            <div class="flex-grow-1"><label class="form-label small fw-semibold mb-1">Profile Avatar</label><input type="file" name="avatar" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-avatar-preview="#empAv"></div>
          </div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="text" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Designation</label><input type="text" class="form-control bg-light" value="<?= e($ep['designation'] ?? '') ?>" disabled></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Department</label><input type="text" class="form-control bg-light" value="<?= e($ep['department'] ?? '') ?>" disabled></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Specialization</label><input type="text" name="specialization" class="form-control" value="<?= e($ep['specialization'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Bio</label><textarea name="bio" class="form-control" rows="3"><?= e($ep['bio'] ?? '') ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary px-4">Save Changes</button></div>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="th-panel">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Change Password</h6></div>
      <div class="th-panel-body">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="mb-3"><label class="form-label small fw-semibold">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small fw-semibold">New Password</label><input type="password" name="new_password" class="form-control" required minlength="8"></div>
          <div class="mb-3"><label class="form-label small fw-semibold">Confirm Password</label><input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
          <button class="btn btn-outline-primary w-100">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
