<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'My Profile';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $fullName = clean_str($_POST['full_name'] ?? '', 150);
        $phone    = clean_str($_POST['phone'] ?? '', 30);
        $dob      = clean_str($_POST['dob'] ?? '', 20);
        $gender   = clean_str($_POST['gender'] ?? '', 30);
        $city     = clean_str($_POST['city'] ?? '', 100);
        $state    = clean_str($_POST['state'] ?? '', 100);
        $college  = clean_str($_POST['college'] ?? '', 200);
        $edu      = clean_str($_POST['education_level'] ?? '', 100);
        $skills   = clean_str($_POST['skills'] ?? '', 500);
        $bio      = clean_str($_POST['bio'] ?? '', 1000);
        $address  = clean_str($_POST['address'] ?? '', 300);

        if ($fullName === '') {
            set_flash('danger', 'Full name cannot be empty.');
        } elseif ($dob !== '' && !is_valid_date($dob)) {
            set_flash('danger', 'Please enter a valid date of birth.');
        } else {
            $newAvatar = $user['avatar'];
            if (!empty($_FILES['avatar']['name'])) {
                $up = handle_secure_upload($_FILES['avatar'], 'avatars', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 3);
                if (!$up['ok']) {
                    set_flash('danger', 'Avatar upload error: ' . $up['error']);
                    redirect('student/profile.php');
                }
                if ($user['avatar']) {
                    delete_uploaded_file('avatars/' . $user['avatar']);
                }
                $newAvatar = $up['filename'];
            }

            $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, avatar = ? WHERE id = ?')
                ->execute([$fullName, $phone ?: null, $newAvatar, $user['id']]);

            $genderVal = in_array($gender, ['male', 'female', 'other', 'prefer_not_to_say'], true) ? $gender : null;
            $pdo->prepare(
                'INSERT INTO student_profiles (user_id, dob, gender, city, state, college, education_level, skills, bio, address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE dob=VALUES(dob), gender=VALUES(gender), city=VALUES(city), state=VALUES(state), college=VALUES(college), education_level=VALUES(education_level), skills=VALUES(skills), bio=VALUES(bio), address=VALUES(address)'
            )->execute([$user['id'], $dob ?: null, $genderVal, $city ?: null, $state ?: null, $college ?: null, $edu ?: null, $skills ?: null, $bio ?: null, $address ?: null]);

            if (!empty($_FILES['resume']['name'])) {
                $rup = handle_secure_upload($_FILES['resume'], 'resumes', ['pdf', 'doc', 'docx'], ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], 5);
                if ($rup['ok']) {
                    $oldRes = $pdo->prepare('SELECT resume_path FROM student_profiles WHERE user_id = ?');
                    $oldRes->execute([$user['id']]);
                    delete_uploaded_file($oldRes->fetchColumn() ?: null);
                    $pdo->prepare('UPDATE student_profiles SET resume_path = ?, resume_original_name = ? WHERE user_id = ?')
                        ->execute([$rup['relative_path'], $rup['original_name'], $user['id']]);
                } else {
                    set_flash('warning', 'Profile saved, but resume failed: ' . $rup['error']);
                    redirect('student/profile.php');
                }
            }

            log_activity('student_profile_updated', 'user', (int)$user['id'], 'Student updated profile information.');
            set_flash('success', 'Profile updated successfully.');
            redirect('student/profile.php');
        }
    } elseif ($action === 'password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $newP = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $hStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $hStmt->execute([$user['id']]);
        if (!password_verify($curr, (string)$hStmt->fetchColumn())) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (!is_strong_password($newP)) {
            set_flash('danger', 'New password must be at least 8 characters with letters and numbers.');
        } elseif ($newP !== $conf) {
            set_flash('danger', 'New passwords do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newP, PASSWORD_DEFAULT), $user['id']]);
            log_activity('password_changed', 'user', (int)$user['id'], 'Student changed account password.');
            set_flash('success', 'Password changed successfully.');
            redirect('student/profile.php');
        }
    }
}

$user = current_user(true);
$spStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ?');
$spStmt->execute([$user['id']]);
$sp = $spStmt->fetch() ?: [];

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="th-panel">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0">Personal &amp; Academic Information</h6>
        <?php if (!empty($sp['student_code'])): ?>
          <span class="badge bg-primary-subtle text-primary"><?= e($sp['student_code']) ?></span>
        <?php endif; ?>
      </div>
      <div class="th-panel-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="profile">
          <div class="d-flex flex-wrap align-items-center gap-3 mb-4 p-3 bg-light rounded-3 border">
            <img src="<?= e(avatar_url($user['avatar'])) ?>" id="stuAvatarPreview" alt="Avatar" width="72" height="72" class="rounded-circle object-fit-cover border">
            <div class="flex-grow-1">
              <label class="form-label small fw-semibold mb-1">Update Profile Avatar <span class="text-muted">(JPG, PNG, WebP · max 3 MB)</span></label>
              <input type="file" name="avatar" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-avatar-preview="#stuAvatarPreview">
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Full Name *</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email Address (read-only)</label>
              <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Date of Birth</label>
              <input type="date" name="dob" class="form-control" value="<?= e($sp['dob'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Gender</label>
              <select name="gender" class="form-select">
                <option value="">Select</option>
                <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other', 'prefer_not_to_say' => 'Prefer not to say'] as $gv => $gl): ?>
                  <option value="<?= e($gv) ?>"<?= ($sp['gender'] ?? '') === $gv ? ' selected' : '' ?>><?= e($gl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">City</label>
              <input type="text" name="city" class="form-control" value="<?= e($sp['city'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">State</label>
              <input type="text" name="state" class="form-control" value="<?= e($sp['state'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">College / Institution</label>
              <input type="text" name="college" class="form-control" value="<?= e($sp['college'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Education Level</label>
              <input type="text" name="education_level" class="form-control" value="<?= e($sp['education_level'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Skills</label>
              <input type="text" name="skills" class="form-control" value="<?= e($sp['skills'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Address</label>
              <input type="text" name="address" class="form-control" value="<?= e($sp['address'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Short Bio</label>
              <textarea name="bio" class="form-control" rows="3"><?= e($sp['bio'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Default Resume (PDF/DOC/DOCX, max 5 MB)</label>
              <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
              <?php if (!empty($sp['resume_path'])): ?>
                <div class="small mt-1">Current: <a href="<?= e(url('download.php?type=student_resume&id=' . (int)$user['id'])) ?>"><i class="bi bi-download me-1"></i><?= e($sp['resume_original_name'] ?: 'Download Resume') ?></a></div>
              <?php endif; ?>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary px-4">Save Profile Changes</button>
            </div>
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
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">New Password</label>
            <input type="password" name="new_password" class="form-control" required minlength="8">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="8">
          </div>
          <button type="submit" class="btn btn-outline-primary w-100">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
