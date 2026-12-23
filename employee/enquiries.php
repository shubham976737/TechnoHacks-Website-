<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_enquiries');
$portalType = 'employee';
$pageTitle = 'Client Enquiries CRM';
$pdo = db();

$isManager = is_super_admin($user) || has_role('admin', $user) || has_role('client_enquiry_manager', $user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $enqId = (int)($_POST['enquiry_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    $eStmt = $pdo->prepare('SELECT * FROM client_enquiries WHERE id = ? LIMIT 1');
    $eStmt->execute([$enqId]);
    $enq = $eStmt->fetch();

    if ($enq && ($isManager || (int)$enq['assigned_to'] === (int)$user['id'])) {
        if ($act === 'update_status') {
            $newStatus = validate_enum($_POST['status'] ?? 'new', ['new', 'under_review', 'contacted', 'quotation_sent', 'converted', 'on_hold', 'closed_lost', 'cancelled'], 'new');
            $remarks = clean_str($_POST['remarks'] ?? '', 255);
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE client_enquiries SET status = ? WHERE id = ?')->execute([$newStatus, $enqId]);
            $pdo->prepare('INSERT INTO enquiry_status_history (enquiry_id, old_status, new_status, remarks, changed_by) VALUES (?, ?, ?, ?, ?)')
                ->execute([$enqId, $enq['status'], $newStatus, $remarks ?: null, $user['id']]);
            $pdo->commit();
            log_activity('enquiry_status_changed', 'client_enquiry', $enqId, "{$enq['reference_no']}: {$enq['status']} -> {$newStatus}");
            set_flash('success', 'Enquiry status updated.');
        } elseif ($act === 'assign' && $isManager) {
            $empId = (int)($_POST['employee_id'] ?? 0);
            if ($empId > 0) {
                $pdo->prepare('UPDATE client_enquiries SET assigned_to = ? WHERE id = ?')->execute([$empId, $enqId]);
                $pdo->prepare('INSERT INTO enquiry_assignments (enquiry_id, employee_id, assigned_by) VALUES (?, ?, ?)')->execute([$enqId, $empId, $user['id']]);
                create_notification($empId, 'Enquiry Assigned: ' . $enq['reference_no'], "Project: {$enq['project_title']}", 'info', url('employee/enquiries.php?view=' . $enqId));
                set_flash('success', 'Employee assigned to enquiry.');
            }
        } elseif ($act === 'add_note') {
            $note = clean_str($_POST['note'] ?? '', 2000);
            if ($note !== '') {
                $pdo->prepare('INSERT INTO enquiry_notes (enquiry_id, user_id, note) VALUES (?, ?, ?)')->execute([$enqId, $user['id'], $note]);
                set_flash('success', 'Internal note saved.');
            }
        } elseif ($act === 'add_followup') {
            $dt = clean_str($_POST['followup_date'] ?? '', 30);
            $type = validate_enum($_POST['followup_type'] ?? 'call', ['call', 'email', 'meeting', 'whatsapp', 'other'], 'call');
            $summary = clean_str($_POST['summary'] ?? '', 500);
            if ($dt !== '' && $summary !== '') {
                $pdo->prepare('INSERT INTO enquiry_followups (enquiry_id, employee_id, followup_date, followup_type, summary) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$enqId, $user['id'], str_replace('T', ' ', $dt), $type, $summary]);
                create_notification((int)$user['id'], 'Follow-up Scheduled', "{$enq['reference_no']}: {$summary}", 'warning', url('employee/followups.php'));
                set_flash('success', 'Follow-up scheduled.');
            }
        } elseif ($act === 'add_quotation') {
            $qTitle = clean_str($_POST['q_title'] ?? '', 180);
            $amt = max(0, (float)($_POST['amount'] ?? 0));
            $tax = max(0, (float)($_POST['tax_percent'] ?? 18));
            $tot = round($amt + ($amt * $tax / 100), 2);
            $scope = clean_str($_POST['scope_summary'] ?? '', 2000);
            $valid = clean_str($_POST['valid_until'] ?? '', 20);
            $qNo = generate_reference_code('TH-QT', 'quotations', 'quotation_no');
            $pdo->prepare('INSERT INTO quotations (enquiry_id, quotation_no, title, amount, tax_percent, total_amount, valid_until, scope_summary, status, created_by, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$enqId, $qNo, $qTitle ?: $enq['project_title'], $amt, $tax, $tot, $valid ?: null, $scope ?: null, 'sent', $user['id']]);
            set_flash('success', "Quotation {$qNo} recorded.");
        }
        redirect('employee/enquiries.php?view=' . $enqId);
    }
}

$viewId = (int)($_GET['view'] ?? 0);
$viewEnq = null; $notes = []; $history = []; $quotes = [];
if ($viewId > 0) {
    $st = $pdo->prepare('SELECT ce.*, s.title AS service_title, u.full_name AS assigned_name FROM client_enquiries ce LEFT JOIN services s ON s.id = ce.service_id LEFT JOIN users u ON u.id = ce.assigned_to WHERE ce.id = ?');
    $st->execute([$viewId]);
    $cand = $st->fetch();
    if ($cand && ($isManager || (int)$cand['assigned_to'] === (int)$user['id'])) {
        $viewEnq = $cand;
        $notes = $pdo->query("SELECT n.*, u.full_name FROM enquiry_notes n LEFT JOIN users u ON u.id = n.user_id WHERE n.enquiry_id = {$viewId} ORDER BY n.created_at DESC")->fetchAll();
        $history = $pdo->query("SELECT h.*, u.full_name FROM enquiry_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.enquiry_id = {$viewId} ORDER BY h.created_at DESC")->fetchAll();
        $quotes = $pdo->query("SELECT * FROM quotations WHERE enquiry_id = {$viewId} ORDER BY created_at DESC")->fetchAll();
    }
}

$statusFilter = clean_str($_GET['status'] ?? '', 30);
$where = $isManager ? '1=1' : 'ce.assigned_to = ' . (int)$user['id'];
$params = [];
if ($statusFilter !== '') {
    $where .= ' AND ce.status = ?';
    $params[] = $statusFilter;
}
$stmt = $pdo->prepare("SELECT ce.*, s.title AS service_title, u.full_name AS assigned_name FROM client_enquiries ce LEFT JOIN services s ON s.id = ce.service_id LEFT JOIN users u ON u.id = ce.assigned_to WHERE {$where} ORDER BY ce.created_at DESC");
$stmt->execute($params);
$enquiries = $stmt->fetchAll();
$employees = $pdo->query("SELECT id, full_name FROM users WHERE user_type IN ('employee','admin') AND is_active = 1 ORDER BY full_name")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if ($viewEnq): ?>
  <div class="mb-3"><a href="enquiries.php" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>All Enquiries</a></div>
  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <div class="th-panel p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
          <div>
            <span class="badge bg-primary-subtle text-primary mb-1"><?= e($viewEnq['reference_no']) ?></span>
            <h5 class="fw-bold mb-1"><?= e($viewEnq['project_title']) ?></h5>
            <div class="small text-muted"><?= e($viewEnq['full_name']) ?><?= $viewEnq['company_name'] ? ' · ' . e($viewEnq['company_name']) : '' ?></div>
          </div>
          <?= status_badge($viewEnq['status']) ?>
        </div>
        <div class="row g-2 small mb-3 bg-light p-3 rounded-3">
          <div class="col-sm-6"><strong>Email:</strong> <?= e($viewEnq['email']) ?></div>
          <div class="col-sm-6"><strong>Phone:</strong> <?= e($viewEnq['phone']) ?></div>
          <div class="col-sm-6"><strong>Service:</strong> <?= e($viewEnq['service_title'] ?: $viewEnq['service_name_other']) ?></div>
          <div class="col-sm-6"><strong>Budget:</strong> <?= e($viewEnq['estimated_budget'] ?: 'Not specified') ?></div>
          <div class="col-sm-6"><strong>Timeline:</strong> <?= e($viewEnq['expected_timeline'] ?: 'Flexible') ?></div>
          <div class="col-sm-6"><strong>Preferred Contact:</strong> <?= e(ucwords(str_replace('_', ' ', $viewEnq['preferred_contact_method']))) ?></div>
        </div>
        <p class="small text-secondary"><?= nl2br(e($viewEnq['project_description'])) ?></p>
        <?php if ($viewEnq['attachment_path']): ?>
          <a href="<?= e(url('download.php?type=enquiry&id=' . (int)$viewEnq['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip me-1"></i><?= e($viewEnq['attachment_original_name'] ?: 'Download Attachment') ?></a>
        <?php endif; ?>
      </div>

      <div class="th-panel p-4 mb-4">
        <h6 class="fw-bold mb-3">Internal Notes (Private — Never Visible to Clients)</h6>
        <form method="post" class="d-flex gap-2 mb-3">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_note"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
          <input type="text" name="note" class="form-control form-control-sm" placeholder="Add internal note..." required>
          <button class="btn btn-sm btn-primary flex-shrink-0">Add Note</button>
        </form>
        <?php foreach ($notes as $n): ?>
          <div class="border-bottom py-2 small"><div><?= e($n['note']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($n['full_name'] ?: 'Staff') ?> · <?= e(format_datetime($n['created_at'])) ?></div></div>
        <?php endforeach; ?>
      </div>

      <div class="th-panel p-4">
        <h6 class="fw-bold mb-3">Quotations</h6>
        <form method="post" class="row g-2 mb-3 bg-light p-3 rounded">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_quotation"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
          <div class="col-md-6"><input type="text" name="q_title" class="form-control form-control-sm" placeholder="Quotation title" value="<?= e($viewEnq['project_title']) ?>"></div>
          <div class="col-md-3"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Base Amt" required></div>
          <div class="col-md-3"><input type="number" step="0.01" name="tax_percent" class="form-control form-control-sm" value="18" placeholder="Tax %"></div>
          <div class="col-md-4"><input type="date" name="valid_until" class="form-control form-control-sm"></div>
          <div class="col-md-5"><input type="text" name="scope_summary" class="form-control form-control-sm" placeholder="Scope summary"></div>
          <div class="col-md-3"><button class="btn btn-sm btn-success w-100">Record Quote</button></div>
        </form>
        <?php foreach ($quotes as $q): ?>
          <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
            <div><strong><?= e($q['quotation_no']) ?></strong> — <?= e($q['title']) ?><div class="text-muted"><?= e($q['scope_summary'] ?: '') ?></div></div>
            <div class="text-end fw-bold"><?= e(format_currency($q['total_amount'], $q['currency'])) ?><br><?= status_badge($q['status']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="th-panel p-4 mb-4">
        <h6 class="fw-bold mb-3">Update Workflow Status</h6>
        <form method="post" class="d-grid gap-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
          <select name="status" class="form-select form-select-sm">
            <?php foreach (['new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled'] as $st): ?>
              <option value="<?= $st ?>"<?= $viewEnq['status'] === $st ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Status change remarks">
          <button class="btn btn-sm btn-primary">Save Status</button>
        </form>
        <?php if ($isManager): ?>
          <hr>
          <h6 class="fw-bold mb-2">Assign Employee</h6>
          <form method="post" class="d-flex gap-2">
            <?= csrf_field() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
            <select name="employee_id" class="form-select form-select-sm"><?php foreach ($employees as $em): ?><option value="<?= (int)$em['id'] ?>"<?= (int)$viewEnq['assigned_to'] === (int)$em['id'] ? ' selected' : '' ?>><?= e($em['full_name']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-sm btn-outline-primary flex-shrink-0">Assign</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="th-panel p-4 mb-4">
        <h6 class="fw-bold mb-3">Schedule Follow-up</h6>
        <form method="post" class="d-grid gap-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_followup"><input type="hidden" name="enquiry_id" value="<?= (int)$viewEnq['id'] ?>">
          <input type="datetime-local" name="followup_date" class="form-control form-control-sm" required>
          <select name="followup_type" class="form-select form-select-sm"><option value="call">Phone Call</option><option value="email">Email</option><option value="meeting">Meeting</option><option value="whatsapp">WhatsApp</option><option value="other">Other</option></select>
          <input type="text" name="summary" class="form-control form-control-sm" placeholder="Follow-up action summary *" required>
          <button class="btn btn-sm btn-outline-success">Schedule Follow-up</button>
        </form>
      </div>

      <div class="th-panel p-4">
        <h6 class="fw-bold mb-3">Status History</h6>
        <div class="th-timeline small">
          <?php foreach ($history as $h): ?>
            <div class="th-timeline-item">
              <div class="fw-semibold"><?= e(ucwords(str_replace('_', ' ', $h['new_status']))) ?></div>
              <div class="text-secondary"><?= e($h['remarks'] ?: '') ?></div>
              <div class="text-muted" style="font-size:0.74rem;"><?= e($h['full_name'] ?: 'System') ?> · <?= e(format_datetime($h['created_at'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="th-panel">
    <div class="th-panel-header">
      <h6 class="fw-bold mb-0">Client Enquiries (<?= count($enquiries) ?>)</h6>
      <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <option value="">All Statuses</option>
          <?php foreach (['new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled'] as $st): ?>
            <option value="<?= $st ?>"<?= $statusFilter === $st ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table th-table">
        <thead><tr><th>Ref #</th><th>Client</th><th>Project</th><th>Service</th><th>Assigned</th><th>Status</th><th>Date</th><th>Open</th></tr></thead>
        <tbody>
          <?php if (empty($enquiries)): ?><tr><td colspan="8" class="text-center text-muted py-4">No client enquiries found.</td></tr>
          <?php else: foreach ($enquiries as $e): ?>
            <tr>
              <td class="fw-bold small"><?= e($e['reference_no']) ?></td>
              <td class="small"><?= e($e['full_name']) ?><div class="text-muted" style="font-size:0.74rem;"><?= e($e['company_name'] ?: $e['email']) ?></div></td>
              <td class="small fw-semibold"><?= e($e['project_title']) ?></td>
              <td class="small"><?= e($e['service_title'] ?: $e['service_name_other']) ?></td>
              <td class="small"><?= e($e['assigned_name'] ?: 'Unassigned') ?></td>
              <td><?= status_badge($e['status']) ?></td>
              <td class="small"><?= e(format_date($e['created_at'])) ?></td>
              <td><a href="?view=<?= (int)$e['id'] ?>" class="btn btn-sm btn-primary py-0">Manage</a></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
