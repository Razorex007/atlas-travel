<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_SESSION['user_id'], $_SESSION['logout_csrf_token']) ||
    !hash_equals(
        $_SESSION['logout_csrf_token'],
        atlas_input($_POST, 'csrf_token')
    )
) {
    http_response_code(403);
    exit('Invalid logout request.');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: index.php');
exit;