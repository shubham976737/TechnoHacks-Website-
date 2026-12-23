<?php
if (!defined('TH_APP')) {
    http_response_code(403);
    exit;
}
$pageTitle = $pageTitle ?? get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.');
$companyName = get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.');
$pageDescription = $pageDescription ?? get_setting('company_tagline', 'Engineering Skills, Internships & Enterprise Digital Solutions');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?> | <?= e($companyName) ?></title>
  <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo-icon.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
  <link href="<?= e(url('assets/css/responsive.css')) ?>" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>
