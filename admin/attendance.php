<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Attendance & Audit Trail';
$pdo = db();

$recent = $pdo->query("SELECT a.*, u.full_name, c.title AS course_title FROM attendance a JOIN users u ON u.id=a.student_id JOIN courses c ON c.id=a.course_id ORDER BY a.attendance_date DESC LIMIT 50")->fetchAll();
$audits = $pdo->query("SELECT aa.*, u.full_name AS student_name, m.full_name AS changed_by_name, c.title AS course_title FROM attendance_audit aa JOIN users u ON u.id=aa.student_id LEFT JOIN users m ON m.id=aa.changed_by JOIN courses c ON c.id=aa.course_id ORDER BY aa.changed_at DESC LIMIT 30")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Recent Attendance Records</h6><a href="<?= e(url('employee/attendance.php')) ?>" class="btn btn-sm btn-primary">Mark / Edit Attendance</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Date</th><th>Student</th><th>Course</th><th>Status</th><th>Remarks</th></tr></thead>
      <tbody>
        <?php if (empty($recent)): ?><tr><td colspan="5" class="text-center text-muted py-4">No attendance records yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
          <tr><td class="small fw-semibold"><?= e(format_date($r['attendance_date'])) ?></td><td class="small"><?= e($r['full_name']) ?></td><td class="small"><?= e($r['course_title']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small text-muted"><?= e($r['remarks'] ?: '—') ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Attendance Correction Audit Log</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>When</th><th>Student</th><th>Course</th><th>Date</th><th>Change</th><th>Reason</th><th>By</th></tr></thead>
      <tbody>
        <?php if (empty($audits)): ?><tr><td colspan="7" class="text-center text-muted py-4">No corrections recorded yet.</td></tr>
        <?php else: foreach ($audits as $a): ?>
          <tr><td class="small"><?= e(format_datetime($a['changed_at'])) ?></td><td class="small"><?= e($a['student_name']) ?></td><td class="small"><?= e($a['course_title']) ?></td><td class="small"><?= e(format_date($a['attendance_date'])) ?></td><td class="small"><span class="text-danger"><?= e($a['old_status']) ?></span> &rarr; <span class="text-success fw-semibold"><?= e($a['new_status']) ?></span></td><td class="small"><?= e($a['reason'] ?: '—') ?></td><td class="small"><?= e($a['changed_by_name'] ?: 'Staff') ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
