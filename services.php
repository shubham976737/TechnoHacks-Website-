<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Services & Client Enquiry';
$services = db()->query('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$enquiryRef = clean_str($_GET['ref'] ?? '', 50);

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Enterprise Delivery</span>
    <h1 class="display-5 mb-2">Our Technology Services</h1>
    <p class="lead text-white-50 mb-0" style="max-width:720px;">From corporate websites and multi-portal platforms to UI/UX design and IT consulting — we build dependable software tailored to your business.</p>
  </div>
</section>

<section class="th-section">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($services as $s): ?>
        <?php $feats = array_filter(array_map('trim', explode("\n", (string)$s['features']))); ?>
        <div class="col-md-6 col-lg-4">
          <div class="th-card h-100 p-4 d-flex flex-column">
            <div class="th-icon-box mb-3"><i class="bi <?= e($s['icon'] ?: 'bi-laptop') ?>"></i></div>
            <h5 class="fw-bold mb-2"><?= e($s['title']) ?></h5>
            <p class="text-secondary small mb-3"><?= e($s['description'] ?: $s['short_description']) ?></p>
            <?php if (!empty($feats)): ?>
              <ul class="list-unstyled small text-secondary d-grid gap-1 mb-3 flex-grow-1">
                <?php foreach ($feats as $f): ?>
                  <li><i class="bi bi-check2 text-primary me-1"></i><?= e($f) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <a href="#enquiry-form" class="btn btn-outline-primary btn-sm mt-auto" data-select-service="<?= (int)$s['id'] ?>">Enquire About This Service</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Client Service Enquiry Form -->
<section class="th-section th-section-light" id="enquiry-form">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-5">
        <span class="th-section-label">Start a Project</span>
        <h2 class="fw-bold mb-3">Submit a Client Service Enquiry</h2>
        <p class="text-secondary mb-4">Share your project requirements and preferred timeline. Our CRM generates a unique reference number immediately and routes your enquiry to the right team.</p>
        <div class="th-card p-4 bg-white">
          <div class="fw-bold mb-3">Our Engagement Workflow</div>
          <div class="th-timeline small text-secondary">
            <div class="mb-2"><strong class="text-dark">1. Review:</strong> Technical lead reviews your scope &amp; attachment.</div>
            <div class="mb-2"><strong class="text-dark">2. Consultation:</strong> Discovery call via your preferred contact method.</div>
            <div class="mb-2"><strong class="text-dark">3. Quotation:</strong> Detailed timeline, deliverables, and transparent estimate.</div>
            <div><strong class="text-dark">4. Delivery:</strong> Agile development, QA testing, and launch support.</div>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <?= render_flashes() ?>
        <?php if ($enquiryRef !== ''): ?>
          <div class="alert alert-success border-0 shadow-sm p-4 mb-4">
            <h5 class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>Enquiry Submitted Successfully!</h5>
            <p class="mb-0 small">Your unique reference number is <strong class="fs-6 text-dark"><?= e($enquiryRef) ?></strong>. Please keep this ID for future correspondence with our team.</p>
          </div>
        <?php endif; ?>
        <div class="th-card p-4 p-lg-5">
          <form method="post" action="<?= e(url('client/enquiry-submit.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" required maxlength="150">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Company Name <span class="text-muted">(optional)</span></label>
                <input type="text" name="company_name" class="form-control" maxlength="180">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" required maxlength="190">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control" required maxlength="40">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Service Interested In <span class="text-danger">*</span></label>
                <select name="service_id" id="serviceSelect" class="form-select" required>
                  <option value="">Select a service...</option>
                  <?php foreach ($services as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= e($s['title']) ?></option>
                  <?php endforeach; ?>
                  <option value="other">Other Technology Service</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Preferred Contact Method</label>
                <select name="preferred_contact_method" class="form-select">
                  <option value="email">Email</option>
                  <option value="phone">Phone Call</option>
                  <option value="whatsapp">WhatsApp</option>
                  <option value="video_call">Video Call</option>
                </select>
              </div>
              <div class="col-12" id="otherServiceWrap" style="display:none;">
                <label class="form-label small fw-semibold">Specify Other Service</label>
                <input type="text" name="service_name_other" class="form-control" maxlength="150">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Project Title <span class="text-danger">*</span></label>
                <input type="text" name="project_title" class="form-control" required maxlength="200" placeholder="e.g. Corporate Portal & CRM Development">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Project Description <span class="text-danger">*</span></label>
                <textarea name="project_description" class="form-control" rows="4" required placeholder="Outline goals, features, and target users..."></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Estimated Budget <span class="text-muted">(optional)</span></label>
                <input type="text" name="estimated_budget" class="form-control" placeholder="e.g. ₹50,000 - ₹1,50,000" maxlength="100">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Expected Timeline <span class="text-muted">(optional)</span></label>
                <input type="text" name="expected_timeline" class="form-control" placeholder="e.g. 6 - 8 Weeks" maxlength="100">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Reference Attachment <span class="text-muted">(optional — PDF, DOC, DOCX, PNG, JPG)</span></label>
                <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
              </div>
              <div class="col-12 pt-2">
                <button type="submit" class="btn btn-th-primary px-5">
                  <i class="bi bi-send me-2"></i>Submit Service Enquiry
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const sel = document.getElementById('serviceSelect');
  const wrap = document.getElementById('otherServiceWrap');
  if (sel && wrap) {
    const sync = () => { wrap.style.display = sel.value === 'other' ? 'block' : 'none'; };
    sel.addEventListener('change', sync);
    document.querySelectorAll('[data-select-service]').forEach(btn => {
      btn.addEventListener('click', () => { sel.value = btn.dataset.selectService; sync(); });
    });
  }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
