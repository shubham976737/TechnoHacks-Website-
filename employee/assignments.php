<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_assignments');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Assignments & Submissions';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $instr = clean_str($_POST['instructions'] ?? '', 4000);
    $due = clean_str($_POST['due_date'] ?? '', 30);
    $maxMarks = max(1, (float)($_POST['max_marks'] ?? 100));

    if (!can_manage_course($user, $courseId) || $title === '' || $instr === '') {
        set_flash('danger', 'Please complete all required assignment fields.');
    } else {
        $attPath = null; $attOrig = null;
        if (!empty($_FILES['attachment']['name'])) {
            $up = handle_secure_upload($_FILES['attachment'], 'assignments', ['pdf', 'doc', 'docx', 'zip', 'txt'], ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed', 'text/plain']);
            if ($up['ok']) { $attPath = $up['relative_path']; $attOrig = $up['original_name']; }
            else { set_flash('danger', $up['error']); redirect('employee/assignments.php'); }
        }
        $pdo->prepare('INSERT INTO assignments (course_id, title, instructions, due_date, max_marks, attachment_path, attachment_original_name, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$courseId, $title, $instr, $due ? str_replace('T', ' ', $due) : null, $maxMarks, $attPath, $attOrig, $user['id']]);
        set_flash('success', 'Assignment published.');
        redirect('employee/assignments.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'grade') {
    require_csrf();
    $subId = (int)($_POST['sub_id'] ?? 0);
    $marks = (float)($_POST['marks'] ?? 0);
    $feedback = clean_str($_POST['feedback'] ?? '', 2000);
    $status = validate_enum($_POST['status'] ?? 'graded', ['under_review', 'graded', 'resubmit_requested'], 'graded');

    $sStmt = $pdo->prepare('SELECT s.student_id, a.course_id, a.title FROM assignment_submissions s JOIN assignments a ON a.id = s.assignment_id WHERE s.id = ?');
    $sStmt->execute([$subId]);
    $sub = $sStmt->fetch();
    if ($sub && can_manage_course($user, (int)$sub['course_id'])) {
        $pdo->prepare('UPDATE assignment_submissions SET marks = ?, feedback = ?, status = ?, graded_by = ?, graded_at = NOW() WHERE id = ?')
            ->execute([$marks, $feedback ?: null, $status, $user['id'], $subId]);
        create_notification((int)$sub['student_id'], 'Assignment Reviewed', "Your submission for \"{$sub['title']}\" has been updated ({$status}).", 'info', url('student/assignments.php'));
        set_flash('success', 'Submission graded & feedback saved.');
    }
    redirect('employee/assignments.php');
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query("SELECT id, title FROM courses WHERE id IN ({$in}) ORDER BY title")->fetchAll();
$subs = $pdo->query(
    "SELECT s.*, a.title AS asg_title, a.max_marks, c.title AS course_title, u.full_name, u.email
     FROM assignment_submissions s
     JOIN assignments a ON a.id = s.assignment_id
     JOIN courses c ON c.id = a.course_id
     JOIN users u ON u.id = s.student_id
     WHERE a.course_id IN ({$in})
     ORDER BY FIELD(s.status,'submitted','under_review','resubmit_requested','graded'), s.submitted_at DESC"
)->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Create Assignment</h6></div>
  <div class="th-panel-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="col-md-4"><label class="form-label small fw-semibold">Course *</label><select name="course_id" class="form-select" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Max Marks</label><input type="number" name="max_marks" class="form-control" value="100"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Due Date</label><input type="datetime-local" name="due_date" class="form-control"></div>
      <div class="col-md-8"><label class="form-label small fw-semibold">Instructions *</label><textarea name="instructions" class="form-control" rows="2" required></textarea></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Attachment (optional)</label><input type="file" name="attachment" class="form-control"></div>
      <div class="col-12"><button class="btn btn-primary px-4">Publish Assignment</button></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Student Submissions (<?= count($subs) ?>)</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Assignment</th><th>File / Notes</th><th>Marks</th><th>Status</th><th>Grade</th></tr></thead>
      <tbody>
        <?php if (empty($subs)): ?><tr><td colspan="6" class="text-center text-muted py-4">No student submissions yet.</td></tr>
        <?php else: foreach ($subs as $s): ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($s['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($s['course_title']) ?></div></td>
            <td class="small fw-semibold"><?= e($s['asg_title']) ?></td>
            <td class="small"><?php if ($s['file_path']): ?><a href="<?= e(url('download.php?type=submission&id=' . (int)$s['id'])) ?>"><i class="bi bi-download me-1"></i>Download</a><br><?php endif; ?><span class="text-muted"><?= e(mb_substr((string)$s['submission_text'], 0, 50)) ?></span></td>
            <td class="small"><?= $s['marks'] !== null ? (float)$s['marks'] . ' / ' . (float)$s['max_marks'] : '—' ?></td>
            <td><?= status_badge($s['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-primary py-0" data-bs-toggle="modal" data-bs-target="#gr<?= (int)$s['id'] ?>">Review</button>
              <div class="modal fade" id="gr<?= (int)$s['id'] ?>" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
                <?= csrf_field() ?><input type="hidden" name="action" value="grade"><input type="hidden" name="sub_id" value="<?= (int)$s['id'] ?>">
                <div class="modal-header"><h6 class="modal-title fw-bold">Grade: <?= e($s['full_name']) ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                  <?php if ($s['submission_text']): ?><div class="p-2 bg-light rounded small mb-3"><?= nl2br(e($s['submission_text'])) ?></div><?php endif; ?>
                  <div class="mb-3"><label class="form-label small fw-semibold">Marks (max <?= (float)$s['max_marks'] ?>)</label><input type="number" step="0.5" name="marks" class="form-control" value="<?= e((string)($s['marks'] ?? 0)) ?>" max="<?= (float)$s['max_marks'] ?>" min="0"></div>
                  <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="graded">Graded</option><option value="under_review">Under Review</option><option value="resubmit_requested">Resubmit Requested</option></select></div>
                  <div class="mb-2"><label class="form-label small fw-semibold">Feedback</label><textarea name="feedback" class="form-control" rows="3"><?= e($s['feedback'] ?? '') ?></textarea></div>
                </div>
                <div class="modal-footer"><button class="btn btn-sm btn-primary">Save Feedback</button></div>
              </form></div></div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
