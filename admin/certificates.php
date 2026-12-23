<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Certificates Administration';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'revoke') {
    require_csrf();
    $cid = (int)($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE certificates SET status = 'revoked' WHERE id = ?")->execute([$cid]);
    log_activity('certificate_revoked', 'certificate', $cid, 'Certificate revoked by admin.');
    set_flash('warning', 'Certificate revoked.');
    redirect('admin/certificates.php');
}

$certs = $pdo->query('SELECT * FROM certificates ORDER BY issue_date DESC')->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Issued Certificates (<?= count($certs) ?>)</h6><a href="<?= e(url('employee/certificates.php')) ?>" class="btn btn-sm btn-primary">Issue Eligible Certificates</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Certificate ID</th><th>Student</th><th>Course</th><th>Issued</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($certs)): ?><tr><td colspan="6" class="text-center text-muted py-4">No certificates issued yet.</td></tr>
        <?php else: foreach ($certs as $c): ?>
          <tr>
            <td class="fw-bold small"><?= e($c['certificate_code']) ?></td>
            <td class="small"><?= e($c['student_name_snapshot']) ?></td>
            <td class="small"><?= e($c['course_name_snapshot']) ?></td>
            <td class="small"><?= e(format_date($c['issue_date'])) ?></td>
            <td><?= status_badge($c['status']) ?></td>
            <td>
              <a href="<?= e(url('certificates/generate.php?id=' . (int)$c['id'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">View</a>
              <?php if ($c['status'] === 'issued'): ?>
                <form method="post" class="d-inline" data-confirm="Revoke this certificate?"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Revoke</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
