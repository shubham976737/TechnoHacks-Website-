<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Internships';

$pdo = db();
$search = clean_str($_GET['q'] ?? '', 120);
$mode = clean_str($_GET['mode'] ?? '', 30);

$where = ["status = 'active'"];
$params = [];
if ($search !== '') {
    $where[] = '(title LIKE ? OR department LIKE ? OR technology LIKE ? OR description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($mode, ['remote', 'onsite', 'hybrid'], true)) {
    $where[] = 'mode = ?';
    $params[] = $mode;
}
$whereSql = implode(' AND ', $where);

$cStmt = $pdo->prepare("SELECT COUNT(*) FROM internship_programs WHERE {$whereSql}");
$cStmt->execute($params);
$pg = paginate((int)$cStmt->fetchColumn(), 12);

$stmt = $pdo->prepare(
    "SELECT * FROM internship_programs WHERE {$whereSql}
     ORDER BY is_featured DESC, created_at DESC
     LIMIT {$pg['per_page']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$internships = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">AICTE-Approved Structure · Career Opportunities</span>
    <h1 class="display-5 mb-2">Internship Programs</h1>
    <p class="lead text-white-50 mb-0">Build portfolio-worthy projects across 21 IT &amp; business domains with offer letters, LOR, LMS portal access, and verifiable certificates.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <!-- 3 Official Internship Program Types -->
    <div class="row g-4 mb-5">
      <div class="col-lg-4">
        <div class="th-card h-100 p-4">
          <span class="badge bg-success-subtle text-success rounded-pill mb-2">Free Registration · 1 Month</span>
          <h5 class="fw-bold mb-2">Project-Based Internship</h5>
          <ul class="list-unstyled small text-secondary d-grid gap-1 mb-0">
            <li><i class="bi bi-check2 text-primary me-1"></i>Dedicated internship portal</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Live mentorship support</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Real-world project tasks</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Verifiable certificates &amp; placement prep</li>
          </ul>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="th-card h-100 p-4 border-primary">
          <span class="badge bg-primary text-white rounded-pill mb-2">Starts at ₹399 · 15 Days – 6 Months</span>
          <h5 class="fw-bold mb-2">Customized Internship</h5>
          <ul class="list-unstyled small text-secondary d-grid gap-1 mb-0">
            <li><i class="bi bi-check2 text-primary me-1"></i>Online &amp; offline modes, flexible schedule</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Separate batches &amp; optional training</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Certificates and documentation</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Group discounts available</li>
          </ul>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="th-card h-100 p-4">
          <span class="badge bg-info-subtle text-info-emphasis rounded-pill mb-2">Nashik · 6 Months</span>
          <h5 class="fw-bold mb-2">Offline Internship</h5>
          <ul class="list-unstyled small text-secondary d-grid gap-1 mb-0">
            <li><i class="bi bi-check2 text-primary me-1"></i>Interview-based selection</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Free training as advertised</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Performance-based stipend</li>
            <li><i class="bi bi-check2 text-primary me-1"></i>Performance-based job offer opportunities</li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Internship Benefits & Process -->
    <div class="row g-4 mb-5">
      <div class="col-lg-5">
        <div class="th-card h-100 p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-gift text-primary me-2"></i>Internship Benefits</h5>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach (['Official Offer Letter','Verifiable Internship Certificate','Letter of Recommendation','Project Presentation (PPT)','Internship Report','Mentorship','Placement & Career Guidance','Real-World Project Experience','Internship Portal Access','Certificate Verification'] as $ben): ?>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold"><?= e($ben) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="th-card h-100 p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-signpost-split text-primary me-2"></i>7-Step Internship Process</h5>
          <div class="row g-2 small">
            <?php foreach ([
              ['1. Registration', 'Fill in the online application and select your domain.'],
              ['2. Onboarding', 'Attend orientation covering tasks, tools, and timelines.'],
              ['3. Portal Access', 'Receive access to the dedicated internship portal.'],
              ['4. Task Completion', 'Complete structured project-based tasks.'],
              ['5. Attendance', 'Maintain daily attendance inside the portal.'],
              ['6. Mentor Review', 'Submit projects for feedback and verification.'],
              ['7. Certification', 'Receive certificate, LOR, and report after completion.'],
            ] as [$step, $desc]): ?>
              <div class="col-md-6"><div class="p-2 bg-light rounded border h-100"><strong class="text-dark"><?= e($step) ?>:</strong> <span class="text-secondary"><?= e($desc) ?></span></div></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <h3 class="fw-bold mb-3">Explore All Internship Domains</h3>
    <form method="get" class="th-card p-3 p-md-4 mb-4">
      <div class="row g-3 align-items-end">
        <div class="col-md-7">
          <label class="form-label small fw-semibold">Search Internships</label>
          <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search by role, department, or technology...">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Work Mode</label>
          <select name="mode" class="form-select">
            <option value="">All Modes</option>
            <option value="remote"<?= $mode === 'remote' ? ' selected' : '' ?>>Remote</option>
            <option value="hybrid"<?= $mode === 'hybrid' ? ' selected' : '' ?>>Hybrid</option>
            <option value="onsite"<?= $mode === 'onsite' ? ' selected' : '' ?>>Onsite</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-th-primary w-100">Filter</button>
          <a href="<?= e(url('internships.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
      </div>
    </form>

    <?php if (empty($internships)): ?>
      <div class="th-card p-5 text-center text-secondary">No active internship opportunities match your search.</div>
    <?php else: ?>
      <div class="row g-4 mb-4">
        <?php foreach ($internships as $i): ?>
          <div class="col-md-6">
            <div class="th-card h-100 p-4 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                <span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($i['department']) ?></span>
                <span class="badge bg-success-subtle text-success rounded-pill text-capitalize"><?= e($i['mode']) ?></span>
              </div>
              <h5 class="fw-bold mb-2"><?= e($i['title']) ?></h5>
              <p class="small text-secondary flex-grow-1"><?= e(mb_substr(strip_tags((string)$i['description']), 0, 160)) ?>...</p>
              <div class="row g-2 small text-muted mb-3">
                <div class="col-6"><i class="bi bi-clock text-primary me-1"></i><?= e($i['duration']) ?></div>
                <div class="col-6"><i class="bi bi-people text-primary me-1"></i><?= (int)$i['max_positions'] ?> Positions</div>
                <div class="col-12"><i class="bi bi-tools text-primary me-1"></i><?= e($i['skills_required'] ?: $i['technology']) ?></div>
                <?php if ($i['application_deadline']): ?>
                  <div class="col-12"><i class="bi bi-calendar-event text-danger me-1"></i>Apply before: <strong><?= e(format_date($i['application_deadline'])) ?></strong></div>
                <?php endif; ?>
              </div>
              <a href="<?= e(url('internship-details.php?slug=' . urlencode($i['slug']))) ?>" class="btn btn-th-primary btn-sm align-self-start px-4">View Details &amp; Apply</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?= render_pagination($pg) ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
