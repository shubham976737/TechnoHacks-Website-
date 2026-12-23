<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Testimonials';

$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    require_csrf();
    $role = clean_str($_POST['author_role'] ?? 'Student', 120);
    $org = clean_str($_POST['company_or_college'] ?? '', 160);
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $content = clean_str($_POST['content'] ?? '', 1000);
    if (mb_strlen($content) < 20) {
        set_flash('danger', 'Please write at least 20 characters for your testimonial.');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO testimonials (student_id, author_name, author_role, company_or_college, rating, content, is_approved)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([$user['id'], $user['full_name'], $role, $org ?: null, $rating, $content]);
        set_flash('success', 'Thank you! Your testimonial has been submitted and will appear publicly once approved.');
        redirect('testimonials.php');
    }
}

$items = db()->query('SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY is_featured DESC, created_at DESC')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Voices</span>
    <h1 class="display-5 mb-2">Student &amp; Client Testimonials</h1>
    <p class="lead text-white-50 mb-0">Approved feedback from our graduates, interns, and business partners.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <?= render_flashes() ?>
    <div class="row g-4 mb-5">
      <?php foreach ($items as $t): ?>
        <div class="col-md-6 col-lg-4">
          <div class="th-card h-100 p-4 d-flex flex-column">
            <div class="th-testimonial-stars mb-2">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="bi <?= $s <= (int)$t['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
              <?php endfor; ?>
            </div>
            <p class="text-secondary small flex-grow-1 fst-italic">"<?= e($t['content']) ?>"</p>
            <div class="border-top pt-3 mt-2">
              <div class="fw-bold small"><?= e($t['author_name']) ?></div>
              <div class="text-muted" style="font-size:0.78rem;"><?= e($t['author_role']) ?><?= $t['company_or_college'] ? ' · ' . e($t['company_or_college']) : '' ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($user): ?>
      <div class="th-card p-4 p-lg-5 mx-auto" style="max-width:700px;">
        <h4 class="fw-bold mb-2">Share Your Experience</h4>
        <p class="small text-secondary mb-3">All submissions are reviewed by an administrator before appearing publicly.</p>
        <form method="post">
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Your Role</label>
              <input type="text" name="author_role" class="form-control" value="Student" maxlength="120">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">College / Company</label>
              <input type="text" name="company_or_college" class="form-control" maxlength="160">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Rating</label>
              <select name="rating" class="form-select">
                <option value="5">5 Stars</option>
                <option value="4">4 Stars</option>
                <option value="3">3 Stars</option>
                <option value="2">2 Stars</option>
                <option value="1">1 Star</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Your Feedback</label>
              <textarea name="content" class="form-control" rows="4" required maxlength="1000"></textarea>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-th-primary btn-sm px-4">Submit Testimonial</button>
            </div>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
