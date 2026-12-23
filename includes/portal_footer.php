<?php
if (!defined('TH_APP')) {
    http_response_code(403);
    exit;
}
?>
  </main>
  <footer class="th-portal-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span>&copy; <?= date('Y') ?> <?= e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) ?></span>
    <span>Unified Management &amp; Learning Platform</span>
  </footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/dashboard.js')) ?>"></script>
</body>
</html>
