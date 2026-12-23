<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Client Enquiries CRM';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $enqId = (int)($_POST['enquiry_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $eStmt = $pdo->prepare('SELECT * FROM client_enquiries WHERE id = ?');
    $eStmt->execute([$enqId]);
    $enq = $eStmt->fetch();
    if ($enq) {
        if ($act === 'update_status') {
            $newStatus = validate_enum($_POST['status'] ?? 'new', ['new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled'], 'new');
            $remarks = clean_str($_POST['remarks'] ?? '', 255);
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE client_enquiries SET status = ? WHERE id = ?')->execute([$newStatus, $enqId]);
            $pdo->prepare('INSERT INTO enquiry_status_history (enquiry_id, old_status, new_status, remarks, changed_by) VALUES (?, ?, ?, ?, ?)')->execute([$enqId, $enq['status'], $newStatus, $remarks ?: null, $user['id']]);
            $pdo->commit();
            log_activity('enquiry_status_changed', 'client_enquiry', $enqId, "{$enq['reference_no']} -> {$newStatus}");
            set_flash('success', 'Enquiry status updated.');
        } elseif ($act === 'assign') {
            $empId = (int)($_POST['employee_id'] ?? 0);
            if ($empId > 0) {
                $pdo->prepare('UPDATE client_enquiries SET assigned_to = ? WHERE id = ?')->execute([$empId, $enqId]);
                $pdo->prepare('INSERT INTO enquiry_assignments (enquiry_id, employee_id, assigned_by) VALUES (?, ?, ?)')->execute([$enqId, $empId, $user['id']]);
                create_notification($empId, 'Enquiry Assigned: ' . $enq['reference_no'], "Project: {$enq['project_title']}", 'info', url('employee/enquiries.php?view=' . $enqId));
                set_flash('success', 'Assigned employee updated.');
            }
        } elseif ($act === 'add_note') {
            $note = clean_str($_POST['note'] ?? '', 2000);
            if ($note !== '') {
                $pdo->prepare('INSERT INTO enquiry_notes (enquiry_id, user_id, note) VALUES (?, ?, ?)')->execute([$enqId, $user['id'], $note]);
                set_flash('success', 'Internal note added.');
            }
        }
        redirect('admin/enquiries.php?view=' . $enqId);
    }
}

$viewId = (int)($_GET['view'] ?? 0);
$viewEnq = null; $notes = []; $history = [];
if ($viewId > 0) {
    $st = $pdo->prepare('SELECT ce.*, s.title AS service_title, u.full_name AS assigned_name FROM client_enquiries ce LEFT JOIN services s ON s.id=ce.service_id LEFT JOIN users u ON u.id=ce.assigned_to WHERE ce.id=?');
    $st->execute([$viewId]);
    $viewEnq = $st->fetch() ?: null;
    if ($viewEnq) {
        $notes = $pdo->query("SELECT n.*, u.full_name FROM enquiry_notes n LEFT JOIN users u ON u.id=n.user_id WHERE n.enquiry_id={$viewId} ORDER BY n.created_at DESC")->fetchAll();
        $history = $pdo->query("SELECT h.*, u.full_name FROM enquiry_status_history h LEFT JOIN users u ON u.id=h.changed_by WHERE h.enquiry_id={$viewId} ORDER BY h.created_at DESC")->fetchAll();
    }
}

$statusFilter = clean_str($_GET['status'] ?? '', 30);
$where = $statusFilter !== '' ? 'ce.status = ?' : '1=1';
$params = $statusFilter !== '' ? [$statusFilter] : [];
$stmt = $pdo->prepare("SELECT ce.*, s.title AS service_title, u.full_name AS assigned_name FROM client_enquiries ce LEFT JOIN services s ON s.id=ce.service_id LEFT JOIN users u ON u.id=ce.assigned_to WHERE {$where} ORDER BY ce.created_at DESC");
$stmt->execute($params);
$enquiries = $stmt->fetchAll();
$employees = $pdo->query("SELECT id, full_name FROM users WHERE user_type IN ('employee','admin') AND is_active=1 ORDER BY full_name")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if ($viewEnq): ?>
  <div class="mb-3"><a href="enquiries.php" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>All Enquiries</a></div>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="th-panel p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div><span class="badge bg-primary-subtle text-primary mb-1"><?= e($viewEnq['reference_no']) ?></span><h5 class="fw-bold mb-0"><?= e($viewEnq['project_title']) ?></h5><div class="small text-muted"><?= e($viewEnq['full_name']) ?> · <?= e($viewEnq['email']) ?> · <?= e($viewEnq['phone']) ?></div></div>
          <?= status_badge($viewEnq['status']) ?>
        </div>
        <div class="small bg-light p-3 rounded mb-3"><strong>Service:</strong> <?= e($viewEnq['service_title'] ?: $viewEnq['service_name_other']) ?> | <strong>Budget:</strong> <?= e($viewEnq['estimated_budget'] ?: '—') ?> | <strong>Timeline:</strong> <?= e($viewEnq['expected_timeline'] ?: '—') ?></div>
        <p class="small text-secondary"><?= nl2br(e($viewEnq['project_description'])) ?></p>
        <?php if ($viewEnq['attachment_path']): ?><a href="<?= e(url('download.php?type=enquiry&id=' . (int)$viewEnq['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip me-1"></i>Download Attachment</a><?php endif; ?>
      </div>
      <div class="th-panel p-4">
        <h6 class="fw-bold mb-3">Internal Notes (Private)</h6>
        <form method="post" class="d-flex gap-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="add_note"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>"><input type="text" name="note" class="form-control form-control-sm" required placeholder="Add private note..."><button class="btn btn-sm btn-primary">Add</button></form>
        <?php foreach ($notes as $n): ?><div class="border-bottom py-2 small"><?= e($n['note']) ?><div class="text-muted" style="font-size:0.74rem;"><?= e($n['full_name'] ?: 'Admin') ?> · <?= e(format_datetime($n['created_at'])) ?></div></div><?php endforeach; ?>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="th-panel p-4 mb-4">
        <h6 class="fw-bold mb-2">Update Status</h6>
        <form method="post" class="d-grid gap-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
          <select name="status" class="form-select form-select-sm"><?php foreach (['new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled'] as $st): ?><option value="<?= $st ?>"<?= $viewEnq['status']===$st?' selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option><?php endforeach; ?></select>
          <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Remarks"><button class="btn btn-sm btn-primary">Update Status</button>
        </form>
        <hr><h6 class="fw-bold mb-2">Assign Employee</h6>
        <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>"><select name="employee_id" class="form-select form-select-sm"><?php foreach ($employees as $em): ?><option value="<?= (int)$em['id'] ?>"<?= (int)$viewEnq['assigned_to']===(int)$em['id']?' selected':'' ?>><?= e($em['full_name']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Assign</button></form>
      </div>
      <div class="th-panel p-4"><h6 class="fw-bold mb-3">Status History</h6><div class="th-timeline small"><?php foreach ($history as $h): ?><div class="th-timeline-item"><div class="fw-semibold"><?= e(ucwords(str_replace('_',' ',$h['new_status']))) ?></div><div class="text-secondary"><?= e($h['remarks'] ?: '') ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($h['full_name'] ?: 'System') ?> · <?= e(format_datetime($h['created_at'])) ?></div></div><?php endforeach; ?></div></div>
    </div>
  </div>
<?php else: ?>
  <div class="th-panel">
    <div class="th-panel-header">
      <h6 class="fw-bold mb-0">All Client Enquiries (<?= count($enquiries) ?>)</h6>
      <form method="get"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All Statuses</option><?php foreach (['new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled'] as $st): ?><option value="<?= $st ?>"<?= $statusFilter===$st?' selected':'' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option><?php endforeach; ?></select></form>
    </div>
    <div class="table-responsive"><table class="table th-table">
      <thead><tr><th>Ref #</th><th>Client</th><th>Project</th><th>Assigned</th><th>Status</th><th>Date</th><th>Open</th></tr></thead>
      <tbody>
        <?php if (empty($enquiries)): ?><tr><td colspan="7" class="text-center text-muted py-4">No client enquiries yet.</td></tr>
        <?php else: foreach ($enquiries as $e): ?>
          <tr><td class="fw-bold small"><?= e($e['reference_no']) ?></td><td class="small"><?= e($e['full_name']) ?><div class="text-muted"><?= e($e['email']) ?></div></td><td class="small fw-semibold"><?= e($e['project_title']) ?></td><td class="small"><?= e($e['assigned_name'] ?: 'Unassigned') ?></td><td><?= status_badge($e['status']) ?></td><td class="small"><?= e(format_date($e['created_at'])) ?></td><td><a href="?view=<?= (int)$e['id'] ?>" class="btn btn-sm btn-primary py-0">Manage</a></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table></div>
  </div>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
