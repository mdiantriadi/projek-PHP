<?php

if (session_status() === PHP_SESSION_NONE) {

    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

require_once __DIR__ . "/koneksi.php";

$pesan = "";
$username = "";

// Jika sudah login
if (isset($_SESSION['kd_user'])) {

    header("Location: index.php");
    exit;
}

// Token keamanan login
if (empty($_SESSION['token_login'])) {

    $_SESSION['token_login'] = bin2hex(random_bytes(32));
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = is_string($_POST['username'] ?? null)
        ? trim($_POST['username'])
        : '';

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    $token = $_POST['token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['token_login'], $token)
    ) {

        $pesan = "Permintaan tidak valid. Silakan coba kembali.";

    } elseif ($username === "" || $password === "") {

        $pesan = "Username dan password wajib diisi!";

    } else {

        $sql = "SELECT
                    kd_user,
                    username,
                    nama_lengkap,
                    password,
                    level,
                    status
                FROM `user`
                WHERE username = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $username
        );

        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);

        $data = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($stmt);

        if (
            $data &&
            password_verify($password, $data['password']) &&
            $data['status'] === 'Aktif' &&
            in_array($data['level'], ['Admin', 'Kasir'], true)
        ) {

            session_regenerate_id(true);

            $_SESSION = [];

            $_SESSION['kd_user'] = $data['kd_user'];

            $_SESSION['username'] = $data['username'];

            $_SESSION['nama_lengkap'] =
                $data['nama_lengkap'] ?: $data['username'];

            $_SESSION['level'] = $data['level'];

            $_SESSION['last_activity'] = time();

            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));

            header("Location: index.php");
            exit;

        } else {

            $pesan = "Username atau password salah, atau akun tidak aktif!";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | 807 GARAGE</title>

    <!-- Google Fonts -->

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        /* =====================================
           807 GARAGE - LOGIN PAGE
        ===================================== */

        :root {
            --yellow: #FFD43B;
            --black: #111318;
            --text: #191D29;
            --muted: #737B8C;
            --border: #E5E8F0;
            --background: #F3F5F9;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--background);
            color: var(--text);

            min-height: 100vh;
            min-height: 100dvh;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 24px;

            -webkit-font-smoothing: antialiased;
        }

        button,
        input {
            font-family: inherit;
        }

        ::selection {
            background: var(--yellow);
            color: var(--black);
        }

        /* =====================================
           LOGIN CONTAINER
        ===================================== */

        .login-container {
            width: 100%;
            max-width: 1100px;

            display: grid;
            grid-template-columns: 1.08fr 1fr;

            background: #FFFFFF;
            border-radius: 30px;
            overflow: hidden;

            box-shadow:
                0 20px 65px rgba(21,30,50,0.10);

            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {

            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* =====================================
           BANNER SEBELAH KIRI
        ===================================== */

        .login-visual {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            min-width: 0;

            background: linear-gradient(
                145deg,
                #101217 0%,
                #191D26 55%,
                #242A36 100%
            );

            padding: 40px;

            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* =====================================
           LOGO
        ===================================== */

        .brand {
            position: relative;
            z-index: 5;

            display: flex;
            align-items: center;
            gap: 12px;

            color: #FFFFFF;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand i {
            font-size: 30px;
            color: var(--yellow);
        }

        .brand span {
            color: var(--yellow);
        }

        /* =====================================
           DEKORASI LINGKARAN
        ===================================== */

        .circle {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .circle-one {
            width: 430px;
            height: 430px;

            top: 45%;
            left: 50%;

            transform: translate(-50%, -50%);

            background: radial-gradient(
                circle,
                rgba(255,212,59,0.22),
                rgba(255,212,59,0.035) 60%,
                transparent 72%
            );

            z-index: 0;
        }

        .circle-two {
            width: 350px;
            height: 350px;

            top: 45%;
            left: 50%;

            transform: translate(-50%, -50%);

            border: 1px solid rgba(255,255,255,0.12);

            z-index: 0;
        }

        .circle-three {
            width: 290px;
            height: 290px;

            top: 45%;
            left: 50%;

            transform: translate(-50%, -50%);

            border: 1px dashed rgba(255,255,255,0.09);

            z-index: 0;
        }

        /* =====================================
           WATERMARK 807
        ===================================== */

        .watermark {
            position: absolute;

            top: 45%;
            left: 50%;

            transform:
                translate(-50%, -50%) skew(-10deg);

            font-size: clamp(160px, 20vw, 260px);
            font-weight: 800;
            letter-spacing: -18px;

            color: rgba(255,255,255,0.05);

            line-height: 1;

            z-index: 1;

            user-select: none;
            pointer-events: none;
        }

        /* =====================================
           GAMBAR SEPATU
        ===================================== */

        .shoe-container {
            position: relative;
            z-index: 3;

            display: flex;
            align-items: center;
            justify-content: center;

            min-height: 280px;

            margin: 20px 0;
        }

        .shoe-container img {
            display: block;

            width: 95%;
            max-width: 430px;

            height: auto;
            max-height: 300px;

            object-fit: contain;

            filter: drop-shadow(
                0 28px 25px rgba(0,0,0,0.45)
            );

            animation: floatingShoe 5s ease-in-out infinite;
        }

        /* Animasi sepatu */

        @keyframes floatingShoe {

            0%, 100% {
                transform:
                    translateY(0) rotate(-15deg);
            }

            50% {
                transform:
                    translateY(-12px) rotate(-11deg);
            }
        }

        /* Label Sneaker Store */

        .shoe-label {
            position: absolute;

            right: 0;
            top: 8px;

            display: flex;
            align-items: center;
            gap: 7px;

            padding: 10px 15px;

            color: var(--yellow);

            background: rgba(255,212,59,0.09);
            border: 1px solid rgba(255,212,59,0.20);

            border-radius: 30px;

            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;

            backdrop-filter: blur(12px);
        }

        /* =====================================
           SLOGAN
        ===================================== */

        .visual-content {
            position: relative;
            z-index: 4;
        }

        .visual-content h1 {
            color: #FFFFFF;

            font-size: clamp(32px, 3vw, 40px);
            font-weight: 800;

            line-height: 1.2;
            letter-spacing: -1.7px;

            margin-bottom: 12px;
        }

        .visual-content h1 span {
            color: var(--yellow);
        }

        .visual-content p {
            color: #B2B8C6;

            font-size: 13px;
            line-height: 1.7;

            max-width: 390px;
        }

        .visual-line {
            width: 45px;
            height: 5px;

            border-radius: 20px;

            background: var(--yellow);

            margin-bottom: 18px;
        }

        /* =====================================
           FORM SEBELAH KANAN
        ===================================== */

        .login-form-section {
            display: flex;
            flex-direction: column;
            justify-content: center;

            background: #FFFFFF;

            padding: 45px 60px;

            min-width: 0;
        }

        .login-wrapper {
            width: 100%;
            max-width: 390px;

            margin: auto;
        }

        /* Logo Mobile */

        .mobile-brand {
            display: none;
            align-items: center;
            gap: 10px;

            font-size: 23px;
            font-weight: 800;
            letter-spacing: -0.8px;

            margin-bottom: 35px;
        }

        .mobile-brand i,
        .mobile-brand span {
            color: #D99A00;
        }

        /* =====================================
           ICON LOGIN
        ===================================== */

        .login-icon {
            width: 55px;
            height: 55px;

            background: #FFF3C4;
            color: #A86E00;

            border-radius: 17px;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 26px;

            margin-bottom: 22px;
        }

        /* =====================================
           JUDUL LOGIN
        ===================================== */

        .login-heading {
            margin-bottom: 26px;
        }

        .login-heading h2 {
            font-size: 31px;
            font-weight: 800;

            letter-spacing: -1.3px;
            line-height: 1.3;

            margin-bottom: 10px;

            color: var(--text);
        }

        .login-heading p {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.65;
        }

        /* =====================================
           FORM INPUT
        ===================================== */

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;

            font-size: 13px;
            font-weight: 700;

            color: var(--text);

            margin-bottom: 9px;
        }

        .input-wrapper {
            position: relative;

            display: flex;
            align-items: center;
        }

        .input-wrapper > i {
            position: absolute;

            left: 17px;

            color: #8991A3;
            font-size: 18px;

            pointer-events: none;

            transition: color 0.2s ease;
        }

        .input-wrapper input {
            width: 100%;
            min-width: 0;

            height: 52px;

            padding: 0 48px;

            border: 1.5px solid var(--border);
            border-radius: 14px;

            background: #F8F9FC;

            outline: none;

            font-size: 14px;
            font-weight: 500;

            color: var(--text);

            transition: all 0.25s ease;
        }

        .input-wrapper input::placeholder {
            color: #949BAD;
            font-weight: 400;
        }

        .input-wrapper input:focus {
            background: #FFFFFF;
            border-color: var(--yellow);

            box-shadow:
                0 0 0 4px rgba(255,212,59,0.16);
        }

        .input-wrapper:focus-within > i {
            color: #AE7900;
        }

        /* =====================================
           TOMBOL TAMPILKAN PASSWORD
        ===================================== */

        .toggle-password {
            position: absolute;

            right: 9px;

            width: 38px;
            height: 38px;

            display: flex;
            align-items: center;
            justify-content: center;

            border: none;
            border-radius: 11px;

            background: transparent;

            color: #8991A3;

            font-size: 19px;
            cursor: pointer;

            transition: all 0.2s ease;
        }

        .toggle-password:hover {
            background: #ECEEF4;
            color: var(--black);
        }

        /* =====================================
           TOMBOL MASUK
        ===================================== */

        .btn-login {
            width: 100%;
            height: 52px;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;

            background: var(--yellow);
            color: var(--black);

            border: none;
            border-radius: 14px;

            font-size: 15px;
            font-weight: 800;

            cursor: pointer;

            margin-top: 25px;

            transition: all 0.25s ease;
        }

        .btn-login i {
            font-size: 19px;
            transition: transform 0.25s ease;
        }

        .btn-login:hover {
            background: #FFCB16;

            transform: translateY(-3px);

            box-shadow:
                0 10px 25px rgba(255,212,59,0.35);
        }

        .btn-login:hover i {
            transform: translateX(5px);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .btn-login:disabled {
            opacity: 0.75;
            cursor: wait;
            transform: none;
        }

        button:focus-visible {
            outline: 3px solid #B78000;
            outline-offset: 3px;
        }

        /* =====================================
           PESAN ERROR
        ===================================== */

        .login-alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;

            background: #FFF0F3;
            color: #B91C40;

            border: 1px solid #FFD6DF;

            padding: 13px 15px;

            border-radius: 14px;

            font-size: 13px;
            font-weight: 500;
            line-height: 1.6;

            margin-bottom: 20px;

            animation: shake 0.35s ease;
        }

        .login-alert i {
            font-size: 17px;
            flex-shrink: 0;
        }

        @keyframes shake {

            0%, 100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        /* =====================================
           INFORMASI AKSES
        ===================================== */

        .access-info {
            display: flex;
            align-items: center;
            justify-content: center;

            gap: 8px;

            margin-top: 20px;

            color: var(--muted);

            font-size: 12px;
            text-align: center;
            line-height: 1.6;
        }

        .access-info i {
            font-size: 15px;
            color: #087F59;
        }

        /* =====================================
           FOOTER LOGIN
        ===================================== */

        .login-footer {
            margin-top: 28px;
            padding-top: 18px;

            border-top: 1px solid #EDF0F5;

            text-align: center;

            font-size: 12px;
            color: var(--muted);

            line-height: 1.8;
        }

        .login-footer strong {
            font-weight: 800;
            color: var(--text);
        }

        /* =====================================
           LOADING
        ===================================== */

        .spinner {
            width: 20px;
            height: 20px;

            border: 2px solid rgba(0,0,0,0.18);
            border-top-color: #111318;

            border-radius: 50%;

            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {

            to {
                transform: rotate(360deg);
            }
        }

        /* =====================================
           RESPONSIVE TABLET
        ===================================== */

        @media (max-width: 1050px) {

            .login-visual {
                padding: 32px;
            }

            .login-form-section {
                padding: 35px;
            }

            .shoe-container {
                min-height: 240px;
            }

            .shoe-container img {
                max-height: 260px;
            }

            .visual-content h1 {
                font-size: 32px;
            }

            .login-heading h2 {
                font-size: 28px;
            }

            .circle-two {
                width: 300px;
                height: 300px;
            }

            .circle-three {
                width: 240px;
                height: 240px;
            }
        }

        /* =====================================
           OPTIMASI LAYAR LAPTOP
        ===================================== */

        @media (min-width: 769px) and (max-height: 850px) {

            body {
                padding: 18px;
            }

            .login-container {
                max-width: 1050px;
                border-radius: 26px;
            }

            .login-visual {
                padding: 30px 38px;
            }

            .brand {
                font-size: 22px;
            }

            .brand i {
                font-size: 27px;
            }

            .shoe-container {
                min-height: 220px;
                margin: 12px 0;
            }

            .shoe-container img {
                max-width: 370px;
                max-height: 245px;
            }

            .circle-one {
                width: 350px;
                height: 350px;
            }

            .circle-two {
                width: 290px;
                height: 290px;
            }

            .circle-three {
                width: 240px;
                height: 240px;
            }

            .watermark {
                font-size: 210px;
            }

            .visual-content h1 {
                font-size: 32px;
                margin-bottom: 10px;
            }

            .visual-content p {
                font-size: 12px;
                line-height: 1.6;
            }

            .visual-line {
                margin-bottom: 15px;
            }

            .login-form-section {
                padding: 30px 48px;
            }

            .login-icon {
                width: 48px;
                height: 48px;
                font-size: 23px;
                border-radius: 14px;
                margin-bottom: 16px;
            }

            .login-heading {
                margin-bottom: 20px;
            }

            .login-heading h2 {
                font-size: 27px;
                margin-bottom: 8px;
            }

            .login-heading p {
                font-size: 13px;
            }

            .form-group {
                margin-bottom: 16px;
            }

            .form-group label {
                margin-bottom: 7px;
            }

            .input-wrapper input {
                height: 48px;
                border-radius: 12px;
            }

            .btn-login {
                height: 48px;
                margin-top: 20px;
                border-radius: 12px;
            }

            .access-info {
                margin-top: 16px;
                font-size: 11px;
            }

            .login-footer {
                margin-top: 20px;
                padding-top: 15px;
                font-size: 11px;
            }
        }

        /* =====================================
           LAPTOP DENGAN LAYAR PENDEK
        ===================================== */

        @media (min-width: 769px) and (max-height: 650px) {

            body {
                padding: 12px;
            }

            .login-container {
                max-width: 980px;
                border-radius: 24px;
            }

            .login-visual {
                padding: 24px 32px;
            }

            .shoe-container {
                min-height: 180px;
                margin: 8px 0;
            }

            .shoe-container img {
                max-height: 200px;
                max-width: 320px;
            }

            .shoe-label {
                font-size: 9px;
                padding: 8px 12px;
            }

            .visual-content h1 {
                font-size: 28px;
            }

            .login-form-section {
                padding: 22px 40px;
            }

            .login-icon {
                width: 42px;
                height: 42px;
                font-size: 21px;
                margin-bottom: 12px;
            }

            .login-heading {
                margin-bottom: 16px;
            }

            .login-heading h2 {
                font-size: 25px;
            }

            .form-group {
                margin-bottom: 13px;
            }

            .input-wrapper input {
                height: 44px;
            }

            .btn-login {
                height: 45px;
                margin-top: 15px;
            }

            .login-footer {
                margin-top: 15px;
                padding-top: 10px;
            }

            .access-info {
                margin-top: 12px;
            }
        }

        /* =====================================
           LAYAR DENGAN TINGGI DI BAWAH 550PX
        ===================================== */

        @media (min-width: 769px) and (max-height: 550px) {

            body {
                padding: 10px;
            }

            .login-container {
                max-width: 920px;
            }

            .login-form-section {
                padding: 18px 35px;
            }

            .login-visual {
                padding: 20px 28px;
            }

            .login-icon {
                display: none;
            }

            .login-heading {
                margin-bottom: 14px;
            }

            .login-heading h2 {
                font-size: 24px;
                margin-bottom: 6px;
            }

            .login-heading p {
                font-size: 12px;
            }

            .form-group {
                margin-bottom: 12px;
            }

            .form-group label {
                font-size: 12px;
                margin-bottom: 5px;
            }

            .input-wrapper input {
                height: 42px;
            }

            .shoe-container {
                min-height: 150px;
            }

            .shoe-container img {
                max-height: 170px;
            }

            .visual-content h1 {
                font-size: 25px;
            }

            .visual-line {
                margin-bottom: 10px;
            }

            .login-footer {
                margin-top: 12px;
                padding-top: 8px;
            }
        }

        /* =====================================
           RESPONSIVE MOBILE
        ===================================== */

        @media (max-width: 768px) {

            body {
                padding: 18px;
            }

            .login-container {
                grid-template-columns: 1fr;
                max-width: 460px;
                border-radius: 25px;
            }

            .login-visual {
                display: none;
            }

            .login-form-section {
                padding: 35px 28px;
            }

            .mobile-brand {
                display: flex;
            }

            .login-heading h2 {
                font-size: 27px;
            }

            .login-heading p {
                font-size: 13px;
            }

            .login-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
                border-radius: 16px;
            }

            .input-wrapper input {
                font-size: 16px;
            }

            .login-footer {
                margin-top: 25px;
            }
        }

        @media (max-width: 380px) {

            body {
                padding: 12px;
            }

            .login-form-section {
                padding: 28px 20px;
            }

            .login-heading h2 {
                font-size: 24px;
            }
        }

        /* =====================================
           AKSESIBILITAS
        ===================================== */

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }
        }

    </style>

</head>

<body>

    <main class="login-container">

        <!-- =================================
             BANNER SEBELAH KIRI
        ================================== -->

        <section class="login-visual">

            <!-- Logo -->

            <div class="brand">

                <i class="bi bi-shop"></i>

                <div>
                    <span>807</span> GARAGE
                </div>

            </div>

            <!-- Dekorasi -->

            <div class="circle circle-one"></div>

            <div class="circle circle-two"></div>

            <div class="circle circle-three"></div>

            <!-- Watermark -->

            <div class="watermark" aria-hidden="true">
                807
            </div>

            <!-- Gambar Sepatu -->

            <div class="shoe-container">

                <img src="assets/img/702.png"
                     alt="Sneaker 807 Garage"
                     onerror="this.onerror=null; this.src='assets/img/701.png';">

                <div class="shoe-label">

                    <i class="bi bi-stars"></i>

                    SNEAKER STORE

                </div>

            </div>

            <!-- Slogan -->

            <div class="visual-content">

                <div class="visual-line"></div>

                <h1>
                    Every Step
                    <br>
                    <span>Starts Here.</span>
                </h1>

                <p>
                    Kelola produk, pantau persediaan,
                    dan layani pelanggan dalam satu
                    sistem penjualan 807 Garage.
                </p>

            </div>

        </section>

        <!-- =================================
             FORM LOGIN SEBELAH KANAN
        ================================== -->

        <section class="login-form-section">

            <div class="login-wrapper">

                <!-- Logo Mobile -->

                <div class="mobile-brand">

                    <i class="bi bi-shop"></i>

                    <div>
                        <span>807</span> GARAGE
                    </div>

                </div>

                <!-- Icon Login -->

                <div class="login-icon">

                    <i class="bi bi-person-lock"></i>

                </div>

                <!-- Judul -->

                <div class="login-heading">

                    <h2>Selamat datang!</h2>

                    <p>
                        Masuk ke akun kamu untuk melanjutkan
                        aktivitas di 807 Garage.
                    </p>

                </div>

                <!-- Pesan Error -->

                <?php if ($pesan !== ''): ?>

                    <div class="login-alert"
                         role="alert">

                        <i class="bi bi-exclamation-circle-fill"></i>

                        <span>

                            <?= htmlspecialchars(
                                $pesan,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>

                        </span>

                    </div>

                <?php endif; ?>

                <!-- Form Login -->

                <form method="POST" id="loginForm">

                    <!-- Token Keamanan -->

                    <input type="hidden"
                           name="token"
                           value="<?= htmlspecialchars(
                               $_SESSION['token_login'],
                               ENT_QUOTES,
                               'UTF-8'
                           ); ?>">

                    <!-- Username -->

                    <div class="form-group">

                        <label for="username">
                            Username
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-person"></i>

                            <input type="text"
                                   id="username"
                                   name="username"
                                   placeholder="Masukkan username"
                                   autocomplete="username"
                                   value="<?= htmlspecialchars(
                                       $username,
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ); ?>"
                                   required>

                        </div>

                    </div>

                    <!-- Password -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-lock"></i>

                            <input type="password"
                                   id="password"
                                   name="password"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password"
                                   required>

                            <button type="button"
                                    class="toggle-password"
                                    id="togglePassword"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false">

                                <i class="bi bi-eye"
                                   id="iconPassword"></i>

                            </button>

                        </div>

                    </div>

                    <!-- Tombol Masuk -->

                    <button type="submit"
                            class="btn-login"
                            id="btnLogin">

                        Masuk

                        <i class="bi bi-arrow-right"></i>

                    </button>

                </form>

                <!-- Informasi Akses -->

                <div class="access-info">

                    <i class="bi bi-shield-check"></i>

                    <span>
                        Akses khusus Administrator dan Kasir
                    </span>

                </div>

                <!-- Footer -->

                <div class="login-footer">

                    &copy; <?= date('Y'); ?>

                    <strong>807 GARAGE</strong>

                    <br>

                    Sistem Informasi Penjualan Sepatu

                </div>

            </div>

        </section>

    </main>

    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script>

        // =====================================
        // FITUR TAMPILKAN PASSWORD
        // =====================================

        const togglePassword =
            document.getElementById('togglePassword');

        const password =
            document.getElementById('password');

        const iconPassword =
            document.getElementById('iconPassword');

        togglePassword.addEventListener('click', function () {

            const isHidden =
                password.type === 'password';

            password.type = isHidden
                ? 'text'
                : 'password';

            iconPassword.className = isHidden
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

            togglePassword.setAttribute(
                'aria-label',
                isHidden
                    ? 'Sembunyikan password'
                    : 'Tampilkan password'
            );

            togglePassword.setAttribute(
                'aria-pressed',
                String(isHidden)
            );

        });

        // =====================================
        // LOADING SAAT LOGIN
        // =====================================

        const loginForm =
            document.getElementById('loginForm');

        const btnLogin =
            document.getElementById('btnLogin');

        const originalButton = btnLogin.innerHTML;

        loginForm.addEventListener('submit', function () {

            btnLogin.disabled = true;

            btnLogin.innerHTML = `
                <span class="spinner"></span>
                Memproses...
            `;

        });

        // Mengembalikan tombol jika pengguna
        // kembali ke halaman login

        window.addEventListener('pageshow', function () {

            btnLogin.disabled = false;

            btnLogin.innerHTML = originalButton;

        });

    </script>

</body>

</html>