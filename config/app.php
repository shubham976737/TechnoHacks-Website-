<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Application Bootstrap
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Security headers (fallback when mod_headers is unavailable)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Configure & start secure session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Core modules
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/csrf.php';
require_once ROOT_PATH . '/includes/validation.php';
require_once ROOT_PATH . '/includes/notifications.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/permissions.php';

// Enforce session inactivity timeout
check_session_timeout();

// Load dynamic timezone from settings if available
$appTimezone = get_setting('timezone', 'Asia/Kolkata');
if ($appTimezone && in_array($appTimezone, timezone_identifiers_list(), true)) {
    date_default_timezone_set($appTimezone);
}

// Maintenance mode check (exempt admin, login, logout, setup)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isExemptFromMaintenance = str_contains($scriptName, '/admin/')
    || str_contains($scriptName, '/setup/')
    || str_ends_with($scriptName, '/login.php')
    || str_ends_with($scriptName, '/logout.php');

if (get_setting('maintenance_mode', '0') === '1' && !$isExemptFromMaintenance && !is_super_admin()) {
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Scheduled Maintenance — TechnoHacks</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body style="background:#0B1220;color:#fff;" class="d-flex align-items-center justify-content-center min-vh-100 p-3 text-center">'
       . '<div style="max-width:520px;"><h1 class="fw-bold mb-3">We\'ll Be Right Back</h1>'
       . '<p class="text-white-50 mb-4">' . e(get_setting('company_name', 'TechnoHacks Solutions Pvt. Ltd.')) . ' is currently undergoing scheduled maintenance. Please check back shortly.</p>'
       . '<a href="' . e(url('login.php')) . '" class="btn btn-primary btn-sm px-4">Administrator Login</a></div></body></html>';
    exit;
}
