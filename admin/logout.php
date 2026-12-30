<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['csrf_token']) ||
    !is_string($_POST['token'] ?? null) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['token']
    )
) {

    header("Location: index.php");
    exit;
}

// Menghapus seluruh session
$_SESSION = [];

// Menghapus cookie session
if (ini_get("session.use_cookies")) {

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

header("Location: login.php");

exit;