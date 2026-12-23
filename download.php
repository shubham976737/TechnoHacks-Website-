<?php
/**
 * Secure Authorized File Download Handler
 * Serves private files only after verifying session & RBAC permissions.
 */
require_once __DIR__ . '/config/app.php';

$user = require_login();
$type = clean_str($_GET['type'] ?? '', 40);
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    exit('Invalid download request.');
}

$pdo = db();
$filePath = null;
$downloadName = 'download';
$authorized = false;

switch ($type) {
    case 'material':
        $stmt = $pdo->prepare('SELECT course_id, file_path, original_name, is_published FROM course_materials WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['file_path']) {
            if (is_super_admin($user) || has_role('admin', $user) || (has_permission('manage_materials', $user) && can_manage_course($user, (int)$row['course_id']))) {
                $authorized = true;
            } elseif ($user['user_type'] === 'student' && (int)$row['is_published'] === 1 && is_student_enrolled((int)$user['id'], (int)$row['course_id'])) {
                $authorized = true;
            }
            $filePath = $row['file_path'];
            $downloadName = $row['original_name'] ?: basename($filePath);
        }
        break;

    case 'assignment':
        $stmt = $pdo->prepare('SELECT course_id, attachment_path, attachment_original_name, is_published FROM assignments WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['attachment_path']) {
            if (is_super_admin($user) || has_role('admin', $user) || (has_permission('manage_assignments', $user) && can_manage_course($user, (int)$row['course_id']))) {
                $authorized = true;
            } elseif ($user['user_type'] === 'student' && (int)$row['is_published'] === 1 && is_student_enrolled((int)$user['id'], (int)$row['course_id'])) {
                $authorized = true;
            }
            $filePath = $row['attachment_path'];
            $downloadName = $row['attachment_original_name'] ?: basename($filePath);
        }
        break;

    case 'submission':
        $stmt = $pdo->prepare(
            'SELECT s.student_id, s.file_path, s.original_name, a.course_id
             FROM assignment_submissions s
             JOIN assignments a ON a.id = s.assignment_id
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['file_path']) {
            if ((int)$row['student_id'] === (int)$user['id']) {
                $authorized = true;
            } elseif (is_super_admin($user) || has_role('admin', $user) || (has_permission('manage_assignments', $user) && can_manage_course($user, (int)$row['course_id']))) {
                $authorized = true;
            }
            $filePath = $row['file_path'];
            $downloadName = $row['original_name'] ?: basename($filePath);
        }
        break;

    case 'resume':
        $stmt = $pdo->prepare('SELECT student_id, resume_path, resume_original_name FROM internship_applications WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['resume_path']) {
            if ((int)$row['student_id'] === (int)$user['id'] || is_super_admin($user) || has_role('admin', $user) || has_permission('manage_internships', $user)) {
                $authorized = true;
            }
            $filePath = $row['resume_path'];
            $downloadName = $row['resume_original_name'] ?: basename($filePath);
        }
        break;

    case 'student_resume':
        $stmt = $pdo->prepare('SELECT user_id, resume_path, resume_original_name FROM student_profiles WHERE user_id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['resume_path']) {
            if ((int)$row['user_id'] === (int)$user['id'] || is_super_admin($user) || has_role('admin', $user) || has_permission('manage_students', $user) || has_permission('manage_internships', $user)) {
                $authorized = true;
            }
            $filePath = $row['resume_path'];
            $downloadName = $row['resume_original_name'] ?: basename($filePath);
        }
        break;

    case 'enquiry':
        $stmt = $pdo->prepare('SELECT assigned_to, attachment_path, attachment_original_name FROM client_enquiries WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['attachment_path']) {
            if (is_super_admin($user) || has_role('admin', $user) || has_permission('manage_enquiries', $user) || (int)$row['assigned_to'] === (int)$user['id']) {
                $authorized = true;
            }
            $filePath = $row['attachment_path'];
            $downloadName = $row['attachment_original_name'] ?: basename($filePath);
        }
        break;

    default:
        http_response_code(400);
        exit('Unknown file category.');
}

if (!$authorized) {
    http_response_code(403);
    exit('Access denied: you are not authorized to download this file.');
}

$safeRel = ltrim(str_replace(['..', '\\'], ['', '/'], (string)$filePath), '/');
$fullPath = realpath(UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safeRel));
$uploadsReal = realpath(UPLOAD_PATH);

if (!$fullPath || !$uploadsReal || !str_starts_with($fullPath, $uploadsReal) || !is_file($fullPath)) {
    http_response_code(404);
    exit('Requested file is missing on the server.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
$safeName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename($downloadName));

header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $safeName . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, must-revalidate');
readfile($fullPath);
exit;
