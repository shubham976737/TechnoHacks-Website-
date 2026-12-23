<?php
if (!defined('TH_APP')) {
    http_response_code(403);
    exit;
}
$fCompany = get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.');
$fBrand = get_setting('company_brand', 'TechnoHacks EduTech');
$fAbout = get_setting('footer_about', "TechnoHacks Solutions Pvt. Ltd. (TechnoHacks EduTech) — IT Services, IT Consulting, Software Development & Technology Training. Est. 2021.");
$fEmail = get_setting('company_email', 'info@technohacks.co.in');
$fInternEmail = get_setting('internship_email', 'internships@technohacks.co.in');
$fPhone = get_setting('company_phone', '+91 82089 37014');
$fAddr = get_setting('company_address', '10, 2nd Floor, Devikrupa Apartment, Vidya Vikas Circle, Gangapur Road, Nashik, Maharashtra 422005, India');
$fCin = get_setting('company_cin', 'U62099MH2024PTC424756');
$fFounder = get_setting('company_founder', 'Sandip Gavit');
$fFounderRole = get_setting('company_founder_role', 'Founder & CEO');
?>
<footer class="th-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <div class="d-inline-flex align-items-center bg-white rounded-3 px-3 py-2 mb-3 shadow-sm">
          <img src="<?= e(url('assets/images/logo.png')) ?>" alt="<?= e($fCompany) ?>" height="54" style="width:auto;">
        </div>
        <p class="small text-secondary-emphasis opacity-75 mb-2"><?= e($fAbout) ?></p>
        <p class="small text-white-50 mb-3"><strong class="text-white"><?= e($fFounderRole) ?>:</strong> <?= e($fFounder) ?></p>
        <div class="d-flex gap-3">
          <a href="<?= e(get_setting('social_linkedin', '#')) ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="bi bi-linkedin fs-5"></i></a>
          <a href="<?= e(get_setting('social_instagram', '#')) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram fs-5"></i></a>
          <a href="<?= e(get_setting('social_youtube', 'https://www.youtube.com/')) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube fs-5"></i></a>
          <a href="<?= e(get_setting('social_twitter', '#')) ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="bi bi-twitter-x fs-5"></i></a>
          <a href="https://wa.me/918208937014" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp fs-5"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-md-3 col-6">
        <h6>Company</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
          <li><a href="<?= e(url('about.php')) ?>">About Us</a></li>
          <li><a href="<?= e(url('services.php')) ?>">Services</a></li>
          <li><a href="<?= e(url('testimonials.php')) ?>">Testimonials</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact Us</a></li>
        </ul>
      </div>
      <div class="col-lg-2 col-md-3 col-6">
        <h6>Programs</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('courses.php')) ?>">Explore Courses</a></li>
          <li><a href="<?= e(url('internships.php')) ?>">Internships</a></li>
          <li><a href="<?= e(url('verify-certificate.php')) ?>">Verify Certificate</a></li>
          <li><a href="<?= e(url('faq.php')) ?>">FAQ</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Student Register</a></li>
        </ul>
      </div>
      <div class="col-lg-4 col-md-6">
        <h6>Contact Information</h6>
        <ul class="list-unstyled small d-grid gap-2 mb-3">
          <li class="d-flex gap-2"><i class="bi bi-geo-alt text-info mt-1"></i><span><?= e($fAddr) ?></span></li>
          <li class="d-flex gap-2"><i class="bi bi-envelope text-info mt-1"></i><span><a href="mailto:<?= e($fEmail) ?>"><?= e($fEmail) ?></a><br><a href="mailto:<?= e($fInternEmail) ?>"><?= e($fInternEmail) ?></a></span></li>
          <li class="d-flex gap-2"><i class="bi bi-telephone text-info mt-1"></i><span><?= e($fPhone) ?> <span class="text-white-50">(Mon–Sat, 10 AM – 5 PM)</span></span></li>
        </ul>
        <a href="<?= e(url('services.php#enquiry-form')) ?>" class="btn btn-sm btn-primary px-3 rounded-pill">
          <i class="bi bi-send me-1"></i> Submit Project Enquiry
        </a>
      </div>
    </div>
    <div class="th-footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
      <div>&copy; <?= date('Y') ?> <?= e($fCompany) ?> (<?= e($fBrand) ?>) · CIN: <?= e($fCin) ?></div>
      <div>
        <a href="<?= e(url('login.php')) ?>" class="me-3">Portal Login</a>
        <a href="<?= e(url('verify-certificate.php')) ?>">Certificate Verification</a>
      </div>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
