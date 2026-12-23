<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_any_permission(['manage_courses', 'manage_materials', 'manage_quizzes', 'manage_attendance', 'manage_assignments']);
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Courses, Syllabus & Lessons Management';
$pdo = db();

// Update Course Syllabus & Learning Outcomes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_syllabus') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $syllabus = clean_str($_POST['syllabus'] ?? '', 6000);
    $outcomes = clean_str($_POST['learning_outcomes'] ?? '', 4000);
    $shortDesc = clean_str($_POST['short_description'] ?? '', 350);
    $duration = clean_str($_POST['duration'] ?? '', 80);
    $level = validate_enum($_POST['level'] ?? 'Beginner', ['Beginner', 'Intermediate', 'Advanced', 'All Levels'], 'Beginner');

    if (!can_manage_course($user, $courseId)) {
        set_flash('danger', 'You do not have permission to edit this course.');
    } else {
        $pdo->prepare(
            'UPDATE courses SET short_description = ?, syllabus = ?, learning_outcomes = ?, duration = ?, level = ? WHERE id = ?'
        )->execute([$shortDesc ?: null, $syllabus ?: null, $outcomes ?: null, $duration ?: null, $level, $courseId]);

        // Notify enrolled active students
        $stus = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ? AND status = 'active'");
        $stus->execute([$courseId]);
        $cTitleStmt = $pdo->prepare('SELECT title FROM courses WHERE id = ?');
        $cTitleStmt->execute([$courseId]);
        $cTitle = (string)$cTitleStmt->fetchColumn();
        foreach ($stus->fetchAll(PDO::FETCH_COLUMN) as $sid) {
            create_notification((int)$sid, 'Syllabus Updated', "The syllabus for {$cTitle} has been updated by your instructor.", 'info', url('student/materials.php?course_id=' . $courseId));
        }

        log_activity('syllabus_updated', 'course', $courseId, "Updated syllabus for {$cTitle}");
        set_flash('success', 'Course syllabus and details saved successfully.');
        redirect('employee/courses.php?course_id=' . $courseId);
    }
}

// Add lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_lesson') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $desc = clean_str($_POST['description'] ?? '', 500);
    $content = clean_str($_POST['content'] ?? '', 5000);
    $videoUrl = clean_str($_POST['video_url'] ?? '', 500);
    $order = (int)($_POST['lesson_order'] ?? 1);
    $dur = (int)($_POST['duration_minutes'] ?? 0);

    if (!can_manage_course($user, $courseId)) {
        set_flash('danger', 'You are not authorized for this course.');
    } elseif ($title === '' || !is_valid_url($videoUrl)) {
        set_flash('danger', 'Please enter a valid lesson title and video URL.');
    } else {
        $pdo->prepare('INSERT INTO course_lessons (course_id, title, description, content, video_url, lesson_order, duration_minutes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$courseId, $title, $desc ?: null, $content ?: null, $videoUrl ?: null, $order, $dur, $user['id']]);
        log_activity('lesson_added', 'course', $courseId, "Added lesson: {$title}");
        set_flash('success', 'Lesson added successfully.');
        redirect('employee/courses.php?course_id=' . $courseId);
    }
}

// Edit existing lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_lesson') {
    require_csrf();
    $lessonId = (int)($_POST['lesson_id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $desc = clean_str($_POST['description'] ?? '', 500);
    $content = clean_str($_POST['content'] ?? '', 5000);
    $videoUrl = clean_str($_POST['video_url'] ?? '', 500);
    $order = (int)($_POST['lesson_order'] ?? 1);
    $dur = (int)($_POST['duration_minutes'] ?? 0);

    if (!can_manage_course($user, $courseId) || $title === '' || !is_valid_url($videoUrl)) {
        set_flash('danger', 'Invalid lesson details or unauthorized course.');
    } else {
        $pdo->prepare('UPDATE course_lessons SET title=?, description=?, content=?, video_url=?, lesson_order=?, duration_minutes=? WHERE id=? AND course_id=?')
            ->execute([$title, $desc ?: null, $content ?: null, $videoUrl ?: null, $order, $dur, $lessonId, $courseId]);
        log_activity('lesson_updated', 'course_lesson', $lessonId, "Updated lesson: {$title}");
        set_flash('success', 'Lesson updated successfully.');
        redirect('employee/courses.php?course_id=' . $courseId);
    }
}

// Delete lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_lesson') {
    require_csrf();
    $lessonId = (int)($_POST['lesson_id'] ?? 0);
    $courseId = (int)($_POST['course_id'] ?? 0);
    if (can_manage_course($user, $courseId)) {
        $pdo->prepare('DELETE FROM course_lessons WHERE id = ? AND course_id = ?')->execute([$lessonId, $courseId]);
        log_activity('lesson_deleted', 'course_lesson', $lessonId, "Deleted lesson from course #{$courseId}");
        set_flash('info', 'Lesson removed.');
    }
    redirect('employee/courses.php?course_id=' . $courseId);
}

// Publish announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'announce') {
    require_csrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = clean_str($_POST['title'] ?? '', 180);
    $content = clean_str($_POST['content'] ?? '', 2000);
    if (!can_manage_course($user, $courseId) || $title === '' || $content === '') {
        set_flash('danger', 'Invalid announcement details.');
    } else {
        $pdo->prepare("INSERT INTO announcements (course_id, audience, title, content, created_by) VALUES (?, 'course', ?, ?, ?)")
            ->execute([$courseId, $title, $content, $user['id']]);
        set_flash('success', 'Course announcement published.');
        redirect('employee/courses.php?course_id=' . $courseId);
    }
}

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$courses = $pdo->query(
    "SELECT c.*, cat.name AS cat_name,
        (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ('active','completed')) AS student_count,
        (SELECT COUNT(*) FROM course_lessons l WHERE l.course_id = c.id) AS lesson_count
     FROM courses c LEFT JOIN course_categories cat ON cat.id = c.category_id
     WHERE c.id IN ({$in}) ORDER BY c.title"
)->fetchAll();

$selCourse = (int)($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$activeCourse = null;
foreach ($courses as $c) {
    if ((int)$c['id'] === $selCourse) {
        $activeCourse = $c;
        break;
    }
}
$lessons = [];
if ($activeCourse && can_manage_course($user, $selCourse)) {
    $ls = $pdo->prepare('SELECT * FROM course_lessons WHERE course_id = ? ORDER BY lesson_order, id');
    $ls->execute([$selCourse]);
    $lessons = $ls->fetchAll();
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if (empty($courses)): ?>
  <div class="th-panel p-5 text-center text-muted">No subjects have been assigned to you yet. Contact your Super Admin to assign your courses.</div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($courses as $c): ?>
      <div class="col-md-6 col-xl-4">
        <div class="th-kpi-card d-flex flex-column<?= (int)$c['id'] === $selCourse ? ' border-primary' : '' ?>">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
            <span class="badge bg-primary-subtle text-primary"><?= e($c['cat_name'] ?: 'Course') ?></span>
            <?= status_badge($c['status']) ?>
          </div>
          <h6 class="fw-bold mb-1"><?= e($c['title']) ?></h6>
          <div class="small text-muted mb-3"><?= (int)$c['student_count'] ?> enrolled · <?= (int)$c['lesson_count'] ?> lessons</div>
          <div class="d-flex flex-wrap gap-1 mt-auto">
            <a href="?course_id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-primary flex-fill">Syllabus &amp; Lessons</a>
            <a href="<?= e(url('employee/materials.php?course_id=' . (int)$c['id'])) ?>" class="btn btn-sm btn-outline-secondary">Materials</a>
            <a href="<?= e(url('employee/quiz-create.php')) ?>" class="btn btn-sm btn-outline-dark">Set Quiz</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($activeCourse): ?>
    <!-- Syllabus & Learning Outcomes Management -->
    <div class="th-panel mb-4">
      <div class="th-panel-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-journal-text text-primary me-2"></i>Manage Syllabus — <?= e($activeCourse['title']) ?></h6>
        <div class="d-flex gap-2">
          <a href="<?= e(url('employee/assignments.php')) ?>" class="btn btn-sm btn-outline-primary">Assignments</a>
          <a href="<?= e(url('employee/attendance.php?course_id=' . (int)$selCourse)) ?>" class="btn btn-sm btn-outline-success">Attendance</a>
          <a href="<?= e(url('employee/quizzes.php')) ?>" class="btn btn-sm btn-outline-dark">Quizzes</a>
        </div>
      </div>
      <div class="th-panel-body">
        <form method="post" class="row g-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_syllabus">
          <input type="hidden" name="course_id" value="<?= (int)$selCourse ?>">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Short Description</label>
            <input type="text" name="short_description" class="form-control form-control-sm" value="<?= e($activeCourse['short_description'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Duration</label>
            <input type="text" name="duration" class="form-control form-control-sm" value="<?= e($activeCourse['duration'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Level</label>
            <select name="level" class="form-select form-select-sm">
              <?php foreach (['Beginner','Intermediate','Advanced','All Levels'] as $lv): ?>
                <option value="<?= e($lv) ?>"<?= ($activeCourse['level'] ?? '') === $lv ? ' selected' : '' ?>><?= e($lv) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Course Syllabus <span class="text-muted">(one module per line — shown on public page)</span></label>
            <textarea name="syllabus" class="form-control form-control-sm" rows="6" placeholder="Module 1: Introduction...&#10;Module 2: Core Concepts..."><?= e($activeCourse['syllabus'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Learning Outcomes <span class="text-muted">(one outcome per line)</span></label>
            <textarea name="learning_outcomes" class="form-control form-control-sm" rows="6" placeholder="Build real-world web apps..."><?= e($activeCourse['learning_outcomes'] ?? '') ?></textarea>
          </div>
          <div class="col-12 d-flex justify-content-between align-items-center">
            <span class="small text-muted">Changes notify enrolled students and update the public course page immediately.</span>
            <button type="submit" class="btn btn-sm btn-primary px-4"><i class="bi bi-save me-1"></i>Save Syllabus</button>
          </div>
        </form>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="th-panel">
          <div class="th-panel-header"><h6 class="fw-bold mb-0">Lessons (<?= count($lessons) ?>)</h6></div>
          <div class="list-group list-group-flush">
            <?php if (empty($lessons)): ?><div class="p-4 text-center small text-muted">No lessons added yet.</div>
            <?php else: foreach ($lessons as $l): ?>
              <div class="list-group-item py-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-bold small">#<?= (int)$l['lesson_order'] ?> — <?= e($l['title']) ?> <span class="text-muted fw-normal">(<?= (int)$l['duration_minutes'] ?> min)</span></div>
                    <?php if ($l['description']): ?><div class="small text-secondary"><?= e($l['description']) ?></div><?php endif; ?>
                  </div>
                  <div class="d-flex gap-1 flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#el<?= (int)$l['id'] ?>">Edit</button>
                    <form method="post" class="d-inline" data-confirm="Delete this lesson?">
                      <?= csrf_field() ?><input type="hidden" name="action" value="delete_lesson"><input type="hidden" name="course_id" value="<?= (int)$selCourse ?>"><input type="hidden" name="lesson_id" value="<?= (int)$l['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                    </form>
                  </div>
                </div>
              </div>
              <div class="modal fade" id="el<?= (int)$l['id'] ?>" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
                <?= csrf_field() ?><input type="hidden" name="action" value="edit_lesson"><input type="hidden" name="course_id" value="<?= (int)$selCourse ?>"><input type="hidden" name="lesson_id" value="<?= (int)$l['id'] ?>">
                <div class="modal-header"><h6 class="modal-title fw-bold">Edit Lesson</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body d-grid gap-2">
                  <input type="text" name="title" class="form-control form-control-sm" value="<?= e($l['title']) ?>" required>
                  <div class="row g-2">
                    <div class="col-6"><input type="number" name="lesson_order" class="form-control form-control-sm" value="<?= (int)$l['lesson_order'] ?>" placeholder="Order"></div>
                    <div class="col-6"><input type="number" name="duration_minutes" class="form-control form-control-sm" value="<?= (int)$l['duration_minutes'] ?>" placeholder="Minutes"></div>
                  </div>
                  <input type="text" name="description" class="form-control form-control-sm" value="<?= e($l['description'] ?? '') ?>" placeholder="Summary">
                  <textarea name="content" class="form-control form-control-sm" rows="3" placeholder="Lesson notes"><?= e($l['content'] ?? '') ?></textarea>
                  <input type="url" name="video_url" class="form-control form-control-sm" value="<?= e($l['video_url'] ?? '') ?>" placeholder="Video URL">
                </div>
                <div class="modal-footer"><button class="btn btn-sm btn-primary">Save Changes</button></div>
              </form></div></div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="th-panel mb-4">
          <div class="th-panel-header"><h6 class="fw-bold mb-0">Add Lesson</h6></div>
          <div class="th-panel-body">
            <form method="post" class="d-grid gap-2">
              <?= csrf_field() ?><input type="hidden" name="action" value="add_lesson"><input type="hidden" name="course_id" value="<?= (int)$selCourse ?>">
              <input type="text" name="title" class="form-control form-control-sm" placeholder="Lesson title *" required>
              <div class="row g-2">
                <div class="col-6"><input type="number" name="lesson_order" class="form-control form-control-sm" value="<?= count($lessons) + 1 ?>" placeholder="Order"></div>
                <div class="col-6"><input type="number" name="duration_minutes" class="form-control form-control-sm" value="30" placeholder="Minutes"></div>
              </div>
              <input type="text" name="description" class="form-control form-control-sm" placeholder="Short summary">
              <textarea name="content" class="form-control form-control-sm" rows="3" placeholder="Lesson notes/content"></textarea>
              <input type="url" name="video_url" class="form-control form-control-sm" placeholder="Authorized video URL (optional)">
              <button class="btn btn-sm btn-primary">Save Lesson</button>
            </form>
          </div>
        </div>
        <div class="th-panel">
          <div class="th-panel-header"><h6 class="fw-bold mb-0">Course Announcement</h6></div>
          <div class="th-panel-body">
            <form method="post" class="d-grid gap-2">
              <?= csrf_field() ?><input type="hidden" name="action" value="announce"><input type="hidden" name="course_id" value="<?= (int)$selCourse ?>">
              <input type="text" name="title" class="form-control form-control-sm" placeholder="Announcement title *" required>
              <textarea name="content" class="form-control form-control-sm" rows="2" placeholder="Message for enrolled students *" required></textarea>
              <button class="btn btn-sm btn-outline-primary">Publish Announcement</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
