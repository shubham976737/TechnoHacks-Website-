<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Frequently Asked Questions';

$rows = db()->query('SELECT * FROM faqs WHERE is_active = 1 ORDER BY category ASC, sort_order ASC, id ASC')->fetchAll();
$grouped = [];
foreach ($rows as $r) {
    $grouped[$r['category']][] = $r;
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Help Center</span>
    <h1 class="display-5 mb-2">Frequently Asked Questions</h1>
    <p class="lead text-white-50 mb-0">Find answers about courses, internships, LMS tools, certificates, and client services.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container" style="max-width:900px;">
    <?php if (empty($grouped)): ?>
      <div class="th-card p-5 text-center text-secondary">No FAQs have been published yet.</div>
    <?php else: ?>
      <?php foreach ($grouped as $cat => $items): ?>
        <h4 class="fw-bold mb-3 mt-4 first-mt-0"><?= e($cat) ?></h4>
        <div class="accordion th-accordion mb-4" id="faqCat<?= e(slugify($cat)) ?>">
          <?php foreach ($items as $idx => $faq): ?>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button<?= $idx > 0 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqItem<?= (int)$faq['id'] ?>">
                  <?= e($faq['question']) ?>
                </button>
              </h2>
              <div id="faqItem<?= (int)$faq['id'] ?>" class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>" data-bs-parent="#faqCat<?= e(slugify($cat)) ?>">
                <div class="accordion-body text-secondary small"><?= nl2br(e($faq['answer'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <div class="th-card p-4 text-center mt-5">
      <h5 class="fw-bold mb-2">Still have a question?</h5>
      <p class="text-secondary small mb-3">Reach out to our team and we'll get back to you promptly.</p>
      <a href="<?= e(url('contact.php')) ?>" class="btn btn-th-primary btn-sm px-4">Contact Support</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
