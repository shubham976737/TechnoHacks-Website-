<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Executive Dashboard';
$pdo = db();

$kpi = [
    'total_students'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'student'")->fetchColumn(),
    'active_students'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'student' AND is_active = 1")->fetchColumn(),
    'total_employees'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type IN ('employee','admin')")->fetchColumn(),
    'active_employees' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type IN ('employee','admin') AND is_active = 1")->fetchColumn(),
    'total_courses'    => (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
    'active_courses'   => (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'published' AND is_active = 1")->fetchColumn(),
    'internships'      => (int)$pdo->query("SELECT COUNT(*) FROM internship_programs WHERE status = 'active'")->fetchColumn(),
    'pending_apps'     => (int)$pdo->query("SELECT (SELECT COUNT(*) FROM course_registrations WHERE status='pending') + (SELECT COUNT(*) FROM internship_applications WHERE status='pending')")->fetchColumn(),
    'enrollments'      => (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status IN ('active','completed')")->fetchColumn(),
    'total_enquiries'  => (int)$pdo->query("SELECT COUNT(*) FROM client_enquiries")->fetchColumn(),
    'new_enquiries'    => (int)$pdo->query("SELECT COUNT(*) FROM client_enquiries WHERE status = 'new'")->fetchColumn(),
    'active_enquiries' => (int)$pdo->query("SELECT COUNT(*) FROM client_enquiries WHERE status IN ('new','under_review','contacted','quotation_sent')")->fetchColumn(),
    'certificates'     => (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'issued'")->fetchColumn(),
];

$enqBreakdown = $pdo->query("SELECT status, COUNT(*) AS cnt FROM client_enquiries GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$recentLogs = $pdo->query("SELECT al.*, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT 8")->fetchAll();
$recentEnq = $pdo->query("SELECT id, reference_no, full_name, project_title, status, created_at FROM client_enquiries ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recentRegs = $pdo->query("SELECT cr.id, u.full_name, c.title, cr.status, cr.created_at FROM course_registrations cr JOIN users u ON u.id=cr.student_id JOIN courses c ON c.id=cr.course_id ORDER BY cr.created_at DESC LIMIT 5")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3 mb-4">
  <?php
  $cards = [
      ['Students', $kpi['total_students'], $kpi['active_students'] . ' active', 'bi-mortarboard', 'primary'],
      ['Employees', $kpi['total_employees'], $kpi['active_employees'] . ' active', 'bi-person-badge', 'info'],
      ['Courses', $kpi['total_courses'], $kpi['active_courses'] . ' published', 'bi-book', 'success'],
      ['Active Internships', $kpi['internships'], 'Open programs', 'bi-briefcase', 'warning'],
      ['Pending Applications', $kpi['pending_apps'], 'Courses + Internships', 'bi-hourglass-split', 'danger'],
      ['Total Enrollments', $kpi['enrollments'], 'Active / Completed', 'bi-journal-check', 'primary'],
      ['Client Enquiries', $kpi['total_enquiries'], $kpi['new_enquiries'] . ' new · ' . $kpi['active_enquiries'] . ' active', 'bi-inbox', 'info'],
      ['Certificates Issued', $kpi['certificates'], 'Verified credentials', 'bi-award', 'success'],
  ];
  foreach ($cards as [$label, $val, $sub, $icon, $cls]): ?>
    <div class="col-6 col-xl-3">
      <div class="th-kpi-card d-flex align-items-center gap-3">
        <div class="th-kpi-icon bg-<?= $cls ?>-subtle text-<?= $cls ?>"><i class="bi <?= $icon ?>"></i></div>
        <div>
          <div class="fs-4 fw-bold lh-1"><?= $val ?></div>
          <div class="small fw-semibold text-dark mt-1"><?= e($label) ?></div>
          <div class="text-muted" style="font-size:0.72rem;"><?= e($sub) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="th-panel h-100">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Client Enquiry Pipeline</h6><a href="enquiries.php" class="small text-decoration-none">Open CRM</a></div>
      <div class="th-panel-body">
        <canvas id="enquiryChart" height="125"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="th-panel h-100">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Recent Registrations</h6><a href="registrations.php" class="small text-decoration-none">View all</a></div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentRegs)): ?><div class="p-4 text-center small text-muted">No registrations yet.</div>
        <?php else: foreach ($recentRegs as $r): ?>
          <div class="list-group-item py-2 px-3 d-flex justify-content-between align-items-center gap-2">
            <div><div class="fw-semibold small"><?= e($r['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($r['title']) ?></div></div>
            <?= status_badge($r['status']) ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="th-panel h-100">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Recent Client Enquiries</h6><a href="enquiries.php" class="small text-decoration-none">All</a></div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentEnq)): ?><div class="p-4 text-center small text-muted">No enquiries yet.</div>
        <?php else: foreach ($recentEnq as $e): ?>
          <a href="enquiries.php?view=<?= (int)$e['id'] ?>" class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2">
            <div><div class="fw-semibold small"><?= e($e['reference_no']) ?> — <?= e($e['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($e['project_title']) ?></div></div>
            <?= status_badge($e['status']) ?>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="th-panel h-100">
      <div class="th-panel-header"><h6 class="fw-bold mb-0">Recent Audit Activity</h6><a href="activity-logs.php" class="small text-decoration-none">Full Log</a></div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentLogs)): ?><div class="p-4 text-center small text-muted">No audit activity yet.</div>
        <?php else: foreach ($recentLogs as $l): ?>
          <div class="list-group-item py-2 px-3">
            <div class="d-flex justify-content-between"><span class="fw-semibold small"><?= e($l['action']) ?></span><span class="text-muted" style="font-size:0.72rem;"><?= e(format_datetime($l['created_at'], 'd M, h:i A')) ?></span></div>
            <div class="text-secondary" style="font-size:0.76rem;"><?= e($l['full_name'] ?: 'System') ?> — <?= e($l['description']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const enqCtx = document.getElementById('enquiryChart');
if (enqCtx && typeof Chart !== 'undefined') {
  new Chart(enqCtx, {
    type: 'bar',
    data: {
      labels: ['New', 'Under Review', 'Contacted', 'Quotation Sent', 'Converted', 'On Hold', 'Lost/Cancel'],
      datasets: [{
        label: 'Enquiries',
        data: [
          <?= (int)($enqBreakdown['new'] ?? 0) ?>,
          <?= (int)($enqBreakdown['under_review'] ?? 0) ?>,
          <?= (int)($enqBreakdown['contacted'] ?? 0) ?>,
          <?= (int)($enqBreakdown['quotation_sent'] ?? 0) ?>,
          <?= (int)($enqBreakdown['converted'] ?? 0) ?>,
          <?= (int)($enqBreakdown['on_hold'] ?? 0) ?>,
          <?= (int)($enqBreakdown['closed_lost'] ?? 0) + (int)($enqBreakdown['cancelled'] ?? 0) ?>
        ],
        backgroundColor: ['#38BDF8','#60A5FA','#2563EB','#4F46E5','#10B981','#F59E0B','#94A3B8'],
        borderRadius: 6
      }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
}
</script>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
