<?php

// Shared session and form helpers. Include this before sending HTML.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Avoid showing stale account pages after logout.
header('Cache-Control: no-store');

function atlas_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function atlas_input(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : '';
}

function atlas_require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function atlas_token(string $form): string
{
    if (empty($_SESSION[$form . '_token'])) {
        $_SESSION[$form . '_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$form . '_token'];
}

function atlas_valid_token(string $form): bool
{
    $expected = $_SESSION[$form . '_token'] ?? '';
    $submitted = atlas_input($_POST, 'csrf_token');

    return $expected !== '' && hash_equals($expected, $submitted);
}

function atlas_flash(string $message): void
{
    $_SESSION['atlas_message'] = $message;
}

function atlas_take_flash(): string
{
    $message = $_SESSION['atlas_message'] ?? '';
    unset($_SESSION['atlas_message']);

    return $message;
}
