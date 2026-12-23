<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Centralized Session Authentication
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function check_session_timeout(): void
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > SESSION_LIFETIME) {
        logout_user(false);
        set_flash('warning', 'Your session expired due to inactivity. Please log in again.');
        return;
    }
    $_SESSION['last_activity'] = $now;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(bool $refresh = false): ?array
{
    static $cache = null;
    if (!is_logged_in()) {
        return null;
    }
    if ($cache !== null && !$refresh && (int)$cache['id'] === (int)$_SESSION['user_id']) {
        return $cache;
    }

    $stmt = db()->prepare('SELECT id, full_name, email, phone, user_type, avatar, is_active, email_verified_at, last_login_at, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        logout_user(false);
        return null;
    }

    // Load roles
    $rStmt = db()->prepare(
        'SELECT r.id, r.slug, r.name FROM roles r JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?'
    );
    $rStmt->execute([$user['id']]);
    $roles = $rStmt->fetchAll();
    $user['roles'] = array_column($roles, 'slug');
    $user['role_names'] = array_column($roles, 'name');

    // Load permissions
    $pStmt = db()->prepare(
        'SELECT DISTINCT p.slug
         FROM permissions p
         JOIN role_permissions rp ON rp.permission_id = p.id
         JOIN user_roles ur ON ur.role_id = rp.role_id
         WHERE ur.user_id = ?'
    );
    $pStmt->execute([$user['id']]);
    $user['permissions'] = $pStmt->fetchAll(PDO::FETCH_COLUMN);

    $cache = $user;
    return $cache;
}

function attempt_login(string $email, string $password): array
{
    $pdo = db();
    $email = strtolower(trim($email));
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        log_activity('login_failed', 'user', null, "Failed login attempt for unknown email: {$email}");
        return ['ok' => false, 'error' => 'Invalid email address or password.'];
    }

    if ((int)$user['is_active'] !== 1) {
        log_activity('login_blocked', 'user', (int)$user['id'], 'Deactivated account attempted login.', null, (int)$user['id']);
        return ['ok' => false, 'error' => 'Your account has been deactivated. Please contact the administrator.'];
    }

    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $mins = (int)ceil((strtotime($user['locked_until']) - time()) / 60);
        return ['ok' => false, 'error' => "Account temporarily locked due to repeated failed attempts. Try again in {$mins} minute(s)."];
    }

    if (!password_verify($password, $user['password_hash'])) {
        $attempts = (int)$user['failed_login_attempts'] + 1;
        $lockedUntil = null;
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + (LOGIN_LOCKOUT_MINUTES * 60));
            $attempts = 0;
        }
        $upd = $pdo->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?');
        $upd->execute([$attempts, $lockedUntil, $user['id']]);
        log_activity('login_failed', 'user', (int)$user['id'], 'Invalid password supplied.', null, (int)$user['id']);
        return ['ok' => false, 'error' => $lockedUntil ? 'Too many failed attempts. Your account has been locked for ' . LOGIN_LOCKOUT_MINUTES . ' minutes.' : 'Invalid email address or password.'];
    }

    // Rehash password if algorithm upgraded
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
    }

    // Clear lock & update last_login_at
    $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);

    // Prevent session fixation
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['last_activity'] = time();

    log_activity('login_success', 'user', (int)$user['id'], 'User logged in successfully.', null, (int)$user['id']);

    return ['ok' => true, 'user' => current_user(true)];
}

function logout_user(bool $log = true): void
{
    if ($log && !empty($_SESSION['user_id'])) {
        log_activity('logout', 'user', (int)$_SESSION['user_id'], 'User logged out.');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
        session_start();
    }
}

function dashboard_url_for_user(?array $user = null): string
{
    $u = $user ?? current_user();
    if (!$u) {
        return url('login.php');
    }
    if ($u['user_type'] === 'admin' || in_array('super_admin', $u['roles'], true) || in_array('admin', $u['roles'], true)) {
        return url('admin/dashboard.php');
    }
    if ($u['user_type'] === 'employee') {
        return url('employee/dashboard.php');
    }
    return url('student/dashboard.php');
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

function require_user_type(array $allowedTypes): array
{
    $user = require_login();
    if (!in_array($user['user_type'], $allowedTypes, true)) {
        set_flash('danger', 'You do not have permission to access that portal.');
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}
