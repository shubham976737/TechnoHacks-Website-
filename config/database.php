<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Centralized PDO Database Connection
 *
 * Update these credentials to match your local XAMPP / MySQL server.
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'technohacks_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP MySQL password is empty
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=UTF-8');
        }
        $msg = (defined('APP_ENV') && APP_ENV === 'development')
            ? 'Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>. Ensure XAMPP MySQL is running and <code>database/technohacks_db.sql</code> has been imported.'
            : 'Service temporarily unavailable. Please try again shortly.';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
           . '<title>Database Connection Unavailable</title>'
           . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
           . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">'
           . '<div class="card border-0 shadow-sm p-4 p-md-5" style="max-width:560px;border-radius:16px;">'
           . '<h4 class="fw-bold text-danger mb-3">Database Connection Required</h4>'
           . '<p class="text-secondary mb-3">' . $msg . '</p>'
           . '<div class="small text-muted bg-light rounded p-3">Verify settings inside <code>config/database.php</code> and import <code>database/technohacks_db.sql</code> via phpMyAdmin.</div>'
           . '</div></body></html>';
        exit;
    }
}
