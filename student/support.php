<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_user_type(['student']);
$portalType = 'student';
$pageTitle = 'Student Support';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $subject = clean_str($_POST['subject'] ?? '', 180);
    $category = clean_str($_POST['category'] ?? 'General', 80);
    $message = clean_str($_POST['message'] ?? '', 3000);
    if ($subject === '' || mb_strlen($message) < 10) {
        set_flash('danger', 'Please provide a subject and detailed message.');
    } else {
        $pdo->prepare('INSERT INTO support_tickets (student_id, subject, category, message) VALUES (?, ?, ?, ?)')
            ->execute([$user['id'], $subject, $category, $message]);
        notify_permission_holders('manage_students', 'New Support Ticket', "{$user['full_name']}: {$subject}", 'warning', url('admin/support-tickets.php'));
        set_flash('success', 'Support ticket submitted! Our team will reply soon.');
        redirect('student/support.php');
    }
}

$tStmt = $pdo->prepare('SELECT * FROM support_tickets WHERE student_id = ? ORDER BY created_at DESC');
$tStmt->execute([$user['id']]);
$tickets = $tStmt->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><i class="bi bi-life-preserver text-primary me-2"></i>Create Support Ticket</h6></div>
  <div class="th-panel-body">
    <form method="post" class="row g-3">
      <?= csrf_field() ?>
      <div class="col-md-8">
        <label class="form-label small fw-semibold">Subject *</label>
        <input type="text" name="subject" class="form-control" required maxlength="180">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Category</label>
        <select name="category" class="form-select">
          <option>General</option>
          <option>Course Enrollment</option>
          <option>LMS &amp; Materials</option>
          <option>Quizzes &amp; Attendance</option>
          <option>Certificates</option>
          <option>Internships</option>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label small fw-semibold">Message *</label>
        <textarea name="message" class="form-control" rows="3" required></textarea>
      </div>
      <div class="col-12">
        <button type="submit" class="btn btn-primary px-4">Submit Ticket</button>
      </div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">My Tickets</h6></div>
  <div class="list-group list-group-flush">
    <?php if (empty($tickets)): ?>
      <div class="p-4 text-center text-muted small">No support tickets submitted yet.</div>
    <?php else: foreach ($tickets as $t): ?>
      <div class="list-group-item p-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <div class="fw-bold small"><?= e($t['subject']) ?> <span class="badge bg-light text-dark border ms-1"><?= e($t['category']) ?></span></div>
          <?= status_badge($t['status']) ?>
        </div>
        <p class="small text-secondary mb-2"><?= nl2br(e($t['message'])) ?></p>
        <?php if ($t['admin_reply']): ?>
          <div class="alert alert-info border-0 small py-2 mb-1"><strong>Staff Reply:</strong> <?= nl2br(e($t['admin_reply'])) ?></div>
        <?php endif; ?>
        <div class="text-muted" style="font-size:0.74rem;"><?= e(format_datetime($t['created_at'])) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
