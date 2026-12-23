<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_quizzes');
$portalType = is_super_admin($user) || has_role('admin', $user) ? 'admin' : 'employee';
$pageTitle = 'Quiz Results & Analytics';
$pdo = db();

$courseIds = accessible_course_ids($user);
$in = !empty($courseIds) ? implode(',', array_map('intval', $courseIds)) : '0';
$quizFilter = (int)($_GET['quiz_id'] ?? 0);

$quizzes = $pdo->query("SELECT id, title FROM quizzes WHERE course_id IN ({$in}) ORDER BY created_at DESC")->fetchAll();

$where = "q.course_id IN ({$in}) AND qa.status = 'submitted'";
$params = [];
if ($quizFilter > 0) {
    $where .= ' AND q.id = ?';
    $params[] = $quizFilter;
}

$sql = "SELECT qa.*, q.title AS quiz_title, c.title AS course_title, u.full_name, u.email
        FROM quiz_attempts qa
        JOIN quizzes q ON q.id = qa.quiz_id
        JOIN courses c ON c.id = q.course_id
        JOIN users u ON u.id = qa.student_id
        WHERE {$where}
        ORDER BY qa.submitted_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="quiz-results-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Quiz', 'Course', 'Student', 'Email', 'Attempt', 'Score', 'Total Marks', 'Percentage', 'Passed', 'Submitted At']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['quiz_title'], $r['course_title'], $r['full_name'], $r['email'], $r['attempt_number'], $r['score'], $r['total_marks'], $r['percentage'], $r['passed'] ? 'Yes' : 'No', $r['submitted_at']]);
    }
    fclose($out);
    exit;
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel">
  <div class="th-panel-header">
    <h6 class="fw-bold mb-0">Student Quiz Attempts (<?= count($rows) ?>)</h6>
    <form method="get" class="d-flex flex-wrap gap-2">
      <select name="quiz_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <option value="0">All Quizzes</option>
        <?php foreach ($quizzes as $q): ?><option value="<?= (int)$q['id'] ?>"<?= $quizFilter === (int)$q['id'] ? ' selected' : '' ?>><?= e($q['title']) ?></option><?php endforeach; ?>
      </select>
      <a href="?quiz_id=<?= $quizFilter ?>&export=csv" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Student</th><th>Quiz</th><th>Course</th><th>Attempt</th><th>Score</th><th>Result</th><th>Submitted</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="7" class="text-center text-muted py-4">No quiz attempts recorded yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td><div class="fw-semibold small"><?= e($r['full_name']) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= e($r['email']) ?></div></td>
            <td class="small fw-semibold"><?= e($r['quiz_title']) ?></td>
            <td class="small"><?= e($r['course_title']) ?></td>
            <td class="small">#<?= (int)$r['attempt_number'] ?></td>
            <td class="small"><strong><?= (float)$r['score'] ?></strong> / <?= (float)$r['total_marks'] ?> (<?= (float)$r['percentage'] ?>%)</td>
            <td><?= $r['passed'] ? '<span class="badge bg-success-subtle text-success rounded-pill">Passed</span>' : '<span class="badge bg-danger-subtle text-danger rounded-pill">Not Passed</span>' ?></td>
            <td class="small"><?= e(format_datetime($r['submitted_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
