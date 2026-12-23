<?php
require_once __DIR__ . '/config/app.php';

$slug = clean_str($_GET['slug'] ?? '', 200);
$pdo = db();
$stmt = $pdo->prepare(
    "SELECT c.*, cat.name AS category_name
     FROM courses c
     LEFT JOIN course_categories cat ON cat.id = c.category_id
     WHERE c.slug = ? AND c.status = 'published' AND c.is_active = 1
     LIMIT 1"
);
$stmt->execute([$slug]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('warning', 'The requested course is not available.');
    redirect('courses.php');
}

$pageTitle = $course['title'];
$bStmt = $pdo->prepare(
    "SELECT cb.*, u.full_name AS instructor_name
     FROM course_batches cb
     LEFT JOIN users u ON u.id = cb.instructor_id
     WHERE cb.course_id = ? AND cb.status IN ('upcoming','active')
     ORDER BY cb.start_date ASC"
);
$bStmt->execute([$course['id']]);
$batches = $bStmt->fetchAll();

$outcomes = array_filter(array_map('trim', explode("\n", (string)$course['learning_outcomes'])));
$syllabus = array_filter(array_map('trim', explode("\n", (string)$course['syllabus'])));

$enrollCountStmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND status IN ('active','completed')");
$enrollCountStmt->execute([$course['id']]);
$enrolledCount = (int)$enrollCountStmt->fetchColumn();
$seatsLeft = max(0, (int)$course['max_students'] - $enrolledCount);

$user = current_user();
$existingReg = null;
$alreadyEnrolled = false;
if ($user && $user['user_type'] === 'student') {
    $alreadyEnrolled = is_student_enrolled((int)$user['id'], (int)$course['id']);
    $rStmt = $pdo->prepare("SELECT status FROM course_registrations WHERE student_id = ? AND course_id = ? ORDER BY created_at DESC LIMIT 1");
    $rStmt->execute([$user['id'], $course['id']]);
    $existingReg = $rStmt->fetchColumn() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <a href="<?= e(url('courses.php')) ?>" class="text-info small text-decoration-none d-inline-block mb-3"><i class="bi bi-arrow-left me-1"></i>Back to Courses</a>
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <div class="d-flex flex-wrap gap-2 mb-3">
          <span class="th-hero-badge"><?= e($course['category_name'] ?? 'Technology') ?></span>
          <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 rounded-pill px-3 py-2"><?= e($course['level']) ?></span>
        </div>
        <h1 class="display-5 mb-3"><?= e($course['title']) ?></h1>
        <p class="lead text-white-50 mb-0"><?= e($course['short_description']) ?></p>
      </div>
    </div>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="th-card p-4 mb-4">
          <h4 class="fw-bold mb-3">Course Overview</h4>
          <p class="text-secondary mb-0"><?= nl2br(e($course['description'])) ?></p>
        </div>

        <?php if (!empty($outcomes)): ?>
        <div class="th-card p-4 mb-4">
          <h4 class="fw-bold mb-3">What You Will Learn</h4>
          <div class="row g-3">
            <?php foreach ($outcomes as $item): ?>
              <div class="col-md-6 d-flex gap-2 align-items-start">
                <i class="bi bi-check-circle-fill text-success mt-1"></i>
                <span class="small text-secondary"><?= e($item) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($syllabus)): ?>
        <div class="th-card p-4 mb-4">
          <h4 class="fw-bold mb-3">Course Syllabus</h4>
          <div class="list-group list-group-flush">
            <?php foreach ($syllabus as $i => $mod): ?>
              <div class="list-group-item px-0 py-3 d-flex gap-3 align-items-center">
                <span class="badge bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:30px;height:30px;"><?= $i + 1 ?></span>
                <span class="fw-semibold text-dark small"><?= e($mod) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($batches)): ?>
        <div class="th-card p-4">
          <h4 class="fw-bold mb-3">Available Batches</h4>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Batch</th>
                  <th>Schedule</th>
                  <th>Start Date</th>
                  <th>Instructor</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($batches as $b): ?>
                  <tr>
                    <td class="fw-semibold small"><?= e($b['batch_name']) ?><div class="text-muted" style="font-size:0.75rem;"><?= e($b['batch_code']) ?></div></td>
                    <td class="small"><?= e($b['schedule_info'] ?: 'TBD') ?></td>
                    <td class="small"><?= e(format_date($b['start_date'])) ?></td>
                    <td class="small"><?= e($b['instructor_name'] ?: 'Assigned Soon') ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="col-lg-4">
        <div class="th-card sticky-top" style="top:96px;">
          <img src="<?= e(course_thumbnail_url($course['thumbnail'])) ?>" alt="<?= e($course['title']) ?>" class="th-card-img">
          <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="fs-3 fw-bold text-dark"><?= (float)$course['fee'] > 0 ? e(format_currency($course['fee'])) : 'Free' ?></span>
              <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2"><?= $seatsLeft > 0 ? $seatsLeft . ' Seats Left' : 'Waitlist' ?></span>
            </div>
            <ul class="list-unstyled small d-grid gap-2 mb-4 text-secondary">
              <li><i class="bi bi-clock text-primary me-2"></i>Duration: <strong class="text-dark"><?= e($course['duration'] ?: 'Flexible') ?></strong></li>
              <li><i class="bi bi-bar-chart text-primary me-2"></i>Level: <strong class="text-dark"><?= e($course['level']) ?></strong></li>
              <li><i class="bi bi-calendar-check text-primary me-2"></i>Certificate Min. Attendance: <strong class="text-dark"><?= (float)$course['certificate_min_attendance'] ?>%</strong></li>
              <li><i class="bi bi-patch-check text-primary me-2"></i>Certificate Min. Quiz Avg: <strong class="text-dark"><?= (float)$course['certificate_min_quiz_avg'] ?>%</strong></li>
              <li><i class="bi bi-award text-primary me-2"></i>Verifiable Completion Certificate</li>
            </ul>
            <?php if ($alreadyEnrolled): ?>
              <a href="<?= e(url('student/materials.php?course_id=' . (int)$course['id'])) ?>" class="btn btn-success w-100 fw-semibold">
                <i class="bi bi-play-circle me-1"></i> Open in Student LMS
              </a>
            <?php elseif ($existingReg === 'pending'): ?>
              <div class="alert alert-warning small text-center mb-2">Registration is currently <strong>pending review</strong>.</div>
              <a href="<?= e(url('student/courses.php')) ?>" class="btn btn-outline-primary w-100 btn-sm">Track Registration</a>
            <?php elseif ($user && $user['user_type'] === 'student'): ?>
              <a href="<?= e(url('student/courses.php?register=' . (int)$course['id'])) ?>" class="btn btn-th-primary w-100">
                <i class="bi bi-pencil-square me-1"></i> Register for This Course
              </a>
            <?php elseif ($user): ?>
              <div class="alert alert-light border small mb-0 text-center">Logged in as staff. Student enrollment is available to student accounts.</div>
            <?php else: ?>
              <a href="<?= e(url('register.php?course=' . (int)$course['id'])) ?>" class="btn btn-th-primary w-100 mb-2">Create Account &amp; Enroll</a>
              <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-secondary btn-sm w-100">Already registered? Login</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
