<?php

function json_response($data = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function fail(string $message, int $status = 400): void
{
    json_response(['error' => $message], $status);
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['error' => 'POST required'], 405);
    }
}

function require_auth(): void
{
    session_start();
    if (!isset($_SESSION['user_id'])) {
        json_response(['error' => 'Unauthorized'], 401);
    }
}

function sanitize_text($value): string
{
    return trim(strip_tags((string) $value));
}

function to_date($value): string
{
    $ts = strtotime($value ?? 'now');
    return date('Y-m-d', $ts);
}

function is_valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

function is_valid_email(?string $value): bool
{
    return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
}

function is_valid_mobile(?string $value): bool
{
    // Allows digits with optional + and 8-15 length.
    return (bool) preg_match('/^[+]?\\d{8,15}$/', (string) $value);
}

function money_format_inr(float $value): string
{
    return number_format($value, 2, '.', ',');
}
