<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Manage Internships';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = clean_str($_POST['title'] ?? '', 180);
        $dept = clean_str($_POST['department'] ?? '', 120);
        $tech = clean_str($_POST['technology'] ?? '', 180);
        $dur = clean_str($_POST['duration'] ?? '', 80);
        $stip = clean_str($_POST['stipend_info'] ?? 'Performance-Based Certificate', 120);
        $mode = validate_enum($_POST['mode'] ?? 'remote', ['onsite', 'remote', 'hybrid'], 'remote');
        $desc = clean_str($_POST['description'] ?? '', 4000);
        $elig = clean_str($_POST['eligibility'] ?? '', 1500);
        $skills = clean_str($_POST['skills_required'] ?? '', 500);
        $max = max(1, (int)($_POST['max_positions'] ?? 20));
        $deadline = clean_str($_POST['application_deadline'] ?? '', 20) ?: null;
        $status = validate_enum($_POST['status'] ?? 'active', ['draft', 'active', 'closed', 'archived'], 'active');
        $feat = isset($_POST['is_featured']) ? 1 : 0;

        if ($title !== '' && $dept !== '' && $dur !== '') {
            $slug = generate_unique_slug('internship_programs', $title, $id > 0 ? $id : null);
            if ($id > 0) {
                $pdo->prepare('UPDATE internship_programs SET title=?, slug=?, department=?, technology=?, duration=?, stipend_info=?, mode=?, description=?, eligibility=?, skills_required=?, max_positions=?, application_deadline=?, status=?, is_featured=? WHERE id=?')
                    ->execute([$title, $slug, $dept, $tech, $dur, $stip, $mode, $desc, $elig, $skills, $max, $deadline, $status, $feat, $id]);
                set_flash('success', 'Internship program updated.');
            } else {
                $pdo->prepare('INSERT INTO internship_programs (title, slug, department, technology, duration, stipend_info, mode, description, eligibility, skills_required, max_positions, application_deadline, status, is_featured, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $slug, $dept, $tech, $dur, $stip, $mode, $desc, $elig, $skills, $max, $deadline, $status, $feat, $user['id']]);
                set_flash('success', 'Internship program created.');
            }
        }
    } elseif ($act === 'status') {
        $pdo->prepare('UPDATE internship_programs SET status = ? WHERE id = ?')->execute([validate_enum($_POST['status'] ?? 'closed', ['active','closed','archived','draft'], 'closed'), (int)$_POST['id']]);
        set_flash('info', 'Internship status updated.');
    }
    redirect('admin/internships.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM internship_programs WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

$programs = $pdo->query("SELECT ip.*, (SELECT COUNT(*) FROM internship_applications ia WHERE ia.internship_id=ip.id) AS app_cnt FROM internship_programs ip ORDER BY ip.created_at DESC")->fetchAll();
require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel mb-4">
  <div class="th-panel-header"><h6 class="fw-bold mb-0"><?= $edit ? 'Edit Internship' : 'Create Internship Program' ?></h6><?php if ($edit): ?><a href="internships.php" class="btn btn-sm btn-outline-secondary">Cancel</a><?php endif; ?></div>
  <div class="th-panel-body">
    <form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="col-md-4"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control form-control-sm" value="<?= e($edit['title'] ?? '') ?>" required></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Department *</label><input type="text" name="department" class="form-control form-control-sm" value="<?= e($edit['department'] ?? '') ?>" required></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Duration *</label><input type="text" name="duration" class="form-control form-control-sm" value="<?= e($edit['duration'] ?? '3 Months') ?>" required></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Mode</label><select name="mode" class="form-select form-select-sm"><option value="remote"<?= ($edit['mode'] ?? '') === 'remote' ? ' selected' : '' ?>>Remote</option><option value="hybrid"<?= ($edit['mode'] ?? '') === 'hybrid' ? ' selected' : '' ?>>Hybrid</option><option value="onsite"<?= ($edit['mode'] ?? '') === 'onsite' ? ' selected' : '' ?>>Onsite</option></select></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="active"<?= ($edit['status'] ?? '') === 'active' ? ' selected' : '' ?>>Active</option><option value="draft"<?= ($edit['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft</option><option value="closed"<?= ($edit['status'] ?? '') === 'closed' ? ' selected' : '' ?>>Closed</option></select></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Technology Stack</label><input type="text" name="technology" class="form-control form-control-sm" value="<?= e($edit['technology'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Skills Required</label><input type="text" name="skills_required" class="form-control form-control-sm" value="<?= e($edit['skills_required'] ?? '') ?>"></div>
      <div class="col-md-2"><label class="form-label small fw-semibold">Max Positions</label><input type="number" name="max_positions" class="form-control form-control-sm" value="<?= (int)($edit['max_positions'] ?? 20) ?>"></div>
      <div class="col-md-3"><label class="form-label small fw-semibold">Deadline</label><input type="date" name="application_deadline" class="form-control form-control-sm" value="<?= e($edit['application_deadline'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"><?= e($edit['description'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Eligibility</label><textarea name="eligibility" class="form-control form-control-sm" rows="2"><?= e($edit['eligibility'] ?? '') ?></textarea></div>
      <div class="col-md-2 d-flex flex-column justify-content-end gap-1"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="iFeat"<?= !empty($edit['is_featured']) ? ' checked' : '' ?>><label class="form-check-label small" for="iFeat">Featured</label></div><button class="btn btn-sm btn-primary w-100"><?= $edit ? 'Update' : 'Create' ?></button></div>
    </form>
  </div>
</div>

<div class="th-panel">
  <div class="th-panel-header"><h6 class="fw-bold mb-0">Internship Programs (<?= count($programs) ?>)</h6><a href="<?= e(url('employee/internships.php')) ?>" class="btn btn-sm btn-outline-primary">Review Applications</a></div>
  <div class="table-responsive">
    <table class="table th-table">
      <thead><tr><th>Program</th><th>Dept / Mode</th><th>Duration</th><th>Apps</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($programs as $p): ?>
          <tr>
            <td class="fw-semibold small"><?= e($p['title']) ?></td>
            <td class="small"><?= e($p['department']) ?> · <?= ucfirst($p['mode']) ?></td>
            <td class="small"><?= e($p['duration']) ?></td>
            <td class="small"><?= (int)$p['app_cnt'] ?></td>
            <td class="small"><?= e(format_date($p['application_deadline'])) ?></td>
            <td><?= status_badge($p['status']) ?></td>
            <td>
              <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary py-0">Edit</a>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="status" value="<?= $p['status'] === 'active' ? 'closed' : 'active' ?>"><button class="btn btn-sm btn-outline-secondary py-0"><?= $p['status'] === 'active' ? 'Close' : 'Open' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
