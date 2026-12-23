<?php
if (!defined('TH_APP')) {
    http_response_code(403);
    exit;
}

$portalUser = current_user();
$portalType = $portalType ?? ($portalUser['user_type'] ?? 'student');
$pageTitle = $pageTitle ?? 'Dashboard';
$unreadCount = $portalUser ? get_unread_notification_count((int)$portalUser['id']) : 0;
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Build sidebar navigation items strictly according to portal & permissions
$navSections = [];
if ($portalType === 'student') {
    $navSections = [
        'Overview' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard'],
            ['notifications.php', 'bi-bell', 'Notifications', $unreadCount],
        ],
        'Learning & Career' => [
            ['courses.php', 'bi-journal-bookmark', 'My Courses'],
            ['internships.php', 'bi-briefcase', 'My Internships'],
            ['materials.php', 'bi-folder2-open', 'Course Materials'],
            ['quizzes.php', 'bi-patch-question', 'Daily Quizzes'],
            ['assignments.php', 'bi-file-earmark-arrow-up', 'Assignments'],
            ['attendance.php', 'bi-calendar-check', 'Attendance'],
            ['progress.php', 'bi-graph-up-arrow', 'Course Progress'],
            ['certificates.php', 'bi-award', 'Certificates'],
        ],
        'Account' => [
            ['profile.php', 'bi-person-circle', 'My Profile'],
            ['support.php', 'bi-life-preserver', 'Support'],
        ],
    ];
    $portalBadge = 'Student LMS';
    $notifUrl = url('student/notifications.php');
    $profileUrl = url('student/profile.php');
} elseif ($portalType === 'employee') {
    $navSections = [
        'Overview' => [
            ['dashboard.php', 'bi-grid-1x2', 'Dashboard'],
            ['notifications.php', 'bi-bell', 'Notifications', $unreadCount],
        ],
        'Academic & Internships' => [],
        'Client CRM' => [],
        'Account' => [
            ['profile.php', 'bi-person-circle', 'My Profile'],
        ],
    ];
    if (has_permission('manage_students', $portalUser)) {
        $navSections['Academic & Internships'][] = ['students.php', 'bi-people', 'Students'];
    }
    if (has_permission('approve_registrations', $portalUser)) {
        $navSections['Academic & Internships'][] = ['registrations.php', 'bi-person-check', 'Registrations'];
    }
    if (has_permission('manage_internships', $portalUser)) {
        $navSections['Academic & Internships'][] = ['internships.php', 'bi-briefcase', 'Internships'];
    }
    if (has_permission('manage_courses', $portalUser) || has_permission('manage_materials', $portalUser) || has_permission('manage_quizzes', $portalUser) || has_permission('manage_attendance', $portalUser)) {
        $navSections['Academic & Internships'][] = ['courses.php', 'bi-journal-text', 'My Subjects & Syllabus'];
    }
    if (has_permission('manage_materials', $portalUser)) {
        $navSections['Academic & Internships'][] = ['materials.php', 'bi-folder2-open', 'Course Materials'];
    }
    if (has_permission('manage_quizzes', $portalUser)) {
        $navSections['Academic & Internships'][] = ['quizzes.php', 'bi-patch-question', 'Quizzes'];
        $navSections['Academic & Internships'][] = ['quiz-results.php', 'bi-bar-chart', 'Quiz Results'];
    }
    if (has_permission('manage_attendance', $portalUser)) {
        $navSections['Academic & Internships'][] = ['attendance.php', 'bi-calendar2-check', 'Attendance'];
    }
    if (has_permission('manage_assignments', $portalUser)) {
        $navSections['Academic & Internships'][] = ['assignments.php', 'bi-clipboard-check', 'Assignments'];
    }
    if (has_permission('manage_certificates', $portalUser)) {
        $navSections['Academic & Internships'][] = ['certificates.php', 'bi-award', 'Certificates'];
    }
    if (has_permission('manage_enquiries', $portalUser)) {
        $navSections['Client CRM'][] = ['enquiries.php', 'bi-inbox', 'Client Enquiries'];
        $navSections['Client CRM'][] = ['followups.php', 'bi-telephone-forward', 'Follow-ups'];
    }
    if (has_permission('view_reports', $portalUser)) {
        $navSections['Account'][] = ['reports.php', 'bi-file-earmark-bar-graph', 'Reports'];
    }
    $portalBadge = 'Employee Portal';
    $notifUrl = url('employee/notifications.php');
    $profileUrl = url('employee/profile.php');
} else {
    $navSections = [
        'Executive' => [
            ['dashboard.php', 'bi-speedometer2', 'Dashboard'],
            ['reports.php', 'bi-file-earmark-bar-graph', 'Reports'],
            ['activity-logs.php', 'bi-shield-check', 'Audit Logs'],
        ],
        'People & Access' => [
            ['students.php', 'bi-mortarboard', 'Students'],
            ['employees.php', 'bi-person-badge', 'Employees'],
            ['roles.php', 'bi-diagram-3', 'Roles'],
            ['permissions.php', 'bi-key', 'Permissions'],
        ],
        'Academics & LMS' => [
            ['courses.php', 'bi-book', 'Courses'],
            ['categories.php', 'bi-tags', 'Categories'],
            ['batches.php', 'bi-collection', 'Batches'],
            ['registrations.php', 'bi-person-check', 'Registrations'],
            ['enrollments.php', 'bi-journal-check', 'Enrollments'],
            ['internships.php', 'bi-briefcase', 'Internships'],
            ['lms.php', 'bi-layers', 'Lessons & Materials'],
            ['quizzes.php', 'bi-patch-question', 'Quizzes'],
            ['assignments.php', 'bi-clipboard-check', 'Assignments'],
            ['attendance.php', 'bi-calendar2-check', 'Attendance'],
            ['certificates.php', 'bi-award', 'Certificates'],
        ],
        'CRM & Support' => [
            ['enquiries.php', 'bi-inbox', 'Client Enquiries'],
            ['quotations.php', 'bi-receipt', 'Quotations'],
            ['contact-messages.php', 'bi-envelope', 'Contact Messages'],
            ['support-tickets.php', 'bi-life-preserver', 'Support Tickets'],
        ],
        'Website & System' => [
            ['website-content.php', 'bi-layout-text-window', 'Website CMS'],
            ['settings.php', 'bi-gear', 'System Settings'],
        ],
    ];
    $portalBadge = 'Super Admin';
    $notifUrl = url('admin/enquiries.php');
    $profileUrl = url('admin/settings.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e($portalBadge) ?> | TechnoHacks</title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-icon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/dashboard.css')) ?>" rel="stylesheet">
  <link href="<?= e(url('assets/css/responsive.css')) ?>" rel="stylesheet">
</head>
<body class="th-portal-body">
<div class="th-sidebar-backdrop" id="thSidebarBackdrop"></div>

<aside class="th-sidebar" id="thSidebar">
  <div class="th-sidebar-brand">
    <a href="<?= e(url('index.php')) ?>" class="d-flex align-items-center text-decoration-none gap-2">
      <span class="d-inline-flex align-items-center justify-content-center bg-white rounded-2 p-1 flex-shrink-0" style="width:36px;height:36px;">
        <img src="<?= e(url('assets/images/logo-icon.png')) ?>" alt="TechnoHacks" width="28" height="28" style="object-fit:contain;">
      </span>
      <div class="lh-1">
        <div class="fw-bold text-white fs-6">TECHNO<span style="color:#C084FC;">HACKS</span></div>
        <div class="small" style="font-size:0.68rem;color:#94A3B8;"><?= e($portalBadge) ?></div>
      </div>
    </a>
    <button type="button" class="btn btn-sm text-white-50 d-lg-none" id="thSidebarClose" aria-label="Close sidebar">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <nav class="th-sidebar-nav">
    <?php foreach ($navSections as $sectionTitle => $items): ?>
      <?php if (empty($items)) continue; ?>
      <div class="th-nav-section"><?= e($sectionTitle) ?></div>
      <?php foreach ($items as $item): ?>
        <?php
          [$file, $icon, $label] = $item;
          $badge = $item[3] ?? 0;
          $isActive = ($currentPage === $file) || ($file === 'quizzes.php' && in_array($currentPage, ['quiz-attempt.php', 'quiz-result.php', 'quiz-create.php'], true));
        ?>
        <a href="<?= e(url($portalType . '/' . $file)) ?>" class="th-side-link<?= $isActive ? ' active' : '' ?>">
          <i class="bi <?= e($icon) ?>"></i>
          <span class="flex-grow-1"><?= e($label) ?></span>
          <?php if ($badge > 0): ?>
            <span class="badge bg-danger rounded-pill" style="font-size:0.68rem;"><?= (int)$badge ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <div class="th-sidebar-footer">
    <div class="d-flex align-items-center gap-2 mb-2">
      <img src="<?= e(avatar_url($portalUser['avatar'] ?? null)) ?>" alt="Avatar" width="36" height="36" class="rounded-circle object-fit-cover border border-secondary">
      <div class="overflow-hidden lh-sm">
        <div class="text-white fw-semibold small text-truncate"><?= e($portalUser['full_name'] ?? '') ?></div>
        <div class="text-white-50 text-truncate" style="font-size:0.72rem;"><?= e(implode(', ', $portalUser['role_names'] ?? [ucfirst($portalType)])) ?></div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= e(url('index.php')) ?>" class="btn btn-sm btn-outline-light flex-fill py-1" style="font-size:0.76rem;"><i class="bi bi-globe me-1"></i>Site</a>
      <a href="<?= e(url('logout.php')) ?>" class="btn btn-sm btn-danger flex-fill py-1" style="font-size:0.76rem;"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
    </div>
  </div>
</aside>

<div class="th-portal-main">
  <header class="th-topbar">
    <div class="d-flex align-items-center gap-3">
      <button type="button" class="btn btn-sm btn-light border d-lg-none" id="thSidebarToggle" aria-label="Open sidebar">
        <i class="bi bi-list fs-5"></i>
      </button>
      <div>
        <h5 class="mb-0 fw-bold" style="font-size:1.08rem;color:#0B1220;"><?= e($pageTitle) ?></h5>
      </div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <a href="<?= e($notifUrl) ?>" class="th-notif-btn" title="Notifications">
        <i class="bi bi-bell"></i>
        <?php if ($unreadCount > 0): ?>
          <span class="th-notif-count"><?= $unreadCount > 99 ? '99+' : (int)$unreadCount ?></span>
        <?php endif; ?>
      </a>
      <div class="dropdown">
        <button class="btn btn-light border rounded-pill py-1 ps-1 pe-3 d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown">
          <img src="<?= e(avatar_url($portalUser['avatar'] ?? null)) ?>" alt="Avatar" width="30" height="30" class="rounded-circle object-fit-cover">
          <span class="small fw-semibold d-none d-sm-inline"><?= e(explode(' ', $portalUser['full_name'] ?? 'User')[0]) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
          <li><h6 class="dropdown-header"><?= e($portalUser['email'] ?? '') ?></h6></li>
          <li><a class="dropdown-item" href="<?= e($profileUrl) ?>"><i class="bi bi-person me-2"></i>Profile / Settings</a></li>
          <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>"><i class="bi bi-globe me-2"></i>Public Website</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </header>

  <main class="th-portal-content">
    <?= render_flashes() ?>
