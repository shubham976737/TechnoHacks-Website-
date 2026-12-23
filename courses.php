<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Courses';

$pdo = db();
$search = clean_str($_GET['q'] ?? '', 120);
$catSlug = clean_str($_GET['category'] ?? '', 100);
$level = clean_str($_GET['level'] ?? '', 40);

$categories = $pdo->query('SELECT id, name, slug FROM course_categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();

$where = ["c.status = 'published'", "c.is_active = 1"];
$params = [];

if ($search !== '') {
    $where[] = '(c.title LIKE ? OR c.short_description LIKE ? OR c.description LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($catSlug !== '') {
    $where[] = 'cat.slug = ?';
    $params[] = $catSlug;
}
if (in_array($level, ['Beginner', 'Intermediate', 'Advanced', 'All Levels'], true)) {
    $where[] = 'c.level = ?';
    $params[] = $level;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c LEFT JOIN course_categories cat ON cat.id = c.category_id WHERE {$whereSql}");
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), 9);

$sql = "SELECT c.*, cat.name AS category_name
        FROM courses c
        LEFT JOIN course_categories cat ON cat.id = c.category_id
        WHERE {$whereSql}
        ORDER BY c.is_featured DESC, c.created_at DESC
        LIMIT {$pg['per_page']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Training Catalog</span>
    <h1 class="display-5 mb-2">Explore Our Courses</h1>
    <p class="lead text-white-50 mb-0">Practical, mentor-supported technology programs with verifiable completion certificates.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container">
    <form method="get" class="th-card p-3 p-md-4 mb-4">
      <div class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Search Courses</label>
          <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="e.g. PHP, Python, Cybersecurity...">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Category</label>
          <select name="category" class="form-select">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['slug']) ?>"<?= $catSlug === $cat['slug'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold">Level</label>
          <select name="level" class="form-select">
            <option value="">All Levels</option>
            <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'All Levels'] as $lv): ?>
              <option value="<?= e($lv) ?>"<?= $level === $lv ? ' selected' : '' ?>><?= e($lv) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-th-primary w-100">Filter</button>
          <a href="<?= e(url('courses.php')) ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
      </div>
    </form>

    <?php if (empty($courses)): ?>
      <div class="th-card p-5 text-center">
        <i class="bi bi-search fs-1 text-muted d-block mb-2"></i>
        <h5 class="fw-bold">No courses matched your filters</h5>
        <p class="text-secondary small mb-3">Try clearing your search or selecting another category.</p>
        <a href="<?= e(url('courses.php')) ?>" class="btn btn-primary btn-sm">Show All Courses</a>
      </div>
    <?php else: ?>
      <div class="row g-4 mb-4">
        <?php foreach ($courses as $course): ?>
          <div class="col-md-6 col-lg-4">
            <div class="th-card h-100 d-flex flex-column">
              <img src="<?= e(course_thumbnail_url($course['thumbnail'])) ?>" alt="<?= e($course['title']) ?>" class="th-card-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                  <span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($course['category_name'] ?? 'General') ?></span>
                  <span class="badge bg-light text-dark border rounded-pill"><?= e($course['level']) ?></span>
                </div>
                <h5 class="fw-bold mb-2"><?= e($course['title']) ?></h5>
                <p class="text-secondary small flex-grow-1"><?= e($course['short_description'] ?: mb_substr(strip_tags((string)$course['description']), 0, 125)) ?></p>
                <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-2 small text-muted">
                  <span><i class="bi bi-clock me-1 text-primary"></i><?= e($course['duration'] ?: 'Flexible') ?></span>
                  <span class="fw-bold text-dark"><?= (float)$course['fee'] > 0 ? e(format_currency($course['fee'])) : 'Free' ?></span>
                </div>
                <a href="<?= e(url('course-details.php?slug=' . urlencode($course['slug']))) ?>" class="btn btn-th-primary btn-sm mt-3 w-100">View Details &amp; Enroll</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?= render_pagination($pg) ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
