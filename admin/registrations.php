<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Course Registrations';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $regId = (int)($_POST['reg_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks = clean_str($_POST['remarks'] ?? '', 500);
    $batchId = (int)($_POST['batch_id'] ?? 0);

    $rStmt = $pdo->prepare('SELECT cr.*, c.title AS course_title FROM course_registrations cr JOIN courses c ON c.id = cr.course_id WHERE cr.id = ? LIMIT 1');
    $rStmt->execute([$regId]);
    $reg = $rStmt->fetch();

    if ($reg && in_array($decision, ['approve', 'reject'], true)) {
        $pdo->beginTransaction();
        if ($decision === 'approve') {
            $chosenBatch = $batchId > 0 ? $batchId : ($reg['preferred_batch_id'] ?: null);
            $pdo->prepare("UPDATE course_registrations SET status = 'approved', remarks = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")
                ->execute([$remarks ?: 'Approved for enrollment.', $user['id'], $regId]);
            $pdo->prepare("INSERT INTO enrollments (student_id, course_id, batch_id, registration_id, status) VALUES (?, ?, ?, ?, 'active') ON DUPLICATE KEY UPDATE batch_id=VALUES(batch_id), status='active'")
                ->execute([$reg['student_id'], $reg['course_id'], $chosenBatch, $regId]);
            create_notification((int)$reg['student_id'], 'Course Registration Approved!', "You are now enrolled in {$reg['course_title']}.", 'success', url('student/materials.php?course_id=' . (int)$reg['course_id']));
            log_activity('registration_approved', 'course_registration', $regId, "Admin approved registration for {$reg['course_title']}");
            set_flash('success', 'Registration approved and student enrolled.');
        } else {
            $pdo->prepare("UPDATE course_registrations SET status = 'rejected', remarks = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")
                ->execute([$remarks ?: 'Registration could not be approved.', $user['id'], $regId]);
            create_notification((int)$reg['student_id'], 'Course Registration Update', "Registration for {$reg['course_title']} was rejected.", 'danger', url('student/courses.php'));
            set_flash('info', 'Registration rejected.');
        }
        $pdo->commit();
        redirect('admin/registrations.php');
    }
}

$statusFilter = clean_str($_GET['status'] ?? '', 30);
$where = in_array($statusFilter, ['pending', 'approved', 'rejected', 'cancelled'], true) ? 'cr.status = ?' : '1=1';
$params = in_array($statusFilter, ['pending', 'approved', 'rejected', 'cancelled'], true) ? [$statusFilter] : [];
$stmt = $pdo->prepare("SELECT cr.*, u.full_name, u.email, c.title AS course_title, cb.batch_name FROM course_registrations cr JOIN users u ON u.id=cr.student_id JOIN courses c ON c.id=cr.course_id LEFT JOIN course_batches cb ON cb.id=cr.preferred_batch_id WHERE {$where} ORDER BY FIELD(cr.status,'pending','approved','rejected','cancelled','archived'), cr.created_at DESC");
$stmt->execute($params);
$regs = $stmt->fetchAll();

$batchesByCourse = [];
foreach ($pdo->query("SELECT id, course_id, batch_name FROM course_batches ORDER BY start_date")->fetchAll() as $b) {
    $batchesByCourse[$b['course_id']][] = $b;
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">All Course Registrations (<?= count($regs) ?>)</h6>
    <div class="d-flex gap-1">
      <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $sv => $sl): ?>
        <a href="?status=<?= e($sv) ?>" class="btn btn-sm <?= $statusFilter === $sv ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e($sl) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Course</th><th>Batch</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($regs)): ?><tr><td colspan="6" class="text-center text-muted py-4">No registrations found.</td></tr>
        <?php else: foreach ($regs as $r): ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($r['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($r['email']) ?></div></td>
            <td class="small fw-semibold"><?= e($r['course_title']) ?></td>
            <td class="small"><?= e($r['batch_name'] ?: 'Any') ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="small"><?= e(format_date($r['created_at'])) ?></td>
            <td>
              <?php if ($r['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-primary py-0" data-bs-toggle="modal" data-bs-target="#ar<?= (int)$r['id'] ?>">Review</button>
                <div class="modal fade" id="ar<?= (int)$r['id'] ?>" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
                  <?= csrf_field() ?><input type="hidden" name="reg_id" value="<?= (int)$r['id'] ?>">
                  <div class="modal-header"><h6 class="modal-title fw-bold">Review Registration</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <p class="small"><strong>Student:</strong> <?= e($r['full_name']) ?><br><strong>Course:</strong> <?= e($r['course_title']) ?></p>
                    <div class="mb-3"><label class="form-label small fw-semibold">Assign Batch</label><select name="batch_id" class="form-select"><option value="">No specific batch</option><?php foreach ($batchesByCourse[$r['course_id']] ?? [] as $b): ?><option value="<?= (int)$b['id'] ?>"<?= (int)$r['preferred_batch_id']===(int)$b['id']?' selected':'' ?>><?= e($b['batch_name']) ?></option><?php endforeach; ?></select></div>
                    <div><label class="form-label small fw-semibold">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
                  </div>
                  <div class="modal-footer"><button name="decision" value="reject" class="btn btn-sm btn-danger">Reject</button><button name="decision" value="approve" class="btn btn-sm btn-success">Approve &amp; Enroll</button></div>
                </form></div></div>
              <?php else: ?><span class="small text-muted"><?= e($r['remarks'] ?: 'Reviewed') ?></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
