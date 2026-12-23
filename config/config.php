<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Core Application Configuration
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    define('TH_APP', true);
}

// Environment: 'development' or 'production'
define('APP_ENV', 'development');

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '0'); // Keep JSON/HTML clean; log errors instead
    ini_set('log_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Directory paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Base URL auto-detection (supports http://localhost/technohacks/)
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')) : '';
    $appRoot = str_replace('\\', '/', ROOT_PATH);
    $relative = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $relative = substr($appRoot, strlen($docRoot));
    }
    $relative = '/' . trim($relative, '/');
    if ($relative === '/') {
        $relative = '';
    }
    define('BASE_URL', $relative);
}

// Security & session settings
define('SESSION_NAME', 'TH_SESSID');
define('SESSION_LIFETIME', 3600); // 60 minutes inactivity timeout
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// Default upload limits (can be overridden by website_settings 'max_upload_mb')
define('DEFAULT_MAX_UPLOAD_MB', 10);

// Default timezone (can be overridden by website_settings 'timezone')
date_default_timezone_set('Asia/Kolkata');

// Ensure upload subdirectories exist
$uploadDirs = [
    'avatars',
    'resumes',
    'course-materials',
    'assignments',
    'internships',
    'enquiries',
    'course-thumbnails',
];
foreach ($uploadDirs as $dir) {
    $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($full)) {
        @mkdir($full, 0755, true);
    }
}
