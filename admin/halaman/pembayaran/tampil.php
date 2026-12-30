<?php

require_once __DIR__ . "/../../auth.php";

if (!in_array(
    $_SESSION['level'] ?? '',
    ['Admin', 'Kasir'],
    true
)) {
    exit("Akses ditolak!");
}

$query = "SELECT
            p.*,
            COALESCE(d.total, 0) AS total_transaksi,
            COALESCE(d.jumlah_produk, 0) AS jumlah_produk
          FROM pembayaran p
          LEFT JOIN (
              SELECT
                  kd_pembayaran,
                  SUM(harga_jual * qty) AS total,
                  SUM(qty) AS jumlah_produk
              FROM detail_pembayaran
              GROUP BY kd_pembayaran
          ) d
          ON p.kd_pembayaran = d.kd_pembayaran
          ORDER BY p.kd_pembayaran DESC";

$dataPembayaran = tampilData($query);

// RINGKASAN PEMBAYARAN

$totalTransaksi = count($dataPembayaran);

$totalPendapatan = 0;
$totalLunas = 0;
$totalMenunggu = 0;
$nominalMenunggu = 0;
$totalProdukTerjual = 0;

foreach ($dataPembayaran as $row) {

    if ($row['status'] === 'Lunas') {

        $totalPendapatan += $row['total_transaksi'];

        $totalProdukTerjual +=
            (int) $row['jumlah_produk'];

        $totalLunas++;

    } elseif ($row['status'] === 'Menunggu') {

        $nominalMenunggu += $row['total_transaksi'];

        $totalMenunggu++;
    }

}

$persentaseLunas = $totalTransaksi > 0
    ? ($totalLunas / $totalTransaksi) * 100
    : 0;

$rataRataPembayaran = $totalLunas > 0
    ? $totalPendapatan / $totalLunas
    : 0;

$rupiahPembayaran = static function ($nominal) {

    return 'Rp ' . number_format(
        $nominal,
        0,
        ',',
        '.'
    );
};

$escapePembayaran = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$statistikPembayaran = [
    [
        'judul' => 'Total Transaksi',
        'jumlah' => $totalTransaksi,
        'icon' => 'receipt',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Pembayaran Lunas',
        'jumlah' => $totalLunas,
        'icon' => 'check-circle',
        'warna' => 'green'
    ],
    [
        'judul' => 'Menunggu Pembayaran',
        'jumlah' => $totalMenunggu,
        'icon' => 'hourglass-split',
        'warna' => 'yellow'
    ],
    [
        'judul' => 'Total Pendapatan',
        'jumlah' => $rupiahPembayaran(
            $totalPendapatan
        ),
        'icon' => 'wallet2',
        'warna' => 'purple'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

/* =====================================
   807 GARAGE - MANAJEMEN PEMBAYARAN
===================================== */

.pay-page {
    --pay-text: var(--garage-text, #191e2d);
    --pay-muted: var(--garage-muted, #778197);
    --pay-card: var(--garage-card, #ffffff);
    --pay-border: var(--garage-border, #e7ebf3);
    --pay-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.pay-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.pay-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--pay-text);
    margin: 0 0 7px;
}

.pay-heading p {
    font-size: 13px;
    color: var(--pay-muted);
    margin: 0;
}

.pay-add {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 21px;
    background: #ffd43b;
    color: #111318;
    border-radius: 14px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all .25s ease;
}

.pay-add:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

/* STATISTIK */

.pay-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.pay-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.pay-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30,41,59,.08);
}

.pay-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: rgba(255,255,255,.55);
    font-size: 27px;
}

.pay-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.pay-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.pay-stat-money {
    font-size: clamp(17px, 1.45vw, 24px);
}

/* WARNA PASTEL */

.pay-blue {
    background: #dfeaff;
    color: #2454d8;
}

.pay-green {
    background: #d8f7eb;
    color: #00835d;
}

.pay-purple {
    background: #eee2ff;
    color: #7839ca;
}

.pay-yellow {
    background: #fff2bf;
    color: #966000;
}

.pay-red {
    background: #ffe2e8;
    color: #cc2446;
}

.pay-gray {
    background: #e9edf4;
    color: #586579;
}

/* RINGKASAN KEUANGAN */

.pay-finance {
    position: relative;
    overflow: hidden;
    padding: 30px 35px;
    border-radius: 24px;
    margin-bottom: 25px;
    background:
        radial-gradient(
            circle at 85% 35%,
            rgba(255,212,59,.09),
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

.pay-finance::before {
    content: "807";
    position: absolute;
    right: 25px;
    top: 50%;
    transform: translateY(-50%) skew(-10deg);
    font-size: 190px;
    font-weight: 900;
    line-height: 1;
    letter-spacing: -12px;
    color: rgba(255,255,255,.04);
    pointer-events: none;
}

.pay-finance-content {
    position: relative;
    z-index: 1;
}

.pay-finance-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 27px;
}

.pay-finance-title {
    display: flex;
    align-items: center;
    gap: 14px;
}

.pay-finance-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: rgba(255,212,59,.13);
    color: #ffd43b;
    font-size: 23px;
}

.pay-finance-title h3 {
    font-size: 19px;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -.5px;
    margin: 0 0 5px;
}

.pay-finance-title p {
    font-size: 12px;
    color: #b6bfce;
    margin: 0;
}

.pay-finance-brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: rgba(255,212,59,.1);
    border: 1px solid rgba(255,212,59,.2);
    color: #ffd43b;
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 1.2px;
    border-radius: 30px;
}

.pay-finance-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr 1fr;
    gap: 35px;
    align-items: center;
}

.pay-finance-item {
    min-width: 0;
}

.pay-finance-item + .pay-finance-item {
    border-left: 1px solid rgba(255,255,255,.13);
    padding-left: 30px;
}

.pay-finance-label {
    color: #bfc7d5;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 9px;
}

.pay-finance-number {
    font-size: clamp(21px, 2vw, 30px);
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.pay-finance-green {
    color: #53e5ad;
}

.pay-finance-yellow {
    color: #ffd43b;
}

.pay-finance-white {
    color: #ffffff;
}

.pay-finance-description {
    font-size: 11px;
    color: #b6bfce;
    margin-top: 8px;
}

.pay-progress {
    height: 9px;
    width: 100%;
    max-width: 360px;
    background: rgba(255,255,255,.13);
    border-radius: 30px;
    overflow: hidden;
    margin-top: 13px;
}

.pay-progress-bar {
    height: 100%;
    border-radius: 30px;
    background: linear-gradient(
        90deg,
        #10b981,
        #53e5ad
    );
}

/* PANEL TABEL */

.pay-panel {
    background: var(--pay-card);
    border: 1px solid var(--pay-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05);
}

.pay-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--pay-border);
}

.pay-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.pay-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #996000;
    font-size: 22px;
}

.pay-panel-title h3 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    color: var(--pay-text);
    margin: 0 0 4px;
}

.pay-panel-title p {
    color: var(--pay-muted);
    font-size: 12px;
    margin: 0;
}

.pay-panel-body {
    padding: 24px;
}

/* FILTER */

.pay-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.pay-filter {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    padding: 10px 15px;
    background: var(--pay-bg);
    color: var(--pay-text);
    border: 1px solid var(--pay-border);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.pay-filter:hover {
    border-color: #ffd43b;
}

.pay-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.pay-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.pay-page #myTable thead th {
    background: var(--pay-bg) !important;
    color: var(--pay-muted) !important;
    border: none !important;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    padding: 16px 22px 16px 14px;
}

.pay-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.pay-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.pay-page #myTable tbody td {
    vertical-align: middle;
    padding: 18px 14px;
    border-bottom: 1px solid var(--pay-border);
    color: var(--pay-text);
}

.pay-page #myTable tbody tr:hover td {
    background: rgba(255,212,59,.08);
}

/* INVOICE */

.pay-invoice {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 200px;
}

.pay-invoice-icon {
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 14px;
    font-size: 21px;
}

.pay-invoice-code {
    color: var(--pay-text);
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 5px;
    white-space: nowrap;
}

.pay-invoice-id {
    color: var(--pay-muted);
    font-size: 11px;
    font-weight: 500;
}

.pay-date {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--pay-text);
    font-size: 12px;
    white-space: nowrap;
}

.pay-date i {
    color: var(--pay-muted);
}

.pay-amount {
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -.3px;
    white-space: nowrap;
}

.pay-amount-paid {
    color: #00835d;
}

.pay-amount-pending {
    color: #a96800;
}

/* METODE PEMBAYARAN */

.pay-method {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.pay-method-icon {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 11px;
    font-size: 17px;
}

/* STATUS */

.pay-badge {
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

/* TOMBOL AKSI */

.pay-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
}

.pay-action {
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

.pay-action:hover {
    transform: translateY(-3px);
}

.pay-detail {
    background: #dfeaff;
    color: #2454d8;
}

.pay-detail:hover {
    background: #2454d8;
    color: #ffffff;
}

.pay-print {
    background: #e9edf4;
    color: #586579;
}

.pay-print:hover {
    background: #212632;
    color: #ffffff;
}

/* DATATABLES */

.pay-page .dt-container {
    font-size: 13px;
    color: var(--pay-text);
}

.pay-page .dt-search input,
.pay-page .dt-length select {
    background: var(--pay-card) !important;
    color: var(--pay-text) !important;
    border: 1px solid var(--pay-border) !important;
    border-radius: 12px !important;
    padding: 10px 13px !important;
    outline: none;
}

.pay-page .dt-search input {
    width: 220px;
}

.pay-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255,212,59,.18);
}

.pay-page .dt-info {
    font-size: 12px;
    color: var(--pay-muted);
}

/* INFORMASI */

.pay-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 17px 20px;
    margin-top: 20px;
    background: var(--pay-card);
    border: 1px solid var(--pay-border);
    border-radius: 16px;
    color: var(--pay-muted);
    font-size: 12px;
    line-height: 1.7;
}

.pay-note i {
    font-size: 20px;
    color: #3271ed;
}

.pay-note strong {
    display: block;
    color: var(--pay-text);
    margin-bottom: 3px;
}

/* DARK MODE */

[data-bs-theme="dark"] .pay-page {
    --pay-card: #1c2029;
    --pay-bg: #252b36;
    --pay-border: #343b49;
    --pay-text: #f4f6fb;
    --pay-muted: #adb6c7;
}

[data-bs-theme="dark"] .pay-amount-paid {
    color: #53e5ad;
}

[data-bs-theme="dark"] .pay-amount-pending {
    color: #ffd43b;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .pay-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .pay-finance-grid {
        gap: 20px;
    }

    .pay-finance-item + .pay-finance-item {
        padding-left: 20px;
    }

}

@media (max-width: 767px) {

    .pay-heading h1 {
        font-size: 24px;
    }

    .pay-stat-grid {
        gap: 12px;
    }

    .pay-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .pay-stat-icon {
        width: 42px;
        height: 42px;
        font-size: 21px;
        border-radius: 13px;
    }

    .pay-stat-label {
        font-size: 11px;
    }

    .pay-stat-value {
        font-size: 21px;
    }

    .pay-stat-money {
        font-size: 16px;
    }

    .pay-finance {
        padding: 22px;
    }

    .pay-finance-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .pay-finance-item + .pay-finance-item {
        padding-left: 0;
        padding-top: 18px;
        border-left: none;
        border-top: 1px solid rgba(255,255,255,.13);
    }

    .pay-finance-number {
        font-size: 24px;
    }

    .pay-panel-header,
    .pay-panel-body {
        padding: 16px;
    }

    .pay-filter {
        padding: 9px 12px;
        font-size: 11px;
    }

    .pay-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .pay-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .pay-add {
        width: 100%;
    }

    .pay-stat-money {
        font-size: 15px;
    }

}

@media (prefers-reduced-motion: reduce) {

    .pay-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="pay-page pb-0">

            <div class="pay-heading">

                <div>

                    <h1>Manajemen Pembayaran</h1>

                    <p>
                        Pantau pembayaran, status transaksi,
                        dan pendapatan 807 Garage.
                    </p>

                </div>

                <a href="index.php?page=halaman/transaksi/tambah"
                   class="pay-add">

                    <i class="bi bi-cart-plus"></i>

                    Transaksi Baru

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="pay-page">

            <!-- STATISTIK -->

            <div class="pay-stat-grid">

                <?php foreach ($statistikPembayaran as $info) { ?>

                    <div class="pay-stat pay-<?= $info['warna']; ?>">

                        <div class="pay-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="pay-stat-label">

                                <?= $info['judul']; ?>

                            </div>

                            <div class="pay-stat-value <?= $info['warna'] === 'purple' ? 'pay-stat-money' : ''; ?>">

                                <?= $info['jumlah']; ?>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- RINGKASAN KEUANGAN -->

            <div class="pay-finance">

                <div class="pay-finance-content">

                    <div class="pay-finance-header">

                        <div class="pay-finance-title">

                            <div class="pay-finance-icon">

                                <i class="bi bi-wallet2"></i>

                            </div>

                            <div>

                                <h3>Ringkasan Pembayaran</h3>

                                <p>
                                    Informasi seluruh pembayaran
                                    yang tercatat.
                                </p>

                            </div>

                        </div>

                        <div class="pay-finance-brand">

                            <i class="bi bi-shop"></i>

                            807 GARAGE

                        </div>

                    </div>

                    <div class="pay-finance-grid">

                        <!-- PERSENTASE LUNAS -->

                        <div class="pay-finance-item">

                            <div class="pay-finance-label">

                                <i class="bi bi-check-circle me-1"></i>

                                Tingkat Pelunasan

                            </div>

                            <div class="pay-finance-number pay-finance-green">

                                <?= number_format(
                                    $persentaseLunas,
                                    1,
                                    ',',
                                    '.'
                                ); ?>%

                            </div>

                            <div class="pay-progress"
                                 role="progressbar"
                                 aria-label="Persentase transaksi lunas"
                                 aria-valuemin="0"
                                 aria-valuemax="100"
                                 aria-valuenow="<?= round($persentaseLunas, 1); ?>">

                                <div class="pay-progress-bar"
                                     style="width: <?= round($persentaseLunas, 2); ?>%;">
                                </div>

                            </div>

                            <div class="pay-finance-description">

                                <?= $totalLunas; ?> dari
                                <?= $totalTransaksi; ?>
                                transaksi telah lunas

                            </div>

                        </div>

                        <!-- NOMINAL MENUNGGU -->

                        <div class="pay-finance-item">

                            <div class="pay-finance-label">

                                <i class="bi bi-hourglass-split me-1"></i>

                                Menunggu Pembayaran

                            </div>

                            <div class="pay-finance-number pay-finance-yellow">

                                <?= $rupiahPembayaran(
                                    $nominalMenunggu
                                ); ?>

                            </div>

                            <div class="pay-finance-description">

                                <?= $totalMenunggu; ?>
                                transaksi belum lunas

                            </div>

                        </div>

                        <!-- RATA-RATA -->

                        <div class="pay-finance-item">

                            <div class="pay-finance-label">

                                <i class="bi bi-graph-up-arrow me-1"></i>

                                Rata-rata Pembayaran

                            </div>

                            <div class="pay-finance-number pay-finance-white">

                                <?= $rupiahPembayaran(
                                    $rataRataPembayaran
                                ); ?>

                            </div>

                            <div class="pay-finance-description">

                                Berdasarkan transaksi lunas

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <!-- RIWAYAT PEMBAYARAN -->

            <div class="pay-panel">

                <div class="pay-panel-header">

                    <div class="pay-panel-title">

                        <div class="pay-panel-icon">

                            <i class="bi bi-credit-card"></i>

                        </div>

                        <div>

                            <h3>Riwayat Pembayaran</h3>

                            <p>
                                Detail pembayaran dan status
                                transaksi pelanggan.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="pay-filters">

                        <button type="button"
                                class="pay-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>

                            Semua (<?= $totalTransaksi; ?>)

                        </button>

                        <button type="button"
                                class="pay-filter"
                                data-filter="Lunas"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Lunas (<?= $totalLunas; ?>)

                        </button>

                        <button type="button"
                                class="pay-filter"
                                data-filter="Menunggu"
                                aria-pressed="false">

                            <i class="bi bi-clock"></i>

                            Menunggu (<?= $totalMenunggu; ?>)

                        </button>

                    </div>

                </div>

                <!-- TABEL -->

                <div class="pay-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">
                                        No
                                    </th>

                                    <th>Invoice</th>

                                    <th>Tanggal</th>

                                    <th class="text-center">
                                        Jumlah
                                    </th>

                                    <th>Total Pembayaran</th>

                                    <th>Metode</th>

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

                                foreach ($dataPembayaran as $row) {

                                    $id = (int) $row['kd_pembayaran'];

                                    $invoice = $row['invoice'];

                                    $status = $row['status'];

                                    $lunas = $status === 'Lunas';

                                    $menunggu = $status === 'Menunggu';

                                    $metode = trim(
                                        (string) (
                                            $row['metode_pembayaran']
                                            ?? ''
                                        )
                                    );

                                    $total = $row['total_transaksi'];

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $tanggal = strtotime(
                                        (string) $row['tgl_bayar']
                                    );

                                    // TEMA METODE PEMBAYARAN

                                    switch (strtolower($metode)) {

                                        case 'tunai':

                                            $iconMetode = 'cash-stack';
                                            $warnaMetode = 'green';
                                            break;

                                        case 'transfer':

                                            $iconMetode = 'bank';
                                            $warnaMetode = 'blue';
                                            break;

                                        case 'qris':

                                            $iconMetode = 'qr-code';
                                            $warnaMetode = 'purple';
                                            break;

                                        default:

                                            $iconMetode = 'credit-card';
                                            $warnaMetode = 'gray';
                                            break;
                                    }

                                    // TEMA STATUS

                                    if ($lunas) {

                                        $warnaStatus = 'green';
                                        $iconStatus = 'check-circle-fill';
                                        $warnaNominal = 'pay-amount-paid';

                                    } elseif ($menunggu) {

                                        $warnaStatus = 'yellow';
                                        $iconStatus = 'clock';
                                        $warnaNominal = 'pay-amount-pending';

                                    } else {

                                        $warnaStatus = 'gray';
                                        $iconStatus = 'info-circle';
                                        $warnaNominal = '';

                                    }

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- INVOICE -->

                                        <td>

                                            <div class="pay-invoice">

                                                <div class="pay-invoice-icon pay-<?= $warnaStatus; ?>">

                                                    <i class="bi bi-receipt"></i>

                                                </div>

                                                <div>

                                                    <div class="pay-invoice-code">

                                                        <?= $escapePembayaran(
                                                            $invoice
                                                        ); ?>

                                                    </div>

                                                    <div class="pay-invoice-id">

                                                        ID #<?= $id; ?>

                                                    </div>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- TANGGAL -->

                                        <td data-order="<?= $tanggal !== false ? $tanggal : 0; ?>">

                                            <div class="pay-date">

                                                <i class="bi bi-calendar3"></i>

                                                <?= $tanggal !== false
                                                    ? date('d-m-Y', $tanggal)
                                                    : '-'; ?>

                                            </div>

                                        </td>

                                        <!-- JUMLAH PRODUK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <span class="pay-badge pay-purple">

                                                <i class="bi bi-box-seam"></i>

                                                <?= $jumlahProduk; ?>
                                                Pasang

                                            </span>

                                        </td>

                                        <!-- TOTAL PEMBAYARAN -->

                                        <td data-order="<?= (float) $total; ?>">

                                            <div class="pay-amount <?= $warnaNominal; ?>">

                                                <?= $rupiahPembayaran(
                                                    $total
                                                ); ?>

                                            </div>

                                        </td>

                                        <!-- METODE PEMBAYARAN -->

                                        <td>

                                            <div class="pay-method">

                                                <div class="pay-method-icon pay-<?= $warnaMetode; ?>">

                                                    <i class="bi bi-<?= $iconMetode; ?>"></i>

                                                </div>

                                                <?= $escapePembayaran(
                                                    $metode ?: 'Belum diatur'
                                                ); ?>

                                            </div>

                                        </td>

                                        <!-- STATUS -->

                                        <td class="text-center"
                                            data-search="<?= $escapePembayaran($status); ?>">

                                            <span class="pay-badge pay-<?= $warnaStatus; ?>">

                                                <i class="bi bi-<?= $iconStatus; ?>"></i>

                                                <?= $escapePembayaran(
                                                    $status ?: 'Belum diatur'
                                                ); ?>

                                            </span>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="pay-actions">

                                                <a href="index.php?page=halaman/pembayaran/detail&id=<?= $id; ?>"
                                                   class="pay-action pay-detail"
                                                   title="Detail Pembayaran"
                                                   aria-label="Detail pembayaran nomor <?= $id; ?>">

                                                    <i class="bi bi-eye"></i>

                                                </a>

                                                <?php if ($lunas) { ?>

                                                    <a href="halaman/transaksi/cetak.php?id=<?= $id; ?>"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="pay-action pay-print"
                                                       title="Cetak Nota"
                                                       aria-label="Cetak nota nomor <?= $id; ?>">

                                                        <i class="bi bi-printer"></i>

                                                    </a>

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

            <div class="pay-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Pembayaran</strong>

                    Total pendapatan hanya menghitung transaksi
                    berstatus lunas. Ringkasan mencakup seluruh
                    transaksi dan tetap sama saat tabel difilter.
                    Nota dapat dicetak melalui ikon printer.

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

        order: [],

        columnDefs: [

            {
                targets: [0, 7],
                orderable: false,
                searchable: false
            }

        ],

        language: {

            search: "Cari Pembayaran:",

            searchPlaceholder: "Invoice, ID atau metode",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pembayaran",

            infoEmpty: "Tidak ada pembayaran",

            infoFiltered: "(disaring dari _MAX_ pembayaran)",

            zeroRecords: "Pembayaran tidak ditemukan",

            emptyTable: "Belum ada pembayaran",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const filters =
        document.querySelectorAll('.pay-filter');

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