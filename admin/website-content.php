<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_admin_portal();
$portalType = 'admin';
$pageTitle = 'Website Content Management (CMS)';
$pdo = db();

$tab = clean_str($_GET['tab'] ?? 'home', 30);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save_content') {
        foreach (['hero_badge', 'hero_title', 'hero_subtitle', 'about_intro', 'about_mission', 'about_vision', 'footer_about'] as $k) {
            if (isset($_POST[$k])) save_setting($k, clean_str($_POST[$k], 2000), 'cms');
        }
        log_activity('cms_content_updated', 'settings', null, 'Updated homepage/about/footer copy.');
        set_flash('success', 'Website content updated.');
        redirect('admin/website-content.php?tab=home');
    } elseif ($act === 'add_service') {
        $title = clean_str($_POST['title'] ?? '', 150);
        if ($title !== '') {
            $pdo->prepare('INSERT INTO services (title, slug, icon, short_description, description, features, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$title, generate_unique_slug('services', $title), clean_str($_POST['icon'] ?? 'bi-laptop', 60), clean_str($_POST['short_description'] ?? '', 320), clean_str($_POST['description'] ?? '', 2000), clean_str($_POST['features'] ?? '', 2000), (int)($_POST['sort_order'] ?? 0)]);
            set_flash('success', 'Service added.');
        }
        redirect('admin/website-content.php?tab=services');
    } elseif ($act === 'del_service') {
        $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('info', 'Service deleted.');
        redirect('admin/website-content.php?tab=services');
    } elseif ($act === 'add_faq') {
        $pdo->prepare('INSERT INTO faqs (category, question, answer, sort_order) VALUES (?, ?, ?, ?)')
            ->execute([clean_str($_POST['category'] ?? 'General', 80), clean_str($_POST['question'] ?? '', 300), clean_str($_POST['answer'] ?? '', 2000), (int)($_POST['sort_order'] ?? 0)]);
        set_flash('success', 'FAQ added.');
        redirect('admin/website-content.php?tab=faqs');
    } elseif ($act === 'del_faq') {
        $pdo->prepare('DELETE FROM faqs WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('info', 'FAQ removed.');
        redirect('admin/website-content.php?tab=faqs');
    } elseif ($act === 'toggle_testimonial') {
        $pdo->prepare('UPDATE testimonials SET is_approved = ? WHERE id = ?')->execute([(int)$_POST['approve'], (int)$_POST['id']]);
        set_flash('success', 'Testimonial approval updated.');
        redirect('admin/website-content.php?tab=testimonials');
    } elseif ($act === 'del_testimonial') {
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('info', 'Testimonial deleted.');
        redirect('admin/website-content.php?tab=testimonials');
    }
}

$services = $pdo->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
$faqs = $pdo->query('SELECT * FROM faqs ORDER BY category, sort_order, id')->fetchAll();
$testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY is_approved ASC, created_at DESC')->fetchAll();

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<ul class="nav nav-pills mb-4 gap-2">
  <li class="nav-item"><a class="nav-link<?= $tab === 'home' ? ' active' : '' ?>" href="?tab=home">Homepage, About &amp; Footer</a></li>
  <li class="nav-item"><a class="nav-link<?= $tab === 'services' ? ' active' : '' ?>" href="?tab=services">Services (<?= count($services) ?>)</a></li>
  <li class="nav-item"><a class="nav-link<?= $tab === 'faqs' ? ' active' : '' ?>" href="?tab=faqs">FAQs (<?= count($faqs) ?>)</a></li>
  <li class="nav-item"><a class="nav-link<?= $tab === 'testimonials' ? ' active' : '' ?>" href="?tab=testimonials">Testimonials (<?= count($testimonials) ?>)</a></li>
</ul>

<?php if ($tab === 'home'): ?>
  <div class="th-panel p-4">
    <form method="post" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_content">
      <div class="col-md-6"><label class="form-label small fw-semibold">Hero Badge</label><input type="text" name="hero_badge" class="form-control" value="<?= e(get_setting('hero_badge')) ?>"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Hero Title</label><input type="text" name="hero_title" class="form-control" value="<?= e(get_setting('hero_title')) ?>"></div>
      <div class="col-12"><label class="form-label small fw-semibold">Hero Subtitle</label><textarea name="hero_subtitle" class="form-control" rows="2"><?= e(get_setting('hero_subtitle')) ?></textarea></div>
      <div class="col-12"><label class="form-label small fw-semibold">About Us Introduction</label><textarea name="about_intro" class="form-control" rows="3"><?= e(get_setting('about_intro')) ?></textarea></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Mission Statement</label><textarea name="about_mission" class="form-control" rows="3"><?= e(get_setting('about_mission')) ?></textarea></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Vision Statement</label><textarea name="about_vision" class="form-control" rows="3"><?= e(get_setting('about_vision')) ?></textarea></div>
      <div class="col-12"><label class="form-label small fw-semibold">Footer About Text</label><textarea name="footer_about" class="form-control" rows="2"><?= e(get_setting('footer_about')) ?></textarea></div>
      <div class="col-12"><button class="btn btn-primary px-4">Save Website Copy</button></div>
    </form>
  </div>
<?php elseif ($tab === 'services'): ?>
  <div class="th-panel p-4 mb-4">
    <h6 class="fw-bold mb-3">Add Service</h6>
    <form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_service">
      <div class="col-md-4"><input type="text" name="title" class="form-control form-control-sm" placeholder="Service Title *" required></div>
      <div class="col-md-2"><input type="text" name="icon" class="form-control form-control-sm" value="bi-laptop" placeholder="Icon class"></div>
      <div class="col-md-2"><input type="number" name="sort_order" class="form-control form-control-sm" value="1" placeholder="Order"></div>
      <div class="col-md-4"><input type="text" name="short_description" class="form-control form-control-sm" placeholder="Short summary"></div>
      <div class="col-md-6"><textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Full description"></textarea></div>
      <div class="col-md-4"><textarea name="features" class="form-control form-control-sm" rows="2" placeholder="Features (one per line)"></textarea></div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Add Service</button></div>
    </form>
  </div>
  <div class="th-panel"><table class="table th-table"><thead><tr><th>Service</th><th>Summary</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($services as $s): ?><tr><td class="fw-semibold small"><i class="bi <?= e($s['icon']) ?> text-primary me-2"></i><?= e($s['title']) ?></td><td class="small text-secondary"><?= e($s['short_description']) ?></td><td><form method="post" data-confirm="Delete service?"><?= csrf_field() ?><input type="hidden" name="action" value="del_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Delete</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php elseif ($tab === 'faqs'): ?>
  <div class="th-panel p-4 mb-4">
    <h6 class="fw-bold mb-3">Add FAQ</h6>
    <form method="post" class="row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_faq">
      <div class="col-md-3"><input type="text" name="category" class="form-control form-control-sm" value="General" placeholder="Category"></div>
      <div class="col-md-7"><input type="text" name="question" class="form-control form-control-sm" placeholder="Question *" required></div>
      <div class="col-md-2"><input type="number" name="sort_order" class="form-control form-control-sm" value="1"></div>
      <div class="col-md-10"><textarea name="answer" class="form-control form-control-sm" rows="2" placeholder="Answer *" required></textarea></div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Add FAQ</button></div>
    </form>
  </div>
  <div class="th-panel"><table class="table th-table"><thead><tr><th>Category</th><th>Question &amp; Answer</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($faqs as $f): ?><tr><td class="small"><span class="badge bg-light text-dark border"><?= e($f['category']) ?></span></td><td class="small"><strong><?= e($f['question']) ?></strong><div class="text-secondary"><?= e($f['answer']) ?></div></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del_faq"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Delete</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php else: ?>
  <div class="th-panel"><table class="table th-table"><thead><tr><th>Author</th><th>Feedback</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($testimonials as $t): ?><tr>
      <td class="small fw-semibold"><?= e($t['author_name']) ?><div class="text-muted fw-normal"><?= e($t['author_role']) ?></div></td>
      <td class="small"><?= e($t['content']) ?></td>
      <td class="small text-warning"><?= (int)$t['rating'] ?>/5</td>
      <td><?= $t['is_approved'] ? status_badge('approved') : status_badge('pending') ?></td>
      <td>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_testimonial"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="approve" value="<?= $t['is_approved'] ? 0 : 1 ?>"><button class="btn btn-sm py-0 <?= $t['is_approved'] ? 'btn-outline-warning' : 'btn-success' ?>"><?= $t['is_approved'] ? 'Unapprove' : 'Approve' ?></button></form>
        <form method="post" class="d-inline" data-confirm="Delete testimonial?"><?= csrf_field() ?><input type="hidden" name="action" value="del_testimonial"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0">Del</button></form>
      </td>
    </tr><?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
