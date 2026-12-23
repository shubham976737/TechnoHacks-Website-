<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'About Us';

$team = db()->query(
    "SELECT u.full_name, u.avatar, ep.designation, ep.department, ep.specialization, ep.bio
     FROM employee_profiles ep
     JOIN users u ON u.id = ep.user_id
     WHERE u.is_active = 1 AND ep.show_on_team = 1 AND ep.employment_status = 'active'
     ORDER BY ep.joining_date ASC, u.full_name ASC
     LIMIT 8"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3"><?= e(get_setting('company_brand', 'TechnoHacks EduTech')) ?> · Founded <?= e(get_setting('company_founded', '2021')) ?></span>
    <h1 class="display-5 mb-2">About <?= e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) ?></h1>
    <p class="lead text-white-50 mb-0" style="max-width:760px;"><?= e(get_setting('company_tagline', "Let's Grow Together")) ?> — <?= e(get_setting('company_industry', 'IT Services, Software Development & Technology Training')) ?></p>
  </div>
</section>

<section class="th-section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6">
        <span class="th-section-label">Company Profile</span>
        <h2 class="fw-bold mb-3">Empowering Students &amp; Businesses Through Technology</h2>
        <p class="text-secondary"><?= nl2br(e(get_setting('about_intro'))) ?></p>
        <div class="row g-2 small mb-3">
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Brand:</strong> <?= e(get_setting('company_brand', 'TechnoHacks EduTech')) ?></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Founded:</strong> <?= e(get_setting('company_founded', '2021')) ?></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Founder &amp; CEO:</strong> <?= e(get_setting('company_founder', 'Sandip Gavit')) ?></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>CIN:</strong> <?= e(get_setting('company_cin', 'U62099MH2024PTC424756')) ?></div></div>
          <div class="col-12"><div class="p-2 px-3 bg-light rounded border"><strong>Industry:</strong> <?= e(get_setting('company_industry', 'IT Services, IT Consulting, Software Development & Technology Training')) ?></div></div>
          <div class="col-12"><div class="p-2 px-3 bg-light rounded border"><strong>Headquarters:</strong> <?= e(get_setting('company_address', '10, 2nd Floor, Devikrupa Apartment, Vidya Vikas Circle, Gangapur Road, Nashik, Maharashtra 422005, India')) ?></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Certifications:</strong> ISO-Certified · AICTE Internships</div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Hours:</strong> <?= e(get_setting('working_hours', 'Mon – Sat, 10 AM – 5 PM')) ?></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Website:</strong> <a href="<?= e(get_setting('company_official_website', 'https://technohacks.co.in/')) ?>" target="_blank" rel="noopener">technohacks.co.in</a></div></div>
          <div class="col-sm-6"><div class="p-2 px-3 bg-light rounded border"><strong>Internships:</strong> <a href="mailto:<?= e(get_setting('internship_email', 'internships@technohacks.co.in')) ?>"><?= e(get_setting('internship_email', 'internships@technohacks.co.in')) ?></a></div></div>
        </div>
        <div class="row g-3 mt-1">
          <div class="col-sm-6">
            <div class="p-3 bg-light rounded-3 border h-100">
              <div class="fw-bold text-primary mb-1"><i class="bi bi-bullseye me-1"></i>Our Mission</div>
              <p class="small text-secondary mb-0"><?= e(get_setting('about_mission')) ?></p>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="p-3 bg-light rounded-3 border h-100">
              <div class="fw-bold text-primary mb-1"><i class="bi bi-eye me-1"></i>Our Vision</div>
              <p class="small text-secondary mb-0"><?= e(get_setting('about_vision')) ?></p>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="th-card p-4 p-lg-5" style="background:linear-gradient(145deg,#0B1220 0%,#14233F 100%);color:#fff;border:none;">
          <h4 class="text-white fw-bold mb-4">Company Focus</h4>
          <div class="row g-3 mb-4">
            <?php
            $focusAreas = [
                ['bi-mortarboard', 'Technology Education'],
                ['bi-code-slash', 'Software & Website Dev'],
                ['bi-shield-lock', 'Cybersecurity'],
                ['bi-megaphone', 'Digital Marketing'],
                ['bi-easel', 'Corporate IT Training'],
                ['bi-briefcase', 'Project-Based Internships'],
                ['bi-graph-up-arrow', 'Career Development'],
                ['bi-diagram-3', 'Business Consultancy'],
            ];
            foreach ($focusAreas as [$icon, $d]): ?>
              <div class="col-sm-6">
                <div class="d-flex gap-2 align-items-center p-2 rounded-3" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);">
                  <div class="rounded-2 bg-primary bg-opacity-25 text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;">
                    <i class="bi <?= e($icon) ?>"></i>
                  </div>
                  <div class="fw-semibold text-white small"><?= e($d) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="row g-2 text-center pt-2 border-top border-white border-opacity-10">
            <div class="col-4"><div class="fs-4 fw-bold text-info">10,000+</div><div class="small text-white-50">Students Trained</div></div>
            <div class="col-4"><div class="fs-4 fw-bold text-info">75+</div><div class="small text-white-50">Projects Done</div></div>
            <div class="col-4"><div class="fs-4 fw-bold text-info">100+</div><div class="small text-white-50">Happy Clients</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:640px;">
      <span class="th-section-label">Why Choose TechnoHacks?</span>
      <h2 class="fw-bold">Let's Grow Together</h2>
    </div>
    <div class="row g-4">
      <?php
      $values = [
          ['bi-person-check', 'No Tech Background Needed', 'Selected programs are beginner-friendly with no technical background required.'],
          ['bi-person-workspace', 'Industry-Experienced Trainers', 'Guided by experienced engineers and practitioners.'],
          ['bi-calendar-week', 'Flexible Class Schedules', 'Learn on schedules designed around your college or work commitments.'],
          ['bi-laptop', 'Practical Training', 'Hands-on tasks, real projects, daily quizzes, and mentor reviews.'],
          ['bi-graph-up-arrow', 'Latest Industry Trends', 'Curriculum aligned with current technologies and market expectations.'],
          ['bi-bullseye', 'Personalized Training', 'Focused feedback and mentorship tailored to your learning goals.'],
          ['bi-sliders', 'Customized Training Programs', 'Tailored batches and corporate training programs for teams and groups.'],
          ['bi-cash-coin', 'Affordable Pricing', 'Accessible tracks starting free or ₹399 with group discounts available.'],
          ['bi-headset', 'Continuous Support & Guidance', 'Ongoing academic, career, and portal support throughout your journey.'],
      ];
      foreach ($values as [$icon, $title, $desc]): ?>
        <div class="col-md-6 col-lg-4">
          <div class="th-card h-100 p-4 text-center">
            <div class="th-icon-box mx-auto mb-3"><i class="bi <?= e($icon) ?>"></i></div>
            <h5 class="fw-bold mb-2"><?= e($title) ?></h5>
            <p class="small text-secondary mb-0"><?= e($desc) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="th-section">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:640px;">
      <span class="th-section-label">Leadership</span>
      <h2 class="fw-bold">Meet Our Founder &amp; CEO</h2>
    </div>
    <div class="row justify-content-center mb-4">
      <div class="col-md-8 col-lg-5">
        <div class="th-card p-4 p-md-5 text-center">
          <img src="<?= e(url('assets/images/founder.jpg')) ?>" alt="<?= e(get_setting('company_founder', 'Sandip Gavit')) ?> — Founder &amp; CEO" class="rounded-circle shadow-sm mx-auto mb-3 d-block" style="width:168px;height:168px;object-fit:cover;object-position:center 18%;border:4px solid rgba(37,99,235,0.2);">
          <h4 class="fw-bold mb-1"><?= e(get_setting('company_founder', 'Sandip Gavit')) ?></h4>
          <div class="text-primary fw-semibold small mb-3"><?= e(get_setting('company_founder_role', 'Founder & CEO')) ?> · <?= e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) ?></div>
          <p class="small text-secondary mb-0">Leading TechnoHacks EduTech since <?= e(get_setting('company_founded', '2021')) ?> from <?= e(get_setting('company_address', 'Nashik, Maharashtra, India')) ?> with a mission to empower students and businesses through technology education, practical experience, and innovative digital solutions.</p>
        </div>
      </div>
    </div>

    <?php if (!empty($team)): ?>
      <div class="text-center mx-auto mb-4 mt-5" style="max-width:640px;">
        <span class="th-section-label">Our Team</span>
        <h3 class="fw-bold">Meet the People Behind TechnoHacks</h3>
      </div>
      <div class="row g-4">
        <?php foreach ($team as $m): ?>
          <div class="col-md-6 col-lg-3">
            <div class="th-card h-100 p-4 text-center">
              <img src="<?= e(avatar_url($m['avatar'])) ?>" alt="<?= e($m['full_name']) ?>" width="88" height="88" class="th-avatar mx-auto mb-3">
              <h6 class="fw-bold mb-1"><?= e($m['full_name']) ?></h6>
              <div class="small text-primary fw-semibold mb-1"><?= e($m['designation'] ?: 'Team Member') ?></div>
              <div class="text-muted mb-2" style="font-size:0.78rem;"><?= e($m['department']) ?></div>
              <?php if ($m['bio']): ?>
                <p class="small text-secondary mb-0"><?= e(mb_substr($m['bio'], 0, 110)) ?></p>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Life at TechnoHacks Gallery -->
<section class="th-section th-section-light" id="gallery">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:660px;">
      <span class="th-section-label">Life at TechnoHacks</span>
      <h2 class="fw-bold mb-2">Our Nashik Office, Training &amp; Moments</h2>
      <p class="text-secondary mb-0">Real classrooms, hands-on workshops, internship cohorts, and certificate celebrations at TechnoHacks EduTech.</p>
    </div>
    <?php
    $galleryItems = [
        ['batch-group.webp', 'Student Cohort & Team', 'Our vibrant internship and training community at the Nashik center.', 'col-lg-6'],
        ['training-session.webp', 'Interactive Live Session', 'Guided lectures and real-time demos inside our smart classroom.', 'col-lg-6'],
        ['certificates.jpg', 'Certificate Distribution', 'Interns proudly receiving verifiable TechnoHacks completion certificates.', 'col-md-4'],
        ['practical-workshop.jpg', 'Hands-On Practical Lab', 'Mentors supporting learners during live cybersecurity & Linux labs.', 'col-md-4'],
        ['office.webp', 'Nashik Training Workspace', 'Dedicated training lab and collaboration space at Gangapur Road, Nashik.', 'col-md-4'],
    ];
    ?>
    <div class="row g-4">
      <?php foreach ($galleryItems as $idx => [$file, $caption, $sub, $col]): ?>
        <div class="<?= e($col) ?> th-fade-up">
          <div class="th-card h-100 overflow-hidden" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#galModal<?= $idx ?>">
            <div style="overflow:hidden;height:<?= str_contains($col, 'col-lg-6') ? '300px' : '240px' ?>;">
              <img src="<?= e(url('assets/images/gallery/' . $file)) ?>" alt="<?= e($caption) ?>" class="w-100 h-100" style="object-fit:cover;object-position:center 25%;transition:transform 0.35s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
            </div>
            <div class="p-3">
              <div class="fw-bold small text-dark"><?= e($caption) ?></div>
              <div class="text-muted" style="font-size:0.78rem;"><?= e($sub) ?></div>
            </div>
          </div>
        </div>
        <div class="modal fade" id="galModal<?= $idx ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 overflow-hidden rounded-4">
              <div class="modal-header border-0 py-2 px-3">
                <h6 class="modal-title fw-bold mb-0"><?= e($caption) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body p-0 bg-dark text-center">
                <img src="<?= e(url('assets/images/gallery/' . $file)) ?>" alt="<?= e($caption) ?>" class="img-fluid" style="max-height:78vh;object-fit:contain;">
              </div>
              <div class="modal-footer border-0 py-2 px-3 justify-content-start small text-secondary"><?= e($sub) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
