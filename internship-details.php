<?php
require_once __DIR__ . '/config/app.php';
$slug = clean_str($_GET['slug'] ?? '', 200);
$stmt = db()->prepare("SELECT * FROM internship_programs WHERE slug = ? AND status = 'active' LIMIT 1");
$stmt->execute([$slug]);
$internship = $stmt->fetch();

if (!$internship) {
    set_flash('warning', 'The requested internship is no longer active.');
    redirect('internships.php');
}

$pageTitle = $internship['title'];
$deadlinePassed = !empty($internship['application_deadline']) && strtotime($internship['application_deadline'] . ' 23:59:59') < time();
$user = current_user();
$existingApp = null;
if ($user && $user['user_type'] === 'student') {
    $aStmt = db()->prepare('SELECT status FROM internship_applications WHERE internship_id = ? AND student_id = ? LIMIT 1');
    $aStmt->execute([$internship['id'], $user['id']]);
    $existingApp = $aStmt->fetchColumn() ?: null;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <a href="<?= e(url('internships.php')) ?>" class="text-info small text-decoration-none d-inline-block mb-3"><i class="bi bi-arrow-left me-1"></i>Back to Internships</a>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <span class="th-hero-badge"><?= e($internship['department']) ?></span>
      <span class="badge bg-white bg-opacity-10 text-white rounded-pill px-3 py-2 text-capitalize"><?= e($internship['mode']) ?></span>
    </div>
    <h1 class="display-5 mb-2"><?= e($internship['title']) ?></h1>
    <p class="lead text-white-50 mb-0"><?= e($internship['technology']) ?></p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="th-card p-4 mb-4">
          <h4 class="fw-bold mb-3">Program Description</h4>
          <p class="text-secondary mb-0"><?= nl2br(e($internship['description'])) ?></p>
        </div>
        <div class="th-card p-4 mb-4">
          <h4 class="fw-bold mb-3">Eligibility Criteria</h4>
          <p class="text-secondary mb-0"><?= nl2br(e($internship['eligibility'] ?: 'Open to motivated students and recent graduates.')) ?></p>
        </div>
        <div class="th-card p-4">
          <h4 class="fw-bold mb-3">Skills Required</h4>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach (array_filter(array_map('trim', explode(',', (string)$internship['skills_required']))) as $sk): ?>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2"><?= e($sk) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="th-card p-4 sticky-top" style="top:96px;">
          <h5 class="fw-bold mb-3">Internship Details</h5>
          <ul class="list-unstyled small d-grid gap-3 mb-4 text-secondary">
            <li><i class="bi bi-clock text-primary me-2"></i>Duration: <strong class="text-dark"><?= e($internship['duration']) ?></strong></li>
            <li><i class="bi bi-geo-alt text-primary me-2"></i>Mode: <strong class="text-dark text-capitalize"><?= e($internship['mode']) ?></strong></li>
            <li><i class="bi bi-cash-coin text-primary me-2"></i>Stipend/Track: <strong class="text-dark"><?= e($internship['stipend_info']) ?></strong></li>
            <li><i class="bi bi-people text-primary me-2"></i>Open Seats: <strong class="text-dark"><?= (int)$internship['max_positions'] ?></strong></li>
            <li><i class="bi bi-calendar-event text-danger me-2"></i>Deadline: <strong class="text-dark"><?= e($internship['application_deadline'] ? format_date($internship['application_deadline']) : 'Rolling') ?></strong></li>
          </ul>
          <?php if ($deadlinePassed): ?>
            <div class="alert alert-danger small text-center mb-0">The application deadline for this internship has passed.</div>
          <?php elseif ($existingApp): ?>
            <div class="alert alert-info small text-center mb-2">Application status: <strong><?= e(ucwords(str_replace('_', ' ', $existingApp))) ?></strong></div>
            <a href="<?= e(url('student/internships.php')) ?>" class="btn btn-outline-primary w-100 btn-sm">View Application History</a>
          <?php elseif ($user && $user['user_type'] === 'student'): ?>
            <a href="<?= e(url('student/internships.php?apply=' . (int)$internship['id'])) ?>" class="btn btn-th-primary w-100">Apply Now with Resume</a>
          <?php elseif ($user): ?>
            <div class="alert alert-light border small text-center mb-0">Internship applications are submitted using a student account.</div>
          <?php else: ?>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-th-primary w-100 mb-2">Register &amp; Apply Now</a>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-secondary btn-sm w-100">Already have an account? Login</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
