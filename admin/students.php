<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Manage Students';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $sid = (int)($_POST['student_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    if ($act === 'toggle_active' && $sid > 0) {
        $newState = (int)($_POST['is_active'] ?? 0);
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ? AND user_type = 'student'")->execute([$newState, $sid]);
        log_activity('student_status_changed', 'user', $sid, "Set is_active={$newState}");
        set_flash('success', $newState ? 'Student activated.' : 'Student deactivated.');
    } elseif ($act === 'update' && $sid > 0) {
        $name = clean_str($_POST['full_name'] ?? '', 150);
        $phone = clean_str($_POST['phone'] ?? '', 30);
        $city = clean_str($_POST['city'] ?? '', 100);
        $college = clean_str($_POST['college'] ?? '', 200);
        $edu = clean_str($_POST['education_level'] ?? '', 100);
        $pdo->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ? AND user_type = 'student'")->execute([$name, $phone ?: null, $sid]);
        $pdo->prepare("UPDATE student_profiles SET city = ?, college = ?, education_level = ? WHERE user_id = ?")->execute([$city ?: null, $college ?: null, $edu ?: null, $sid]);
        set_flash('success', 'Student record updated.');
    }
    redirect('admin/students.php');
}

$search = clean_str($_GET['q'] ?? '', 120);
$where = "u.user_type = 'student'";
$params = [];
if ($search !== '') {
    $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR sp.student_code LIKE ?)';
    $l = '%' . $search . '%';
    array_push($params, $l, $l, $l);
}
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id WHERE {$where}");
$cStmt->execute($params);
$pg = paginate((int)$cStmt->fetchColumn(), 15);

$stmt = $pdo->prepare(
    "SELECT u.*, sp.student_code, sp.city, sp.state, sp.college, sp.education_level,
        (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = u.id) AS enroll_count,
        (SELECT COUNT(*) FROM certificates c WHERE c.student_id = u.id AND c.status = 'issued') AS cert_count
     FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id
     WHERE {$where}
     ORDER BY u.created_at DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">All Students (<?= $pg['total'] ?>)</h6>
    <form method="get" class="d-flex gap-2">
      <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Search students...">
      <button class="btn btn-sm btn-primary">Search</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>ID</th><th>Education / City</th><th>Enrollments</th><th>Certs</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($students)): ?><tr><td colspan="7" class="text-center text-muted py-4">No students registered yet.</td></tr>
        <?php else: foreach ($students as $s): ?>
          <tr>
            <td><div class="d-flex align-items-center gap-2"><img src="<?= e(avatar_url($s['avatar'])) ?>" width="34" height="34" class="rounded-circle object-fit-cover"><div><div class="fw-semibold small"><?= e($s['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($s['email']) ?></div></div></div></td>
            <td class="small fw-semibold"><?= e($s['student_code'] ?: '—') ?></td>
            <td class="small"><?= e($s['education_level'] ?: '—') ?><div class="text-muted" style="font-size:0.74rem;"><?= e($s['city'] ?: '') ?></div></td>
            <td class="small"><?= (int)$s['enroll_count'] ?></td>
            <td class="small"><?= (int)$s['cert_count'] ?></td>
            <td><?= $s['is_active'] ? status_badge('active') : status_badge('suspended') ?></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#es<?= (int)$s['id'] ?>">Edit</button>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_active"><input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="is_active" value="<?= $s['is_active'] ? 0 : 1 ?>"><button class="btn btn-sm py-0 <?= $s['is_active'] ? 'btn-outline-danger' : 'btn-success' ?>"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
              </div>
              <div class="modal fade" id="es<?= (int)$s['id'] ?>" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
                <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
                <div class="modal-header"><h6 class="modal-title fw-bold">Edit Student</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body d-grid gap-2">
                  <div><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" class="form-control form-control-sm" value="<?= e($s['full_name']) ?>" required></div>
                  <div><label class="form-label small fw-semibold">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="<?= e($s['phone']) ?>"></div>
                  <div><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control form-control-sm" value="<?= e($s['city']) ?>"></div>
                  <div><label class="form-label small fw-semibold">College</label><input type="text" name="college" class="form-control form-control-sm" value="<?= e($s['college']) ?>"></div>
                  <div><label class="form-label small fw-semibold">Education Level</label><input type="text" name="education_level" class="form-control form-control-sm" value="<?= e($s['education_level']) ?>"></div>
                </div>
                <div class="modal-footer"><button class="btn btn-sm btn-primary">Save Changes</button></div>
              </form></div></div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3 border-top"><?= render_pagination($pg) ?></div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
