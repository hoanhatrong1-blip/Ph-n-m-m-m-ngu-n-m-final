<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(app_config()['app']['base_url'] ?? '', '/');
    $path = '/' . ltrim($path, '/');
    return $base . $path;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function format_money(float|int|string $amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' đ';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('CSRF token không hợp lệ. Vui lòng tải lại trang.');
    }
}

function booking_code(): string
{
    return 'BK' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function selected(mixed $current, mixed $expected): string
{
    return (string) $current === (string) $expected ? 'selected' : '';
}
