<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_attendance');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Attendance Management';
$pdo = db();

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query("SELECT id, title FROM courses WHERE id IN ({$in}) ORDER BY title")->fetchAll();

$selCourse = (int)($_GET['course_id'] ?? $_POST['course_id'] ?? ($courses[0]['id'] ?? 0));
$selBatch = (int)($_GET['batch_id'] ?? $_POST['batch_id'] ?? 0);
$selDate = clean_str($_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d'), 20);
if (!is_valid_date($selDate)) {
    $selDate = date('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_attendance') {
    require_csrf();
    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    $reason = clean_str($_POST['audit_reason'] ?? 'Authorized update', 255);

    if (!can_manage_course($user, $selCourse)) {
        set_flash('danger', 'Unauthorized course.');
    } elseif (is_array($statuses) && !empty($statuses)) {
        $pdo->beginTransaction();
        $saved = 0;
        $check = $pdo->prepare('SELECT id, status FROM attendance WHERE student_id = ? AND course_id = ? AND attendance_date = ? LIMIT 1');
        $ins = $pdo->prepare('INSERT INTO attendance (course_id, batch_id, student_id, attendance_date, status, remarks, marked_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $upd = $pdo->prepare('UPDATE attendance SET status = ?, remarks = ?, updated_by = ? WHERE id = ?');
        $aud = $pdo->prepare('INSERT INTO attendance_audit (attendance_id, student_id, course_id, attendance_date, old_status, new_status, reason, changed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

        foreach ($statuses as $sid => $st) {
            $studentId = (int)$sid;
            $newStatus = validate_enum((string)$st, ['present', 'absent', 'late', 'excused'], 'present');
            $rem = clean_str($remarks[$sid] ?? '', 255);
            if (!is_student_enrolled($studentId, $selCourse)) {
                continue;
            }
            $check->execute([$studentId, $selCourse, $selDate]);
            $existing = $check->fetch();
            if ($existing) {
                if ($existing['status'] !== $newStatus) {
                    $upd->execute([$newStatus, $rem ?: null, $user['id'], $existing['id']]);
                    $aud->execute([$existing['id'], $studentId, $selCourse, $selDate, $existing['status'], $newStatus, $reason, $user['id']]);
                }
            } else {
                $ins->execute([$selCourse, $selBatch > 0 ? $selBatch : null, $studentId, $selDate, $newStatus, $rem ?: null, $user['id'], $user['id']]);
            }
            calculate_student_course_metrics($studentId, $selCourse);
            $saved++;
        }
        $pdo->commit();
        log_activity('attendance_marked', 'course', $selCourse, "Marked attendance for {$saved} students on {$selDate}.");
        set_flash('success', "Attendance saved for {$saved} student(s) on " . format_date($selDate) . '.');
        redirect("employee/attendance.php?course_id={$selCourse}&batch_id={$selBatch}&date={$selDate}");
    }
}

$batches = [];
$students = [];
$existingMap = [];
if ($selCourse > 0 && can_manage_course($user, $selCourse)) {
    $bStmt = $pdo->prepare('SELECT id, batch_name FROM course_batches WHERE course_id = ? ORDER BY start_date');
    $bStmt->execute([$selCourse]);
    $batches = $bStmt->fetchAll();

    $sql = "SELECT u.id, u.full_name, u.email, sp.student_code, e.batch_id
            FROM enrollments e
            JOIN users u ON u.id = e.student_id
            LEFT JOIN student_profiles sp ON sp.user_id = u.id
            WHERE e.course_id = ? AND e.status IN ('active','completed')";
    $params = [$selCourse];
    if ($selBatch > 0) {
        $sql .= ' AND e.batch_id = ?';
        $params[] = $selBatch;
    }
    $sql .= ' ORDER BY u.full_name';
    $stStmt = $pdo->prepare($sql);
    $stStmt->execute($params);
    $students = $stStmt->fetchAll();

    $exStmt = $pdo->prepare('SELECT * FROM attendance WHERE course_id = ? AND attendance_date = ?');
    $exStmt->execute([$selCourse, $selDate]);
    foreach ($exStmt->fetchAll() as $row) {
        $existingMap[$row['student_id']] = $row;
    }
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel p-3 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label small fw-semibold">Course</label><select name="course_id" class="form-select form-select-sm" onchange="this.form.submit()"><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $selCourse === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Batch (optional)</label><select name="batch_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="0">All Batches</option><?php foreach ($batches as $b): ?><option value="<?= (int)$b['id'] ?>"<?= $selBatch === (int)$b['id'] ? ' selected' : '' ?>><?= e($b['batch_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Attendance Date</label><input type="date" name="date" class="form-control form-control-sm" value="<?= e($selDate) ?>" onchange="this.form.submit()"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Load Roster</button></div>
  </form>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Mark Attendance — <?= e(format_date($selDate)) ?> (<?= count($students) ?> students)</h6></div>
  <?php if (empty($students)): ?>
    <div class="p-5 text-center text-muted small">No enrolled students found for the selected course/batch.</div>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_attendance">
      <input type="hidden" name="course_id" value="<?= (int)$selCourse ?>">
      <input type="hidden" name="batch_id" value="<?= (int)$selBatch ?>">
      <input type="hidden" name="attendance_date" value="<?= e($selDate) ?>">
      <div class="table-responsive">
        <table class="table th-table">
          <thead><tr><th>Student</th><th>ID</th><th>Status</th><th>Remarks</th></tr></thead>
          <tbody>
            <?php foreach ($students as $st):
              $ex = $existingMap[$st['id']] ?? null;
              $cur = $ex['status'] ?? 'present';
            ?>
              <tr>
                <td><div class="fw-semibold small"><?= e($st['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($st['email']) ?></div></td>
                <td class="small"><?= e($st['student_code'] ?: '—') ?></td>
                <td>
                  <div class="btn-group btn-group-sm" role="group">
                    <?php foreach (['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'] as $sv => $clr): ?>
                      <input type="radio" class="btn-check" name="status[<?= (int)$st['id'] ?>]" id="att_<?= (int)$st['id'] ?>_<?= $sv ?>" value="<?= $sv ?>"<?= $cur === $sv ? ' checked' : '' ?>>
                      <label class="btn btn-outline-<?= $clr ?>" for="att_<?= (int)$st['id'] ?>_<?= $sv ?>"><?= ucfirst($sv) ?></label>
                    <?php endforeach; ?>
                  </div>
                  <?php if ($ex): ?><span class="ms-2 small text-muted">(saved)</span><?php endif; ?>
                </td>
                <td><input type="text" name="remarks[<?= (int)$st['id'] ?>]" class="form-control form-control-sm" value="<?= e($ex['remarks'] ?? '') ?>" placeholder="Optional note"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
        <input type="text" name="audit_reason" class="form-control form-control-sm" style="max-width:340px;" placeholder="Reason if updating existing record (audit log)">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-square me-1"></i>Save Attendance</button>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
