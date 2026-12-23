<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Assignments';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    require_csrf();
    $asgId = (int)($_POST['assignment_id'] ?? 0);
    $text = clean_str($_POST['submission_text'] ?? '', 4000);

    $aStmt = $pdo->prepare('SELECT * FROM assignments WHERE id = ? AND is_published = 1');
    $aStmt->execute([$asgId]);
    $asg = $aStmt->fetch();

    if (!$asg || !is_student_enrolled((int)$user['id'], (int)$asg['course_id'])) {
        set_flash('danger', 'Assignment is not accessible.');
    } else {
        $filePath = null;
        $origName = null;
        $fileSize = 0;

        if (!empty($_FILES['submission_file']['name'])) {
            $up = handle_secure_upload(
                $_FILES['submission_file'],
                'assignments',
                ['pdf', 'doc', 'docx', 'zip', 'txt', 'png', 'jpg', 'jpeg'],
                [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip',
                    'application/x-zip-compressed',
                    'text/plain',
                    'image/png',
                    'image/jpeg',
                ]
            );
            if (!$up['ok']) {
                set_flash('danger', 'File error: ' . $up['error']);
                redirect('student/assignments.php');
            }
            $filePath = $up['relative_path'];
            $origName = $up['original_name'];
            $fileSize = $up['size'];
        }

        if ($text === '' && !$filePath) {
            set_flash('danger', 'Please provide written notes or upload a submission file.');
        } else {
            $existing = $pdo->prepare('SELECT id, file_path FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?');
            $existing->execute([$asgId, $user['id']]);
            $prev = $existing->fetch();

            if ($prev) {
                $finalPath = $filePath ?: $prev['file_path'];
                if ($filePath && $prev['file_path']) {
                    delete_uploaded_file($prev['file_path']);
                }
                $pdo->prepare(
                    "UPDATE assignment_submissions SET submission_text = ?, file_path = ?, original_name = COALESCE(?, original_name), file_size = IF(? > 0, ?, file_size), submitted_at = NOW(), status = 'submitted' WHERE id = ?"
                )->execute([$text ?: null, $finalPath, $origName, $fileSize, $fileSize, $prev['id']]);
            } else {
                $pdo->prepare(
                    "INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, file_path, original_name, file_size, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'submitted')"
                )->execute([$asgId, $user['id'], $text ?: null, $filePath, $origName, $fileSize]);
            }
            calculate_student_course_metrics((int)$user['id'], (int)$asg['course_id']);
            log_activity('assignment_submitted', 'assignment', $asgId, "Student submitted assignment {$asg['title']}.");
            set_flash('success', "Assignment \"{$asg['title']}\" submitted successfully!");
            redirect('student/assignments.php');
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT a.*, c.title AS course_title,
            s.id AS sub_id, s.submission_text, s.file_path AS sub_file, s.original_name AS sub_name,
            s.submitted_at, s.marks, s.feedback, s.status AS sub_status
     FROM assignments a
     JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status IN ('active','completed')
     JOIN courses c ON c.id = a.course_id
     LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE a.is_published = 1
     ORDER BY a.due_date ASC, a.created_at DESC"
);
$stmt->execute([$user['id'], $user['id']]);
$assignments = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if (empty($assignments)): ?>
  <div class="th-panel p-5 text-center text-secondary">No assignments have been published for your enrolled courses yet.</div>
<?php else: foreach ($assignments as $a): ?>
  <div class="th-panel p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
      <div>
        <h6 class="fw-bold mb-1"><?= e($a['title']) ?></h6>
        <div class="small text-muted"><?= e($a['course_title']) ?> · Max Marks: <?= (float)$a['max_marks'] ?> · Due: <?= e($a['due_date'] ? format_datetime($a['due_date']) : 'Open') ?></div>
      </div>
      <?= $a['sub_status'] ? status_badge($a['sub_status']) : '<span class="badge bg-warning-subtle text-warning rounded-pill">Not Submitted</span>' ?>
    </div>
    <p class="small text-secondary mb-3"><?= nl2br(e($a['instructions'])) ?></p>
    <?php if ($a['attachment_path']): ?>
      <div class="mb-3"><a href="<?= e(url('download.php?type=assignment&id=' . (int)$a['id'])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip me-1"></i><?= e($a['attachment_original_name'] ?: 'Download Attachment') ?></a></div>
    <?php endif; ?>

    <?php if ($a['sub_status'] === 'graded'): ?>
      <div class="alert alert-success border-0 small mb-0">
        <strong>Score: <?= (float)$a['marks'] ?> / <?= (float)$a['max_marks'] ?></strong>
        <?php if ($a['feedback']): ?><div class="mt-1"><strong>Instructor Feedback:</strong> <?= nl2br(e($a['feedback'])) ?></div><?php endif; ?>
        <?php if ($a['sub_file']): ?><div class="mt-2"><a href="<?= e(url('download.php?type=submission&id=' . (int)$a['sub_id'])) ?>" class="small fw-semibold"><i class="bi bi-download me-1"></i>My Submitted File</a></div><?php endif; ?>
      </div>
    <?php else: ?>
      <form method="post" enctype="multipart/form-data" class="bg-light rounded-3 p-3 border">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit">
        <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
        <div class="row g-2 align-items-end">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Submission Notes / Links</label>
            <textarea name="submission_text" class="form-control form-control-sm" rows="2" placeholder="Add summary or repository link..."><?= e($a['submission_text'] ?? '') ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Upload File (PDF/DOCX/ZIP/IMG)</label>
            <input type="file" name="submission_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.zip,.txt,.png,.jpg,.jpeg">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100"><?= $a['sub_id'] ? 'Resubmit' : 'Submit' ?></button>
          </div>
        </div>
        <?php if ($a['sub_file']): ?>
          <div class="small text-muted mt-2">Uploaded: <a href="<?= e(url('download.php?type=submission&id=' . (int)$a['sub_id'])) ?>"><?= e($a['sub_name'] ?: 'Download') ?></a> · <?= e(format_datetime($a['submitted_at'])) ?></div>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
