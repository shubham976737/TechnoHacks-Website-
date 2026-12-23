<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'My Internships';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'apply') {
    require_csrf();
    $internId = (int)($_POST['internship_id'] ?? 0);
    $cover = clean_str($_POST['cover_letter'] ?? '', 2500);
    $portfolio = clean_str($_POST['portfolio_url'] ?? '', 400);

    $iStmt = $pdo->prepare("SELECT * FROM internship_programs WHERE id = ? AND status = 'active'");
    $iStmt->execute([$internId]);
    $prog = $iStmt->fetch();

    if (!$prog) {
        set_flash('danger', 'Selected internship is not active.');
    } elseif (!is_valid_url($portfolio)) {
        set_flash('danger', 'Portfolio URL must start with http:// or https://');
    } else {
        $dup = $pdo->prepare('SELECT id FROM internship_applications WHERE internship_id = ? AND student_id = ?');
        $dup->execute([$internId, $user['id']]);
        if ($dup->fetchColumn()) {
            set_flash('warning', 'You have already applied to this internship.');
        } elseif (empty($_FILES['resume']['name'])) {
            set_flash('danger', 'Please upload your resume (PDF, DOC, or DOCX).');
        } else {
            $up = handle_secure_upload($_FILES['resume'], 'resumes', ['pdf', 'doc', 'docx'], ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], 5);
            if (!$up['ok']) {
                set_flash('danger', 'Resume upload error: ' . $up['error']);
            } else {
                $pdo->prepare(
                    "INSERT INTO internship_applications (internship_id, student_id, resume_path, resume_original_name, cover_letter, portfolio_url, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'pending')"
                )->execute([$internId, $user['id'], $up['relative_path'], $up['original_name'], $cover ?: null, $portfolio ?: null]);
                $appId = (int)$pdo->lastInsertId();
                create_notification((int)$user['id'], 'Internship Application Received', "Your application for {$prog['title']} is under review.", 'info', url('student/internships.php'));
                notify_permission_holders('manage_internships', 'New Internship Application', "{$user['full_name']} applied for {$prog['title']}.", 'info', url('employee/internships.php'));
                log_activity('internship_applied', 'internship_application', $appId, "Applied for {$prog['title']}");
                set_flash('success', "Application submitted for {$prog['title']}!");
                redirect('student/internships.php');
            }
        }
    }
}

$activeInternships = $pdo->query("SELECT id, title, department, duration, mode, application_deadline FROM internship_programs WHERE status = 'active' ORDER BY title")->fetchAll();

$aStmt = $pdo->prepare(
    "SELECT ia.*, ip.title, ip.department, ip.duration, ip.mode, m.full_name AS mentor_name, ias.completion_status, ias.progress_notes
     FROM internship_applications ia
     JOIN internship_programs ip ON ip.id = ia.internship_id
     LEFT JOIN internship_assignments ias ON ias.application_id = ia.id
     LEFT JOIN users m ON m.id = ias.mentor_id
     WHERE ia.student_id = ?
     ORDER BY ia.created_at DESC"
);
$aStmt->execute([$user['id']]);
$apps = $aStmt->fetchAll();

$preselect = (int)($_GET['apply'] ?? 0);

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-send-plus text-primary me-2"></i>Apply for an Internship</h6></div>
  <div class="th-panel-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="apply">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Internship Program *</label>
        <select name="internship_id" class="form-select" required>
          <option value="">Select active internship...</option>
          <?php foreach ($activeInternships as $p): ?>
            <option value="<?= (int)$p['id'] ?>"<?= $preselect === (int)$p['id'] ? ' selected' : '' ?>>
              <?= e($p['title']) ?> (<?= e($p['department']) ?> · <?= e($p['duration']) ?> · <?= ucfirst($p['mode']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Upload Resume * <span class="text-muted">(PDF/DOC/DOCX, max 5 MB)</span></label>
        <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx" required>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Portfolio / GitHub URL (optional)</label>
        <input type="url" name="portfolio_url" class="form-control" placeholder="https://github.com/username">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Cover Letter / Short Note</label>
        <textarea name="cover_letter" class="form-control" rows="2" placeholder="Highlight relevant skills or projects..."></textarea>
      </div>
      <div class="col-12">
        <button type="submit" class="btn btn-primary px-4">Submit Application</button>
      </div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Application History</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Program</th><th>Status</th><th>Mentor</th><th>Resume</th><th>Remarks / Progress</th><th>Applied</th></tr></thead>
      <tbody>
        <?php if (empty($apps)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No internship applications yet.</td></tr>
        <?php else: foreach ($apps as $a): ?>
          <tr>
            <td class="fw-semibold"><?= e($a['title']) ?><div class="small text-muted"><?= e($a['department']) ?> · <?= e($a['duration']) ?></div></td>
            <td><?= status_badge($a['status']) ?><?php if ($a['completion_status']): ?><div class="mt-1"><?= status_badge($a['completion_status']) ?></div><?php endif; ?></td>
            <td class="small"><?= e($a['mentor_name'] ?: 'Not assigned') ?></td>
            <td>
              <?php if ($a['resume_path']): ?>
                <a href="<?= e(url('download.php?type=resume&id=' . (int)$a['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0"><i class="bi bi-download me-1"></i>Resume</a>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="small text-secondary"><?= e($a['remarks'] ?: ($a['progress_notes'] ?: '—')) ?></td>
            <td class="small"><?= e(format_date($a['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
