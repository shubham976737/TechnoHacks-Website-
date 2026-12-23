<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_internships');
$portalType = 'employee';
$pageTitle = 'Internship Applications';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $appId = (int)($_POST['app_id'] ?? 0);
    $status = validate_enum($_POST['status'] ?? 'pending', ['pending', 'shortlisted', 'approved', 'rejected', 'in_progress', 'completed'], 'pending');
    $remarks = clean_str($_POST['remarks'] ?? '', 500);
    $mentorId = (int)($_POST['mentor_id'] ?? 0);
    $progressNotes = clean_str($_POST['progress_notes'] ?? '', 1000);

    $aStmt = $pdo->prepare('SELECT ia.*, ip.title FROM internship_applications ia JOIN internship_programs ip ON ip.id = ia.internship_id WHERE ia.id = ?');
    $aStmt->execute([$appId]);
    $app = $aStmt->fetch();

    if ($app) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE internship_applications SET status = ?, remarks = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$status, $remarks ?: null, $user['id'], $appId]);

        if ($mentorId > 0) {
            $compStatus = $status === 'completed' ? 'completed' : ($status === 'in_progress' ? 'in_progress' : 'assigned');
            $pdo->prepare(
                "INSERT INTO internship_assignments (application_id, mentor_id, assigned_by, start_date, completion_status, progress_notes)
                 VALUES (?, ?, ?, CURDATE(), ?, ?)
                 ON DUPLICATE KEY UPDATE mentor_id = VALUES(mentor_id), completion_status = VALUES(completion_status), progress_notes = VALUES(progress_notes)"
            )->execute([$appId, $mentorId, $user['id'], $compStatus, $progressNotes ?: null]);
        }
        $pdo->commit();

        create_notification((int)$app['student_id'], 'Internship Status Updated', "Your application for {$app['title']} is now: " . ucwords(str_replace('_', ' ', $status)) . '.', $status === 'rejected' ? 'danger' : 'info', url('student/internships.php'));
        log_activity('internship_app_updated', 'internship_application', $appId, "Updated status to {$status}");
        set_flash('success', 'Internship application updated.');
        redirect('employee/internships.php');
    }
}

$apps = $pdo->query(
    "SELECT ia.*, u.full_name, u.email, ip.title, ip.department, ias.mentor_id, m.full_name AS mentor_name, ias.progress_notes
     FROM internship_applications ia
     JOIN users u ON u.id = ia.student_id
     JOIN internship_programs ip ON ip.id = ia.internship_id
     LEFT JOIN internship_assignments ias ON ias.application_id = ia.id
     LEFT JOIN users m ON m.id = ias.mentor_id
     ORDER BY FIELD(ia.status,'pending','shortlisted','approved','in_progress','completed','rejected','withdrawn'), ia.created_at DESC"
)->fetchAll();

$mentors = $pdo->query("SELECT id, full_name FROM users WHERE user_type IN ('employee','admin') AND is_active = 1 ORDER BY full_name")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Internship Applications (<?= count($apps) ?>)</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Applicant</th><th>Internship</th><th>Resume</th><th>Mentor</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($apps)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No internship applications submitted yet.</td></tr>
        <?php else: foreach ($apps as $a): ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($a['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($a['email']) ?></div></td>
            <td class="small fw-semibold"><?= e($a['title']) ?><div class="text-muted" style="font-size:0.74rem;"><?= e($a['department']) ?></div></td>
            <td><?php if ($a['resume_path']): ?><a href="<?= e(url('download.php?type=resume&id=' . (int)$a['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0"><i class="bi bi-download me-1"></i>PDF/Doc</a><?php else: ?>—<?php endif; ?></td>
            <td class="small"><?= e($a['mentor_name'] ?: 'Unassigned') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-primary py-0" data-bs-toggle="modal" data-bs-target="#iaModal<?= (int)$a['id'] ?>">Manage</button>
              <div class="modal fade" id="iaModal<?= (int)$a['id'] ?>" tabindex="-1">
                <div class="modal-dialog"><form method="post" class="modal-content">
                  <?= csrf_field() ?><input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                  <div class="modal-header"><h6 class="modal-title fw-bold">Manage Application — <?= e($a['full_name']) ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body">
                    <?php if ($a['cover_letter']): ?><div class="small bg-light p-2 rounded mb-3"><strong>Cover Letter:</strong> <?= e($a['cover_letter']) ?></div><?php endif; ?>
                    <?php if ($a['portfolio_url']): ?><div class="small mb-3"><a href="<?= e($a['portfolio_url']) ?>" target="_blank" rel="noopener">View Portfolio / GitHub</a></div><?php endif; ?>
                    <div class="mb-3"><label class="form-label small fw-semibold">Status</label>
                      <select name="status" class="form-select">
                        <?php foreach (['pending','shortlisted','approved','in_progress','completed','rejected'] as $st): ?>
                          <option value="<?= e($st) ?>"<?= $a['status'] === $st ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $st))) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Assign Mentor</label>
                      <select name="mentor_id" class="form-select">
                        <option value="">No mentor assigned</option>
                        <?php foreach ($mentors as $m): ?><option value="<?= (int)$m['id'] ?>"<?= (int)($a['mentor_id'] ?? 0) === (int)$m['id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?></option><?php endforeach; ?>
                      </select>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Remarks (visible to student)</label><textarea name="remarks" class="form-control" rows="2"><?= e($a['remarks'] ?? '') ?></textarea></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Progress Notes</label><textarea name="progress_notes" class="form-control" rows="2"><?= e($a['progress_notes'] ?? '') ?></textarea></div>
                  </div>
                  <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-sm btn-primary">Save Update</button></div>
                </form></div>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
