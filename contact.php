<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Contact Us';

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['name']    = clean_str($_POST['name'] ?? '', 150);
    $old['email']   = clean_str($_POST['email'] ?? '', 190);
    $old['phone']   = clean_str($_POST['phone'] ?? '', 40);
    $old['subject'] = clean_str($_POST['subject'] ?? '', 180);
    $old['message'] = clean_str($_POST['message'] ?? '', 3000);

    if ($old['name'] === '') $errors[] = 'Please enter your full name.';
    if (!is_valid_email($old['email'])) $errors[] = 'Please enter a valid email address.';
    if ($old['phone'] !== '' && !is_valid_phone($old['phone'])) $errors[] = 'Please enter a valid phone number.';
    if ($old['subject'] === '') $errors[] = 'Please enter a subject.';
    if (mb_strlen($old['message']) < 10) $errors[] = 'Please provide a message of at least 10 characters.';

    if (empty($errors)) {
        $stmt = db()->prepare(
            'INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$old['name'], $old['email'], $old['phone'] ?: null, $old['subject'], $old['message']]);
        $msgId = (int)db()->lastInsertId();
        log_activity('contact_message_created', 'contact_message', $msgId, "Contact message from {$old['email']}");
        notify_permission_holders('manage_enquiries', 'New Contact Message', "{$old['name']}: {$old['subject']}", 'info', url('admin/contact-messages.php'));
        set_flash('success', 'Thank you for contacting us! Your message has been received and will be reviewed shortly.');
        redirect('contact.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Get In Touch</span>
    <h1 class="display-5 mb-2">Contact Us</h1>
    <p class="lead text-white-50 mb-0">Questions about courses, internships, or enterprise services? Our team is happy to help.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="th-card p-4 h-100">
          <h5 class="fw-bold mb-4">Company Details</h5>
          <div class="d-grid gap-4">
            <div class="d-flex gap-3">
              <div class="th-icon-box flex-shrink-0"><i class="bi bi-geo-alt"></i></div>
              <div>
                <div class="fw-bold small">Head Office</div>
                <div class="text-secondary small"><?= e(get_setting('company_address')) ?></div>
              </div>
            </div>
            <div class="d-flex gap-3">
              <div class="th-icon-box flex-shrink-0"><i class="bi bi-envelope"></i></div>
              <div>
                <div class="fw-bold small">General &amp; Internships Email</div>
                <a href="mailto:<?= e(get_setting('company_email', 'info@technohacks.co.in')) ?>" class="small text-decoration-none d-block"><?= e(get_setting('company_email', 'info@technohacks.co.in')) ?></a>
                <a href="mailto:<?= e(get_setting('internship_email', 'internships@technohacks.co.in')) ?>" class="small text-decoration-none d-block"><?= e(get_setting('internship_email', 'internships@technohacks.co.in')) ?></a>
              </div>
            </div>
            <div class="d-flex gap-3">
              <div class="th-icon-box flex-shrink-0"><i class="bi bi-telephone"></i></div>
              <div>
                <div class="fw-bold small">Phone / WhatsApp</div>
                <div class="text-secondary small"><?= e(get_setting('company_phone', '+91 82089 37014')) ?></div>
                <a href="https://wa.me/918208937014" target="_blank" rel="noopener" class="small text-success fw-semibold text-decoration-none"><i class="bi bi-whatsapp me-1"></i>Chat on WhatsApp</a>
              </div>
            </div>
            <div class="d-flex gap-3">
              <div class="th-icon-box flex-shrink-0"><i class="bi bi-clock"></i></div>
              <div>
                <div class="fw-bold small">Working Hours</div>
                <div class="text-secondary small"><?= e(get_setting('working_hours', 'Mon – Sat: 10:00 AM – 5:00 PM | Sun: Closed')) ?></div>
              </div>
            </div>
            <div class="d-flex gap-3">
              <div class="th-icon-box flex-shrink-0"><i class="bi bi-building"></i></div>
              <div>
                <div class="fw-bold small">Corporate Info</div>
                <div class="text-secondary small">CIN: <?= e(get_setting('company_cin', 'U62099MH2024PTC424756')) ?></div>
                <div class="text-secondary small">ISO-Certified · AICTE-Approved Internships</div>
                <a href="<?= e(get_setting('company_official_website', 'https://technohacks.co.in/')) ?>" target="_blank" rel="noopener" class="small text-decoration-none">technohacks.co.in</a>
              </div>
            </div>
          </div>
          <hr class="my-4">
          <div class="small text-secondary mb-2">Looking for a custom project quote?</div>
          <a href="<?= e(url('services.php#enquiry-form')) ?>" class="btn btn-outline-primary btn-sm w-100">Open Service Enquiry Form</a>
        </div>
      </div>

      <div class="col-lg-8">
        <?= render_flashes() ?>
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger border-0 shadow-sm"><ul class="mb-0 small"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <div class="th-card p-4 p-lg-5">
          <h4 class="fw-bold mb-3">Send Us a Message</h4>
          <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required maxlength="150">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required maxlength="190">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" maxlength="40">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="form-control" value="<?= e($old['subject']) ?>" required maxlength="180">
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Message <span class="text-danger">*</span></label>
                <textarea name="message" class="form-control" rows="5" required maxlength="3000"><?= e($old['message']) ?></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-th-primary px-5"><i class="bi bi-send me-2"></i>Send Message</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
