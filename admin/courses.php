<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Manage Courses';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = clean_str($_POST['title'] ?? '', 180);
        $catId = (int)($_POST['category_id'] ?? 0) ?: null;
        $short = clean_str($_POST['short_description'] ?? '', 350);
        $desc = clean_str($_POST['description'] ?? '', 5000);
        $outcomes = clean_str($_POST['learning_outcomes'] ?? '', 3000);
        $syllabus = clean_str($_POST['syllabus'] ?? '', 4000);
        $dur = clean_str($_POST['duration'] ?? '', 80);
        $level = validate_enum($_POST['level'] ?? 'Beginner', ['Beginner', 'Intermediate', 'Advanced', 'All Levels'], 'Beginner');
        $fee = max(0, (float)($_POST['fee'] ?? 0));
        $maxStu = max(1, (int)($_POST['max_students'] ?? 50));
        $status = validate_enum($_POST['status'] ?? 'draft', ['draft', 'published', 'archived'], 'draft');
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $minAtt = max(0, min(100, (float)($_POST['certificate_min_attendance'] ?? 75)));
        $minQuiz = max(0, min(100, (float)($_POST['certificate_min_quiz_avg'] ?? 50)));
        $minAsg = max(0, (int)($_POST['certificate_min_assignments'] ?? 0));

        $thumbName = null;
        if (!empty($_FILES['thumbnail']['name'])) {
            $up = handle_secure_upload($_FILES['thumbnail'], 'course-thumbnails', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 4);
            if ($up['ok']) $thumbName = $up['filename'];
            else { set_flash('danger', $up['error']); redirect('admin/courses.php'); }
        }

        if ($title !== '') {
            $slug = generate_unique_slug('courses', $title, $id > 0 ? $id : null);
            if ($id > 0) {
                $sql = 'UPDATE courses SET category_id=?, title=?, slug=?, short_description=?, description=?, learning_outcomes=?, syllabus=?, duration=?, level=?, fee=?, max_students=?, status=?, is_featured=?, certificate_min_attendance=?, certificate_min_quiz_avg=?, certificate_min_assignments=?';
                $params = [$catId, $title, $slug, $short, $desc, $outcomes, $syllabus, $dur, $level, $fee, $maxStu, $status, $featured, $minAtt, $minQuiz, $minAsg];
                if ($thumbName) { $sql .= ', thumbnail=?'; $params[] = $thumbName; }
                $sql .= ' WHERE id=?'; $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                log_activity('course_updated', 'course', $id, "Updated course {$title}");
                set_flash('success', 'Course updated.');
            } else {
                $pdo->prepare(
                    'INSERT INTO courses (category_id, title, slug, short_description, description, learning_outcomes, syllabus, duration, level, fee, max_students, thumbnail, status, is_featured, certificate_min_attendance, certificate_min_quiz_avg, certificate_min_assignments, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$catId, $title, $slug, $short, $desc, $outcomes, $syllabus, $dur, $level, $fee, $maxStu, $thumbName, $status, $featured, $minAtt, $minQuiz, $minAsg, $user['id']]);
                $newId = (int)$pdo->lastInsertId();
                log_activity('course_created', 'course', $newId, "Created course {$title}");
                set_flash('success', 'Course created.');
            }
        }
        redirect('admin/courses.php');
    } elseif ($act === 'archive') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE courses SET status = 'archived', is_active = 0 WHERE id = ?")->execute([$id]);
        set_flash('info', 'Course archived safely.');
        redirect('admin/courses.php');
    }
}

$editCourse = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editCourse = $st->fetch() ?: null;
}

$categories = $pdo->query('SELECT id, name FROM course_categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
$courses = $pdo->query("SELECT c.*, cat.name AS cat_name, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id) AS enroll_cnt FROM courses c LEFT JOIN course_categories cat ON cat.id=c.category_id ORDER BY c.created_at DESC")->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><?= $editCourse ? 'Edit Course: ' . e($editCourse['title']) : 'Create New Course' ?></h6><?php if ($editCourse): ?><a href="courses.php" class="btn btn-sm btn-outline-secondary">Cancel Edit</a><?php endif; ?></div>
  <div class="th-panel-body">
    <form method="post" enctype="multipart/form-data" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editCourse['id'] ?? 0) ?>">
      <div class="col-md-5"><label class="form-label small fw-semibold">Course Title *</label><input type="text" name="title" class="form-control form-control-sm" value="<?= e($editCourse['title'] ?? '') ?>" required></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Category</label><select name="category_id" class="form-select form-select-sm"><option value="">Uncategorized</option><?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>"<?= (int)($editCourse['category_id'] ?? 0) === (int)$cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Duration</label><input type="text" name="duration" class="form-control form-control-sm" value="<?= e($editCourse['duration'] ?? '8 Weeks') ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Level</label><select name="level" class="form-select form-select-sm"><?php foreach (['Beginner','Intermediate','Advanced','All Levels'] as $lv): ?><option value="<?= $lv ?>"<?= ($editCourse['level'] ?? '') === $lv ? ' selected' : '' ?>><?= $lv ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Fee (₹)</label><input type="number" step="0.01" name="fee" class="form-control form-control-sm" value="<?= e((string)($editCourse['fee'] ?? '0')) ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Max Students</label><input type="number" name="max_students" class="form-control form-control-sm" value="<?= (int)($editCourse['max_students'] ?? 50) ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="published"<?= ($editCourse['status'] ?? '') === 'published' ? ' selected' : '' ?>>Published</option><option value="draft"<?= ($editCourse['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option><option value="archived"<?= ($editCourse['status'] ?? '') === 'archived' ? ' selected' : '' ?>>Archived</option></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Cert Min Att %</label><input type="number" name="certificate_min_attendance" class="form-control form-control-sm" value="<?= e((string)($editCourse['certificate_min_attendance'] ?? 75)) ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Cert Min Quiz %</label><input type="number" name="certificate_min_quiz_avg" class="form-control form-control-sm" value="<?= e((string)($editCourse['certificate_min_quiz_avg'] ?? 50)) ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Cert Min Asgs</label><input type="number" name="certificate_min_assignments" class="form-control form-control-sm" value="<?= (int)($editCourse['certificate_min_assignments'] ?? 0) ?>"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Short Description</label><input type="text" name="short_description" class="form-control form-control-sm" value="<?= e($editCourse['short_description'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Thumbnail (JPG/PNG/WebP)</label><input type="file" name="thumbnail" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
      <div class="col-md-2 d-flex align-items-end"><div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="is_featured" id="cFeat"<?= !empty($editCourse['is_featured']) ? ' checked' : '' ?>><label class="form-check-label small" for="cFeat">Featured</label></div></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Full Description</label><textarea name="description" class="form-control form-control-sm" rows="3"><?= e($editCourse['description'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Learning Outcomes (one per line)</label><textarea name="learning_outcomes" class="form-control form-control-sm" rows="3"><?= e($editCourse['learning_outcomes'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Syllabus Modules (one per line)</label><textarea name="syllabus" class="form-control form-control-sm" rows="3"><?= e($editCourse['syllabus'] ?? '') ?></textarea></div>
      <div class="col-12"><button class="btn btn-sm btn-primary px-4"><?= $editCourse ? 'Update Course' : 'Create Course' ?></button></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">All Courses (<?= count($courses) ?>)</h6></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Course</th><th>Category</th><th>Duration / Level</th><th>Fee</th><th>Enrolled</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($courses as $c): ?>
          <tr>
            <td class="fw-semibold small"><?= e($c['title']) ?><?= $c['is_featured'] ? ' <span class="badge bg-warning text-dark ms-1">Featured</span>' : '' ?></td>
            <td class="small"><?= e($c['cat_name'] ?: '—') ?></td>
            <td class="small"><?= e($c['duration']) ?> · <?= e($c['level']) ?></td>
            <td class="small"><?= (float)$c['fee'] > 0 ? e(format_currency($c['fee'])) : 'Free' ?></td>
            <td class="small"><?= (int)$c['enroll_cnt'] ?> / <?= (int)$c['max_students'] ?></td>
            <td><?= status_badge($c['status']) ?></td>
            <td>
              <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">Edit</a>
              <a href="<?= e(url('employee/courses.php?course_id=' . (int)$c['id'])) ?>" class="btn btn-sm btn-outline-success py-0">Syllabus &amp; Lessons</a>
              <?php if ($c['status'] !== 'archived'): ?>
                <form method="post" class="d-inline" data-confirm="Archive this course?"><?= csrf_field() ?><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-dark py-0">Archive</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
