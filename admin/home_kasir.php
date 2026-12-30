<?php

require_once __DIR__ . "/auth.php";

// Membatasi akses dashboard kasir
if (($_SESSION['level'] ?? '') !== 'Kasir') {

    echo '<div class="alert alert-danger">
            Akses ditolak.
          </div>';

    return;
}

// Zona waktu
$zonaWaktu = new DateTimeZone('Asia/Jakarta');

$sekarang = new DateTimeImmutable('now', $zonaWaktu);

$hariIni = $sekarang->format('Y-m-d');

$besok = $sekarang->modify('+1 day')->format('Y-m-d');

// Nama kasir
$namaKasir = trim(
    $_SESSION['nama_lengkap']
    ?? $_SESSION['username']
    ?? 'Kasir'
);

$namaDepan = explode(' ', $namaKasir)[0];

$namaDepan = ucfirst($namaDepan);

// Sapaan otomatis
$jam = (int) $sekarang->format('H');

if ($jam >= 4 && $jam < 11) {

    $sapaan = "Selamat pagi";

} elseif ($jam >= 11 && $jam < 15) {

    $sapaan = "Selamat siang";

} elseif ($jam >= 15 && $jam < 18) {

    $sapaan = "Selamat sore";

} else {

    $sapaan = "Selamat malam";
}

// Mengambil statistik transaksi hari ini
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(DISTINCT p.kd_pembayaran) AS transaksi,
        COALESCE(SUM(d.qty), 0) AS terjual

    FROM pembayaran p

    LEFT JOIN detail_pembayaran d
        ON p.kd_pembayaran = d.kd_pembayaran

    WHERE p.status = 'Lunas'
    AND p.tgl_bayar >= ?
    AND p.tgl_bayar < ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $hariIni,
    $besok
);

mysqli_stmt_execute($stmt);

$ringkasan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

// Mengambil total stok produk
$stok = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COALESCE(SUM(stok), 0) AS jumlah
         FROM produk"
    )
);

// Mengambil lima transaksi terbaru
$transaksiTerbaru = mysqli_query(
    $conn,
    "SELECT
        p.kd_pembayaran,
        p.invoice,
        p.tgl_bayar,
        p.status,
        p.metode_pembayaran,

        COALESCE(
            SUM(d.qty), 0
        ) AS jumlah_produk,

        COALESCE(
            SUM(d.qty * d.harga_jual), 0
        ) AS total

    FROM pembayaran p

    LEFT JOIN detail_pembayaran d
        ON p.kd_pembayaran = d.kd_pembayaran

    GROUP BY
        p.kd_pembayaran,
        p.invoice,
        p.tgl_bayar,
        p.status,
        p.metode_pembayaran

    ORDER BY
        p.tgl_bayar DESC,
        p.kd_pembayaran DESC

    LIMIT 5"
);

?>

<style>

    /* =====================================
       DASHBOARD KASIR 807 GARAGE
    ===================================== */

    .kasir-dashboard {
        padding: 26px 34px 30px;
    }

    /* =====================================
       HERO BANNER
    ===================================== */

    .kasir-hero {
        position: relative;
        isolation: isolate;
        overflow: hidden;

        display: flex;
        align-items: center;
        justify-content: space-between;

        min-height: 285px;

        padding: 38px 45px;

        border-radius: 26px;

        background: linear-gradient(
            115deg,
            #101217 0%,
            #1B202A 55%,
            #292F3C 100%
        );

        box-shadow:
            0 12px 35px rgba(17,19,24,0.13);

        margin-bottom: 32px;
    }

    .kasir-hero-content {
        position: relative;
        z-index: 3;

        width: 60%;
        min-width: 0;
    }

    /* Label kasir */

    .kasir-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;

        padding: 8px 15px;

        background: rgba(255,212,59,0.12);

        border: 1px solid rgba(255,212,59,0.20);

        border-radius: 30px;

        color: #FFD43B;

        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1.5px;

        margin-bottom: 18px;
    }

    .kasir-dot {
        width: 7px;
        height: 7px;

        background: #FFD43B;

        border-radius: 50%;

        box-shadow:
            0 0 10px rgba(255,212,59,0.6);
    }

    /* Tulisan sambutan */

    .kasir-hero-content h1 {
        color: #FFFFFF;

        font-size: clamp(30px, 3.2vw, 45px);

        font-weight: 800;

        line-height: 1.2;
        letter-spacing: -1.5px;

        margin: 0 0 15px;

        overflow-wrap: anywhere;
    }

    .kasir-name {
        color: #FFD43B;
    }

    .kasir-hero-content p {
        color: #B7BDCA;

        font-size: 14px;
        font-weight: 500;

        margin-bottom: 24px;

        line-height: 1.7;
        max-width: 420px;
    }

    /* =====================================
       TOMBOL HERO
    ===================================== */

    .kasir-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 12px;
    }

    .kasir-btn-primary,
    .kasir-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 9px;

        border-radius: 13px;

        padding: 13px 20px;

        font-size: 13px;
        font-weight: 700;

        text-decoration: none;

        transition: all 0.25s ease;
    }

    .kasir-btn-primary {
        color: #111318;

        background: #FFD43B;
        border: 1px solid #FFD43B;
    }

    .kasir-btn-primary:hover {
        background: #FFE16D;

        color: #111318;

        transform: translateY(-3px);

        box-shadow:
            0 8px 22px rgba(255,212,59,0.24);
    }

    .kasir-btn-secondary {
        color: #FFFFFF;

        background: rgba(255,255,255,0.07);

        border: 1px solid rgba(255,255,255,0.18);
    }

    .kasir-btn-secondary:hover {
        color: #FFFFFF;

        background: rgba(255,255,255,0.15);

        transform: translateY(-3px);
    }

    /* =====================================
       GAMBAR SEPATU
    ===================================== */

    .kasir-shoe {
        position: absolute;

        z-index: 2;

        width: 39%;
        max-width: 460px;

        right: 5%;
        top: 50%;

        transform: translateY(-50%);

        pointer-events: none;
    }

    .kasir-shoe img {
        display: block;

        width: 100%;
        height: auto;

        max-height: 260px;

        object-fit: contain;

        filter: drop-shadow(
            0 25px 22px rgba(0,0,0,0.45)
        );

        animation:
            kasirFloating 5s ease-in-out infinite;
    }

    @keyframes kasirFloating {

        0%, 100% {
            transform:
                translateY(0) rotate(-15deg);
        }

        50% {
            transform:
                translateY(-10px) rotate(-11deg);
        }
    }

    /* =====================================
       DEKORASI BANNER
    ===================================== */

    .kasir-circle {
        position: absolute;

        border-radius: 50%;

        pointer-events: none;

        z-index: 0;
    }

    .kasir-circle-one {
        width: 400px;
        height: 400px;

        right: 3%;
        top: 50%;

        transform: translateY(-50%);

        background: radial-gradient(
            circle,
            rgba(255,212,59,0.25),
            rgba(255,212,59,0.04) 65%,
            transparent 72%
        );
    }

    .kasir-circle-two {
        width: 300px;
        height: 300px;

        right: 8%;
        top: 50%;

        transform: translateY(-50%);

        border: 1px solid rgba(255,255,255,0.13);
    }

    .kasir-watermark {
        position: absolute;

        top: 50%;
        right: 4%;

        transform:
            translateY(-50%) skew(-10deg);

        font-size: clamp(150px, 18vw, 280px);

        font-weight: 800;
        letter-spacing: -18px;

        color: rgba(255,255,255,0.055);

        line-height: 1;

        z-index: 1;

        user-select: none;

        pointer-events: none;
    }

    /* =====================================
       JUDUL SECTION
    ===================================== */

    .kasir-section-title {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;

        gap: 14px;

        margin: 0 0 20px;
    }

    .kasir-section-title h3 {
        font-size: 21px;
        font-weight: 800;

        color: var(--garage-text);

        letter-spacing: -0.6px;

        margin-bottom: 6px;
    }

    .kasir-section-title p {
        font-size: 13px;

        color: var(--garage-muted);

        margin: 0;
    }

    .kasir-date {
        display: inline-flex;
        align-items: center;
        gap: 8px;

        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        padding: 11px 16px;

        border-radius: 12px;

        color: var(--garage-text);

        font-size: 12px;
        font-weight: 600;
    }

    /* =====================================
       STATISTIK KASIR
    ===================================== */

    .kasir-stat {
        position: relative;

        display: flex;
        align-items: center;

        gap: 18px;

        padding: 23px;

        min-height: 120px;
        height: 100%;

        border-radius: 20px;

        overflow: hidden;

        transition: all 0.25s ease;
    }

    .kasir-stat:hover {
        transform: translateY(-5px);

        box-shadow:
            0 12px 24px rgba(0,0,0,0.08);
    }

    .kasir-stat-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .kasir-stat-green {
        background: #D9F7EA;
        color: #087A52;
    }

    .kasir-stat-yellow {
        background: #FFF1BF;
        color: #936000;
    }

    .kasir-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        width: 58px;
        height: 58px;

        background: rgba(255,255,255,0.55);

        border-radius: 17px;

        font-size: 27px;
    }

    .kasir-stat-content {
        min-width: 0;
    }

    .kasir-stat-content p {
        margin: 0 0 7px;

        font-size: 13px;

        font-weight: 600;
    }

    .kasir-stat-content h3 {
        margin: 0;

        font-size: 27px;

        font-weight: 800;

        letter-spacing: -0.8px;

        overflow-wrap: anywhere;
    }

    /* =====================================
       MENU CEPAT
    ===================================== */

    .kasir-quick-section {
        margin-top: 32px;
    }

    .kasir-quick-menu {
        display: flex;
        align-items: center;

        gap: 16px;

        padding: 21px;

        height: 100%;

        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        border-radius: 19px;

        box-shadow: var(--garage-shadow);

        color: var(--garage-text);

        text-decoration: none;

        transition: all 0.25s ease;
    }

    .kasir-quick-menu:hover {
        transform: translateY(-4px);

        border-color: #FFD43B;

        color: var(--garage-text);

        box-shadow:
            0 10px 25px rgba(0,0,0,0.08);
    }

    .kasir-quick-icon {
        width: 52px;
        height: 52px;

        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 15px;

        font-size: 24px;
    }

    .quick-yellow {
        background: #FFF1BF;
        color: #A46E00;
    }

    .quick-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .quick-purple {
        background: #EEE3FF;
        color: #7540C0;
    }

    .kasir-quick-content {
        flex: 1;
        min-width: 0;
    }

    .kasir-quick-content h4 {
        font-size: 14px;
        font-weight: 700;

        margin-bottom: 5px;

        color: var(--garage-text);
    }

    .kasir-quick-content p {
        font-size: 12px;
        line-height: 1.5;

        color: var(--garage-muted);

        margin: 0;
    }

    .kasir-quick-arrow {
        font-size: 18px;

        color: var(--garage-muted);

        transition: transform 0.25s ease;
    }

    .kasir-quick-menu:hover .kasir-quick-arrow {
        transform: translateX(4px);
    }

    /* =====================================
       TRANSAKSI TERBARU
    ===================================== */

    .kasir-history {
        margin-top: 32px;
    }

    .kasir-history-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 12px;
    }

    .kasir-history-header h3 {
        margin: 0;

        font-size: 17px;
        font-weight: 800;
    }

    .kasir-history-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;

        font-size: 12px;
        font-weight: 700;

        color: var(--garage-text);

        background: var(--garage-bg);

        padding: 10px 15px;

        border-radius: 11px;

        transition: all 0.2s ease;
    }

    .kasir-history-link:hover {
        background: #FFD43B;
        color: #111318;
    }

    .kasir-invoice {
        font-weight: 700;
        color: var(--garage-text);
    }

    .kasir-empty {
        text-align: center;
        padding: 40px 20px !important;
        color: var(--garage-muted);
    }

    .kasir-empty i {
        display: block;

        font-size: 42px;

        margin-bottom: 12px;
    }

    /* =====================================
       DARK MODE
    ===================================== */

    html[data-bs-theme="dark"] .kasir-stat-blue {
        background: #1B3158;
        color: #9EC3FF;
    }

    html[data-bs-theme="dark"] .kasir-stat-green {
        background: #143B32;
        color: #75E6BB;
    }

    html[data-bs-theme="dark"] .kasir-stat-yellow {
        background: #40351C;
        color: #FFDA70;
    }

    html[data-bs-theme="dark"] .kasir-stat-icon {
        background: rgba(255,255,255,0.09);
    }

    /* =====================================
       RESPONSIVE
    ===================================== */

    @media (max-width: 1100px) {

        .kasir-hero {
            padding: 32px;
        }

        .kasir-hero-content h1 {
            font-size: 34px;
        }

        .kasir-shoe {
            width: 36%;
            right: 4%;
        }

        .kasir-stat {
            padding: 18px;
            gap: 12px;
        }

        .kasir-stat-icon {
            width: 46px;
            height: 46px;
            font-size: 22px;
        }

        .kasir-stat-content h3 {
            font-size: 23px;
        }
    }

    @media (max-width: 768px) {

        .kasir-dashboard {
            padding: 16px 17px;
        }

        .kasir-hero {
            flex-direction: column;
            align-items: flex-start;

            padding: 28px 24px;

            border-radius: 22px;
        }

        .kasir-hero-content {
            width: 100%;
        }

        .kasir-hero-content h1 {
            font-size: 32px;
        }

        .kasir-hero-content p {
            font-size: 13px;
        }

        .kasir-shoe {
            position: relative;

            top: auto;
            right: auto;

            width: 75%;

            margin: 25px auto 0;

            transform: none;
        }

        .kasir-shoe img {
            max-height: 190px;
        }

        .kasir-watermark {
            top: auto;
            bottom: 10px;
            right: 12%;

            transform: skew(-10deg);

            font-size: 150px;
        }

        .kasir-circle-one,
        .kasir-circle-two {
            top: auto;
            bottom: -65px;
            right: -35px;

            transform: none;
        }

        .kasir-actions {
            gap: 9px;
        }

        .kasir-btn-primary,
        .kasir-btn-secondary {
            padding: 12px 14px;
            font-size: 12px;
        }

        .kasir-section-title h3 {
            font-size: 19px;
        }

        .kasir-stat {
            min-height: 100px;
        }

        .kasir-quick-menu {
            padding: 18px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .kasir-shoe img {
            animation: none !important;
            transform: rotate(-15deg);
        }
    }

</style>

<div class="kasir-dashboard">

    <!-- =====================================
         HERO DASHBOARD KASIR
    ====================================== -->

    <div class="kasir-hero">

        <div class="kasir-circle kasir-circle-one"></div>

        <div class="kasir-circle kasir-circle-two"></div>

        <div class="kasir-watermark" aria-hidden="true">
            807
        </div>

        <div class="kasir-hero-content">

            <div class="kasir-label">

                <span class="kasir-dot"></span>

                807 GARAGE • KASIR

            </div>

            <h1>

                <?= $sapaan; ?>,

                <br>

                <span class="kasir-name">

                    <?= htmlspecialchars(
                        $namaDepan,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>!

                </span>

            </h1>

            <p>
                Siap melayani pelanggan hari ini?
                Mulai transaksi dan pantau penjualan
                dengan mudah.
            </p>

            <div class="kasir-actions">

                <a href="index.php?page=halaman/transaksi/tambah"
                   class="kasir-btn-primary">

                    <i class="bi bi-cart-plus"></i>

                    Mulai Transaksi

                </a>

                <a href="index.php?page=halaman/transaksi/tampil"
                   class="kasir-btn-secondary">

                    <i class="bi bi-clock-history"></i>

                    Riwayat Transaksi

                </a>

            </div>

        </div>

        <!-- Foto Sepatu -->

        <div class="kasir-shoe">

            <img src="assets/img/702.png"
                 alt="Sneaker 807 Garage"
                 onerror="this.onerror=null; this.src='assets/img/701.png';">

        </div>

    </div>

    <!-- =====================================
         RINGKASAN HARI INI
    ====================================== -->

    <div class="kasir-section-title">

        <div>

            <h3>Ringkasan Hari Ini</h3>

            <p>
                Pantau aktivitas penjualan dan stok toko.
            </p>

        </div>

        <div class="kasir-date">

            <i class="bi bi-calendar3"></i>

            <?= $sekarang->format('d-m-Y'); ?>

        </div>

    </div>

    <div class="row g-3">

        <!-- Total Transaksi -->

        <div class="col-lg-4 col-md-6">

            <div class="kasir-stat kasir-stat-blue">

                <div class="kasir-stat-icon">

                    <i class="bi bi-receipt"></i>

                </div>

                <div class="kasir-stat-content">

                    <p>Transaksi Hari Ini</p>

                    <h3>

                        <?= number_format(
                            (int) $ringkasan['transaksi'],
                            0,
                            ',',
                            '.'
                        ); ?>

                    </h3>

                </div>

            </div>

        </div>

        <!-- Produk Terjual -->

        <div class="col-lg-4 col-md-6">

            <div class="kasir-stat kasir-stat-green">

                <div class="kasir-stat-icon">

                    <i class="bi bi-bag-check"></i>

                </div>

                <div class="kasir-stat-content">

                    <p>Terjual Hari Ini</p>

                    <h3>

                        <?= number_format(
                            (int) $ringkasan['terjual'],
                            0,
                            ',',
                            '.'
                        ); ?>

                        Pasang

                    </h3>

                </div>

            </div>

        </div>

        <!-- Stok Tersedia -->

        <div class="col-lg-4 col-md-12">

            <div class="kasir-stat kasir-stat-yellow">

                <div class="kasir-stat-icon">

                    <i class="bi bi-boxes"></i>

                </div>

                <div class="kasir-stat-content">

                    <p>Stok Tersedia</p>

                    <h3>

                        <?= number_format(
                            (int) $stok['jumlah'],
                            0,
                            ',',
                            '.'
                        ); ?>

                        Pasang

                    </h3>

                </div>

            </div>

        </div>

    </div>

    <!-- =====================================
         MENU CEPAT
    ====================================== -->

    <div class="kasir-quick-section">

        <div class="kasir-section-title">

            <div>

                <h3>Menu Cepat</h3>

                <p>
                    Akses fitur yang sering kamu gunakan.
                </p>

            </div>

        </div>

        <div class="row g-3">

            <!-- Kasir -->

            <div class="col-lg-4 col-md-6">

                <a href="index.php?page=halaman/transaksi/tambah"
                   class="kasir-quick-menu">

                    <div class="kasir-quick-icon quick-yellow">

                        <i class="bi bi-cart-plus"></i>

                    </div>

                    <div class="kasir-quick-content">

                        <h4>Kasir</h4>

                        <p>Buat transaksi baru</p>

                    </div>

                    <i class="bi bi-arrow-up-right kasir-quick-arrow"></i>

                </a>

            </div>

            <!-- Data Transaksi -->

            <div class="col-lg-4 col-md-6">

                <a href="index.php?page=halaman/transaksi/tampil"
                   class="kasir-quick-menu">

                    <div class="kasir-quick-icon quick-blue">

                        <i class="bi bi-receipt-cutoff"></i>

                    </div>

                    <div class="kasir-quick-content">

                        <h4>Data Transaksi</h4>

                        <p>Lihat riwayat penjualan</p>

                    </div>

                    <i class="bi bi-arrow-up-right kasir-quick-arrow"></i>

                </a>

            </div>

            <!-- Pembayaran -->

            <div class="col-lg-4 col-md-12">

                <a href="index.php?page=halaman/pembayaran/tampil"
                   class="kasir-quick-menu">

                    <div class="kasir-quick-icon quick-purple">

                        <i class="bi bi-credit-card"></i>

                    </div>

                    <div class="kasir-quick-content">

                        <h4>Pembayaran</h4>

                        <p>Periksa status pembayaran</p>

                    </div>

                    <i class="bi bi-arrow-up-right kasir-quick-arrow"></i>

                </a>

            </div>

        </div>

    </div>

    <!-- =====================================
         TRANSAKSI TERBARU
    ====================================== -->

    <div class="kasir-history">

        <div class="card">

            <div class="card-header">

                <div class="kasir-history-header">

                    <h3>

                        <i class="bi bi-clock-history me-2"></i>

                        Transaksi Terbaru

                    </h3>

                    <a href="index.php?page=halaman/transaksi/tampil"
                       class="kasir-history-link">

                        Lihat Semua

                        <i class="bi bi-arrow-up-right"></i>

                    </a>

                </div>

            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-dark">

                            <tr>

                                <th>Invoice</th>

                                <th>Tanggal</th>

                                <th>Metode</th>

                                <th class="text-center">
                                    Qty
                                </th>

                                <th>Total</th>

                                <th>Status</th>

                                <th class="text-center">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (
                                mysqli_num_rows($transaksiTerbaru) > 0
                            ): ?>

                                <?php while (
                                    $row = mysqli_fetch_assoc(
                                        $transaksiTerbaru
                                    )
                                ): ?>

                                    <tr>

                                        <!-- Invoice -->

                                        <td>

                                            <span class="kasir-invoice">

                                                <?= htmlspecialchars(
                                                    $row['invoice'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </span>

                                        </td>

                                        <!-- Tanggal -->

                                        <td>

                                            <?= !empty($row['tgl_bayar'])
                                                ? date(
                                                    'd-m-Y',
                                                    strtotime(
                                                        $row['tgl_bayar']
                                                    )
                                                )
                                                : '-'; ?>

                                        </td>

                                        <!-- Metode Pembayaran -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $row['metode_pembayaran']
                                                ?? '-',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </td>

                                        <!-- Jumlah Produk -->

                                        <td class="text-center">

                                            <?= (int) $row['jumlah_produk']; ?>

                                        </td>

                                        <!-- Total Harga -->

                                        <td class="fw-bold text-nowrap">

                                            Rp <?= number_format(
                                                (float) $row['total'],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>

                                        </td>

                                        <!-- Status -->

                                        <td>

                                            <?php if (
                                                $row['status'] === 'Lunas'
                                            ): ?>

                                                <span class="badge text-bg-success">

                                                    <i class="bi bi-check-circle me-1"></i>

                                                    Lunas

                                                </span>

                                            <?php elseif (
                                                $row['status'] === 'Menunggu'
                                            ): ?>

                                                <span class="badge text-bg-warning">

                                                    <i class="bi bi-clock me-1"></i>

                                                    Menunggu

                                                </span>

                                            <?php else: ?>

                                                <span class="badge text-bg-danger">

                                                    <?= htmlspecialchars(
                                                        $row['status'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <!-- Detail Transaksi -->

                                        <td class="text-center">

                                            <a href="index.php?page=halaman/transaksi/detail&id=<?= (int) $row['kd_pembayaran']; ?>"
                                               class="btn btn-info btn-sm"
                                               title="Detail Transaksi"
                                               aria-label="Detail transaksi">

                                                <i class="bi bi-eye"></i>

                                            </a>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7"
                                        class="kasir-empty">

                                        <i class="bi bi-receipt"></i>

                                        Belum ada transaksi.

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>