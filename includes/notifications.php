<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Internal Notification System
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function create_notification(int $userId, string $title, string $message, string $type = 'info', ?string $linkUrl = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, type, title, message, link_url) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            mb_substr($type, 0, 50),
            mb_substr($title, 0, 160),
            $message,
            $linkUrl ? mb_substr($linkUrl, 0, 255) : null,
        ]);
    } catch (Throwable $e) {
        error_log('Notification create failed: ' . $e->getMessage());
    }
}

function notify_permission_holders(string $permissionSlug, string $title, string $message, string $type = 'info', ?string $linkUrl = null): void
{
    try {
        $stmt = db()->prepare(
            "SELECT DISTINCT u.id
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE u.is_active = 1 AND p.slug = ?"
        );
        $stmt->execute([$permissionSlug]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
            create_notification((int)$uid, $title, $message, $type, $linkUrl);
        }
    } catch (Throwable $e) {
        error_log('Bulk notification failed: ' . $e->getMessage());
    }
}

function get_unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function get_user_notifications(int $userId, int $limit = 30): array
{
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?'
    );
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function mark_notification_read(int $notificationId, int $userId): void
{
    $stmt = db()->prepare(
        'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ? AND is_read = 0'
    );
    $stmt->execute([$notificationId, $userId]);
}

function mark_all_notifications_read(int $userId): void
{
    $stmt = db()->prepare(
        'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0'
    );
    $stmt->execute([$userId]);
}
