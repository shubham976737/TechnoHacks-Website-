<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_materials');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Course Materials';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $type = validate_enum($_POST['material_type'] ?? 'pdf', ['note', 'pdf', 'presentation', 'video', 'link', 'resource'], 'pdf');
    $desc = clean_str($_POST['description'] ?? '', 1000);
    $extUrl = clean_str($_POST['external_url'] ?? '', 500);

    if (!can_manage_course($user, $courseId)) {
        set_flash('danger', 'Unauthorized course.');
    } elseif ($title === '' || !is_valid_url($extUrl)) {
        set_flash('danger', 'Enter a valid title and URL.');
    } else {
        $filePath = null; $orig = null; $size = 0; $mime = null;
        if (!empty($_FILES['file']['name'])) {
            $up = handle_secure_upload(
                $_FILES['file'],
                'course-materials',
                ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'png', 'jpg', 'jpeg'],
                [
                    'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'text/plain', 'application/zip', 'application/x-zip-compressed', 'image/png', 'image/jpeg',
                ]
            );
            if (!$up['ok']) {
                set_flash('danger', $up['error']);
                redirect('employee/materials.php');
            }
            $filePath = $up['relative_path']; $orig = $up['original_name']; $size = $up['size']; $mime = $up['mime'];
        }
        if (!$filePath && !$extUrl) {
            set_flash('danger', 'Please upload a file or provide an authorized external link.');
        } else {
            $pdo->prepare(
                'INSERT INTO course_materials (course_id, title, description, material_type, file_path, original_name, file_size, mime_type, external_url, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$courseId, $title, $desc ?: null, $type, $filePath, $orig, $size, $mime, $extUrl ?: null, $user['id']]);
            // Notify enrolled students
            $stus = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ? AND status = 'active'");
            $stus->execute([$courseId]);
            foreach ($stus->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                create_notification((int)$sid, 'New Study Material', "Uploaded: {$title}", 'info', url('student/materials.php?course_id=' . $courseId));
            }
            set_flash('success', 'Course material published.');
            redirect('employee/materials.php?course_id=' . $courseId);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT course_id, file_path FROM course_materials WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if ($row && can_manage_course($user, (int)$row['course_id'])) {
        delete_uploaded_file($row['file_path']);
        $pdo->prepare('DELETE FROM course_materials WHERE id = ?')->execute([$id]);
        set_flash('info', 'Material deleted.');
    }
    redirect('employee/materials.php');
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query("SELECT id, title FROM courses WHERE id IN ({$in}) ORDER BY title")->fetchAll();
$materials = $pdo->query("SELECT cm.*, c.title AS course_title FROM course_materials cm JOIN courses c ON c.id = cm.course_id WHERE cm.course_id IN ({$in}) ORDER BY cm.created_at DESC")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Upload Course Material</h6></div>
  <div class="th-panel-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="upload">
      <div class="col-md-4"><label class="form-label small fw-semibold">Course *</label><select name="course_id" class="form-select" required><?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-5"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Type</label><select name="material_type" class="form-select"><option value="pdf">PDF Document</option><option value="note">Study Note</option><option value="presentation">Presentation</option><option value="video">Video Link</option><option value="link">External Resource</option><option value="resource">Archive/Resource</option></select></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">File Upload (optional)</label><input type="file" name="file" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Authorized External URL (optional)</label><input type="url" name="external_url" class="form-control" placeholder="https://..."></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control"></div>
      <div class="col-12"><button class="btn btn-primary px-4">Publish Material</button></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Published Materials</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Title</th><th>Course</th><th>Type</th><th>Resource</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($materials)): ?><tr><td colspan="6" class="text-center text-muted py-4">No materials uploaded yet.</td></tr>
        <?php else: foreach ($materials as $m): ?>
          <tr>
            <td class="fw-semibold small"><?= e($m['title']) ?></td>
            <td class="small"><?= e($m['course_title']) ?></td>
            <td><span class="badge bg-info-subtle text-info text-uppercase"><?= e($m['material_type']) ?></span></td>
            <td><?php if ($m['file_path']): ?><a href="<?= e(url('download.php?type=material&id=' . (int)$m['id'])) ?>" class="small">Download</a><?php elseif ($m['external_url']): ?><a href="<?= e($m['external_url']) ?>" target="_blank" class="small">Open Link</a><?php endif; ?></td>
            <td class="small"><?= e(format_date($m['created_at'])) ?></td>
            <td>
              <form method="post" data-confirm="Delete this material?">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <button class="btn btn-sm btn-outline-danger py-0">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
