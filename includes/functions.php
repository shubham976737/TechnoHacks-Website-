<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Core Utility, Upload, Progress, Certificate & Audit Functions
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean === '' ? '/' : '/' . $clean);
}

function redirect(string $to): never
{
    if (!preg_match('#^https?://#i', $to) && !str_starts_with($to, '/')) {
        $to = url($to);
    }
    header('Location: ' . $to);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function render_flashes(): string
{
    $flashes = get_flashes();
    if (empty($flashes)) {
        return '';
    }
    $html = '';
    foreach ($flashes as $f) {
        $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $icon = match ($type) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default   => 'bi-info-circle-fill',
        };
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm mb-3" role="alert">'
               . '<i class="bi ' . $icon . ' flex-shrink-0"></i>'
               . '<div>' . e($f['message']) . '</div>'
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
               . '</div>';
    }
    return $html;
}

function get_all_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $cache = [];
    try {
        $stmt = db()->query('SELECT setting_key, setting_value FROM website_settings');
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        error_log('Settings load failed: ' . $e->getMessage());
    }
    return $cache;
}

function get_setting(string $key, string $default = ''): string
{
    $settings = get_all_settings();
    if (array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== '') {
        return (string)$settings[$key];
    }
    return $default;
}

function save_setting(string $key, ?string $value, string $group = 'general'): void
{
    $stmt = db()->prepare(
        'INSERT INTO website_settings (setting_key, setting_value, setting_group)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)'
    );
    $stmt->execute([$key, $value ?? '', $group]);
    get_all_settings(true);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . time();
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function format_datetime(?string $date, string $format = 'd M Y, h:i A'): string
{
    return format_date($date, $format);
}

function format_currency(float|int|string $amount, string $currency = 'INR'): string
{
    $num = (float)$amount;
    if ($currency === 'INR') {
        return '₹' . number_format($num, 2);
    }
    return $currency . ' ' . number_format($num, 2);
}

function status_badge(string $status): string
{
    $map = [
        'active'             => 'success',
        'published'          => 'success',
        'approved'           => 'success',
        'completed'          => 'success',
        'converted'          => 'success',
        'issued'             => 'success',
        'present'            => 'success',
        'graded'             => 'success',
        'accepted'           => 'success',
        'resolved'           => 'success',
        'pending'            => 'warning',
        'under_review'       => 'info',
        'shortlisted'        => 'info',
        'contacted'          => 'primary',
        'quotation_sent'     => 'primary',
        'in_progress'        => 'primary',
        'upcoming'           => 'info',
        'late'               => 'warning',
        'excused'            => 'info',
        'on_hold'            => 'secondary',
        'draft'              => 'secondary',
        'new'                => 'info',
        'open'               => 'warning',
        'read'               => 'secondary',
        'replied'            => 'success',
        'sent'               => 'primary',
        'submitted'          => 'info',
        'resubmit_requested' => 'warning',
        'rejected'           => 'danger',
        'absent'             => 'danger',
        'revoked'            => 'danger',
        'cancelled'          => 'secondary',
        'closed'             => 'secondary',
        'closed_lost'        => 'danger',
        'withdrawn'          => 'secondary',
        'archived'           => 'dark',
        'dropped'            => 'danger',
        'suspended'          => 'danger',
        'expired'            => 'secondary',
        'missed'             => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span class="badge bg-' . $cls . '-subtle text-' . $cls . ' border border-' . $cls . '-subtle rounded-pill px-2 py-1">' . e($label) . '</span>';
}

function avatar_url(?string $filename): string
{
    if ($filename && is_file(UPLOAD_PATH . '/avatars/' . basename($filename))) {
        return url('uploads/avatars/' . basename($filename));
    }
    return url('assets/images/default-avatar.svg');
}

function course_thumbnail_url(?string $filename): string
{
    if ($filename && is_file(UPLOAD_PATH . '/course-thumbnails/' . basename($filename))) {
        return url('uploads/course-thumbnails/' . basename($filename));
    }
    return url('assets/images/course-placeholder.svg');
}

/**
 * Secure file upload handler using finfo MIME verification & random filename.
 *
 * @return array{ok:bool, error?:string, filename?:string, relative_path?:string, original_name?:string, size?:int, mime?:string}
 */
function handle_secure_upload(array $file, string $subdir, array $allowedExtensions, array $allowedMimes, int $maxMb = 0): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid file upload request.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'No file was uploaded.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . (int)$file['error'] . ').'];
    }

    if ($maxMb <= 0) {
        $maxMb = max(1, (int)get_setting('max_upload_mb', (string)DEFAULT_MAX_UPLOAD_MB));
    }
    $maxBytes = $maxMb * 1024 * 1024;
    if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => "File size must be between 1 byte and {$maxMb} MB."];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
    }

    $originalName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['ok' => false, 'error' => 'File type not allowed. Allowed: ' . strtoupper(implode(', ', $allowedExtensions)) . '.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Uploaded file content does not match an allowed format.'];
    }

    // Extra check for images
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        if (@getimagesize($file['tmp_name']) === false) {
            return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
        }
    }

    $safeDir = preg_replace('/[^a-z0-9\-]/', '', strtolower($subdir));
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeDir;
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => 'Upload directory could not be prepared.'];
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetDir . DIRECTORY_SEPARATOR . $newName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded file.'];
    }

    @chmod($destination, 0644);
    return [
        'ok'            => true,
        'filename'      => $newName,
        'relative_path' => $safeDir . '/' . $newName,
        'original_name' => mb_substr($originalName, 0, 250),
        'size'          => (int)$file['size'],
        'mime'          => $mime,
    ];
}

function delete_uploaded_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
    $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * Audit activity logger.
 */
function log_activity(string $action, ?string $entityType = null, ?int $entityId = null, ?string $description = null, ?array $metadata = null, ?int $userId = null): void
{
    try {
        $uid = $userId ?? ($_SESSION['user_id'] ?? null);
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, metadata_json, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $uid,
            mb_substr($action, 0, 100),
            $entityType ? mb_substr($entityType, 0, 80) : null,
            $entityId,
            $description ? mb_substr($description, 0, 500) : null,
            $metadata !== null ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('Activity log error: ' . $e->getMessage());
    }
}

/**
 * Pagination helper.
 */
function paginate(int $totalItems, int $perPage = 15, ?int $currentPage = null): array
{
    $page = $currentPage ?? max(1, (int)($_GET['page'] ?? 1));
    $totalPages = max(1, (int)ceil($totalItems / max(1, $perPage)));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;
    return [
        'total'       => $totalItems,
        'per_page'    => $perPage,
        'page'        => $page,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

function render_pagination(array $p, array $extraQuery = []): string
{
    if ($p['total_pages'] <= 1) {
        return '';
    }
    $query = array_merge($_GET, $extraQuery);
    $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm justify-content-end mb-0">';
    $prevDisabled = $p['page'] <= 1 ? ' disabled' : '';
    $query['page'] = max(1, $p['page'] - 1);
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="?' . e(http_build_query($query)) . '">&laquo;</a></li>';

    $start = max(1, $p['page'] - 2);
    $end = min($p['total_pages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $query['page'] = $i;
        $active = $i === $p['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . e(http_build_query($query)) . '">' . $i . '</a></li>';
    }

    $nextDisabled = $p['page'] >= $p['total_pages'] ? ' disabled' : '';
    $query['page'] = min($p['total_pages'], $p['page'] + 1);
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="?' . e(http_build_query($query)) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Computes student progress & certificate eligibility for a given course.
 */
function calculate_student_course_metrics(int $studentId, int $courseId): array
{
    $pdo = db();

    // Course thresholds
    $cStmt = $pdo->prepare('SELECT certificate_min_attendance, certificate_min_quiz_avg, certificate_min_assignments FROM courses WHERE id = ?');
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch() ?: ['certificate_min_attendance' => 75, 'certificate_min_quiz_avg' => 50, 'certificate_min_assignments' => 0];

    // Attendance
    $aStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_days,
            SUM(CASE WHEN status IN ('present','late','excused') THEN 1 ELSE 0 END) AS attended_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days
         FROM attendance WHERE student_id = ? AND course_id = ?"
    );
    $aStmt->execute([$studentId, $courseId]);
    $att = $aStmt->fetch();
    $totalDays = (int)($att['total_days'] ?? 0);
    $attendedDays = (int)($att['attended_days'] ?? 0);
    $attPercent = $totalDays > 0 ? round(($attendedDays / $totalDays) * 100, 1) : 0.0;

    // Quizzes
    $qStmt = $pdo->prepare('SELECT COUNT(*) FROM quizzes WHERE course_id = ? AND is_published = 1');
    $qStmt->execute([$courseId]);
    $totalQuizzes = (int)$qStmt->fetchColumn();

    $qaStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT qa.quiz_id) AS attempted, COALESCE(AVG(qa.percentage), 0) AS avg_pct
         FROM quiz_attempts qa
         JOIN quizzes q ON q.id = qa.quiz_id
         WHERE qa.student_id = ? AND q.course_id = ? AND qa.status = 'submitted'"
    );
    $qaStmt->execute([$studentId, $courseId]);
    $qStats = $qaStmt->fetch();
    $attemptedQuizzes = (int)($qStats['attempted'] ?? 0);
    $quizAvg = round((float)($qStats['avg_pct'] ?? 0), 1);

    // Assignments
    $asgStmt = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE course_id = ? AND is_published = 1');
    $asgStmt->execute([$courseId]);
    $totalAssignments = (int)$asgStmt->fetchColumn();

    $subStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM assignment_submissions s
         JOIN assignments a ON a.id = s.assignment_id
         WHERE s.student_id = ? AND a.course_id = ?"
    );
    $subStmt->execute([$studentId, $courseId]);
    $submittedAssignments = (int)$subStmt->fetchColumn();

    // Overall progress %
    $components = [];
    if ($totalDays > 0) {
        $components[] = $attPercent;
    }
    if ($totalQuizzes > 0) {
        $components[] = min(100, ($attemptedQuizzes / $totalQuizzes) * 100);
    }
    if ($totalAssignments > 0) {
        $components[] = min(100, ($submittedAssignments / $totalAssignments) * 100);
    }
    $progress = count($components) > 0 ? round(array_sum($components) / count($components), 1) : 0.0;

    // Certificate eligibility check
    $minAtt = (float)$course['certificate_min_attendance'];
    $minQuiz = (float)$course['certificate_min_quiz_avg'];
    $minAsg = (int)$course['certificate_min_assignments'];

    $attOk = ($totalDays > 0 && $attPercent >= $minAtt);
    $quizOk = ($minQuiz <= 0) || ($attemptedQuizzes > 0 && $quizAvg >= $minQuiz);
    $asgOk = ($submittedAssignments >= $minAsg);

    $eligible = $attOk && $quizOk && $asgOk;

    // Sync enrollment progress_percent quietly
    try {
        $uStmt = $pdo->prepare('UPDATE enrollments SET progress_percent = ? WHERE student_id = ? AND course_id = ?');
        $uStmt->execute([$progress, $studentId, $courseId]);
    } catch (Throwable $e) {
        // ignore
    }

    return [
        'total_days'            => $totalDays,
        'present_days'          => (int)($att['present_days'] ?? 0),
        'absent_days'           => (int)($att['absent_days'] ?? 0),
        'attended_days'         => $attendedDays,
        'attendance_percent'    => $attPercent,
        'total_quizzes'         => $totalQuizzes,
        'attempted_quizzes'     => $attemptedQuizzes,
        'quiz_avg'              => $quizAvg,
        'total_assignments'     => $totalAssignments,
        'submitted_assignments' => $submittedAssignments,
        'progress_percent'      => $progress,
        'req_attendance'        => $minAtt,
        'req_quiz_avg'          => $minQuiz,
        'req_assignments'       => $minAsg,
        'att_ok'                => $attOk,
        'quiz_ok'               => $quizOk,
        'asg_ok'                => $asgOk,
        'eligible'              => $eligible,
    ];
}

/**
 * Generates unique reference / certificate numbers.
 */
function generate_reference_code(string $prefix, string $table, string $column): string
{
    $pdo = db();
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $code = "{$prefix}-{$year}-{$rand}";
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$code]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $code;
        }
    }
    return "{$prefix}-{$year}-" . time();
}

/**
 * Optional email sending check (never fakes delivery success).
 */
function send_platform_email(string $to, string $subject, string $htmlBody): array
{
    if (get_setting('smtp_enabled', '0') !== '1') {
        return ['sent' => false, 'reason' => 'SMTP is not configured.'];
    }
    $fromEmail = get_setting('smtp_from_email', 'noreply@technohacks.local');
    $fromName = get_setting('smtp_from_name', 'TechnoHacks Solutions Pvt. Ltd.');
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        "From: {$fromName} <{$fromEmail}>",
    ];
    $ok = @mail($to, $subject, $htmlBody, implode("\r\n", $headers));
    return ['sent' => $ok, 'reason' => $ok ? 'Sent' : 'Mail transport failed or unavailable in local XAMPP.'];
}

function generate_unique_slug(string $table, string $title, ?int $ignoreId = null): string
{
    $base = slugify($title);
    $slug = $base;
    $i = 1;
    $pdo = db();
    while (true) {
        if ($ignoreId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        if ((int)$stmt->fetchColumn() === 0) {
            return $slug;
        }
        $i++;
        $slug = $base . '-' . $i;
    }
}
