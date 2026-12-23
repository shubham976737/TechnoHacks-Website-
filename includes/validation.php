<?php
/**
 * TechnoHacks Solutions Pvt. Ltd.
 * Server-Side Input Validation Helpers
 */

declare(strict_types=1);

if (!defined('TH_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

function clean_str(?string $value, int $maxLength = 1000): string
{
    $v = trim((string)($value ?? ''));
    // Remove null bytes
    $v = str_replace("\0", '', $v);
    if ($maxLength > 0 && mb_strlen($v, 'UTF-8') > $maxLength) {
        $v = mb_substr($v, 0, $maxLength, 'UTF-8');
    }
    return $v;
}

function is_valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 190;
}

function is_valid_phone(string $phone): bool
{
    $digits = preg_replace('/[^0-9]/', '', $phone);
    return strlen($digits) >= 7 && strlen($digits) <= 15;
}

function is_strong_password(string $password): bool
{
    if (strlen($password) < 8) {
        return false;
    }
    return (bool)(preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password));
}

function is_valid_url(?string $url): bool
{
    if ($url === null || trim($url) === '') {
        return true;
    }
    $url = trim($url);
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) && (bool)filter_var($url, FILTER_VALIDATE_URL);
}

function is_valid_date(?string $date): bool
{
    if ($date === null || trim($date) === '') {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', trim($date));
    return $d && $d->format('Y-m-d') === trim($date);
}

function validate_enum(string $value, array $allowed, string $default): string
{
    return in_array($value, $allowed, true) ? $value : $default;
}
