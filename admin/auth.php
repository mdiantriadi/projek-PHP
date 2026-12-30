<?php

if (session_status() === PHP_SESSION_NONE) {

    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

require_once __DIR__ . "/koneksi.php";

function keluarKeLogin()
{
    $_SESSION = [];

    session_destroy();

    header("Location: /2TI02/admin/login.php");

    exit;
}

// Memeriksa session login
if (empty($_SESSION['kd_user'])) {

    keluarKeLogin();
}

// Otomatis logout setelah 30 menit tidak aktif
if (
    isset($_SESSION['last_activity']) &&
    time() - $_SESSION['last_activity'] > 1800
) {

    keluarKeLogin();
}

// Memeriksa akun dari database
$idUser = (int) $_SESSION['kd_user'];

$stmtAuth = mysqli_prepare(
    $conn,
    "SELECT kd_user, username, nama_lengkap, level, status
     FROM `user`
     WHERE kd_user = ?"
);

mysqli_stmt_bind_param(
    $stmtAuth,
    "i",
    $idUser
);

mysqli_stmt_execute($stmtAuth);

$userLogin = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtAuth)
);

if (
    !$userLogin ||
    $userLogin['status'] !== 'Aktif' ||
    !in_array($userLogin['level'], ['Admin', 'Kasir'], true)
) {

    keluarKeLogin();
}

$_SESSION['username'] = $userLogin['username'];

$_SESSION['nama_lengkap'] =
    $userLogin['nama_lengkap'] ?: $userLogin['username'];

$_SESSION['level'] = $userLogin['level'];

$_SESSION['last_activity'] = time();

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

?>