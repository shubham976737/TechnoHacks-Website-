<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Server-Side Role-Based Access Control (RBAC)
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function has_role(string $roleSlug, ?array $user = null): bool
{
    $u = $user ?? current_user();
    return $u !== null && in_array($roleSlug, $u['roles'] ?? [], true);
}

function is_super_admin(?array $user = null): bool
{
    $u = $user ?? current_user();
    return $u !== null && ($u['user_type'] === 'admin' || in_array('super_admin', $u['roles'] ?? [], true));
}

function has_permission(string $permissionSlug, ?array $user = null): bool
{
    $u = $user ?? current_user();
    if (!$u) {
        return false;
    }
    if (in_array('super_admin', $u['roles'] ?? [], true)) {
        return true;
    }
    return in_array($permissionSlug, $u['permissions'] ?? [], true);
}

function require_permission(string $permissionSlug): array
{
    $user = require_login();
    if (!has_permission($permissionSlug, $user)) {
        http_response_code(403);
        set_flash('danger', 'Access denied: you lack the required permission (' . $permissionSlug . ').');
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}

function require_any_permission(array $permissionSlugs): array
{
    $user = require_login();
    foreach ($permissionSlugs as $slug) {
        if (has_permission($slug, $user)) {
            return $user;
        }
    }
    http_response_code(403);
    set_flash('danger', 'Access denied: insufficient permissions for this module.');
    redirect(dashboard_url_for_user($user));
}

function require_admin_portal(): array
{
    $user = require_login();
    if ($user['user_type'] !== 'admin' && !has_role('super_admin', $user) && !has_role('admin', $user)) {
        http_response_code(403);
        set_flash('danger', 'Access denied: Administrator portal requires admin privileges.');
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}

function require_employee_portal(): array
{
    $user = require_login();
    if (!in_array($user['user_type'], ['employee', 'admin'], true)) {
        http_response_code(403);
        set_flash('danger', 'Access denied: Employee portal is restricted to staff accounts.');
        redirect(dashboard_url_for_user($user));
    }
    return $user;
}

/**
 * Returns array of course IDs assigned to an employee (or all courses for admins / manage_courses holders).
 */
function accessible_course_ids(array $user): array
{
    $pdo = db();
    if (is_super_admin($user) || has_role('admin', $user) || has_permission('manage_courses', $user)) {
        return array_map('intval', $pdo->query('SELECT id FROM courses ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    }
    $stmt = $pdo->prepare(
        'SELECT DISTINCT course_id FROM course_employee_assignments WHERE employee_id = ?
         UNION
         SELECT DISTINCT course_id FROM course_batches WHERE instructor_id = ?'
    );
    $stmt->execute([$user['id'], $user['id']]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function can_manage_course(array $user, int $courseId): bool
{
    if (is_super_admin($user) || has_role('admin', $user) || has_permission('manage_courses', $user)) {
        return true;
    }
    return in_array($courseId, accessible_course_ids($user), true);
}

function is_student_enrolled(int $studentId, int $courseId): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND course_id = ? AND status IN ('active','completed')"
    );
    $stmt->execute([$studentId, $courseId]);
    return (int)$stmt->fetchColumn() > 0;
}

function get_super_admin_count(): int
{
    $stmt = db()->query(
        "SELECT COUNT(DISTINCT u.id)
         FROM users u
         JOIN user_roles ur ON ur.user_id = u.id
         JOIN roles r ON r.id = ur.role_id
         WHERE r.slug = 'super_admin'"
    );
    return (int)$stmt->fetchColumn();
}
