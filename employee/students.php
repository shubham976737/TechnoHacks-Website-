<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_students');
$portalType = 'employee';
$pageTitle = 'Students Directory';
$pdo = db();

// Manual enroll student into accessible course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_course') {
    require_csrf();
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    $batchId = (int)($_POST['batch_id'] ?? 0);
    if (!can_manage_course($user, $courseId)) {
        set_flash('danger', 'You are not authorized to enroll students into that course.');
    } elseif ($studentId > 0 && $courseId > 0) {
        $pdo->prepare(
            "INSERT INTO enrollments (student_id, course_id, batch_id, status) VALUES (?, ?, ?, 'active')
             ON DUPLICATE KEY UPDATE batch_id = COALESCE(VALUES(batch_id), batch_id), status = 'active'"
        )->execute([$studentId, $courseId, $batchId > 0 ? $batchId : null]);
        create_notification($studentId, 'Course Enrolled', 'You have been enrolled in a course by TechnoHacks staff.', 'success', url('student/courses.php'));
        log_activity('student_enrolled_manual', 'enrollment', $studentId, "Assigned to course #{$courseId}");
        set_flash('success', 'Student assigned to course.');
        redirect('employee/students.php');
    }
}

$search = clean_str($_GET['q'] ?? '', 120);
$where = ["u.user_type = 'student'"];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR sp.student_code LIKE ? OR sp.city LIKE ?)';
    $l = '%' . $search . '%';
    array_push($params, $l, $l, $l, $l);
}
$whereSql = implode(' AND ', $where);
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE {$whereSql}");
$cStmt->execute($params);
$pg = paginate((int)$cStmt->fetchColumn(), 15);

$stmt = $pdo->prepare(
    "SELECT u.id, u.full_name, u.email, u.phone, u.avatar, u.is_active, u.created_at,
            sp.student_code, sp.city, sp.state, sp.education_level, sp.college, sp.resume_path,
            (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = u.id) AS enroll_count
     FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id
     WHERE {$whereSql}
     ORDER BY u.created_at DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query("SELECT id, title FROM courses WHERE id IN ({$in}) ORDER BY title")->fetchAll();
$batches = $pdo->query("SELECT id, course_id, batch_name FROM course_batches WHERE course_id IN ({$in}) ORDER BY start_date")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Students (<?= $pg['total'] ?>)</h6>
    <form method="get" class="d-flex gap-2">
      <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Search name, email, ID...">
      <button class="btn btn-sm btn-primary">Search</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Student ID</th><th>Location &amp; Edu</th><th>Courses</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No students found.</td></tr>
        <?php else: foreach ($students as $s): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(avatar_url($s['avatar'])) ?>" width="34" height="34" class="rounded-circle object-fit-cover">
                <div><div class="fw-semibold small"><?= e($s['full_name']) ?></div><div class="text-muted" style="font-size:0.75rem;"><?= e($s['email']) ?></div></div>
              </div>
            </td>
            <td class="small fw-semibold"><?= e($s['student_code'] ?: '—') ?></td>
            <td class="small"><?= e(trim(($s['city'] ?? '') . ', ' . ($s['state'] ?? ''), ', ')) ?: '—' ?><div class="text-muted" style="font-size:0.74rem;"><?= e($s['education_level'] ?: '') ?></div></td>
            <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= (int)$s['enroll_count'] ?></span></td>
            <td><?= $s['is_active'] ? status_badge('active') : status_badge('suspended') ?></td>
            <td>
              <div class="d-flex gap-1">
                <?php if ($s['resume_path']): ?>
                  <a href="<?= e(url('download.php?type=student_resume&id=' . (int)$s['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0" title="Resume"><i class="bi bi-file-earmark-person"></i></a>
                <?php endif; ?>
                <?php if (!empty($courses)): ?>
                  <button type="button" class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#assignModal<?= (int)$s['id'] ?>">Assign</button>
                  <div class="modal fade" id="assignModal<?= (int)$s['id'] ?>" tabindex="-1">
                    <div class="modal-dialog"><form method="post" class="modal-content">
                      <?= csrf_field() ?><input type="hidden" name="action" value="assign_course"><input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
                      <div class="modal-header"><h6 class="modal-title fw-bold">Assign Course to <?= e($s['full_name']) ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                      <div class="modal-body">
                        <div class="mb-3"><label class="form-label small fw-semibold">Course</label><select name="course_id" class="form-select" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
                        <div class="mb-2"><label class="form-label small fw-semibold">Batch (optional)</label><select name="batch_id" class="form-select"><option value="">No specific batch</option><?php foreach ($batches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['batch_name']) ?></option><?php endforeach; ?></select></div>
                      </div>
                      <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-sm btn-primary">Assign Student</button></div>
                    </form></div>
                  </div>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3 border-top"><?= render_pagination($pg) ?></div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
