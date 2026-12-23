<?php
require_once __DIR__ . '/config/app.php';
$pageTitle = 'Verify Certificate';

$code = strtoupper(clean_str($_GET['code'] ?? '', 60));
$result = null;
$searched = false;

if ($code !== '') {
    $searched = true;
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM certificates WHERE UPPER(certificate_code) = ? LIMIT 1');
    $stmt->execute([$code]);
    $result = $stmt->fetch() ?: null;

    // Log verification attempt
    $log = $pdo->prepare('INSERT INTO certificate_verification (certificate_id, certificate_code, verifier_ip, user_agent) VALUES (?, ?, ?, ?)');
    $log->execute([
        $result ? $result['id'] : null,
        $code,
        substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="th-page-hero">
  <div class="container">
    <span class="th-hero-badge mb-3">Credential Authenticity</span>
    <h1 class="display-5 mb-2">Verify Certificate</h1>
    <p class="lead text-white-50 mb-0">Enter a unique TechnoHacks Certificate ID to confirm its validity and issue details.</p>
  </div>
</section>

<section class="th-section th-section-light">
  <div class="container" style="max-width:740px;">
    <div class="th-card p-4 p-lg-5 mb-4">
      <form method="get" class="d-flex flex-column flex-sm-row gap-2">
        <input type="text" name="code" class="form-control form-control-lg text-uppercase" value="<?= e($code) ?>" placeholder="e.g. TH-CERT-2027-AB12C" required>
        <button type="submit" class="btn btn-th-primary px-4 flex-shrink-0"><i class="bi bi-shield-check me-2"></i>Verify</button>
      </form>
    </div>

    <?php if ($searched): ?>
      <?php if ($result && $result['status'] === 'issued'): ?>
        <div class="th-card p-4 p-lg-5 border-success">
          <div class="d-flex align-items-center gap-3 mb-4">
            <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:58px;height:58px;">
              <i class="bi bi-patch-check-fill fs-2"></i>
            </div>
            <div>
              <h4 class="fw-bold text-success mb-0">Verified &amp; Authentic</h4>
              <div class="small text-muted">Issued by <?= e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) ?></div>
            </div>
          </div>
          <div class="row g-3 small">
            <div class="col-sm-6">
              <div class="text-muted">Certificate ID</div>
              <div class="fw-bold fs-6"><?= e($result['certificate_code']) ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Issue Date</div>
              <div class="fw-bold fs-6"><?= e(format_date($result['issue_date'])) ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Recipient Name</div>
              <div class="fw-bold fs-6"><?= e($result['student_name_snapshot']) ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Program / Course</div>
              <div class="fw-bold fs-6"><?= e($result['course_name_snapshot']) ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Authorized Signatory</div>
              <div class="fw-semibold"><?= e($result['authorized_name']) ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Status</div>
              <div><?= status_badge($result['status']) ?></div>
            </div>
          </div>
        </div>
      <?php elseif ($result && $result['status'] === 'revoked'): ?>
        <div class="th-card p-4 border-danger text-center">
          <i class="bi bi-x-octagon-fill text-danger fs-1 mb-2 d-block"></i>
          <h4 class="fw-bold text-danger">Certificate Revoked</h4>
          <p class="small text-secondary mb-0">Certificate ID <strong><?= e($code) ?></strong> has been revoked by the issuing authority.</p>
        </div>
      <?php else: ?>
        <div class="th-card p-4 border-warning text-center">
          <i class="bi bi-exclamation-triangle-fill text-warning fs-1 mb-2 d-block"></i>
          <h4 class="fw-bold">No Valid Certificate Found</h4>
          <p class="small text-secondary mb-0">No issued certificate matches ID <strong><?= e($code) ?></strong>. Double-check the ID and try again.</p>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
