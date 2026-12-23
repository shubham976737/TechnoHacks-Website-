<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Home';
$pageDescription = get_setting('hero_subtitle', 'TechnoHacks Solutions Pvt. Ltd. — Industry-aligned courses, internships, and software development services.');

$pdo = db();

// Live database statistics (no hardcoded fake counts)
$statCourses = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'published' AND is_active = 1")->fetchColumn();
$statInternships = (int)$pdo->query("SELECT COUNT(*) FROM internship_programs WHERE status = 'active'")->fetchColumn();
$statServices = (int)$pdo->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn();
$statCertificates = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'issued'")->fetchColumn();

// Featured published courses
$courses = $pdo->query(
    "SELECT c.*, cat.name AS category_name
     FROM courses c
     LEFT JOIN course_categories cat ON cat.id = c.category_id
     WHERE c.status = 'published' AND c.is_active = 1
     ORDER BY c.is_featured DESC, c.created_at DESC
     LIMIT 6"
)->fetchAll();

// Active internship programs
$internships = $pdo->query(
    "SELECT * FROM internship_programs
     WHERE status = 'active'
     ORDER BY is_featured DESC, created_at DESC
     LIMIT 4"
)->fetchAll();

// Active services (all 7 official services)
$services = $pdo->query(
    "SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 9"
)->fetchAll();

// Approved testimonials
$testimonials = $pdo->query(
    "SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY is_featured DESC, created_at DESC LIMIT 3"
)->fetchAll();

// Active FAQs
$faqs = $pdo->query(
    "SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 6"
)->fetchAll();

// Public announcements
$announcements = $pdo->query(
    "SELECT * FROM announcements WHERE is_published = 1 AND audience IN ('public','all') ORDER BY is_pinned DESC, created_at DESC LIMIT 2"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!empty($announcements)): ?>
  <div class="bg-primary text-white py-2">
    <div class="container d-flex flex-wrap align-items-center justify-content-center gap-2 small">
      <span class="badge bg-white text-primary fw-bold">Update</span>
      <span><?= e($announcements[0]['title']) ?> — <?= e(mb_substr(strip_tags($announcements[0]['content']), 0, 120)) ?></span>
    </div>
  </div>
<?php endif; ?>

<!-- Hero Section -->
<section class="th-hero">
  <div class="container position-relative">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <span class="th-hero-badge mb-3">
          <i class="bi bi-stars text-info"></i>
          <?= e(get_setting('hero_badge', "TechnoHacks EduTech · Est. 2021 · Let's Grow Together")) ?>
        </span>
        <h1 class="display-4 mb-3">
          <?= e(get_setting('hero_title', "Let's Grow Together — Tech Training, Internships & Digital Solutions")) ?>
        </h1>
        <p class="lead text-white-50 mb-4 pe-lg-4">
          <?= e(get_setting('hero_subtitle', 'TechnoHacks Solutions Pvt. Ltd. (TechnoHacks EduTech), headquartered in Nashik, Maharashtra, delivers IT services, software development, and practical technology training.')) ?>
        </p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= e(url('courses.php')) ?>" class="btn btn-th-primary">
            <i class="bi bi-journal-code me-2"></i>Explore Courses
          </a>
          <a href="<?= e(url('internships.php')) ?>" class="btn btn-th-outline">
            <i class="bi bi-briefcase me-2"></i>Apply for Internship
          </a>
          <a href="<?= e(url('services.php')) ?>" class="btn btn-th-outline">
            <i class="bi bi-cpu me-2"></i>Our Services
          </a>
        </div>
        <div class="d-flex flex-wrap gap-4 small text-white-50 pt-2">
          <span><i class="bi bi-patch-check-fill text-info me-1"></i>ISO-Certified Company</span>
          <span><i class="bi bi-mortarboard-fill text-info me-1"></i>AICTE-Approved Internships</span>
          <span><i class="bi bi-star-fill text-warning me-1"></i>4.6/5 Student Rating</span>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="th-hero-card">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="fw-semibold text-white">Company Highlights</div>
            <span class="badge bg-success bg-opacity-25 text-info border border-info border-opacity-25 rounded-pill px-2 py-1">Est. <?= e(get_setting('company_founded', '2021')) ?></span>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-4">
              <div class="th-stat-tile text-center">
                <div class="fs-4 fw-bold text-white">10,000+</div>
                <div class="text-white-50" style="font-size:0.74rem;">Students Trained</div>
              </div>
            </div>
            <div class="col-4">
              <div class="th-stat-tile text-center">
                <div class="fs-4 fw-bold text-white">75+</div>
                <div class="text-white-50" style="font-size:0.74rem;">Projects Done</div>
              </div>
            </div>
            <div class="col-4">
              <div class="th-stat-tile text-center">
                <div class="fs-4 fw-bold text-white">100+</div>
                <div class="text-white-50" style="font-size:0.74rem;">Happy Clients</div>
              </div>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="th-stat-tile py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-white-50">Active Courses</span>
                <span class="fw-bold text-white"><?= $statCourses ?></span>
              </div>
            </div>
            <div class="col-6">
              <div class="th-stat-tile py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-white-50">Internship Domains</span>
                <span class="fw-bold text-white"><?= $statInternships ?></span>
              </div>
            </div>
            <div class="col-6">
              <div class="th-stat-tile py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-white-50">Services</span>
                <span class="fw-bold text-white"><?= $statServices ?></span>
              </div>
            </div>
            <div class="col-6">
              <div class="th-stat-tile py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-white-50">Certificates</span>
                <span class="fw-bold text-white"><?= $statCertificates ?></span>
              </div>
            </div>
          </div>
          <div class="bg-white bg-opacity-10 rounded-3 p-3 d-flex align-items-center justify-content-between">
            <div>
              <div class="fw-semibold text-white small">Have a certificate ID?</div>
              <div class="text-white-50" style="font-size:0.78rem;">Instant public credential verification</div>
            </div>
            <a href="<?= e(url('verify-certificate.php')) ?>" class="btn btn-sm btn-info fw-semibold rounded-pill px-3 text-dark">Verify</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Why Choose TechnoHacks -->
<section class="th-section">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:680px;">
      <span class="th-section-label">Why Choose TechnoHacks?</span>
      <h2 class="fw-bold mb-3">IT Services, Software Development &amp; Technology Training</h2>
      <p class="text-secondary mb-0">Since 2021, <?= e(get_setting('company_brand', 'TechnoHacks EduTech')) ?> has empowered learners and businesses from Nashik, Maharashtra with practical skills and innovative digital solutions.</p>
    </div>
    <div class="row g-4">
      <?php
      $pillars = [
          ['bi-person-check', 'No Tech Background Needed', 'Selected beginner-friendly programs require no prior technical background to get started.'],
          ['bi-person-workspace', 'Industry-Experienced Trainers', 'Learn directly from practicing engineers and mentors with real project experience.'],
          ['bi-calendar-week', 'Flexible Class Schedules', 'Convenient batch timings designed to fit college schedules and working professionals.'],
          ['bi-laptop', 'Practical Training', 'Hands-on labs, real-world project tasks, daily quizzes, and guided mentor reviews.'],
          ['bi-graph-up-arrow', 'Latest Industry Trends', 'Updated curricula aligned with modern stacks, AI, cybersecurity, cloud, and marketing.'],
          ['bi-bullseye', 'Personalized Training', 'Individual feedback and mentor support tailored to your pace and career goals.'],
          ['bi-sliders', 'Customized Training Programs', 'Tailored bootcamps and corporate modules for colleges, groups, and business teams.'],
          ['bi-cash-coin', 'Affordable Pricing', 'Accessible fee structures including free project-based tracks and group discounts.'],
          ['bi-headset', 'Continuous Support & Guidance', 'Ongoing academic, portal, internship, and placement guidance from start to finish.'],
      ];
      foreach ($pillars as [$icon, $title, $desc]): ?>
        <div class="col-md-6 col-lg-4 th-fade-up">
          <div class="th-card h-100 p-4">
            <div class="th-icon-box mb-3"><i class="bi <?= e($icon) ?>"></i></div>
            <h5 class="fw-bold mb-2"><?= e($title) ?></h5>
            <p class="text-secondary small mb-0"><?= e($desc) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured Courses -->
<section class="th-section th-section-light">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div>
        <span class="th-section-label">Featured Courses</span>
        <h2 class="fw-bold mb-1">Industry-Ready Training Programs</h2>
        <p class="text-secondary mb-0">Browse our published, active courses designed around practical engineering skills.</p>
      </div>
      <a href="<?= e(url('courses.php')) ?>" class="btn btn-outline-primary fw-semibold">View All Courses <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <?php if (empty($courses)): ?>
      <div class="th-card p-5 text-center text-secondary">No published courses are available yet. Please check back soon.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($courses as $course): ?>
          <div class="col-md-6 col-lg-4 th-fade-up">
            <div class="th-card h-100 d-flex flex-column">
              <img src="<?= e(course_thumbnail_url($course['thumbnail'])) ?>" alt="<?= e($course['title']) ?>" class="th-card-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                  <span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($course['category_name'] ?? 'Technology') ?></span>
                  <span class="badge bg-light text-dark border rounded-pill"><?= e($course['level']) ?></span>
                </div>
                <h5 class="fw-bold mb-2"><?= e($course['title']) ?></h5>
                <p class="text-secondary small flex-grow-1"><?= e($course['short_description'] ?: mb_substr(strip_tags((string)$course['description']), 0, 120)) ?></p>
                <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-2 small text-muted">
                  <span><i class="bi bi-clock me-1 text-primary"></i><?= e($course['duration'] ?: 'Flexible') ?></span>
                  <span class="fw-bold text-dark"><?= (float)$course['fee'] > 0 ? e(format_currency($course['fee'])) : 'Free' ?></span>
                </div>
                <a href="<?= e(url('course-details.php?slug=' . urlencode($course['slug']))) ?>" class="btn btn-th-primary btn-sm mt-3 w-100">View Course &amp; Enroll</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Internship Programs -->
<section class="th-section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
      <div>
        <span class="th-section-label">Internship Programs</span>
        <h2 class="fw-bold mb-1">Choose Your Internship Track</h2>
        <p class="text-secondary mb-0">20 active domains with offer letters, portal access, mentorship, LOR, and verifiable certificates.</p>
      </div>
      <a href="<?= e(url('internships.php')) ?>" class="btn btn-outline-primary fw-semibold">View All 20 Domains <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-4 mb-5">
      <div class="col-lg-4 th-fade-up">
        <div class="th-card h-100 p-4 d-flex flex-column">
          <span class="badge bg-success-subtle text-success rounded-pill align-self-start mb-2">Free Registration</span>
          <h5 class="fw-bold mb-1">Project-Based Internship</h5>
          <div class="small text-muted mb-3">1 Month · Online Portal</div>
          <ul class="list-unstyled small text-secondary d-grid gap-2 flex-grow-1 mb-3">
            <li><i class="bi bi-check2 text-primary me-1"></i>Dedicated internship portal access</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Live mentorship support</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Real-world project tasks</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Verifiable certificate &amp; placement prep</li>
          </ul>
          <a href="<?= e(url('internships.php')) ?>" class="btn btn-outline-primary btn-sm mt-auto">Apply Now</a>
        </div>
      </div>
      <div class="col-lg-4 th-fade-up">
        <div class="th-card h-100 p-4 d-flex flex-column border-primary">
          <span class="badge bg-primary text-white rounded-pill align-self-start mb-2">Starts at ₹399</span>
          <h5 class="fw-bold mb-1">Customized Internship</h5>
          <div class="small text-muted mb-3">1 to 6 Months · Online &amp; Offline</div>
          <ul class="list-unstyled small text-secondary d-grid gap-2 flex-grow-1 mb-3">
            <li><i class="bi bi-check2 text-primary me-1"></i>Flexible schedule &amp; separate batches</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Optional hands-on training</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Certificates, LOR &amp; documentation</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Group discounts available</li>
          </ul>
          <a href="<?= e(url('internships.php')) ?>" class="btn btn-th-primary btn-sm mt-auto">Explore Track</a>
        </div>
      </div>
      <div class="col-lg-4 th-fade-up">
        <div class="th-card h-100 p-4 d-flex flex-column">
          <span class="badge bg-info-subtle text-info-emphasis rounded-pill align-self-start mb-2">Nashik, Maharashtra</span>
          <h5 class="fw-bold mb-1">Offline Internship</h5>
          <div class="small text-muted mb-3">6 Months · Interview Selection</div>
          <ul class="list-unstyled small text-secondary d-grid gap-2 flex-grow-1 mb-3">
            <li><i class="bi bi-check2 text-primary me-1"></i>Free training as advertised</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Performance-based stipend</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>In-office mentorship in Nashik</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Performance-based job offer opportunities</li>
          </ul>
          <a href="<?= e(url('internships.php')) ?>" class="btn btn-outline-primary btn-sm mt-auto">Learn More</a>
        </div>
      </div>
    </div>
    <?php if (empty($internships)): ?>
      <div class="th-card p-5 text-center text-secondary">No active internship programs right now. Check back soon!</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($internships as $intern): ?>
          <div class="col-md-6 th-fade-up">
            <div class="th-card h-100 p-4 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill"><?= e($intern['department']) ?></span>
                <span class="badge bg-success-subtle text-success rounded-pill text-capitalize"><?= e($intern['mode']) ?></span>
              </div>
              <h5 class="fw-bold mb-2"><?= e($intern['title']) ?></h5>
              <p class="text-secondary small flex-grow-1"><?= e(mb_substr(strip_tags((string)$intern['description']), 0, 150)) ?>...</p>
              <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                <span><i class="bi bi-clock me-1 text-primary"></i><?= e($intern['duration']) ?></span>
                <span><i class="bi bi-code-square me-1 text-primary"></i><?= e(mb_substr((string)$intern['technology'], 0, 42)) ?></span>
                <?php if ($intern['application_deadline']): ?>
                  <span><i class="bi bi-calendar-event me-1 text-danger"></i>Deadline: <?= e(format_date($intern['application_deadline'])) ?></span>
                <?php endif; ?>
              </div>
              <a href="<?= e(url('internship-details.php?slug=' . urlencode($intern['slug']))) ?>" class="btn btn-outline-primary btn-sm align-self-start px-4">Apply Now <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Company Services -->
<section class="th-section th-section-light">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:680px;">
      <span class="th-section-label">Our Services</span>
      <h2 class="fw-bold mb-2">Technology Services for Modern Organizations</h2>
      <p class="text-secondary mb-0">Partner with our engineering team for reliable websites, custom platforms, mobile apps, and strategic consulting.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($services as $svc): ?>
        <div class="col-md-6 col-lg-4 th-fade-up">
          <div class="th-card h-100 p-4">
            <div class="th-icon-box mb-3"><i class="bi <?= e($svc['icon'] ?: 'bi-laptop') ?>"></i></div>
            <h5 class="fw-bold mb-2"><?= e($svc['title']) ?></h5>
            <p class="text-secondary small mb-3"><?= e($svc['short_description']) ?></p>
            <a href="<?= e(url('services.php#enquiry-form')) ?>" class="text-primary fw-semibold small text-decoration-none">Request a Quote <i class="bi bi-arrow-right ms-1"></i></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Testimonials -->
<?php if (!empty($testimonials)): ?>
<section class="th-section">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:640px;">
      <span class="th-section-label">Testimonials</span>
      <h2 class="fw-bold mb-2">Trusted by Learners &amp; Business Clients</h2>
      <p class="text-secondary mb-0">Verified feedback approved by the TechnoHacks team.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($testimonials as $t): ?>
        <div class="col-md-4 th-fade-up">
          <div class="th-card h-100 p-4 d-flex flex-column">
            <div class="th-testimonial-stars mb-2">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="bi <?= $s <= (int)$t['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
              <?php endfor; ?>
            </div>
            <p class="text-secondary small flex-grow-1 fst-italic">"<?= e($t['content']) ?>"</p>
            <div class="border-top pt-3 mt-2">
              <div class="fw-bold text-dark small"><?= e($t['author_name']) ?></div>
              <div class="text-muted" style="font-size:0.78rem;"><?= e($t['author_role']) ?><?= $t['company_or_college'] ? ' · ' . e($t['company_or_college']) : '' ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="<?= e(url('testimonials.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-4">View All Testimonials</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FAQ Section -->
<?php if (!empty($faqs)): ?>
<section class="th-section th-section-light">
  <div class="container">
    <div class="row g-5 align-items-start">
      <div class="col-lg-4">
        <span class="th-section-label">FAQ</span>
        <h2 class="fw-bold mb-3">Frequently Asked Questions</h2>
        <p class="text-secondary mb-4">Quick answers about course enrollment, internships, certificates, LMS access, and client project enquiries.</p>
        <a href="<?= e(url('faq.php')) ?>" class="btn btn-outline-primary btn-sm px-4">Browse All FAQs</a>
      </div>
      <div class="col-lg-8">
        <div class="accordion th-accordion" id="homeFaq">
          <?php foreach ($faqs as $idx => $faq): ?>
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button<?= $idx > 0 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= (int)$faq['id'] ?>">
                  <?= e($faq['question']) ?>
                </button>
              </h2>
              <div id="faq<?= (int)$faq['id'] ?>" class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>" data-bs-parent="#homeFaq">
                <div class="accordion-body text-secondary small"><?= nl2br(e($faq['answer'])) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Leadership / Founder & CEO -->
<section class="th-section">
  <div class="container">
    <div class="th-card p-4 p-md-5 border-0 shadow-sm" style="background:linear-gradient(135deg,#F8FAFC 0%,#EFF6FF 100%);">
      <div class="row align-items-center g-4">
        <div class="col-md-auto text-center">
          <img src="<?= e(url('assets/images/founder.jpg')) ?>" alt="<?= e(get_setting('company_founder', 'Sandip Gavit')) ?> — Founder &amp; CEO" class="rounded-circle shadow" style="width:124px;height:124px;object-fit:cover;object-position:center 18%;border:4px solid #fff;">
        </div>
        <div class="col-md">
          <span class="th-section-label mb-2">Leadership</span>
          <h3 class="fw-bold mb-1"><?= e(get_setting('company_founder', 'Sandip Gavit')) ?></h3>
          <div class="text-primary fw-semibold small mb-2"><?= e(get_setting('company_founder_role', 'Founder & CEO')) ?> · <?= e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) ?> (<?= e(get_setting('company_brand', 'TechnoHacks EduTech')) ?>)</div>
          <p class="text-secondary small mb-0">Leading TechnoHacks since <?= e(get_setting('company_founded', '2021')) ?> from Nashik, Maharashtra with a mission to empower students and businesses through technology education, practical experience, and innovative digital solutions — <em>Let's Grow Together</em>.</p>
        </div>
        <div class="col-md-auto text-md-end">
          <a href="<?= e(url('about.php')) ?>" class="btn btn-outline-primary btn-sm px-4">Company Profile <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Call to Action Band -->
<section class="th-section">
  <div class="container">
    <div class="th-cta-band">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <h2 class="fw-bold mb-2">Ready to Upskill, Intern, or Launch Your Next Software Project?</h2>
          <p class="text-white-50 mb-0">Join TechnoHacks Solutions Pvt. Ltd. as a learner, apply for mentored internships, or connect with our delivery team for custom digital solutions.</p>
        </div>
        <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
          <a href="<?= e(url('register.php')) ?>" class="btn btn-light fw-bold text-primary px-4">Get Started Free</a>
          <a href="<?= e(url('contact.php')) ?>" class="btn btn-th-outline px-4">Contact Us</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
