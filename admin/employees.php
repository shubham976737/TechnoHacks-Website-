<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Employee Management';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'create') {
        $name = clean_str($_POST['full_name'] ?? '', 150);
        $email = strtolower(clean_str($_POST['email'] ?? '', 190));
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $pass = (string)($_POST['password'] ?? '');
        $desig = clean_str($_POST['designation'] ?? '', 120);
        $dept = clean_str($_POST['department'] ?? '', 120);
        $roleIds = array_map('intval', $_POST['role_ids'] ?? []);
        $showTeam = isset($_POST['show_on_team']) ? 1 : 0;

        if ($name === '' || !is_valid_email($email) || !is_strong_password($pass)) {
            set_flash('danger', 'Enter valid name, email, and strong password (8+ chars, letters & numbers).');
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $chk->execute([$email]);
            if ($chk->fetchColumn()) {
                set_flash('danger', 'Email already exists.');
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, user_type, is_active, email_verified_at) VALUES (?, ?, ?, ?, 'employee', 1, NOW())")
                    ->execute([$name, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
                $eid = (int)$pdo->lastInsertId();
                $code = 'TH-EMP-' . str_pad((string)$eid, 4, '0', STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO employee_profiles (user_id, employee_code, designation, department, joining_date, show_on_team, employment_status) VALUES (?, ?, ?, ?, CURDATE(), ?, 'active')")
                    ->execute([$eid, $code, $desig ?: 'Employee', $dept ?: 'Operations', $showTeam]);
                $ur = $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)');
                foreach ($roleIds as $rid) {
                    if ($rid > 0) $ur->execute([$eid, $rid]);
                }
                $pdo->commit();
                log_activity('employee_created', 'user', $eid, "Created employee {$name} ({$code})");
                set_flash('success', "Employee {$name} created successfully ({$code}).");
            }
        }
        redirect('admin/employees.php');
    } elseif ($act === 'update_roles') {
        $eid = (int)($_POST['employee_id'] ?? 0);
        $roleIds = array_map('intval', $_POST['role_ids'] ?? []);
        $courseIds = array_map('intval', $_POST['course_ids'] ?? []);
        $showTeam = isset($_POST['show_on_team']) ? 1 : 0;
        $desig = clean_str($_POST['designation'] ?? '', 120);
        $dept = clean_str($_POST['department'] ?? '', 120);

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$eid]);
        $ur = $pdo->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)');
        foreach ($roleIds as $rid) if ($rid > 0) $ur->execute([$eid, $rid]);

        $pdo->prepare('DELETE FROM course_employee_assignments WHERE employee_id = ?')->execute([$eid]);
        $ca = $pdo->prepare("INSERT IGNORE INTO course_employee_assignments (course_id, employee_id, assignment_role, assigned_by) VALUES (?, ?, 'instructor', ?)");
        foreach ($courseIds as $cid) if ($cid > 0) $ca->execute([$cid, $eid, $user['id']]);

        $pdo->prepare('UPDATE employee_profiles SET designation=?, department=?, show_on_team=? WHERE user_id=?')->execute([$desig ?: 'Employee', $dept ?: 'Operations', $showTeam, $eid]);
        $pdo->commit();
        log_activity('employee_updated', 'user', $eid, 'Updated employee roles and course assignments.');
        set_flash('success', 'Employee roles & course assignments updated.');
        redirect('admin/employees.php');
    } elseif ($act === 'toggle_active') {
        $eid = (int)($_POST['employee_id'] ?? 0);
        if ($eid !== (int)$user['id']) {
            $newState = (int)($_POST['is_active'] ?? 0);
            $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $eid]);
            log_activity('employee_status_changed', 'user', $eid, "Set is_active={$newState}");
            set_flash('success', 'Employee status updated.');
        }
        redirect('admin/employees.php');
    } elseif ($act === 'reset_password') {
        $eid = (int)($_POST['employee_id'] ?? 0);
        $newP = (string)($_POST['new_password'] ?? '');
        if (!is_strong_password($newP)) {
            set_flash('danger', 'Password must be 8+ chars with letters and numbers.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?')->execute([password_hash($newP, PASSWORD_DEFAULT), $eid]);
            log_activity('employee_password_reset', 'user', $eid, 'Password reset by admin.');
            set_flash('success', 'Employee password reset securely.');
        }
        redirect('admin/employees.php');
    }
}

$employees = $pdo->query(
    "SELECT u.*, ep.employee_code, ep.designation, ep.department, ep.show_on_team, ep.employment_status
     FROM users u LEFT JOIN employee_profiles ep ON ep.user_id = u.id
     WHERE u.user_type IN ('employee','admin')
     ORDER BY u.created_at DESC"
)->fetchAll();

$roles = $pdo->query("SELECT id, name, slug FROM roles WHERE slug != 'student' ORDER BY id")->fetchAll();
$courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

$empRolesMap = [];
foreach ($pdo->query('SELECT user_id, role_id FROM user_roles')->fetchAll() as $r) {
    $empRolesMap[$r['user_id']][] = (int)$r['role_id'];
}
$empCoursesMap = [];
foreach ($pdo->query('SELECT employee_id, course_id FROM course_employee_assignments')->fetchAll() as $r) {
    $empCoursesMap[$r['employee_id']][] = (int)$r['course_id'];
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-person-plus text-primary me-2"></i>Create Employee Account</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="col-md-4"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Temporary Password *</label><input type="password" name="password" class="form-control form-control-sm" required minlength="8" placeholder="Min 8 chars, letters & numbers"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Designation</label><input type="text" name="designation" class="form-control form-control-sm" placeholder="e.g. Course Instructor"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Department</label><input type="text" name="department" class="form-control form-control-sm" placeholder="e.g. Engineering"></div>
      <div class="col-md-3 d-flex align-items-end"><div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="show_on_team" id="showTeam"><label class="form-check-label small" for="showTeam">Show on About Us Team</label></div></div>
      <div class="col-12">
        <label class="form-label small fw-semibold d-block">Assign Roles</label>
        <div class="d-flex flex-wrap gap-3">
          <?php foreach ($roles as $r): if ($r['slug'] === 'super_admin' && !has_role('super_admin', $user)) continue; ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="role_ids[]" value="<?= (int)$r['id'] ?>" id="nr<?= (int)$r['id'] ?>"<?= $r['slug'] === 'employee' ? ' checked' : '' ?>><label class="form-check-label small" for="nr<?= (int)$r['id'] ?>"><?= e($r['name']) ?></label></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-12"><button class="btn btn-sm btn-primary px-4">Create Employee</button></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Employees &amp; Staff (<?= count($employees) ?>)</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Employee</th><th>Code</th><th>Designation / Dept</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($employees as $em): ?>
          <tr>
            <td><div class="d-flex align-items-center gap-2"><img src="<?= e(avatar_url($em['avatar'])) ?>" width="34" height="34" class="rounded-circle object-fit-cover"><div><div class="fw-semibold small"><?= e($em['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($em['email']) ?></div></div></div></td>
            <td class="small fw-semibold"><?= e($em['employee_code'] ?: '—') ?></td>
            <td class="small"><?= e($em['designation'] ?: '—') ?><div class="text-muted"><?= e($em['department'] ?: '') ?></div></td>
            <td><?= $em['is_active'] ? status_badge('active') : status_badge('suspended') ?></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#em<?= (int)$em['id'] ?>">Roles &amp; Courses</button>
                <button class="btn btn-sm btn-outline-secondary py-0" data-bs-toggle="modal" data-bs-target="#pw<?= (int)$em['id'] ?>">Pwd</button>
                <?php if ((int)$em['id'] !== (int)$user['id']): ?>
                  <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="employee_id" value="<?= (int)$em['id'] ?>"><input type="hidden" name="is_active" value="<?= $em['is_active'] ? 0 : 1 ?>"><button class="btn btn-sm py-0 <?= $em['is_active'] ? 'btn-outline-danger' : 'btn-success' ?>"><?= $em['is_active'] ? 'Off' : 'On' ?></button></form>
                <?php endif; ?>
              </div>

              <!-- Roles & Courses Modal -->
              <div class="modal fade" id="em<?= (int)$em['id'] ?>" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content">
                <?= csrf_field() ?><input type="hidden" name="action" value="update_roles"><input type="hidden" name="employee_id" value="<?= (int)$em['id'] ?>">
                <div class="modal-header"><h6 class="modal-title fw-bold">Configure <?= e($em['full_name']) ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                  <div class="row g-2 mb-3">
                    <div class="col-md-5"><label class="form-label small fw-semibold">Designation</label><input type="text" name="designation" class="form-control form-control-sm" value="<?= e($em['designation']) ?>"></div>
                    <div class="col-md-5"><label class="form-label small fw-semibold">Department</label><input type="text" name="department" class="form-control form-control-sm" value="<?= e($em['department']) ?>"></div>
                    <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input type="checkbox" class="form-check-input" name="show_on_team" id="st<?= (int)$em['id'] ?>"<?= $em['show_on_team'] ? ' checked' : '' ?>><label class="form-check-label small" for="st<?= (int)$em['id'] ?>">Team</label></div></div>
                  </div>
                  <div class="mb-3"><label class="form-label small fw-semibold d-block">Assigned Roles</label><div class="d-flex flex-wrap gap-3">
                    <?php foreach ($roles as $r): ?>
                      <div class="form-check"><input class="form-check-input" type="checkbox" name="role_ids[]" value="<?= (int)$r['id'] ?>" id="er<?= (int)$em['id'] ?>_<?= (int)$r['id'] ?>"<?= in_array((int)$r['id'], $empRolesMap[$em['id']] ?? [], true) ? ' checked' : '' ?>><label class="form-check-label small" for="er<?= (int)$em['id'] ?>_<?= (int)$r['id'] ?>"><?= e($r['name']) ?></label></div>
                    <?php endforeach; ?>
                  </div></div>
                  <div><label class="form-label small fw-semibold d-block">Assigned Courses (for Teaching/LMS Scope)</label><div class="row g-1">
                    <?php foreach ($courses as $c): ?>
                      <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="course_ids[]" value="<?= (int)$c['id'] ?>" id="ec<?= (int)$em['id'] ?>_<?= (int)$c['id'] ?>"<?= in_array((int)$c['id'], $empCoursesMap[$em['id']] ?? [], true) ? ' checked' : '' ?>><label class="form-check-label small" for="ec<?= (int)$em['id'] ?>_<?= (int)$c['id'] ?>"><?= e($c['title']) ?></label></div></div>
                    <?php endforeach; ?>
                  </div></div>
                </div>
                <div class="modal-footer"><button class="btn btn-sm btn-primary">Save Assignments</button></div>
              </form></div></div>

              <!-- Reset Password Modal -->
              <div class="modal fade" id="pw<?= (int)$em['id'] ?>" tabindex="-1"><div class="modal-dialog modal-sm"><form method="post" class="modal-content">
                <?= csrf_field() ?><input type="hidden" name="action" value="reset_password"><input type="hidden" name="employee_id" value="<?= (int)$em['id'] ?>">
                <div class="modal-header"><h6 class="modal-title fw-bold">Reset Password</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><input type="password" name="new_password" class="form-control form-control-sm" placeholder="New strong password" required minlength="8"></div>
                <div class="modal-footer"><button class="btn btn-sm btn-warning">Reset</button></div>
              </form></div></div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
