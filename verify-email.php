<?php
require_once __DIR__ . '/config/app.php';
$token = clean_str($_GET['token'] ?? '', 128);
$verified = false;

if ($token !== '') {
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT * FROM email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    if ($row) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([$row['user_id']]);
        $pdo->prepare('UPDATE email_verification_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['id']]);
        $pdo->commit();
        $verified = true;
    }
}

set_flash($verified ? 'success' : 'danger', $verified ? 'Your email address has been verified!' : 'Verification link is invalid or expired.');
redirect(is_logged_in() ? dashboard_url_for_user() : 'login.php');
