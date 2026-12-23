<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'My Courses & Registrations';
$pdo = db();

// Handle course registration submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register_course') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $batchId = (int)($_POST['preferred_batch_id'] ?? 0);
    $motivation = clean_str($_POST['motivation'] ?? '', 1000);

    $cStmt = $pdo->prepare("SELECT id, title FROM courses WHERE id = ? AND status = 'published' AND is_active = 1");
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();

    if (!$course) {
        set_flash('danger', 'Selected course is not open for registration.');
    } elseif (is_student_enrolled((int)$user['id'], $courseId)) {
        set_flash('warning', 'You are already enrolled in this course.');
    } else {
        // Prevent duplicate pending/approved registration
        $dup = $pdo->prepare(
            "SELECT COUNT(*) FROM course_registrations WHERE student_id = ? AND course_id = ? AND status IN ('pending','approved')"
        );
        $dup->execute([$user['id'], $courseId]);
        if ((int)$dup->fetchColumn() > 0) {
            set_flash('warning', 'You already have an active or pending registration for this course.');
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO course_registrations (student_id, course_id, preferred_batch_id, motivation, status)
                 VALUES (?, ?, ?, ?, 'pending')"
            );
            $stmt->execute([$user['id'], $courseId, $batchId > 0 ? $batchId : null, $motivation ?: null]);
            $regId = (int)$pdo->lastInsertId();
            create_notification((int)$user['id'], 'Course Registration Submitted', "Your registration for {$course['title']} is pending review.", 'info', url('student/courses.php'));
            notify_permission_holders('approve_registrations', 'New Course Registration', "{$user['full_name']} registered for {$course['title']}.", 'info', url('employee/registrations.php'));
            log_activity('course_registered', 'course_registration', $regId, "Registered for {$course['title']}");
            set_flash('success', "Registration submitted for {$course['title']}! Our team will review it shortly.");
            redirect('student/courses.php');
        }
    }
}

// Cancel pending registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_reg') {
    require_csrf();
    $regId = (int)($_POST['reg_id'] ?? 0);
    $pdo->prepare("UPDATE course_registrations SET status = 'cancelled' WHERE id = ? AND student_id = ? AND status = 'pending'")
        ->execute([$regId, $user['id']]);
    set_flash('info', 'Pending registration cancelled.');
    redirect('student/courses.php');
}

// Enrolled courses
$eStmt = $pdo->prepare(
    "SELECT e.*, c.title, c.duration, c.level, c.description, cb.batch_name, u.full_name AS instructor_name
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     LEFT JOIN course_batches cb ON cb.id = e.batch_id
     LEFT JOIN users u ON u.id = cb.instructor_id
     WHERE e.student_id = ?
     ORDER BY e.enrolled_at DESC"
);
$eStmt->execute([$user['id']]);
$enrollments = $eStmt->fetchAll();

// Registration history
$rStmt = $pdo->prepare(
    "SELECT cr.*, c.title AS course_title, cb.batch_name, u.full_name AS reviewer_name
     FROM course_registrations cr
     JOIN courses c ON c.id = cr.course_id
     LEFT JOIN course_batches cb ON cb.id = cr.preferred_batch_id
     LEFT JOIN users u ON u.id = cr.reviewed_by
     WHERE cr.student_id = ?
     ORDER BY cr.created_at DESC"
);
$rStmt->execute([$user['id']]);
$registrations = $rStmt->fetchAll();

// Available published courses
$availCourses = $pdo->query(
    "SELECT c.id, c.title, c.duration, c.level, c.fee, cat.name AS cat_name
     FROM courses c LEFT JOIN course_categories cat ON cat.id = c.category_id
     WHERE c.status = 'published' AND c.is_active = 1
     ORDER BY c.is_featured DESC, c.title ASC"
)->fetchAll();

$allBatches = $pdo->query("SELECT id, course_id, batch_name FROM course_batches WHERE status IN ('upcoming','active') ORDER BY start_date")->fetchAll();
$batchesByCourse = [];
foreach ($allBatches as $b) {
    $batchesByCourse[$b['course_id']][] = $b;
}

$preselectId = (int)($_GET['register'] ?? 0);

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-journal-plus text-primary me-2"></i>Register for a Course</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-3 align-items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="register_course">
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Select Course *</label>
        <select name="course_id" id="stuCourseSel" class="form-select" required>
          <option value="">Choose a published course...</option>
          <?php foreach ($availCourses as $ac): ?>
            <option value="<?= (int)$ac['id'] ?>"<?= $preselectId === (int)$ac['id'] ? ' selected' : '' ?>>
              <?= e($ac['title']) ?> (<?= e($ac['duration'] ?: $ac['level']) ?> — <?= (float)$ac['fee'] > 0 ? e(format_currency($ac['fee'])) : 'Free' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Preferred Batch (optional)</label>
        <select name="preferred_batch_id" id="stuBatchSel" class="form-select">
          <option value="">Any available batch</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Goals / Motivation (optional)</label>
        <input type="text" name="motivation" class="form-control" placeholder="Why would you like to join?">
      </div>
      <div class="col-12">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send me-1"></i>Submit Registration Request</button>
      </div>
    </form>
  </div>
</div>

<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">My Enrolled Courses</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Course</th><th>Batch &amp; Instructor</th><th>Progress</th><th>Status</th><th>Enrolled</th><th>LMS</th></tr></thead>
      <tbody>
        <?php if (empty($enrollments)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No approved course enrollments yet.</td></tr>
        <?php else: foreach ($enrollments as $en): ?>
          <tr>
            <td class="fw-semibold"><?= e($en['title']) ?><div class="small text-muted"><?= e($en['duration']) ?> · <?= e($en['level']) ?></div></td>
            <td class="small"><?= e($en['batch_name'] ?: 'General') ?><div class="text-muted"><?= e($en['instructor_name'] ?: 'TBD') ?></div></td>
            <td style="min-width:140px;">
              <div class="progress mb-1" style="height:6px;"><div class="progress-bar" style="width:<?= min(100, (float)$en['progress_percent']) ?>%"></div></div>
              <span class="small text-muted"><?= (float)$en['progress_percent'] ?>%</span>
            </td>
            <td><?= status_badge($en['status']) ?></td>
            <td class="small"><?= e(format_date($en['enrolled_at'])) ?></td>
            <td><a href="materials.php?course_id=<?= (int)$en['course_id'] ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Registration History &amp; Remarks</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Course</th><th>Preferred Batch</th><th>Status</th><th>Remarks</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($registrations)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">You haven't submitted any course registrations yet.</td></tr>
        <?php else: foreach ($registrations as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['course_title']) ?></td>
            <td class="small"><?= e($r['batch_name'] ?: 'Any') ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="small text-secondary"><?= e($r['remarks'] ?: '—') ?></td>
            <td class="small"><?= e(format_date($r['created_at'])) ?></td>
            <td>
              <?php if ($r['status'] === 'pending'): ?>
                <form method="post" class="d-inline" data-confirm="Cancel this registration?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="cancel_reg">
                  <input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger py-0">Cancel</button>
                </form>
              <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const thBatches = <?= json_encode($batchesByCourse, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const cSel = document.getElementById('stuCourseSel');
const bSel = document.getElementById('stuBatchSel');
function syncBatches() {
  const list = thBatches[cSel.value] || [];
  bSel.innerHTML = '<option value="">Any available batch</option>';
  list.forEach(b => {
    const o = document.createElement('option');
    o.value = b.id;
    o.textContent = b.batch_name;
    bSel.appendChild(o);
  });
}
if (cSel && bSel) { cSel.addEventListener('change', syncBatches); syncBatches(); }
</script>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
