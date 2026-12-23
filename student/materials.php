<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Course Materials & Lessons';
$pdo = db();

$enrolled = $pdo->prepare(
    "SELECT c.id, c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND e.status IN ('active','completed') ORDER BY c.title"
);
$enrolled->execute([$user['id']]);
$myCourses = $enrolled->fetchAll();

$selectedCourse = (int)($_GET['course_id'] ?? ($myCourses[0]['id'] ?? 0));
$allowedIds = array_map('intval', array_column($myCourses, 'id'));
if ($selectedCourse > 0 && !in_array($selectedCourse, $allowedIds, true)) {
    $selectedCourse = $myCourses[0]['id'] ?? 0;
}

$lessons = [];
$materials = [];
if ($selectedCourse > 0) {
    $lStmt = $pdo->prepare('SELECT * FROM course_lessons WHERE course_id = ? AND is_published = 1 ORDER BY lesson_order ASC, id ASC');
    $lStmt->execute([$selectedCourse]);
    $lessons = $lStmt->fetchAll();

    $mStmt = $pdo->prepare('SELECT cm.*, cl.title AS lesson_title FROM course_materials cm LEFT JOIN course_lessons cl ON cl.id = cm.lesson_id WHERE cm.course_id = ? AND cm.is_published = 1 ORDER BY cm.created_at DESC');
    $mStmt->execute([$selectedCourse]);
    $materials = $mStmt->fetchAll();
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<?php if (empty($myCourses)): ?>
  <div class="th-panel p-5 text-center text-secondary">
    <i class="bi bi-folder-x fs-1 text-muted d-block mb-2"></i>
    <h5 class="fw-bold">No Enrolled Courses</h5>
    <p class="small mb-3">Course materials unlock once your course registration is approved.</p>
    <a href="courses.php" class="btn btn-primary btn-sm">Go to Courses</a>
  </div>
<?php else: ?>
  <div class="th-panel p-3 mb-4">
    <form method="get" class="d-flex flex-wrap align-items-center gap-3">
      <label class="fw-semibold small mb-0">Select Enrolled Course:</label>
      <select name="course_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <?php foreach ($myCourses as $mc): ?>
          <option value="<?= (int)$mc['id'] ?>"<?= $selectedCourse === (int)$mc['id'] ? ' selected' : '' ?>><?= e($mc['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="th-panel h-100">
        <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-play-btn text-primary me-2"></i>Lessons (<?= count($lessons) ?>)</h6></div>
        <div class="list-group list-group-flush">
          <?php if (empty($lessons)): ?>
            <div class="p-4 text-center small text-muted">No lessons published yet for this course.</div>
          <?php else: foreach ($lessons as $idx => $l): ?>
            <div class="list-group-item p-3">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-bold small"><?= ($idx + 1) . '. ' . e($l['title']) ?></div>
                <?php if ($l['duration_minutes']): ?><span class="badge bg-light text-dark border"><?= (int)$l['duration_minutes'] ?> min</span><?php endif; ?>
              </div>
              <?php if ($l['description']): ?><div class="small text-secondary mt-1"><?= e($l['description']) ?></div><?php endif; ?>
              <?php if ($l['content']): ?><div class="small bg-light rounded p-2 mt-2"><?= nl2br(e($l['content'])) ?></div><?php endif; ?>
              <?php if ($l['video_url']): ?>
                <a href="<?= e($l['video_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary mt-2 py-0"><i class="bi bi-play-circle me-1"></i>Watch Authorized Video</a>
              <?php endif; ?>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="th-panel h-100">
        <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>Study Materials &amp; Resources (<?= count($materials) ?>)</h6></div>
        <div class="list-group list-group-flush">
          <?php if (empty($materials)): ?>
            <div class="p-4 text-center small text-muted">No study materials uploaded yet.</div>
          <?php else: foreach ($materials as $m): ?>
            <div class="list-group-item p-3 d-flex justify-content-between align-items-center gap-3">
              <div>
                <div class="fw-semibold small"><?= e($m['title']) ?> <span class="badge bg-info-subtle text-info text-uppercase ms-1" style="font-size:0.65rem;"><?= e($m['material_type']) ?></span></div>
                <?php if ($m['description']): ?><div class="text-secondary small"><?= e($m['description']) ?></div><?php endif; ?>
                <div class="text-muted" style="font-size:0.74rem;"><?= $m['lesson_title'] ? e($m['lesson_title']) . ' · ' : '' ?><?= e(format_date($m['created_at'])) ?></div>
              </div>
              <div class="flex-shrink-0">
                <?php if ($m['file_path']): ?>
                  <a href="<?= e(url('download.php?type=material&id=' . (int)$m['id'])) ?>" class="btn btn-sm btn-primary"><i class="bi bi-download me-1"></i>Download</a>
                <?php elseif ($m['external_url']): ?>
                  <a href="<?= e($m['external_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
