<?php
/**
 * Print-Ready Official Certificate View / PDF Export
 */
require_once dirname(__DIR__) . '/config/app.php';
$user = require_login();

$certId = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM certificates WHERE id = ? LIMIT 1');
$stmt->execute([$certId]);
$cert = $stmt->fetch();

if (!$cert) {
    http_response_code(404);
    exit('Certificate not found.');
}

$allowed = ((int)$cert['student_id'] === (int)$user['id'] && $cert['status'] === 'issued')
    || is_super_admin($user)
    || has_role('admin', $user)
    || has_permission('manage_certificates', $user);

if (!$allowed) {
    http_response_code(403);
    exit('You are not authorized to view this certificate.');
}

$companyName = get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.');
$verifyUrl = rtrim(get_setting('company_website', 'http://localhost/technohacks/'), '/') . '/verify-certificate.php?code=' . urlencode($cert['certificate_code']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Certificate <?= e($cert['certificate_code']) ?> — <?= e($companyName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { background: #E2E8F0; font-family: 'Plus Jakarta Sans', sans-serif; padding: 2rem 1rem; }
    .cert-sheet {
      max-width: 1020px; margin: 0 auto; background: #fff; padding: 24px;
      box-shadow: 0 24px 60px rgba(11,18,32,0.18); position: relative;
    }
    .cert-border {
      border: 8px solid #0B1220; padding: 8px;
    }
    .cert-inner {
      border: 2px solid #2563EB; padding: 52px 60px; text-align: center;
      background: radial-gradient(circle at top right, rgba(56,189,248,0.08), transparent 40%),
                  radial-gradient(circle at bottom left, rgba(37,99,235,0.06), transparent 40%), #fff;
    }
    .cert-title { font-family: 'Playfair Display', Georgia, serif; font-size: 3rem; color: #0B1220; letter-spacing: 0.04em; }
    .cert-name { font-family: 'Playfair Display', Georgia, serif; font-size: 2.5rem; color: #2563EB; border-bottom: 2px solid #CBD5E1; display: inline-block; padding: 0 2rem 0.35rem; margin: 0.5rem 0 1rem; }
    .cert-seal { width: 88px; height: 88px; border-radius: 50%; border: 3px double #2563EB; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #2563EB; font-size: 0.72rem; letter-spacing: 0.06em; margin: 0 auto; background: #EFF6FF; }
    @media print {
      body { background: #fff; padding: 0; }
      .no-print { display: none !important; }
      .cert-sheet { box-shadow: none; max-width: 100%; padding: 0; }
      @page { size: A4 landscape; margin: 8mm; }
    }
  </style>
</head>
<body>
  <div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-primary px-4 fw-semibold">Print / Save as PDF</button>
    <a href="<?= e(url('verify-certificate.php?code=' . urlencode($cert['certificate_code']))) ?>" class="btn btn-outline-dark ms-2">Verify Online</a>
  </div>
  <div class="cert-sheet">
    <div class="cert-border">
      <div class="cert-inner">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <img src="<?= e(url('assets/images/logo.png')) ?>" alt="TechnoHacks — Let's Grow Together" height="68" style="width:auto;">
          <div class="text-end small">
            <div class="text-muted">Certificate ID</div>
            <div class="fw-bold text-dark"><?= e($cert['certificate_code']) ?></div>
          </div>
        </div>
        <div class="text-uppercase text-primary fw-bold small mb-2" style="letter-spacing:0.22em;">Certificate of Completion</div>
        <h1 class="cert-title mb-3">Achievement Verified</h1>
        <p class="text-secondary mb-1">This is proudly presented to</p>
        <div class="cert-name"><?= e($cert['student_name_snapshot']) ?></div>
        <p class="text-secondary mx-auto mb-2" style="max-width:680px;">
          for successfully fulfilling all attendance, assessment, and project eligibility requirements for the program
        </p>
        <h3 class="fw-bold text-dark mb-4"><?= e($cert['course_name_snapshot']) ?></h3>
        <?php if ($cert['status'] === 'revoked'): ?>
          <div class="alert alert-danger d-inline-block px-4 py-2 fw-bold">REVOKED</div>
        <?php endif; ?>
        <div class="row align-items-end mt-5 pt-3">
          <div class="col-4 text-start">
            <div class="fw-bold text-dark"><?= e(format_date($cert['issue_date'])) ?></div>
            <div class="border-top mt-2 pt-1 small text-muted">Date of Issue</div>
          </div>
          <div class="col-4">
            <div class="cert-seal text-center lh-sm">VERIFIED<br>TECHNO<br>HACKS</div>
          </div>
          <div class="col-4 text-end">
            <div class="fw-bold text-dark"><?= e($cert['authorized_name']) ?></div>
            <div class="border-top mt-2 pt-1 small text-muted"><?= e($cert['authorized_designation']) ?></div>
          </div>
        </div>
        <div class="mt-4 pt-2 small text-muted">
          Verify authenticity at: <?= e($verifyUrl) ?>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
