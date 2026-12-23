<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'My Certificates';
$pdo = db();

$cStmt = $pdo->prepare('SELECT * FROM certificates WHERE student_id = ? ORDER BY issue_date DESC');
$cStmt->execute([$user['id']]);
$certs = $cStmt->fetchAll();

$eStmt = $pdo->prepare("SELECT e.course_id, c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND e.status IN ('active','completed')");
$eStmt->execute([$user['id']]);
$enrollments = $eStmt->fetchAll();

$issuedCourseIds = array_column($certs, 'course_id');

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-award text-primary me-2"></i>Issued Certificates</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Certificate ID</th><th>Course</th><th>Issue Date</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($certs)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No certificates have been issued yet. Complete the eligibility requirements below.</td></tr>
        <?php else: foreach ($certs as $c): ?>
          <tr>
            <td class="fw-bold"><?= e($c['certificate_code']) ?></td>
            <td><?= e($c['course_name_snapshot']) ?></td>
            <td class="small"><?= e(format_date($c['issue_date'])) ?></td>
            <td><?= status_badge($c['status']) ?></td>
            <td>
              <?php if ($c['status'] === 'issued'): ?>
                <a href="<?= e(url('certificates/generate.php?id=' . (int)$c['id'])) ?>" target="_blank" class="btn btn-sm btn-primary py-0"><i class="bi bi-printer me-1"></i>View / Print</a>
                <a href="<?= e(url('verify-certificate.php?code=' . urlencode($c['certificate_code']))) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0">Verify</a>
              <?php else: ?><span class="text-muted small">Unavailable</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Eligibility Status by Course</h6></div>
  <div class="th-panel-body">
    <?php if (empty($enrollments)): ?>
      <div class="text-muted small">You are not enrolled in any courses yet.</div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($enrollments as $en):
          $m = calculate_student_course_metrics((int)$user['id'], (int)$en['course_id']);
          $issued = in_array($en['course_id'], $issuedCourseIds, false);
        ?>
          <div class="col-md-6">
            <div class="border rounded-3 p-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fw-bold small"><?= e($en['title']) ?></div>
                <?php if ($issued): ?><span class="badge bg-success">Issued</span>
                <?php elseif ($m['eligible']): ?><span class="badge bg-info text-dark">Eligible — Awaiting Approval</span>
                <?php else: ?><span class="badge bg-warning-subtle text-warning">Requirements Pending</span><?php endif; ?>
              </div>
              <ul class="list-unstyled small mb-0 d-grid gap-1">
                <li><i class="bi <?= $m['att_ok'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?> me-2"></i>Attendance: <?= $m['attendance_percent'] ?>% / <?= $m['req_attendance'] ?>% required</li>
                <li><i class="bi <?= $m['quiz_ok'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?> me-2"></i>Quiz Average: <?= $m['quiz_avg'] ?>% / <?= $m['req_quiz_avg'] ?>% required</li>
                <li><i class="bi <?= $m['asg_ok'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?> me-2"></i>Assignments: <?= $m['submitted_assignments'] ?> / <?= $m['req_assignments'] ?> required</li>
              </ul>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
