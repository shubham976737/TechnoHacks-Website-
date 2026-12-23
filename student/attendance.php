<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'My Attendance';
$pdo = db();

$sumStmt = $pdo->prepare(
    "SELECT c.id, c.title,
        COUNT(a.id) AS total_days,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS present_days,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
        SUM(CASE WHEN a.status IN ('late','excused') THEN 1 ELSE 0 END) AS other_days
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     LEFT JOIN attendance a ON a.course_id = c.id AND a.student_id = e.student_id
     WHERE e.student_id = ?
     GROUP BY c.id, c.title
     ORDER BY c.title"
);
$sumStmt->execute([$user['id']]);
$summaries = $sumStmt->fetchAll();

$hStmt = $pdo->prepare(
    "SELECT a.*, c.title AS course_title, cb.batch_name
     FROM attendance a
     JOIN courses c ON c.id = a.course_id
     LEFT JOIN course_batches cb ON cb.id = a.batch_id
     WHERE a.student_id = ?
     ORDER BY a.attendance_date DESC
     LIMIT 100"
);
$hStmt->execute([$user['id']]);
$history = $hStmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="row g-3 mb-4">
  <?php if (empty($summaries)): ?>
    <div class="col-12"><div class="th-panel p-4 text-center text-muted small">Enroll in a course to track attendance.</div></div>
  <?php else: foreach ($summaries as $s):
    $tot = (int)$s['total_days'];
    $attended = (int)$s['present_days'] + (int)$s['other_days'];
    $pct = $tot > 0 ? round(($attended / $tot) * 100, 1) : 0;
  ?>
    <div class="col-md-6 col-xl-4">
      <div class="th-kpi-card">
        <div class="fw-bold small mb-2"><?= e($s['title']) ?></div>
        <div class="d-flex justify-content-between align-items-end mb-2">
          <div class="fs-3 fw-bold <?= $pct >= 75 ? 'text-success' : ($tot > 0 ? 'text-danger' : 'text-muted') ?>"><?= $pct ?>%</div>
          <div class="small text-muted"><?= $attended ?> / <?= $tot ?> classes</div>
        </div>
        <div class="progress mb-2" style="height:7px;"><div class="progress-bar <?= $pct >= 75 ? 'bg-success' : 'bg-danger' ?>" style="width:<?= $pct ?>%"></div></div>
        <div class="d-flex justify-content-between small text-muted">
          <span>Present: <strong class="text-success"><?= (int)$s['present_days'] ?></strong></span>
          <span>Absent: <strong class="text-danger"><?= (int)$s['absent_days'] ?></strong></span>
          <span>Late/Exc: <strong><?= (int)$s['other_days'] ?></strong></span>
        </div>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Attendance History (Read-Only)</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Date</th><th>Course</th><th>Batch</th><th>Status</th><th>Remarks</th></tr></thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No attendance records marked yet.</td></tr>
        <?php else: foreach ($history as $h): ?>
          <tr>
            <td class="fw-semibold small"><?= e(format_date($h['attendance_date'])) ?></td>
            <td class="small"><?= e($h['course_title']) ?></td>
            <td class="small"><?= e($h['batch_name'] ?: 'General') ?></td>
            <td><?= status_badge($h['status']) ?></td>
            <td class="small text-secondary"><?= e($h['remarks'] ?: '—') ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
