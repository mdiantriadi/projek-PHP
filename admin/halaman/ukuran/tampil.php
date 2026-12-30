<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            u.kd_ukuran,
            u.kode_ukuran,
            u.nm_ukuran,
            u.keterangan,
            COUNT(p.kd_produk) AS jumlah_produk,
            COALESCE(SUM(p.stok), 0) AS total_stok
          FROM ukuran u
          LEFT JOIN produk p
              ON u.kd_ukuran = p.kd_ukuran
          GROUP BY
              u.kd_ukuran,
              u.kode_ukuran,
              u.nm_ukuran,
              u.keterangan
          ORDER BY CAST(u.nm_ukuran AS DECIMAL(10,2)) ASC,
                   u.kode_ukuran ASC";

$dataUkuran = tampilData($query);

$totalUkuran = count($dataUkuran);
$ukuranDigunakan = 0;
$totalStokUkuran = 0;
$daftarAngka = [];

foreach ($dataUkuran as $row) {

    if ((int) $row['jumlah_produk'] > 0) {
        $ukuranDigunakan++;
    }

    $totalStokUkuran += (int) $row['total_stok'];

    if (is_numeric($row['nm_ukuran'])) {
        $daftarAngka[] = (float) $row['nm_ukuran'];
    }
}

$ukuranTerkecil = !empty($daftarAngka)
    ? 'EU ' . min($daftarAngka)
    : '-';

$ukuranTerbesar = !empty($daftarAngka)
    ? 'EU ' . max($daftarAngka)
    : '-';

$ukuranKosong = $totalUkuran - $ukuranDigunakan;

$escapeUkuran = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$statusUkuran = static function ($jumlahProduk, $stok) {

    if ($jumlahProduk <= 0) {
        return [
            'label' => 'Belum Digunakan',
            'warna' => 'gray',
            'icon' => 'dash-circle'
        ];
    }

    if ($stok <= 0) {
        return [
            'label' => 'Stok Habis',
            'warna' => 'red',
            'icon' => 'x-circle'
        ];
    }

    if ($stok <= 5) {
        return [
            'label' => 'Stok Menipis',
            'warna' => 'yellow',
            'icon' => 'exclamation-triangle'
        ];
    }

    return [
        'label' => 'Tersedia',
        'warna' => 'green',
        'icon' => 'check-circle'
    ];
};

$statistikUkuran = [
    [
        'judul' => 'Total Ukuran',
        'jumlah' => $totalUkuran,
        'icon' => 'rulers',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Ukuran Digunakan',
        'jumlah' => $ukuranDigunakan,
        'icon' => 'patch-check',
        'warna' => 'green'
    ],
    [
        'judul' => 'Ukuran Terkecil',
        'jumlah' => $ukuranTerkecil,
        'icon' => 'arrows-angle-contract',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Ukuran Terbesar',
        'jumlah' => $ukuranTerbesar,
        'icon' => 'arrows-angle-expand',
        'warna' => 'yellow'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

/* ===================================
   807 GARAGE - MANAJEMEN UKURAN
=================================== */

.size-page {
    --sz-text: var(--garage-text, #191e2d);
    --sz-muted: var(--garage-muted, #778197);
    --sz-card: var(--garage-card, #ffffff);
    --sz-border: var(--garage-border, #e7ebf3);
    --sz-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.size-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.size-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--sz-text);
    margin: 0 0 7px;
}

.size-heading p {
    font-size: 13px;
    color: var(--sz-muted);
    margin: 0;
}

.size-add {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 21px;
    background: #ffd43b;
    color: #111318;
    border-radius: 14px;
    font-weight: 700;
    font-size: 13px;
    text-decoration: none;
    transition: all .25s ease;
}

.size-add:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

/* STATISTIK */

.size-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.size-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.size-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30,41,59,.08);
}

.size-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: rgba(255,255,255,.55);
    border-radius: 17px;
    font-size: 27px;
}

.size-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.size-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

/* WARNA */

.sz-blue {
    background: #dfeaff;
    color: #2454d8;
}

.sz-green {
    background: #d8f7eb;
    color: #00835d;
}

.sz-purple {
    background: #eee2ff;
    color: #7839ca;
}

.sz-yellow {
    background: #fff2bf;
    color: #966000;
}

.sz-red {
    background: #ffe2e8;
    color: #cc2446;
}

.sz-gray {
    background: #e9edf4;
    color: #586579;
}

/* SIZE EXPLORER */

.size-explorer {
    position: relative;
    overflow: hidden;
    padding: 28px 30px;
    border-radius: 23px;
    margin-bottom: 25px;
    background: linear-gradient(
        120deg,
        #111318,
        #212632,
        #303746
    );
    box-shadow: 0 10px 30px rgba(20,25,35,.12);
}

.size-explorer::before {
    content: "807";
    position: absolute;
    right: 25px;
    top: 50%;
    transform: translateY(-50%) skew(-10deg);
    font-size: 180px;
    line-height: 1;
    font-weight: 900;
    letter-spacing: -12px;
    color: rgba(255,255,255,.04);
    pointer-events: none;
}

.size-explorer-content {
    position: relative;
    z-index: 1;
}

.size-explorer-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

.size-explorer-title {
    display: flex;
    align-items: center;
    gap: 14px;
}

.size-explorer-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: rgba(255,212,59,.13);
    color: #ffd43b;
    border-radius: 15px;
    font-size: 23px;
}

.size-explorer-title h3 {
    font-size: 20px;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -.5px;
    margin: 0 0 5px;
}

.size-explorer-title p {
    color: #b6bfce;
    font-size: 12px;
    margin: 0;
}

.size-explorer-total {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: rgba(255,212,59,.12);
    border: 1px solid rgba(255,212,59,.2);
    color: #ffd43b;
    font-size: 13px;
    font-weight: 700;
    padding: 12px 17px;
    border-radius: 14px;
}

.size-options {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}

.size-option {
    position: relative;
    min-width: 120px;
    min-height: 105px;
    padding: 15px 18px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 5px;
    border-radius: 17px;
    border: 1px solid rgba(255,255,255,.14);
    background: rgba(255,255,255,.07);
    color: #ffffff;
    cursor: pointer;
    transition: all .25s ease;
}

.size-option:hover {
    transform: translateY(-4px);
    border-color: #ffd43b;
    background: rgba(255,212,59,.1);
}

.size-option.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    box-shadow: 0 7px 22px rgba(255,212,59,.18);
}

.size-option-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    opacity: .8;
}

.size-option-number {
    font-size: 28px;
    line-height: 1.15;
    font-weight: 800;
    letter-spacing: -1px;
}

.size-option-stock {
    font-size: 11px;
    font-weight: 600;
    color: #c9d0dd;
}

.size-option.active .size-option-stock {
    color: #554300;
}

.size-dot {
    position: absolute;
    right: 12px;
    top: 12px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.size-dot-green {
    background: #38d9a0;
    box-shadow: 0 0 8px rgba(56,217,160,.4);
}

.size-dot-yellow {
    background: #ffb020;
}

.size-dot-red {
    background: #ff617c;
}

.size-dot-gray {
    background: #929bad;
}

.size-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 20px;
}

.size-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #c5cbd7;
    font-size: 11px;
}

.size-legend-item span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

/* PANEL */

.size-panel {
    background: var(--sz-card);
    border: 1px solid var(--sz-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05);
}

.size-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--sz-border);
}

.size-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.size-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #996000;
    font-size: 22px;
}

.size-panel-title h3 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    color: var(--sz-text);
    margin: 0 0 4px;
}

.size-panel-title p {
    font-size: 12px;
    color: var(--sz-muted);
    margin: 0;
}

.size-panel-body {
    padding: 24px;
}

/* FILTER */

.size-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.size-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--sz-bg);
    color: var(--sz-text);
    border: 1px solid var(--sz-border);
    border-radius: 12px;
    padding: 10px 15px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.size-filter:hover {
    border-color: #ffd43b;
}

.size-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.size-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.size-page #myTable thead th {
    background: var(--sz-bg) !important;
    color: var(--sz-muted) !important;
    font-size: 12px;
    font-weight: 700;
    border: none !important;
    padding: 16px 22px 16px 14px;
    white-space: nowrap;
}

.size-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.size-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.size-page #myTable tbody td {
    padding: 18px 14px;
    vertical-align: middle;
    color: var(--sz-text);
    border-bottom: 1px solid var(--sz-border);
}

.size-page #myTable tbody tr:hover td {
    background: rgba(255,212,59,.08);
}

.size-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 155px;
}

.size-avatar {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    border-radius: 16px;
    font-size: 20px;
    font-weight: 800;
    line-height: 1.1;
}

.size-avatar small {
    font-size: 10px;
    letter-spacing: 1px;
    font-weight: 700;
    margin-bottom: 3px;
}

.size-name {
    font-size: 14px;
    font-weight: 800;
    color: var(--sz-text);
    margin-bottom: 5px;
}

.size-code {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 8px;
    background: #e1ebff;
    color: #2455d8;
    font-size: 11px;
    font-weight: 700;
}

.size-description {
    font-size: 13px;
    line-height: 1.7;
    color: var(--sz-muted);
    min-width: 180px;
    max-width: 400px;
    overflow-wrap: anywhere;
}

.size-badge {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.size-stock {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.size-stock small {
    font-size: 11px;
    font-weight: 500;
    color: var(--sz-muted);
}

/* AKSI */

.size-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.size-actions form {
    margin: 0;
}

.size-action {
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

.size-action:not(:disabled):hover {
    transform: translateY(-3px);
}

.size-edit {
    background: #fff2bf;
    color: #976200;
}

.size-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.size-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.size-delete:hover {
    background: #e63252;
    color: #ffffff;
}

.size-locked {
    background: #e9edf4;
    color: #7e899d;
    cursor: not-allowed;
}

/* DATATABLES */

.size-page .dt-container {
    font-size: 13px;
    color: var(--sz-text);
}

.size-page .dt-search input,
.size-page .dt-length select {
    background: var(--sz-card) !important;
    color: var(--sz-text) !important;
    padding: 10px 13px !important;
    border: 1px solid var(--sz-border) !important;
    border-radius: 12px !important;
    outline: none;
}

.size-page .dt-search input {
    width: 210px;
}

.size-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255,212,59,.18);
}

.size-page .dt-info {
    font-size: 12px;
    color: var(--sz-muted);
}

/* INFORMASI */

.size-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 20px;
    padding: 17px 20px;
    background: var(--sz-card);
    border: 1px solid var(--sz-border);
    border-radius: 16px;
    color: var(--sz-muted);
    font-size: 12px;
    line-height: 1.7;
}

.size-note i {
    font-size: 20px;
    color: #3271ed;
}

.size-note strong {
    display: block;
    color: var(--sz-text);
    margin-bottom: 3px;
}

/* DARK MODE */

[data-bs-theme="dark"] .size-page {
    --sz-card: #1c2029;
    --sz-bg: #252b36;
    --sz-border: #343b49;
    --sz-text: #f4f6fb;
    --sz-muted: #adb6c7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .size-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .size-heading h1 {
        font-size: 24px;
    }

    .size-stat-grid {
        gap: 12px;
    }

    .size-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .size-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        font-size: 21px;
    }

    .size-stat-label {
        font-size: 11px;
    }

    .size-stat-value {
        font-size: 21px;
    }

    .size-explorer {
        padding: 20px;
    }

    .size-options {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .size-option {
        min-width: 0;
        min-height: 95px;
        padding: 12px 6px;
    }

    .size-option-number {
        font-size: 24px;
    }

    .size-option-stock {
        font-size: 10px;
    }

    .size-panel-header,
    .size-panel-body {
        padding: 16px;
    }

    .size-filter {
        font-size: 11px;
        padding: 9px 12px;
    }

    .size-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .size-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .size-add {
        width: 100%;
    }

    .size-options {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (prefers-reduced-motion: reduce) {

    .size-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="size-page pb-0">

            <div class="size-heading">

                <div>

                    <h1>Manajemen Ukuran</h1>

                    <p>
                        Kelola ukuran sepatu dan pantau
                        ketersediaan stok setiap ukuran.
                    </p>

                </div>

                <a href="index.php?page=halaman/ukuran/tambah"
                   class="size-add">

                    <i class="bi bi-plus-circle"></i>

                    Tambah Ukuran

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="size-page">

            <!-- STATISTIK -->

            <div class="size-stat-grid">

                <?php foreach ($statistikUkuran as $info) { ?>

                    <div class="size-stat sz-<?= $info['warna']; ?>">

                        <div class="size-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="size-stat-label">
                                <?= $info['judul']; ?>
                            </div>

                            <div class="size-stat-value">
                                <?= $info['jumlah']; ?>
                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- SIZE EXPLORER -->

            <div class="size-explorer">

                <div class="size-explorer-content">

                    <div class="size-explorer-header">

                        <div class="size-explorer-title">

                            <div class="size-explorer-icon">

                                <i class="bi bi-rulers"></i>

                            </div>

                            <div>

                                <h3>Size Explorer</h3>

                                <p>
                                    Pilih ukuran untuk melihat
                                    detail persediaan.
                                </p>

                            </div>

                        </div>

                        <div class="size-explorer-total">

                            <i class="bi bi-boxes"></i>

                            <?= number_format(
                                $totalStokUkuran,
                                0,
                                ',',
                                '.'
                            ); ?> Pasang

                        </div>

                    </div>

                    <div class="size-options">

                        <button type="button"
                                class="size-option active"
                                data-size=""
                                aria-pressed="true">

                            <span class="size-option-label">
                                SEMUA
                            </span>

                            <span class="size-option-number">
                                <i class="bi bi-grid"></i>
                            </span>

                            <span class="size-option-stock">
                                <?= $totalUkuran; ?> Ukuran
                            </span>

                        </button>

                        <?php

                        foreach ($dataUkuran as $row) {

                            $stok = (int) $row['total_stok'];

                            $jumlahProduk =
                                (int) $row['jumlah_produk'];

                            $status = $statusUkuran(
                                $jumlahProduk,
                                $stok
                            );

                        ?>

                            <button type="button"
                                    class="size-option"
                                    data-size="<?= $escapeUkuran($row['kode_ukuran']); ?>"
                                    aria-pressed="false">

                                <span class="size-dot size-dot-<?= $status['warna']; ?>"></span>

                                <span class="size-option-label">
                                    EU
                                </span>

                                <span class="size-option-number">

                                    <?= $escapeUkuran(
                                        $row['nm_ukuran']
                                    ); ?>

                                </span>

                                <span class="size-option-stock">

                                    <?php if ($jumlahProduk > 0) { ?>

                                        <?= number_format(
                                            $stok,
                                            0,
                                            ',',
                                            '.'
                                        ); ?> Pasang

                                    <?php } else { ?>

                                        Belum digunakan

                                    <?php } ?>

                                </span>

                            </button>

                        <?php } ?>

                    </div>

                    <!-- LEGENDA -->

                    <div class="size-legend">

                        <div class="size-legend-item">
                            <span class="size-dot-green"></span>
                            Tersedia
                        </div>

                        <div class="size-legend-item">
                            <span class="size-dot-yellow"></span>
                            Stok Menipis
                        </div>

                        <div class="size-legend-item">
                            <span class="size-dot-red"></span>
                            Stok Habis
                        </div>

                        <div class="size-legend-item">
                            <span class="size-dot-gray"></span>
                            Belum Digunakan
                        </div>

                    </div>

                </div>

            </div>

            <!-- DAFTAR UKURAN -->

            <div class="size-panel">

                <div class="size-panel-header">

                    <div class="size-panel-title">

                        <div class="size-panel-icon">

                            <i class="bi bi-rulers"></i>

                        </div>

                        <div>

                            <h3>Daftar Ukuran</h3>

                            <p>
                                Informasi ukuran dan persediaan
                                sepatu yang terdaftar.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="size-filters">

                        <button type="button"
                                class="size-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>
                            Semua

                        </button>

                        <button type="button"
                                class="size-filter"
                                data-filter="Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Digunakan (<?= $ukuranDigunakan; ?>)

                        </button>

                        <button type="button"
                                class="size-filter"
                                data-filter="Belum Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-archive"></i>

                            Belum Digunakan (<?= $ukuranKosong; ?>)

                        </button>

                    </div>

                </div>

                <div class="size-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">No</th>

                                    <th>Ukuran</th>

                                    <th>Keterangan</th>

                                    <th class="text-center">
                                        Jumlah Produk
                                    </th>

                                    <th class="text-center">
                                        Total Stok
                                    </th>

                                    <th class="text-center">
                                        Status
                                    </th>

                                    <th class="text-center">
                                        Aksi
                                    </th>

                                    <th>Kode Filter</th>

                                    <th>Penggunaan</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $no = 1;

                                foreach ($dataUkuran as $row) {

                                    $id = (int) $row['kd_ukuran'];

                                    $kode = $row['kode_ukuran'];

                                    $ukuran = $row['nm_ukuran'];

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $stok =
                                        (int) $row['total_stok'];

                                    $digunakan = $jumlahProduk > 0;

                                    $status = $statusUkuran(
                                        $jumlahProduk,
                                        $stok
                                    );

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- UKURAN -->

                                        <td data-order="<?= (float) $ukuran; ?>"
                                            data-search="<?= $escapeUkuran('EU ' . $ukuran . ' ' . $kode); ?>">

                                            <div class="size-profile">

                                                <div class="size-avatar sz-<?= $status['warna']; ?>">

                                                    <small>EU</small>

                                                    <?= $escapeUkuran($ukuran); ?>

                                                </div>

                                                <div>

                                                    <div class="size-name">

                                                        EU <?= $escapeUkuran($ukuran); ?>

                                                    </div>

                                                    <span class="size-code">

                                                        <?= $escapeUkuran($kode); ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- KETERANGAN -->

                                        <td>

                                            <div class="size-description">

                                                <?= $escapeUkuran(
                                                    $row['keterangan']
                                                    ?: 'Belum ada keterangan.'
                                                ); ?>

                                            </div>

                                        </td>

                                        <!-- JUMLAH PRODUK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <span class="size-badge <?= $digunakan ? 'sz-purple' : 'sz-gray'; ?>">

                                                <i class="bi bi-box-seam"></i>

                                                <?= $jumlahProduk; ?>
                                                Produk

                                            </span>

                                        </td>

                                        <!-- STOK -->

                                        <td class="text-center"
                                            data-order="<?= $stok; ?>">

                                            <div class="size-stock">

                                                <?= number_format(
                                                    $stok,
                                                    0,
                                                    ',',
                                                    '.'
                                                ); ?>

                                                <small>Pasang</small>

                                            </div>

                                        </td>

                                        <!-- STATUS -->

                                        <td class="text-center">

                                            <span class="size-badge sz-<?= $status['warna']; ?>">

                                                <i class="bi bi-<?= $status['icon']; ?>"></i>

                                                <?= $status['label']; ?>

                                            </span>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="size-actions">

                                                <a href="index.php?page=halaman/ukuran/edit&id=<?= $id; ?>"
                                                   class="size-action size-edit"
                                                   title="Edit Ukuran"
                                                   aria-label="Edit ukuran EU <?= $escapeUkuran($ukuran); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if ($digunakan) { ?>

                                                    <span title="Ukuran masih digunakan oleh produk">

                                                        <button type="button"
                                                                class="size-action size-locked"
                                                                aria-label="Ukuran masih digunakan"
                                                                disabled>

                                                            <i class="bi bi-lock"></i>

                                                        </button>

                                                    </span>

                                                <?php } else { ?>

                                                    <form action="index.php?page=halaman/ukuran/hapus"
                                                          method="POST"
                                                          onsubmit="return confirm('Yakin ingin menghapus ukuran ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= $id; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeUkuran($_SESSION['csrf_token'] ?? ''); ?>">

                                                        <button type="submit"
                                                                name="hapus"
                                                                value="1"
                                                                class="size-action size-delete"
                                                                title="Hapus Ukuran"
                                                                aria-label="Hapus ukuran EU <?= $escapeUkuran($ukuran); ?>">

                                                            <i class="bi bi-trash3"></i>

                                                        </button>

                                                    </form>

                                                <?php } ?>

                                            </div>

                                        </td>

                                        <!-- KOLOM FILTER TERSEMBUNYI -->

                                        <td><?= $escapeUkuran($kode); ?></td>

                                        <td><?= $digunakan ? 'Digunakan' : 'Belum Digunakan'; ?></td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- INFORMASI -->

            <div class="size-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Ukuran</strong>

                    Ukuran menggunakan standar EU.
                    Stok 1 sampai 5 pasang ditandai sebagai
                    stok menipis. Ukuran yang masih digunakan
                    oleh produk tidak dapat dihapus.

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
                targets: [0, 6],
                orderable: false,
                searchable: false
            },

            {
                targets: [7, 8],
                visible: false,
                searchable: true
            }

        ],

        language: {

            search: "Cari Ukuran:",

            searchPlaceholder: "Ukuran atau kode",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ ukuran",

            infoEmpty: "Tidak ada ukuran",

            infoFiltered: "(disaring dari _MAX_ ukuran)",

            zeroRecords: "Ukuran tidak ditemukan",

            emptyTable: "Belum ada ukuran",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const sizeOptions =
        document.querySelectorAll('.size-option');

    const filters =
        document.querySelectorAll('.size-filter');

    function setActive(elements, selected) {

        elements.forEach(function (item) {

            const active = item === selected;

            item.classList.toggle('active', active);

            item.setAttribute(
                'aria-pressed',
                active ? 'true' : 'false'
            );

        });

    }

    // FILTER SIZE EXPLORER

    sizeOptions.forEach(function (button) {

        button.addEventListener('click', function () {

            setActive(sizeOptions, this);

            setActive(filters, filters[0]);

            const kode = this.dataset.size;

            table.search('');

            table.column(8).search('');

            table.column(7).search(kode, {
                exact: true
            });

            table.draw();

        });

    });

    // FILTER STATUS PENGGUNAAN

    filters.forEach(function (button) {

        button.addEventListener('click', function () {

            setActive(filters, this);

            setActive(sizeOptions, sizeOptions[0]);

            const filter = this.dataset.filter;

            table.search('');

            table.column(7).search('');

            if (filter === 'semua') {

                table.column(8).search('');

            } else {

                table.column(8).search(filter, {
                    exact: true
                });

            }

            table.draw();

        });

    });

});

</script>