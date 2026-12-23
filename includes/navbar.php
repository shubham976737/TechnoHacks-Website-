<?php
if (!defined('TH_APP')) {
    http_response_code(403);
    exit;
}
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navUser = current_user();
$navLink = fn(string $file) => $currentScript === $file ? 'nav-link active' : 'nav-link';
?>
<nav class="navbar navbar-expand-lg sticky-top th-navbar">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(url('assets/images/logo-horizontal.png')) ?>" alt="TechnoHacks Solutions Pvt. Ltd." height="36" style="width:auto;max-width:230px;">
    </a>
    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-auto gap-lg-1 mt-3 mt-lg-0">
        <li class="nav-item"><a class="<?= $navLink('index.php') ?>" href="<?= e(url('index.php')) ?>">Home</a></li>
        <li class="nav-item"><a class="<?= $navLink('about.php') ?>" href="<?= e(url('about.php')) ?>">About</a></li>
        <li class="nav-item"><a class="<?= $navLink('courses.php') . ($currentScript === 'course-details.php' ? ' active' : '') ?>" href="<?= e(url('courses.php')) ?>">Courses</a></li>
        <li class="nav-item"><a class="<?= $navLink('internships.php') . ($currentScript === 'internship-details.php' ? ' active' : '') ?>" href="<?= e(url('internships.php')) ?>">Internships</a></li>
        <li class="nav-item"><a class="<?= $navLink('services.php') ?>" href="<?= e(url('services.php')) ?>">Services</a></li>
        <li class="nav-item"><a class="<?= $navLink('verify-certificate.php') ?>" href="<?= e(url('verify-certificate.php')) ?>">Verify</a></li>
        <li class="nav-item"><a class="<?= $navLink('faq.php') ?>" href="<?= e(url('faq.php')) ?>">FAQ</a></li>
        <li class="nav-item"><a class="<?= $navLink('contact.php') ?>" href="<?= e(url('contact.php')) ?>">Contact</a></li>
      </ul>
      <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 mt-3 mt-lg-0">
        <?php if ($navUser): ?>
          <a href="<?= e(dashboard_url_for_user($navUser)) ?>" class="btn btn-th-primary btn-sm px-3">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
          <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-secondary btn-sm px-3">Logout</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-primary btn-sm fw-semibold px-3">Login</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-th-primary btn-sm px-3">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
