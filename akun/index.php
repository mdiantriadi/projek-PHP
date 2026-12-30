<?php

// ==========================================
// 807 GARAGE
// HALAMAN LOGIN DAN REGISTRASI PEMBELI
// ==========================================

// ==========================================
// 1. PENGATURAN SESSION PEMBELI
// ==========================================

session_name('GARAGEPEMBELI');

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => !empty($_SERVER['HTTPS'])
                         && $_SERVER['HTTPS'] !== 'off',
]);

// ==========================================
// 2. PENGATURAN KEAMANAN HALAMAN
// ==========================================

header('Cache-Control: no-store');

header(
    "Content-Security-Policy: "
    . "default-src 'self'; "
    . "style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
    . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
    . "frame-ancestors 'none'; "
    . "form-action 'self' https://accounts.google.com; "
    . "base-uri 'none';"
);

// ==========================================
// 3. FUNGSI UNTUK MENGAMANKAN OUTPUT HTML
// ==========================================

function esc($s)
{
    return htmlspecialchars(
        $s,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ==========================================
// 4. FUNGSI MENGAMBIL DATA FORM
// ==========================================

function field($key)
{
    return is_string($_POST[$key] ?? null)
        ? $_POST[$key]
        : '';
}

// ==========================================
// 5. FUNGSI REDIRECT HALAMAN
// ==========================================

function go($path = './')
{
    header('Location: ' . $path, true, 303);
    exit;
}

// ==========================================
// 6. KONEKSI DATABASE
// ==========================================

function db()
{
    static $link;

    if (!$link) {

        mysqli_report(
            MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
        );

        require __DIR__ . '/../admin/koneksi.php';

        $conn->set_charset('utf8mb4');

        $link = $conn;
    }

    return $link;
}

// ==========================================
// 7. MEMBUAT TOKEN CSRF
// ==========================================

$_SESSION['token'] ??= bin2hex(random_bytes(32));

$post = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($post && !hash_equals($_SESSION['token'], field('token'))) {

    http_response_code(403);

    exit('Sesi kedaluwarsa. Silakan muat ulang halaman.');
}

// ==========================================
// 8. PROSES LOGOUT PEMBELI
// ==========================================

if ($post && field('aksi') === 'keluar') {

    $_SESSION = [];

    session_destroy();

    go();
}

// ==========================================
// 9. KONFIGURASI LOGIN GOOGLE
// ==========================================

require_once __DIR__ . '/google.php';

$google = googleConfig();

$startGoogle = $post && field('aksi') === 'google';

// ==========================================
// 10. PROSES LOGIN DAN CALLBACK GOOGLE
// ==========================================

if (
    $startGoogle
    || (
        !$post
        && (
            isset($_GET['code'])
            || isset($_GET['error'])
        )
    )
) {

    try {

        googleFlow($google, $startGoogle);

    } catch (DomainException $e) {

        $_SESSION['googleError'] = $e->getMessage();

    } catch (Throwable $e) {

        $_SESSION['googleError'] =
            'Google belum dapat dihubungi atau data akun '
            . 'gagal disimpan. Silakan coba lagi.';
    }

    go();
}

// ==========================================
// 11. INISIALISASI DATA FORM
// ==========================================

$daftar = ($_GET['mode'] ?? '') === 'daftar';

$nama  = trim(field('nama'));
// Nomor telepon digunakan sebagai ID masuk dengan kata sandi, tanpa SMS.
$email = strtolower(trim(field('email')));
$nomor = preg_replace('/[\s()-]+/', '', $email);
$telepon = preg_match('/^(?:0|[+]?62)8[0-9]{8,11}$/D', $nomor)
    ? preg_replace('/^(?:0|[+]?62)/', '+62', $nomor)
    : null;
$pw    = field('password');

$err  = $_SESSION['googleError'] ?? '';
$akun = null;

unset($_SESSION['googleError']);

// ==========================================
// 12. PROSES LOGIN DAN REGISTRASI
// ==========================================

try {

    // ======================================
    // PERIKSA SESSION PEMBELI
    // ======================================

    if (isset($_SESSION['id'])) {

        $akun = db()->execute_query(

            "SELECT
                nama_lengkap,
                email, no_hp,
                google_sub

             FROM pelanggan

             WHERE id_pelanggan = ?
             AND status = 'Aktif'",

            [$_SESSION['id']]

        )->fetch_assoc();

        // Jika akun tidak ditemukan atau nonaktif

        if (!$akun) {

            $_SESSION = [];

            session_regenerate_id(true);

            go();
        }

    } elseif ($post) {

        // ==================================
        // VALIDASI EMAIL ATAU NOMOR HP
        // ==================================

        if (
            (!$telepon && !filter_var($email, FILTER_VALIDATE_EMAIL))
            || strlen($email) > 254
        ) {

            $err = 'Masukkan email atau nomor HP Indonesia yang valid.';

        }

        // ==================================
        // VALIDASI NAMA LENGKAP
        // ==================================

        elseif (
            $daftar
            && (
                !preg_match('/\S/u', $nama)
                || mb_strlen($nama) > 150
            )
        ) {

            $err = 'Nama lengkap wajib diisi maksimal 150 karakter.';

        }

        // ==================================
        // VALIDASI KATA SANDI
        // ==================================

        elseif (
            str_contains($pw, chr(0))
            || !mb_check_encoding($pw, 'UTF-8')
            || mb_strlen($pw) < 12
            || strlen($pw) > 72
        ) {

            $err = 'Kata sandi minimal 12 karakter dan maksimal 72 byte.';

        }

        // ==================================
        // PROSES REGISTRASI PEMBELI
        // ==================================

        elseif ($daftar) {

            // Periksa konfirmasi kata sandi

            if ($pw !== field('ulang')) {

                $err = 'Konfirmasi kata sandi tidak sesuai.';

            } else {

                // Hash kata sandi

                $passwordHash = password_hash(
                    $pw,
                    PASSWORD_DEFAULT
                );

                // Simpan data pembeli

                db()->execute_query(

                    "INSERT INTO pelanggan (
                        nama_lengkap,
                        email, no_hp,
                        password_hash
                    )

                    VALUES (?, ?, ?, ?)",

                    [
                        $nama,
                        $telepon ? null : $email,
                        $telepon,
                        $passwordHash
                    ]

                );

                // Pesan registrasi berhasil

                $_SESSION['baru'] = true;

                go();
            }

        }

        // ==================================
        // PROSES LOGIN EMAIL ATAU NOMOR HP
        // ==================================

        else {

            // Mengambil data akun berdasarkan email atau nomor HP

            $row = db()->execute_query(

                "SELECT
                    id_pelanggan,
                    password_hash,
                    status

                 FROM pelanggan

                 WHERE email = ? OR no_hp = ?

                 LIMIT 1",

                [$telepon ? null : $email, $telepon]

            )->fetch_assoc();

            // Memeriksa akun dan kata sandi

            if (
                $row
                && $row['status'] === 'Aktif'
                && $row['password_hash']
                && password_verify(
                    $pw,
                    $row['password_hash']
                )
            ) {

                // Membuat ulang ID session

                session_regenerate_id(true);

                // Menyimpan session pembeli

                $_SESSION = [
                    'id'    => $row['id_pelanggan'],
                    'token' => bin2hex(random_bytes(32)),
                ];

                // Kembali ke halaman akun

                go();
            }

            // Pesan jika login gagal

            $err = 'Email, nomor HP, atau kata sandi salah, atau akun tidak aktif.';
        }
    }

} catch (Throwable $e) {

    // ======================================
    // PENANGANAN ERROR DATABASE
    // ======================================

    if ($e->getCode() === 1062) {

        $err = 'Email atau nomor HP sudah terdaftar. Silakan masuk.';

    } else {

        $err = 'Tidak dapat mengakses data pelanggan. '
             . 'Silakan periksa koneksi database.';
    }
}

// ==========================================
// 13. NOTIFIKASI REGISTRASI BERHASIL
// ==========================================

$baru = !empty($_SESSION['baru']);

unset($_SESSION['baru']);

// ==========================================
// 14. JUDUL HALAMAN DINAMIS
// ==========================================

if ($akun) {

    $title = 'Akun Saya';

} elseif ($daftar) {

    $title = 'Buat Akun';

} else {

    $title = 'Masuk';
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= esc($title); ?> | 807 Garage
    </title>

    <!-- =====================================
         GOOGLE FONT
    ====================================== -->

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- =====================================
         BOOTSTRAP ICONS
    ====================================== -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- =====================================
         CSS HALAMAN AKUN
    ====================================== -->

   <link rel="stylesheet"
      href="akun.css?v=<?= filemtime(__DIR__ . '/akun.css'); ?>">

    <!-- =====================================
         JAVASCRIPT HALAMAN AKUN
    ====================================== -->

    <script src="akun.js" defer></script>

</head>

<body>

    <main class="login-container">

        <!-- =================================
             BANNER SEBELAH KIRI
        ================================== -->

        <section class="login-visual">

            <!-- Logo 807 Garage -->

            <div class="brand">

                <i class="bi bi-shop"></i>

                <div>
                    <span>807</span> GARAGE
                </div>

            </div>

            <!-- Dekorasi Lingkaran -->

            <div class="circle circle-one"></div>

            <div class="circle circle-two"></div>

            <div class="circle circle-three"></div>

            <!-- Watermark -->

            <div class="watermark" aria-hidden="true">
                807
            </div>

            <!-- Gambar Sepatu -->

            <div class="shoe-container">

                <?php

                $gambarSepatu = is_file(
                    __DIR__ . '/../admin/assets/img/702.png'
                )
                    ? '../admin/assets/img/702.png'
                    : '../admin/assets/img/701.png';

                ?>

                <img src="<?= esc($gambarSepatu); ?>"
                     alt="Sneaker 807 Garage">

                <!-- Label Gambar -->

                <div class="shoe-label">

                    <i class="bi bi-stars"></i>

                    SNEAKER STORE

                </div>

            </div>

            <!-- Slogan Toko -->

            <div class="visual-content">

                <div class="visual-line"></div>

                <h1>

                    Every Step

                    <br>

                    <span>Starts Here.</span>

                </h1>

                <p>
                    Temukan sepatu favoritmu dan pesan
                    langsung dari 807 Garage.
                </p>

            </div>

        </section>

        <!-- =================================
             FORM SEBELAH KANAN
        ================================== -->

        <section class="login-form-section">

            <div class="login-wrapper">

                <!-- Logo Versi Mobile -->

                <div class="mobile-brand">

                    <i class="bi bi-shop"></i>

                    <div>
                        <span>807</span> GARAGE
                    </div>

                </div>

                <!-- =================================
                     ICON HALAMAN
                ================================== -->

                <div class="login-icon">

                    <?php if ($akun): ?>

                        <i class="bi bi-person-check"></i>

                    <?php elseif ($daftar): ?>

                        <i class="bi bi-person-plus"></i>

                    <?php else: ?>

                        <i class="bi bi-person-lock"></i>

                    <?php endif; ?>

                </div>

                <!-- =================================
                     JUDUL HALAMAN
                ================================== -->

                <div class="login-heading">

                    <?php if ($akun): ?>

                        <h2>
                            Halo, <?= esc($akun['nama_lengkap']); ?>!
                        </h2>

                        <p>
                            <?= esc($akun['email'] ?? $akun['no_hp'] ?? ''); ?>
                        </p>

                    <?php elseif ($daftar): ?>

                        <h2>Buat akun</h2>

                        <p>
                            Daftar untuk mulai berbelanja
                            di 807 Garage.
                        </p>

                    <?php else: ?>

                        <h2>Selamat datang!</h2>

                        <p>
                            Masuk ke akun kamu untuk melanjutkan
                            belanja di 807 Garage.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- =================================
                     NOTIFIKASI ERROR
                ================================== -->

                <?php if ($err): ?>

                    <div class="login-alert" role="alert">

                        <i class="bi bi-exclamation-circle-fill"></i>

                        <span>
                            <?= esc($err); ?>
                        </span>

                    </div>

                <!-- =================================
                     NOTIFIKASI BERHASIL
                ================================== -->

                <?php elseif ($baru): ?>

                    <div class="login-alert success"
                         role="status">

                        <i class="bi bi-check-circle-fill"></i>

                        <span>
                            Akun berhasil dibuat.
                            Silakan masuk.
                        </span>

                    </div>

                <?php endif; ?>

                <!-- =================================
                     FORM LOGIN DAN REGISTRASI
                ================================== -->

                <form method="POST" id="loginForm">

                    <!-- Token Keamanan -->

                    <input type="hidden"
                           name="token"
                           value="<?= esc($_SESSION['token']); ?>">

                    <?php if ($akun): ?>

                         <!-- ==================================
                            TOMBOL PESANAN SAYA
                        ================================== -->

                        <div class="pintasan807">
                            <a href="../pesanan/"><i class="bi bi-bag-check"></i>Pesanan Saya</a>
                            <a href="../layanan/"><i class="bi bi-person"></i>Profil saya</a>
                            <a href="../layanan/?menu=alamat"><i class="bi bi-geo-alt"></i>Alamat</a>
                            <a href="../layanan/?menu=favorit"><i class="bi bi-heart"></i>Favorit</a>
                            <a href="../layanan/?menu=kabar"><i class="bi bi-bell"></i>Notifikasi</a>
                            <a href="../#koleksi"><i class="bi bi-shop"></i>Kembali ke toko</a>
                        </div>

                        <button type="submit"
                                class="btn-login"
                                name="aksi"
                                value="keluar">

                            <i class="bi bi-box-arrow-right"></i>

                            Keluar

                        </button>

                    <?php else: ?>

                        <!-- =========================
                             INPUT NAMA LENGKAP
                        ========================== -->

                        <?php if ($daftar): ?>

                            <div class="form-group">

                                <label for="nama">
                                    Nama lengkap
                                </label>

                                <div class="input-wrapper">

                                    <i class="bi bi-person"></i>

                                    <input type="text"
                                           id="nama"
                                           name="nama"
                                           placeholder="Masukkan nama lengkap"
                                           autocomplete="name"
                                           maxlength="150"
                                           value="<?= esc($nama); ?>"
                                           required>

                                </div>

                            </div>

                        <?php endif; ?>

                        <!-- =========================
                             INPUT EMAIL
                        ========================== -->

                        <div class="form-group">

                            <label for="email">
                                Email atau nomor HP
                            </label>

                            <div class="input-wrapper">

                                <i class="bi bi-envelope"></i>

                                <input type="text"
                                       id="email"
                                       name="email"
                                       placeholder="Email atau 08xxxxxxxxxx"
                                       autocomplete="username"
                                       maxlength="254"
                                       value="<?= esc($email); ?>"
                                       required>

                            </div>

                        </div>

                        <!-- =========================
                             INPUT KATA SANDI
                        ========================== -->

                        <div class="form-group">

                            <label for="password">
                                Kata sandi
                            </label>

                            <div class="input-wrapper">

                                <i class="bi bi-lock"></i>

                                <input type="password"
                                       id="password"
                                       name="password"
                                       placeholder="Masukkan kata sandi"
                                       minlength="12"
                                       autocomplete="<?= $daftar ? 'new-password' : 'current-password'; ?>"
                                       required>

                                <!-- Tampilkan Kata Sandi -->

                                <button type="button"
                                        class="toggle-password"
                                        aria-controls="password"
                                        aria-label="Tampilkan kata sandi"
                                        aria-pressed="false">

                                    <i class="bi bi-eye"></i>

                                </button>

                            </div>

                            <!-- Informasi Kata Sandi -->

                            <?php if ($daftar): ?>

                                <small>
                                    Minimal 12 karakter,
                                    maksimal 72 byte.
                                </small>

                            <?php endif; ?>

                        </div>

                        <!-- =========================
                             KONFIRMASI KATA SANDI
                        ========================== -->

                        <?php if ($daftar): ?>

                            <div class="form-group">

                                <label for="ulang">
                                    Konfirmasi kata sandi
                                </label>

                                <div class="input-wrapper">

                                    <i class="bi bi-lock"></i>

                                    <input type="password"
                                           id="ulang"
                                           name="ulang"
                                           placeholder="Masukkan konfirmasi kata sandi"
                                           autocomplete="new-password"
                                           minlength="12"
                                           required>

                                    <!-- Tampilkan Konfirmasi -->

                                    <button type="button"
                                            class="toggle-password"
                                            aria-controls="ulang"
                                            aria-label="Tampilkan konfirmasi kata sandi"
                                            aria-pressed="false">

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>

                        <?php endif; ?>

                        <!-- =========================
                             TOMBOL MASUK DAN DAFTAR
                        ========================== -->

                        <button type="submit"
                                class="btn-login"
                                id="btnLogin">

                            <?= $daftar ? 'Daftar' : 'Masuk'; ?>

                            <i class="bi bi-arrow-right"></i>

                        </button>

                    <?php endif; ?>

                </form>

                <!-- =================================
                     LOGIN MENGGUNAKAN GOOGLE
                ================================== -->

                <?php if (!empty($akun['google_sub'])): ?>

                    <!-- Akun Google Sudah Terhubung -->

                    <div class="access-info">

                        <i class="bi bi-check-circle-fill"></i>

                        <span>
                            Google sudah terhubung
                        </span>

                    </div>

                <?php elseif ($google && (!$akun || !empty($akun['email']))): ?>

                    <!-- Form Login Google -->

                    <form method="POST"
                          class="google-form">

                        <!-- Token Keamanan -->

                        <input type="hidden"
                               name="token"
                               value="<?= esc($_SESSION['token']); ?>">

                        <!-- Tombol Google -->

                        <button type="submit"
                                name="aksi"
                                value="google">

                            <i class="bi bi-google"
                               aria-hidden="true"></i>

                            <?php if ($akun): ?>

                                Hubungkan Google

                            <?php else: ?>

                                Lanjutkan dengan Google

                            <?php endif; ?>

                        </button>

                    </form>

                <?php endif; ?>

                <!-- =================================
                     NAVIGASI LOGIN DAN REGISTRASI
                ================================== -->

                <?php if (!$akun): ?>
                    <?php if (!$daftar): ?>
                        <div class="access-info"><a href="../layanan/?menu=lupa">Lupa kata sandi?</a></div>
                    <?php endif; ?>

                    <div class="access-info">

                        <i class="bi bi-shield-check"></i>

                        <?php if ($daftar): ?>

                            <span>

                                Sudah punya akun?

                                <a href="./">
                                    Masuk
                                </a>

                            </span>

                        <?php else: ?>

                            <span>

                                Belum punya akun?

                                <a href="?mode=daftar">
                                    Daftar
                                </a>

                            </span>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

                <!-- =================================
                     FOOTER
                ================================== -->

                <div class="login-footer">

                    &copy; <?= date('Y'); ?>

                    <strong>807 GARAGE</strong>

                    <br>

                    Sneakers &amp; Sportswear

                </div>

            </div>

        </section>

    </main>

</body>

</html>
