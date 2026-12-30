<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            d.kd_distributor,
            d.kode_distributor,
            d.nm_distributor,
            d.alamat,
            d.no_telp,
            d.email,
            d.nm_sales,
            d.hp_sales,
            COUNT(p.kd_produk) AS jumlah_produk,
            COALESCE(SUM(p.stok), 0) AS total_stok
          FROM distributor d
          LEFT JOIN produk p
              ON d.kd_distributor = p.kd_distributor
          GROUP BY
              d.kd_distributor,
              d.kode_distributor,
              d.nm_distributor,
              d.alamat,
              d.no_telp,
              d.email,
              d.nm_sales,
              d.hp_sales
          ORDER BY d.kode_distributor ASC";

$dataDistributor = tampilData($query);

$totalDistributor = count($dataDistributor);
$distributorDigunakan = 0;
$totalProdukDistributor = 0;
$totalStokDistributor = 0;

foreach ($dataDistributor as $row) {

    if ((int) $row['jumlah_produk'] > 0) {
        $distributorDigunakan++;
    }

    $totalProdukDistributor += (int) $row['jumlah_produk'];
    $totalStokDistributor += (int) $row['total_stok'];
}

$distributorKosong =
    $totalDistributor - $distributorDigunakan;

// ESCAPE OUTPUT

$escapeDistributor = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

// INISIAL PERUSAHAAN

$inisialDistributor = static function ($nama) {

    $nama = preg_replace(
        '/^(PT|CV|UD)\.?\s+/i',
        '',
        trim((string) $nama)
    );

    $kata = preg_split(
        '/\s+/u',
        $nama,
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    if (!$kata) {
        return '?';
    }

    $huruf = static function ($text) {

        return function_exists('mb_substr')
            ? mb_substr($text, 0, 1, 'UTF-8')
            : substr($text, 0, 1);
    };

    $inisial = $huruf($kata[0]);

    if (count($kata) > 1) {
        $inisial .= $huruf($kata[1]);
    }

    return function_exists('mb_strtoupper')
        ? mb_strtoupper($inisial, 'UTF-8')
        : strtoupper($inisial);
};

// FORMAT NOMOR WHATSAPP INDONESIA

$formatWhatsapp = static function ($nomor) {

    $nomor = trim((string) $nomor);

    if (!preg_match('/^\+?[0-9\s().-]+$/', $nomor)) {
        return null;
    }

    $nomor = preg_replace('/[^0-9]/', '', $nomor);

    if (strpos($nomor, '08') === 0) {

        $nomor = '62' . substr($nomor, 1);

    } elseif (strpos($nomor, '8') === 0) {

        $nomor = '62' . $nomor;

    }

    if (!preg_match('/^628[0-9]{8,11}$/', $nomor)) {
        return null;
    }

    return $nomor;
};

// DATA STATISTIK

$statistikDistributor = [
    [
        'judul' => 'Total Distributor',
        'jumlah' => $totalDistributor,
        'icon' => 'truck',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Distributor Digunakan',
        'jumlah' => $distributorDigunakan,
        'icon' => 'patch-check',
        'warna' => 'green'
    ],
    [
        'judul' => 'Total Produk',
        'jumlah' => $totalProdukDistributor,
        'icon' => 'box-seam',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Total Stok',
        'jumlah' => number_format(
            $totalStokDistributor, 0, ',', '.'
        ) . ' Pasang',
        'icon' => 'boxes',
        'warna' => 'yellow'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

/* ===================================
   807 GARAGE - MANAJEMEN DISTRIBUTOR
=================================== */

.dist-page {
    --ds-text: var(--garage-text, #191e2d);
    --ds-muted: var(--garage-muted, #778197);
    --ds-card: var(--garage-card, #ffffff);
    --ds-border: var(--garage-border, #e7ebf3);
    --ds-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.dist-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.dist-heading h1 {
    color: var(--ds-text);
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    margin: 0 0 7px;
}

.dist-heading p {
    color: var(--ds-muted);
    font-size: 13px;
    margin: 0;
}

.dist-add {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    padding: 13px 21px;
    background: #ffd43b;
    color: #111318;
    border-radius: 14px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: all .25s ease;
}

.dist-add:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

/* STATISTIK */

.dist-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.dist-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.dist-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30,41,59,.08);
}

.dist-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: rgba(255,255,255,.55);
    font-size: 27px;
}

.dist-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.dist-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

/* WARNA */

.ds-blue {
    background: #dfeaff;
    color: #2454d8;
}

.ds-green {
    background: #d8f7eb;
    color: #00835d;
}

.ds-purple {
    background: #eee2ff;
    color: #7839ca;
}

.ds-yellow {
    background: #fff2bf;
    color: #966000;
}

.ds-pink {
    background: #ffe2e8;
    color: #cc2446;
}

.ds-gray {
    background: #e9edf4;
    color: #586579;
}

/* DISTRIBUTOR PARTNER */

.dist-partner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 25px;
    padding: 30px 35px;
    border-radius: 23px;
    margin-bottom: 25px;
    background:
        radial-gradient(
            circle at 80% 30%,
            rgba(255,212,59,.08),
            transparent 30%
        ),
        linear-gradient(
            120deg,
            #111318,
            #212632,
            #303746
        );
    box-shadow: 0 10px 30px rgba(20,25,35,.12);
}

.dist-partner::before {
    content: "807";
    position: absolute;
    right: 35px;
    top: 50%;
    transform: translateY(-50%) skew(-10deg);
    font-size: 165px;
    font-weight: 900;
    letter-spacing: -12px;
    line-height: 1;
    color: rgba(255,255,255,.04);
    pointer-events: none;
}

.dist-partner-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 20px;
}

.dist-partner-icon {
    width: 68px;
    height: 68px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 20px;
    background: rgba(255,212,59,.13);
    border: 1px solid rgba(255,212,59,.2);
    color: #ffd43b;
    font-size: 32px;
}

.dist-partner-label {
    color: #ffd43b;
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 1.7px;
    margin-bottom: 7px;
}

.dist-partner h3 {
    color: #ffffff;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -.6px;
    margin: 0 0 7px;
}

.dist-partner p {
    max-width: 580px;
    color: #b6bfce;
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

.dist-partner-summary {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 30px;
    position: relative;
    z-index: 1;
}

.dist-partner-item {
    padding: 10px 20px;
    border-left: 1px solid rgba(255,255,255,.15);
}

.dist-partner-item small {
    display: block;
    color: #c1c9d7;
    font-size: 12px;
    margin-bottom: 6px;
}

.dist-partner-item strong {
    color: #ffd43b;
    font-size: 24px;
    font-weight: 800;
}

/* PANEL */

.dist-panel {
    background: var(--ds-card);
    border: 1px solid var(--ds-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05);
}

.dist-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--ds-border);
}

.dist-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.dist-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #996000;
    font-size: 22px;
}

.dist-panel-title h3 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    color: var(--ds-text);
    margin: 0 0 4px;
}

.dist-panel-title p {
    color: var(--ds-muted);
    font-size: 12px;
    margin: 0;
}

.dist-panel-body {
    padding: 24px;
}

/* FILTER */

.dist-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.dist-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 15px;
    background: var(--ds-bg);
    color: var(--ds-text);
    border: 1px solid var(--ds-border);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.dist-filter:hover {
    border-color: #ffd43b;
}

.dist-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.dist-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.dist-page #myTable thead th {
    background: var(--ds-bg) !important;
    color: var(--ds-muted) !important;
    border: none !important;
    padding: 16px 22px 16px 14px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.dist-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.dist-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.dist-page #myTable tbody td {
    padding: 20px 14px;
    vertical-align: middle;
    color: var(--ds-text);
    border-bottom: 1px solid var(--ds-border);
}

.dist-page #myTable tbody tr:hover td {
    background: rgba(255,212,59,.08);
}

/* PROFIL DISTRIBUTOR */

.dist-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 210px;
}

.dist-avatar {
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    font-size: 19px;
    font-weight: 800;
    letter-spacing: -.5px;
    transition: all .25s ease;
}

.dist-profile:hover .dist-avatar {
    transform: rotate(-6deg) scale(1.06);
}

.dist-avatar-0 {
    background: #171a22;
    color: #ffd43b;
}

.dist-avatar-1 {
    background: #dfeaff;
    color: #2454d8;
}

.dist-avatar-2 {
    background: #eee2ff;
    color: #7839ca;
}

.dist-avatar-3 {
    background: #d8f7eb;
    color: #00835d;
}

.dist-avatar-4 {
    background: #ffe2e8;
    color: #cc2446;
}

.dist-name {
    color: var(--ds-text);
    font-size: 14px;
    font-weight: 800;
    line-height: 1.6;
    margin-bottom: 6px;
    overflow-wrap: anywhere;
}

.dist-code {
    display: inline-flex;
    padding: 5px 9px;
    background: #e1ebff;
    color: #2455d8;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
}

/* ALAMAT */

.dist-address {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    min-width: 150px;
    max-width: 260px;
    color: var(--ds-muted);
    font-size: 12px;
    line-height: 1.7;
    overflow-wrap: anywhere;
}

.dist-address i {
    color: #e34b63;
    font-size: 16px;
    flex-shrink: 0;
}

/* KONTAK */

.dist-contact {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    margin-bottom: 8px;
    min-width: 160px;
}

.dist-contact:last-child {
    margin-bottom: 0;
}

.dist-contact i {
    font-size: 15px;
    flex-shrink: 0;
}

.dist-contact a {
    color: var(--ds-text);
    text-decoration: none;
    overflow-wrap: anywhere;
}

.dist-contact a:hover {
    color: #0d6efd;
    text-decoration: underline;
}

.dist-phone-icon {
    color: #00835d;
}

.dist-email-icon {
    color: #2454d8;
}

.dist-empty {
    color: var(--ds-muted);
    font-size: 12px;
}

/* SALES */

.dist-sales {
    min-width: 145px;
}

.dist-sales-name {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--ds-text);
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 7px;
}

.dist-sales-name i {
    color: #7839ca;
    font-size: 16px;
}

.dist-whatsapp {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 8px 11px;
    background: #d8f7eb;
    color: #007d57;
    font-size: 11px;
    font-weight: 700;
    border-radius: 10px;
    text-decoration: none;
    white-space: nowrap;
    transition: all .2s ease;
}

.dist-whatsapp:hover {
    background: #00885d;
    color: #ffffff;
    transform: translateY(-2px);
}

.dist-whatsapp i {
    font-size: 14px;
}

/* PRODUK DAN STOK */

.dist-product-info {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 7px;
}

.dist-stock {
    font-size: 12px;
    font-weight: 700;
    color: var(--ds-text);
    white-space: nowrap;
}

.dist-stock small {
    color: var(--ds-muted);
    font-size: 11px;
    font-weight: 500;
}

.dist-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* AKSI */

.dist-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.dist-actions form {
    margin: 0;
}

.dist-action {
    width: 39px;
    height: 39px;
    display: inline-grid;
    place-items: center;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    text-decoration: none;
    transition: all .2s ease;
}

.dist-action:not(:disabled):hover {
    transform: translateY(-3px);
}

.dist-edit {
    background: #fff2bf;
    color: #976200;
}

.dist-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.dist-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.dist-delete:hover {
    background: #e63252;
    color: #ffffff;
}

.dist-locked {
    background: #e9edf4;
    color: #7e899d;
    cursor: not-allowed;
}

/* DATATABLES */

.dist-page .dt-container {
    color: var(--ds-text);
    font-size: 13px;
}

.dist-page .dt-search input,
.dist-page .dt-length select {
    background: var(--ds-card) !important;
    color: var(--ds-text) !important;
    border: 1px solid var(--ds-border) !important;
    border-radius: 12px !important;
    padding: 10px 13px !important;
    outline: none;
}

.dist-page .dt-search input {
    width: 220px;
}

.dist-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255,212,59,.18);
}

.dist-page .dt-info {
    color: var(--ds-muted);
    font-size: 12px;
}

/* INFORMASI */

.dist-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 17px 20px;
    margin-top: 20px;
    background: var(--ds-card);
    border: 1px solid var(--ds-border);
    border-radius: 16px;
    color: var(--ds-muted);
    font-size: 12px;
    line-height: 1.7;
}

.dist-note i {
    font-size: 20px;
    color: #3271ed;
}

.dist-note strong {
    display: block;
    color: var(--ds-text);
    margin-bottom: 3px;
}

/* DARK MODE */

[data-bs-theme="dark"] .dist-page {
    --ds-card: #1c2029;
    --ds-bg: #252b36;
    --ds-border: #343b49;
    --ds-text: #f4f6fb;
    --ds-muted: #adb6c7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .dist-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .dist-heading h1 {
        font-size: 24px;
    }

    .dist-stat-grid {
        gap: 12px;
    }

    .dist-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .dist-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        font-size: 21px;
    }

    .dist-stat-label {
        font-size: 11px;
    }

    .dist-stat-value {
        font-size: 21px;
    }

    .dist-partner {
        padding: 22px;
        gap: 18px;
    }

    .dist-partner-icon {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        font-size: 25px;
    }

    .dist-partner-content {
        gap: 14px;
    }

    .dist-partner h3 {
        font-size: 19px;
    }

    .dist-partner p {
        font-size: 12px;
    }

    .dist-partner-summary {
        gap: 12px;
    }

    .dist-partner-item {
        padding: 8px 14px;
    }

    .dist-partner-item strong {
        font-size: 20px;
    }

    .dist-panel-header,
    .dist-panel-body {
        padding: 16px;
    }

    .dist-filter {
        font-size: 11px;
        padding: 9px 12px;
    }

    .dist-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .dist-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .dist-add {
        width: 100%;
    }

    .dist-partner-content {
        flex-direction: column;
        align-items: flex-start;
    }

}

@media (prefers-reduced-motion: reduce) {

    .dist-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="dist-page pb-0">

            <div class="dist-heading">

                <div>

                    <h1>Manajemen Distributor</h1>

                    <p>
                        Kelola mitra pemasok, kontak sales,
                        dan informasi distribusi produk.
                    </p>

                </div>

                <a href="index.php?page=halaman/distributor/tambah"
                   class="dist-add">

                    <i class="bi bi-plus-circle"></i>

                    Tambah Distributor

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="dist-page">

            <!-- STATISTIK -->

            <div class="dist-stat-grid">

                <?php foreach ($statistikDistributor as $info) { ?>

                    <div class="dist-stat ds-<?= $info['warna']; ?>">

                        <div class="dist-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="dist-stat-label">

                                <?= $info['judul']; ?>

                            </div>

                            <div class="dist-stat-value">

                                <?= $info['jumlah']; ?>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- DISTRIBUTOR PARTNER -->

            <div class="dist-partner">

                <div class="dist-partner-content">

                    <div class="dist-partner-icon">

                        <i class="bi bi-truck"></i>

                    </div>

                    <div>

                        <div class="dist-partner-label">

                            807 GARAGE • SUPPLY PARTNERS

                        </div>

                        <h3>Mitra Distributor</h3>

                        <p>
                            Pantau pemasok produk dan hubungi
                            sales untuk kebutuhan restok.
                        </p>

                    </div>

                </div>

                <div class="dist-partner-summary">

                    <div class="dist-partner-item">

                        <small>Dengan Produk</small>

                        <strong>

                            <?= $distributorDigunakan; ?> Mitra

                        </strong>

                    </div>

                    <div class="dist-partner-item">

                        <small>Tanpa Produk</small>

                        <strong>

                            <?= $distributorKosong; ?> Mitra

                        </strong>

                    </div>

                </div>

            </div>

            <!-- DAFTAR DISTRIBUTOR -->

            <div class="dist-panel">

                <div class="dist-panel-header">

                    <div class="dist-panel-title">

                        <div class="dist-panel-icon">

                            <i class="bi bi-buildings"></i>

                        </div>

                        <div>

                            <h3>Daftar Distributor</h3>

                            <p>
                                Informasi perusahaan dan kontak sales.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="dist-filters">

                        <button type="button"
                                class="dist-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>

                            Semua

                        </button>

                        <button type="button"
                                class="dist-filter"
                                data-filter="Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Digunakan (<?= $distributorDigunakan; ?>)

                        </button>

                        <button type="button"
                                class="dist-filter"
                                data-filter="Belum Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-archive"></i>

                            Belum Digunakan (<?= $distributorKosong; ?>)

                        </button>

                    </div>

                </div>

                <!-- TABEL -->

                <div class="dist-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">
                                        No
                                    </th>

                                    <th>Distributor</th>

                                    <th>Alamat</th>

                                    <th>Kontak Perusahaan</th>

                                    <th>Informasi Sales</th>

                                    <th class="text-center">
                                        Produk & Stok
                                    </th>

                                    <th class="text-center">
                                        Status
                                    </th>

                                    <th class="text-center">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $no = 1;

                                foreach ($dataDistributor as $row) {

                                    $id = (int) $row['kd_distributor'];

                                    $kode = $row['kode_distributor'];

                                    $nama = $row['nm_distributor'];

                                    $alamat = trim(
                                        (string) $row['alamat']
                                    );

                                    $telepon = trim(
                                        (string) $row['no_telp']
                                    );

                                    $email = trim(
                                        (string) $row['email']
                                    );

                                    $sales = trim(
                                        (string) $row['nm_sales']
                                    );

                                    $hpSales = trim(
                                        (string) $row['hp_sales']
                                    );

                                    $whatsapp = $formatWhatsapp(
                                        $hpSales
                                    );

                                    $inisial = $inisialDistributor(
                                        $nama
                                    );

                                    $warnaAvatar = ($no - 1) % 5;

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $stok =
                                        (int) $row['total_stok'];

                                    $digunakan = $jumlahProduk > 0;

                                    $status = $digunakan
                                        ? 'Digunakan'
                                        : 'Belum Digunakan';

                                    $nomorTelepon = preg_replace(
                                        '/[^0-9+]/',
                                        '',
                                        $telepon
                                    );

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- IDENTITAS DISTRIBUTOR -->

                                        <td data-order="<?= $escapeDistributor($kode); ?>"
                                            data-search="<?= $escapeDistributor($nama . ' ' . $kode); ?>">

                                            <div class="dist-profile">

                                                <div class="dist-avatar dist-avatar-<?= $warnaAvatar; ?>">

                                                    <?= $escapeDistributor($inisial); ?>

                                                </div>

                                                <div>

                                                    <div class="dist-name">

                                                        <?= $escapeDistributor($nama); ?>

                                                    </div>

                                                    <span class="dist-code">

                                                        <?= $escapeDistributor($kode); ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- ALAMAT -->

                                        <td>

                                            <div class="dist-address">

                                                <i class="bi bi-geo-alt"></i>

                                                <span>

                                                    <?= $escapeDistributor(
                                                        $alamat ?: 'Belum dilengkapi'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>

                                        <!-- KONTAK PERUSAHAAN -->

                                        <td>

                                            <div class="dist-contact">

                                                <i class="bi bi-telephone dist-phone-icon"></i>

                                                <?php if (
                                                    preg_match(
                                                        '/^\+?[0-9]{6,15}$/',
                                                        $nomorTelepon
                                                    )
                                                ) { ?>

                                                    <a href="tel:<?= $escapeDistributor($nomorTelepon); ?>"
                                                       title="Telepon Distributor">

                                                        <?= $escapeDistributor($telepon); ?>

                                                    </a>

                                                <?php } else { ?>

                                                    <span class="dist-empty">

                                                        <?= $escapeDistributor(
                                                            $telepon ?: 'Belum tersedia'
                                                        ); ?>

                                                    </span>

                                                <?php } ?>

                                            </div>

                                            <div class="dist-contact">

                                                <i class="bi bi-envelope dist-email-icon"></i>

                                                <?php if (
                                                    filter_var(
                                                        $email,
                                                        FILTER_VALIDATE_EMAIL
                                                    )
                                                ) { ?>

                                                    <a href="mailto:<?= $escapeDistributor($email); ?>"
                                                       title="Kirim Email">

                                                        <?= $escapeDistributor($email); ?>

                                                    </a>

                                                <?php } else { ?>

                                                    <span class="dist-empty">

                                                        <?= $escapeDistributor(
                                                            $email ?: 'Belum tersedia'
                                                        ); ?>

                                                    </span>

                                                <?php } ?>

                                            </div>

                                        </td>

                                        <!-- INFORMASI SALES -->

                                        <td>

                                            <div class="dist-sales">

                                                <div class="dist-sales-name">

                                                    <i class="bi bi-person-circle"></i>

                                                    <?= $escapeDistributor(
                                                        $sales ?: 'Belum tersedia'
                                                    ); ?>

                                                </div>

                                                <?php if ($whatsapp !== null) { ?>

                                                    <a href="https://wa.me/<?= $whatsapp; ?>"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="dist-whatsapp"
                                                       title="Buka WhatsApp Sales">

                                                        <i class="bi bi-whatsapp"></i>

                                                        <?= $escapeDistributor($hpSales); ?>

                                                    </a>

                                                <?php } else { ?>

                                                    <span class="dist-empty">

                                                        <?= $escapeDistributor(
                                                            $hpSales ?: 'Nomor belum tersedia'
                                                        ); ?>

                                                    </span>

                                                <?php } ?>

                                            </div>

                                        </td>

                                        <!-- PRODUK DAN STOK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <div class="dist-product-info">

                                                <span class="dist-badge <?= $digunakan ? 'ds-purple' : 'ds-gray'; ?>">

                                                    <i class="bi bi-box-seam"></i>

                                                    <?= $jumlahProduk; ?>
                                                    Produk

                                                </span>

                                                <div class="dist-stock">

                                                    <?= number_format(
                                                        $stok,
                                                        0,
                                                        ',',
                                                        '.'
                                                    ); ?>

                                                    <small>Pasang</small>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- STATUS -->

                                        <td class="text-center"
                                            data-search="<?= $status; ?>">

                                            <?php if ($digunakan) { ?>

                                                <span class="dist-badge ds-green">

                                                    <i class="bi bi-check-circle"></i>

                                                    Digunakan

                                                </span>

                                            <?php } else { ?>

                                                <span class="dist-badge ds-yellow">

                                                    <i class="bi bi-dash-circle"></i>

                                                    Belum Digunakan

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="dist-actions">

                                                <a href="index.php?page=halaman/distributor/edit&id=<?= $id; ?>"
                                                   class="dist-action dist-edit"
                                                   title="Edit Distributor"
                                                   aria-label="Edit <?= $escapeDistributor($nama); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if ($digunakan) { ?>

                                                    <span title="Distributor masih digunakan oleh produk">

                                                        <button type="button"
                                                                class="dist-action dist-locked"
                                                                aria-label="Distributor masih digunakan"
                                                                disabled>

                                                            <i class="bi bi-lock"></i>

                                                        </button>

                                                    </span>

                                                <?php } else { ?>

                                                    <form action="index.php?page=halaman/distributor/hapus"
                                                          method="POST"
                                                          onsubmit="return confirm('Yakin ingin menghapus distributor ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= $id; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeDistributor($_SESSION['csrf_token'] ?? ''); ?>">

                                                        <button type="submit"
                                                                name="hapus"
                                                                value="1"
                                                                class="dist-action dist-delete"
                                                                title="Hapus Distributor"
                                                                aria-label="Hapus <?= $escapeDistributor($nama); ?>">

                                                            <i class="bi bi-trash3"></i>

                                                        </button>

                                                    </form>

                                                <?php } ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- INFORMASI -->

            <div class="dist-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Distributor</strong>

                    Klik nomor WhatsApp untuk menghubungi sales
                    atau alamat email untuk membuka aplikasi email.
                    Distributor yang masih digunakan oleh produk
                    tidak dapat dihapus.

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.datatables.net/3.1.5/js/dataTables.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const table = new DataTable('#myTable', {

        pageLength: 10,

        autoWidth: false,

        order: [[1, 'asc']],

        columnDefs: [

            {
                targets: [0, 7],
                orderable: false,
                searchable: false
            }

        ],

        language: {

            search: "Cari Distributor:",

            searchPlaceholder: "Nama, kode atau sales",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ distributor",

            infoEmpty: "Tidak ada distributor",

            infoFiltered: "(disaring dari _MAX_ distributor)",

            zeroRecords: "Distributor tidak ditemukan",

            emptyTable: "Belum ada distributor",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const filters =
        document.querySelectorAll('.dist-filter');

    filters.forEach(function (button) {

        button.addEventListener('click', function () {

            filters.forEach(function (item) {

                item.classList.remove('active');

                item.setAttribute('aria-pressed', 'false');

            });

            this.classList.add('active');

            this.setAttribute('aria-pressed', 'true');

            const filter = this.dataset.filter;

            if (filter === 'semua') {

                table.column(6).search('').draw();

            } else {

                table.column(6).search(filter, {
                    exact: true
                }).draw();

            }

        });

    });

});

</script>