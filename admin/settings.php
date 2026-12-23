<?php
require_once dirname(__DIR__) . '/config/app.php';
$user = require_permission('manage_settings');
$portalType = 'admin';
$pageTitle = 'System Settings';

$fields = [
    'company_name' => 'general',
    'company_brand' => 'general',
    'company_founder' => 'general',
    'company_founder_role' => 'general',
    'company_cin' => 'general',
    'company_industry' => 'general',
    'company_founded' => 'general',
    'company_tagline' => 'general',
    'company_official_website' => 'general',
    'company_website' => 'general',
    'timezone' => 'general',
    'maintenance_mode' => 'general',
    'company_email' => 'contact',
    'internship_email' => 'contact',
    'company_phone' => 'contact',
    'company_address' => 'contact',
    'social_linkedin' => 'social',
    'social_github' => 'social',
    'social_twitter' => 'social',
    'social_instagram' => 'social',
    'certificate_authority_name' => 'certificate',
    'certificate_authority_designation' => 'certificate',
    'certificate_prefix' => 'certificate',
    'max_upload_mb' => 'uploads',
    'smtp_enabled' => 'email',
    'smtp_host' => 'email',
    'smtp_port' => 'email',
    'smtp_user' => 'email',
    'smtp_from_email' => 'email',
    'smtp_from_name' => 'email',
    'email_verification_required' => 'email',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($fields as $key => $grp) {
        if ($key === 'maintenance_mode' || $key === 'smtp_enabled' || $key === 'email_verification_required') {
            save_setting($key, isset($_POST[$key]) ? '1' : '0', $grp);
        } elseif (isset($_POST[$key])) {
            save_setting($key, clean_str($_POST[$key], 500), $grp);
        }
    }
    if (!empty($_POST['smtp_pass'])) {
        save_setting('smtp_pass', (string)$_POST['smtp_pass'], 'email');
    }
    log_activity('settings_updated', 'settings', null, 'System configuration updated.');
    set_flash('success', 'System settings saved.');
    redirect('admin/settings.php');
}

require_once ROOT_PATH . '/includes/portal_header.php';
?>
<div class="th-panel p-4">
  <form method="post" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-12"><h6 class="fw-bold text-primary border-bottom pb-2">Company &amp; General</h6></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Company Name</label><input type="text" name="company_name" class="form-control form-control-sm" value="<?= e(get_setting('company_name')) ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Tagline</label><input type="text" name="company_tagline" class="form-control form-control-sm" value="<?= e(get_setting('company_tagline')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Brand Name</label><input type="text" name="company_brand" class="form-control form-control-sm" value="<?= e(get_setting('company_brand', 'TechnoHacks EduTech')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Founder &amp; CEO</label><input type="text" name="company_founder" class="form-control form-control-sm" value="<?= e(get_setting('company_founder', 'Sandip Gavit')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Founded Year</label><input type="text" name="company_founded" class="form-control form-control-sm" value="<?= e(get_setting('company_founded', '2021')) ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Industry</label><input type="text" name="company_industry" class="form-control form-control-sm" value="<?= e(get_setting('company_industry')) ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Founder Title</label><input type="text" name="company_founder_role" class="form-control form-control-sm" value="<?= e(get_setting('company_founder_role', 'Founder & CEO')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Base Website URL</label><input type="text" name="company_website" class="form-control form-control-sm" value="<?= e(get_setting('company_website')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Timezone</label><input type="text" name="timezone" class="form-control form-control-sm" value="<?= e(get_setting('timezone', 'Asia/Kolkata')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Max Upload Size (MB)</label><input type="number" name="max_upload_mb" class="form-control form-control-sm" value="<?= e(get_setting('max_upload_mb', '10')) ?>" min="1" max="50"></div>

    <div class="col-12 pt-2"><h6 class="fw-bold text-primary border-bottom pb-2">Contact &amp; Social</h6></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">General Email</label><input type="email" name="company_email" class="form-control form-control-sm" value="<?= e(get_setting('company_email')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Internship Email</label><input type="email" name="internship_email" class="form-control form-control-sm" value="<?= e(get_setting('internship_email')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Phone</label><input type="text" name="company_phone" class="form-control form-control-sm" value="<?= e(get_setting('company_phone')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">CIN Number</label><input type="text" name="company_cin" class="form-control form-control-sm" value="<?= e(get_setting('company_cin')) ?>"></div>
    <div class="col-md-8"><label class="form-label small fw-semibold">Office Address</label><input type="text" name="company_address" class="form-control form-control-sm" value="<?= e(get_setting('company_address')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Official Website</label><input type="url" name="company_official_website" class="form-control form-control-sm" value="<?= e(get_setting('company_official_website', 'https://technohacks.co.in/')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">LinkedIn URL</label><input type="text" name="social_linkedin" class="form-control form-control-sm" value="<?= e(get_setting('social_linkedin')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">GitHub URL</label><input type="text" name="social_github" class="form-control form-control-sm" value="<?= e(get_setting('social_github')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Twitter/X URL</label><input type="text" name="social_twitter" class="form-control form-control-sm" value="<?= e(get_setting('social_twitter')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Instagram URL</label><input type="text" name="social_instagram" class="form-control form-control-sm" value="<?= e(get_setting('social_instagram')) ?>"></div>

    <div class="col-12 pt-2"><h6 class="fw-bold text-primary border-bottom pb-2">Certificates</h6></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">Authorized Signatory Name</label><input type="text" name="certificate_authority_name" class="form-control form-control-sm" value="<?= e(get_setting('certificate_authority_name')) ?>"></div>
    <div class="col-md-5"><label class="form-label small fw-semibold">Designation / Company</label><input type="text" name="certificate_authority_designation" class="form-control form-control-sm" value="<?= e(get_setting('certificate_authority_designation')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">Certificate ID Prefix</label><input type="text" name="certificate_prefix" class="form-control form-control-sm" value="<?= e(get_setting('certificate_prefix', 'TH-CERT')) ?>"></div>

    <div class="col-12 pt-2"><h6 class="fw-bold text-primary border-bottom pb-2">Email &amp; Notifications (Optional SMTP)</h6></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">SMTP Host</label><input type="text" name="smtp_host" class="form-control form-control-sm" value="<?= e(get_setting('smtp_host')) ?>"></div>
    <div class="col-md-2"><label class="form-label small fw-semibold">SMTP Port</label><input type="text" name="smtp_port" class="form-control form-control-sm" value="<?= e(get_setting('smtp_port', '587')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">SMTP User</label><input type="text" name="smtp_user" class="form-control form-control-sm" value="<?= e(get_setting('smtp_user')) ?>"></div>
    <div class="col-md-3"><label class="form-label small fw-semibold">SMTP Password</label><input type="password" name="smtp_pass" class="form-control form-control-sm" placeholder="Leave blank to keep"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">From Email</label><input type="email" name="smtp_from_email" class="form-control form-control-sm" value="<?= e(get_setting('smtp_from_email')) ?>"></div>
    <div class="col-md-4"><label class="form-label small fw-semibold">From Name</label><input type="text" name="smtp_from_name" class="form-control form-control-sm" value="<?= e(get_setting('smtp_from_name')) ?>"></div>
    <div class="col-md-4 d-flex flex-column justify-content-end gap-1">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="smtp_enabled" id="smtpEn"<?= get_setting('smtp_enabled', '0') === '1' ? ' checked' : '' ?>><label class="form-check-label small" for="smtpEn">Enable Outgoing Email</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="email_verification_required" id="evReq"<?= get_setting('email_verification_required', '0') === '1' ? ' checked' : '' ?>><label class="form-check-label small" for="evReq">Send Verification Token on Register</label></div>
    </div>

    <div class="col-12 pt-2">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintMode"<?= get_setting('maintenance_mode', '0') === '1' ? ' checked' : '' ?>>
        <label class="form-check-label small fw-semibold text-danger" for="maintMode">Enable Maintenance Mode (public pages unavailable; admins retain access)</label>
      </div>
    </div>

    <div class="col-12 pt-2"><button class="btn btn-primary px-5">Save System Settings</button></div>
  </form>
</div>
<?php require_once ROOT_PATH . '/includes/portal_footer.php'; ?>
