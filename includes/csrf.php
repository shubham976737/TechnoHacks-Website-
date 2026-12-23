<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * CSRF Protection Helpers
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $provided = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($provided) || !is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
        set_flash('danger', 'Security validation failed (invalid or expired form token). Please try again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url();
        // Ensure same-origin redirect
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $refHost = parse_url($referer, PHP_URL_HOST);
        if ($refHost && $host && strcasecmp($refHost, explode(':', $host)[0]) !== 0) {
            $referer = url();
        }
        redirect($referer);
    }
}
