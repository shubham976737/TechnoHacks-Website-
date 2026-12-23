<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Course Batches';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    require_csrf();
    $cid = (int)($_POST['course_id'] ?? 0);
    $name = clean_str($_POST['batch_name'] ?? '', 120);
    $code = strtoupper(clean_str($_POST['batch_code'] ?? '', 40)) ?: 'TH-B-' . rand(1000, 9999);
    $inst = (int)($_POST['instructor_id'] ?? 0) ?: null;
    $start = clean_str($_POST['start_date'] ?? '', 20) ?: null;
    $end = clean_str($_POST['end_date'] ?? '', 20) ?: null;
    $sched = clean_str($_POST['schedule_info'] ?? '', 200);
    $cap = max(1, (int)($_POST['capacity'] ?? 40));
    $status = validate_enum($_POST['status'] ?? 'upcoming', ['upcoming', 'active', 'completed', 'cancelled'], 'upcoming');

    if ($cid > 0 && $name !== '') {
        $pdo->prepare('INSERT INTO course_batches (course_id, batch_name, batch_code, instructor_id, start_date, end_date, schedule_info, capacity, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$cid, $name, $code, $inst, $start, $end, $sched ?: null, $cap, $status]);
        if ($inst) {
            $pdo->prepare("INSERT IGNORE INTO course_employee_assignments (course_id, batch_id, employee_id, assignment_role, assigned_by) VALUES (?, ?, ?, 'instructor', ?)")
                ->execute([$cid, (int)$pdo->lastInsertId(), $inst, $user['id']]);
        }
        set_flash('success', 'Batch created.');
    }
    redirect('admin/batches.php');
}

$courses = $pdo->query('SELECT id, title FROM courses ORDER BY title')->fetchAll();
$staff = $pdo->query("SELECT id, full_name FROM users WHERE user_type IN ('employee','admin') AND is_active = 1 ORDER BY full_name")->fetchAll();
$batches = $pdo->query("SELECT cb.*, c.title AS course_title, u.full_name AS instructor_name FROM course_batches cb JOIN courses c ON c.id=cb.course_id LEFT JOIN users u ON u.id=cb.instructor_id ORDER BY cb.start_date DESC")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Create Course Batch</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="col-md-3"><label class="form-label small fw-semibold">Course *</label><select name="course_id" class="form-select form-select-sm" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Batch Name *</label><input type="text" name="batch_name" class="form-control form-control-sm" required></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Batch Code</label><input type="text" name="batch_code" class="form-control form-control-sm" placeholder="TH-B-2027-B"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Instructor</label><select name="instructor_id" class="form-select form-select-sm"><option value="">TBD</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="upcoming">Upcoming</option><option value="active">Active</option><option value="completed">Completed</option></select></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Start Date</label><input type="date" name="start_date" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">End Date</label><input type="date" name="end_date" class="form-control form-control-sm"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Schedule</label><input type="text" name="schedule_info" class="form-control form-control-sm" placeholder="Mon-Fri, 10 AM"></div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Create Batch</button></div>
    </form>
  </div>
</div>
<div class="th-panel">
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Batch</th><th>Course</th><th>Instructor</th><th>Dates</th><th>Schedule</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($batches as $b): ?>
          <tr>
            <td class="fw-semibold small"><?= e($b['batch_name']) ?><div class="text-muted"><?= e($b['batch_code']) ?></div></td>
            <td class="small"><?= e($b['course_title']) ?></td>
            <td class="small"><?= e($b['instructor_name'] ?: 'TBD') ?></td>
            <td class="small"><?= e(format_date($b['start_date'])) ?> - <?= e(format_date($b['end_date'])) ?></td>
            <td class="small"><?= e($b['schedule_info'] ?: '—') ?></td>
            <td><?= status_badge($b['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
