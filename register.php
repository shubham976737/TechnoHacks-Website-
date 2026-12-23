<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Student Registration';

if (is_logged_in()) {
    redirect(dashboard_url_for_user());
}

$preselectedCourse = ctype_digit((string)($_GET['course'] ?? '')) ? (int)$_GET['course'] : 0;
$errors = [];
$old = [
    'full_name' => '', 'email' => '', 'phone' => '', 'dob' => '', 'gender' => '',
    'city' => '', 'state' => '', 'college' => '', 'education_level' => '', 'skills' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach (array_keys($old) as $k) {
        $old[$k] = clean_str($_POST[$k] ?? '', 300);
    }
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2) $errors[] = 'Full name is required.';
    if (!is_valid_email($old['email'])) $errors[] = 'Please enter a valid email address.';
    if (!is_valid_phone($old['phone'])) $errors[] = 'Please enter a valid phone number.';
    if (!is_strong_password($password)) $errors[] = 'Password must be at least 8 characters and include both letters and numbers.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
    if ($old['city'] === '') $errors[] = 'City is required.';
    if ($old['state'] === '') $errors[] = 'State is required.';
    if ($old['education_level'] === '') $errors[] = 'Education level is required.';
    if ($old['dob'] !== '' && !is_valid_date($old['dob'])) $errors[] = 'Date of birth must be a valid date.';

    $pdo = db();
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([strtolower($old['email'])]);
        if ($chk->fetchColumn()) {
            $errors[] = 'An account with this email address already exists.';
        }
    }

    $avatarFilename = null;
    if (empty($errors) && !empty($_FILES['avatar']['name'])) {
        $up = handle_secure_upload(
            $_FILES['avatar'],
            'avatars',
            ['jpg', 'jpeg', 'png', 'webp'],
            ['image/jpeg', 'image/png', 'image/webp'],
            3
        );
        if (!$up['ok']) {
            $errors[] = 'Avatar error: ' . $up['error'];
        } else {
            $avatarFilename = $up['filename'];
        }
    }

    if (empty($errors)) {
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = 'student' LIMIT 1");
        $roleStmt->execute();
        $studentRoleId = (int)$roleStmt->fetchColumn();

        $genderVal = in_array($old['gender'], ['male', 'female', 'other', 'prefer_not_to_say'], true) ? $old['gender'] : null;

        try {
            $pdo->beginTransaction();
            $uStmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, phone, password_hash, user_type, avatar, is_active)
                 VALUES (?, ?, ?, ?, 'student', ?, 1)"
            );
            $uStmt->execute([
                $old['full_name'],
                strtolower($old['email']),
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT),
                $avatarFilename,
            ]);
            $userId = (int)$pdo->lastInsertId();

            // Always assign 'student' role server-side (never allow privilege selection)
            if ($studentRoleId > 0) {
                $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $studentRoleId]);
            }

            $studentCode = 'TH-STU-' . date('Y') . '-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
            $spStmt = $pdo->prepare(
                'INSERT INTO student_profiles (user_id, student_code, dob, gender, city, state, college, education_level, skills)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $spStmt->execute([
                $userId,
                $studentCode,
                $old['dob'] !== '' ? $old['dob'] : null,
                $genderVal,
                $old['city'],
                $old['state'],
                $old['college'] ?: null,
                $old['education_level'],
                $old['skills'] ?: null,
            ]);

            // Create email verification token if configured
            $tokenMsg = '';
            if (get_setting('email_verification_required', '0') === '1') {
                $rawToken = bin2hex(random_bytes(32));
                $pdo->prepare(
                    'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
                )->execute([$userId, hash('sha256', $rawToken)]);
                $verifyUrl = rtrim(get_setting('company_website', 'http://localhost/technohacks/'), '/') . '/verify-email.php?token=' . $rawToken;
                $mail = send_platform_email($old['email'], 'Verify Your TechnoHacks Account', "<p>Hello " . e($old['full_name']) . ",</p><p>Click to verify your email: <a href='" . e($verifyUrl) . "'>" . e($verifyUrl) . "</a></p>");
                $tokenMsg = $mail['sent'] ? ' A verification link has been sent to your email.' : ' Note: Email verification mail could not be sent (SMTP not configured).';
            }

            $pdo->commit();

            create_notification($userId, 'Welcome to TechnoHacks!', 'Your student account (' . $studentCode . ') is active. Explore courses and internships to get started.', 'success', url('student/courses.php'));
            notify_permission_holders('manage_students', 'New Student Registered', "{$old['full_name']} ({$studentCode}) created a student account.", 'info', url('employee/students.php'));
            log_activity('student_registered', 'user', $userId, "Student {$studentCode} registered.", null, $userId);

            // Auto login new student
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_type'] = 'student';
            $_SESSION['last_activity'] = time();

            set_flash('success', 'Account created successfully! Your Student ID is ' . $studentCode . '.' . $tokenMsg);
            if ($preselectedCourse > 0) {
                redirect('student/courses.php?register=' . $preselectedCourse);
            }
            redirect('student/dashboard.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($avatarFilename) {
                delete_uploaded_file('avatars/' . $avatarFilename);
            }
            error_log('Student registration failed: ' . $e->getMessage());
            $errors[] = 'Could not complete registration. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-auth-wrapper py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="th-auth-card p-4 p-md-5">
          <div class="text-center mb-4">
            <h2 class="fw-bold mb-1">Student Registration</h2>
            <p class="small text-secondary mb-0">Create your TechnoHacks account to register for courses, apply for internships, and access the LMS.</p>
          </div>
          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 small">
              <ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>
          <form method="post" enctype="multipart/form-data" data-check-password="1">
            <?= csrf_field() ?>
            <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3 border">
              <img src="<?= e(url('assets/images/default-avatar.svg')) ?>" id="regAvatarPreview" alt="Preview" width="68" height="68" class="th-avatar">
              <div>
                <label class="form-label small fw-semibold mb-1">Profile Avatar <span class="text-muted">(optional — JPG/PNG/WebP, max 3 MB)</span></label>
                <input type="file" name="avatar" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-avatar-preview="#regAvatarPreview">
              </div>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-semibold">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= e($old['dob']) ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                  <option value="">Select</option>
                  <option value="male"<?= $old['gender'] === 'male' ? ' selected' : '' ?>>Male</option>
                  <option value="female"<?= $old['gender'] === 'female' ? ' selected' : '' ?>>Female</option>
                  <option value="other"<?= $old['gender'] === 'other' ? ' selected' : '' ?>>Other</option>
                  <option value="prefer_not_to_say"<?= $old['gender'] === 'prefer_not_to_say' ? ' selected' : '' ?>>Prefer not to say</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="8" placeholder="Min 8 chars with letters & numbers">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                <input type="text" name="city" class="form-control" value="<?= e($old['city']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">State <span class="text-danger">*</span></label>
                <input type="text" name="state" class="form-control" value="<?= e($old['state']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">College / Institution</label>
                <input type="text" name="college" class="form-control" value="<?= e($old['college']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Education Level <span class="text-danger">*</span></label>
                <select name="education_level" class="form-select" required>
                  <option value="">Select education level...</option>
                  <?php foreach (['High School / 12th', 'Diploma', 'Undergraduate (B.E./B.Tech/BCA/B.Sc)', 'Postgraduate (M.E./M.Tech/MCA/M.Sc)', 'Graduate / Working Professional', 'Other'] as $edu): ?>
                    <option value="<?= e($edu) ?>"<?= $old['education_level'] === $edu ? ' selected' : '' ?>><?= e($edu) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Skills <span class="text-muted">(optional, comma separated)</span></label>
                <input type="text" name="skills" class="form-control" value="<?= e($old['skills']) ?>" placeholder="e.g. HTML, CSS, PHP, Python, SQL">
              </div>
              <div class="col-12 pt-2">
                <button type="submit" class="btn btn-th-primary w-100 py-2">
                  <i class="bi bi-person-plus me-2"></i>Create Student Account
                </button>
              </div>
            </div>
          </form>
          <div class="text-center small text-secondary mt-4">
            Already registered? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Sign in here</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
