<?php

// ==========================================
// MENGAMBIL RIWAYAT STOK
// ==========================================

$query = "SELECT
            s.*,
            p.kd_produk AS produk_terhubung,
            p.kode_produk,
            p.nm_produk,
            p.stok,
            b.nm_brand,
            u.nm_ukuran,
            w.nm_warna,
            f.path AS foto_produk

          FROM stok_produk s

          LEFT JOIN produk p
              ON s.kd_barang = p.kd_produk

          LEFT JOIN brand b
              ON p.kd_brand = b.kd_brand

          LEFT JOIN ukuran u
              ON p.kd_ukuran = u.kd_ukuran

          LEFT JOIN warna w
              ON p.kd_warna = w.kd_warna

          LEFT JOIN foto f
              ON p.kd_foto = f.kd_foto

          ORDER BY s.kd_stok DESC";

$dataStok = tampilData($query) ?: [];

// ==========================================
// RINGKASAN STOK
// ==========================================

$ringkasan = mysqli_fetch_assoc(
    mysqli_query($conn, "
        SELECT
            COUNT(*) AS total_produk,

            COALESCE(SUM(stok), 0) AS total_stok,

            COUNT(
                CASE WHEN stok BETWEEN 1 AND 5
                THEN 1 END
            ) AS menipis,

            COUNT(
                CASE WHEN stok <= 0
                THEN 1 END
            ) AS habis

        FROM produk
    ")
);

// ==========================================
// MENGHITUNG RIWAYAT
// ==========================================

$totalRiwayat = count($dataStok);

$totalStokMasuk = 0;

$totalBiaya = 0;

$totalArsip = 0;

foreach ($dataStok as $row) {

    $qty = (int) ($row['qty'] ?? 0);

    if (
        $row['produk_terhubung'] === null ||
        $qty <= 0
    ) {

        $totalArsip++;

        continue;
    }

    $totalStokMasuk += $qty;

    $totalBiaya +=
        (float) $row['harga_beli'] * $qty;
}

// ==========================================
// FORMAT RUPIAH
// ==========================================

$rupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

// ==========================================
// KEAMANAN OUTPUT HTML
// ==========================================

$esc = static function ($teks) {

    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
};

// ==========================================
// FOTO PRODUK
// ==========================================

$fotoProduk = static function ($produk) {

    $foto = basename($produk['foto_produk'] ?? '');

    $lokasiFoto = 'uploads/produk/' . $foto;

    if (
        $foto !== '' &&
        is_file(__DIR__ . '/../../' . $lokasiFoto)
    ) {

        return 'uploads/produk/' . rawurlencode($foto);
    }

    $kodeProduk = strtoupper(
        trim($produk['kode_produk'] ?? '')
    );

    $daftarFoto = [

        'PRD001' => '701.png',
        'PRD002' => '702.png'

    ];

    if (isset($daftarFoto[$kodeProduk])) {

        $path = 'assets/img/' .
            $daftarFoto[$kodeProduk];

        if (is_file(__DIR__ . '/../../' . $path)) {

            return $path;
        }
    }

    return null;
};

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

    /* =====================================
       807 GARAGE - MANAJEMEN STOK
    ===================================== */

    .stock-wrapper {
        padding: 26px 34px 35px;
    }

    /* HEADER */

    .stock-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;

        gap: 15px;

        margin-bottom: 26px;
    }

    .stock-header h1 {
        font-size: 28px;
        font-weight: 800;

        color: var(--garage-text);

        letter-spacing: -1px;

        margin: 0 0 8px;
    }

    .stock-header p {
        font-size: 13px;

        color: var(--garage-muted);

        margin: 0;
    }

    .stock-add-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 9px;

        padding: 14px 21px;

        background: #FFD43B;

        color: #111318;

        border-radius: 14px;

        font-size: 13px;
        font-weight: 800;

        text-decoration: none;

        transition: all 0.25s ease;
    }

    .stock-add-btn:hover {
        background: #FFCA13;

        color: #111318;

        transform: translateY(-3px);

        box-shadow:
            0 8px 22px rgba(255,212,59,0.30);
    }

    /* =====================================
       STATISTIK STOK
    ===================================== */

    .stock-statistics {
        display: grid;

        grid-template-columns: repeat(4, 1fr);

        gap: 18px;

        margin-bottom: 25px;
    }

    .stock-stat {
        display: flex;
        align-items: center;

        gap: 17px;

        padding: 23px;

        border-radius: 20px;

        min-height: 115px;

        transition: all 0.25s ease;
    }

    .stock-stat:hover {
        transform: translateY(-5px);

        box-shadow:
            0 12px 25px rgba(0,0,0,0.08);
    }

    .stock-stat-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .stock-stat-green {
        background: #D9F7EA;
        color: #087A52;
    }

    .stock-stat-yellow {
        background: #FFF1BF;
        color: #936000;
    }

    .stock-stat-red {
        background: #FFE2E8;
        color: #B91C40;
    }

    .stock-stat-icon {
        width: 55px;
        height: 55px;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        border-radius: 16px;

        background: rgba(255,255,255,0.55);

        font-size: 26px;
    }

    .stock-stat-content {
        min-width: 0;
    }

    .stock-stat-content p {
        font-weight: 600;
        font-size: 12px;

        margin-bottom: 7px;
    }

    .stock-stat-content h3 {
        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.7px;

        margin: 0;

        overflow-wrap: anywhere;
    }

    /* =====================================
       RINGKASAN STOK MASUK
    ===================================== */

    .stock-summary {
        position: relative;

        display: grid;

        grid-template-columns: repeat(3, 1fr);

        gap: 25px;

        overflow: hidden;

        background: linear-gradient(
            120deg,
            #111318,
            #202530,
            #303744
        );

        padding: 28px 32px;

        border-radius: 22px;

        margin-bottom: 25px;

        box-shadow:
            0 10px 30px rgba(0,0,0,0.10);
    }

    .stock-summary-item {
        position: relative;
        z-index: 2;

        display: flex;
        align-items: center;

        gap: 16px;
        min-width: 0;
    }

    .stock-summary-icon {
        width: 50px;
        height: 50px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 15px;

        background: rgba(255,212,59,0.12);

        color: #FFD43B;

        flex-shrink: 0;

        font-size: 23px;
    }

    .stock-summary-item small {
        display: block;

        color: #BEC5D2;

        font-size: 12px;

        margin-bottom: 7px;
    }

    .stock-summary-item h3 {
        color: #FFFFFF;

        font-size: 21px;

        font-weight: 800;

        letter-spacing: -0.5px;

        margin: 0;

        overflow-wrap: anywhere;
    }

    .stock-summary-item .stock-cost {
        color: #FFD43B;
    }

    .stock-watermark {
        position: absolute;

        right: 25px;
        top: 50%;

        transform:
            translateY(-50%) skew(-10deg);

        font-size: 135px;
        font-weight: 800;

        letter-spacing: -10px;

        color: rgba(255,255,255,0.04);

        pointer-events: none;
        user-select: none;
    }

    /* =====================================
       INFORMASI DATA LAMA
    ===================================== */

    .stock-notice {
        display: flex;
        align-items: flex-start;

        gap: 13px;

        background: #FFF4D5;

        color: #805500;

        border: 1px solid #FFE7A1;

        padding: 17px 20px;

        border-radius: 16px;

        margin-bottom: 24px;

        font-size: 13px;

        line-height: 1.7;
    }

    .stock-notice i {
        font-size: 21px;
        flex-shrink: 0;
    }

    .stock-notice strong {
        display: block;

        margin-bottom: 3px;
    }

    /* =====================================
       PANEL RIWAYAT
    ===================================== */

    .stock-panel {
        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        border-radius: 22px;

        box-shadow: var(--garage-shadow);

        overflow: hidden;
    }

    .stock-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;

        gap: 15px;

        padding: 23px 25px;

        border-bottom: 1px solid var(--garage-border);
    }

    .stock-panel-title {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .stock-panel-icon {
        width: 45px;
        height: 45px;

        display: flex;
        align-items: center;
        justify-content: center;

        background: #D9F7EA;

        color: #087A52;

        border-radius: 13px;

        font-size: 21px;
    }

    .stock-panel-title h3 {
        font-size: 17px;
        font-weight: 800;

        color: var(--garage-text);

        margin: 0 0 5px;
    }

    .stock-panel-title p {
        font-size: 12px;

        color: var(--garage-muted);

        margin: 0;
    }

    .stock-panel-body {
        padding: 23px;
    }

    /* =====================================
       FILTER RIWAYAT
    ===================================== */

    .stock-filter {
        display: flex;
        flex-wrap: wrap;

        gap: 8px;
    }

    .stock-filter-btn {
        background: var(--garage-bg);

        border: 1px solid var(--garage-border);

        color: var(--garage-text);

        border-radius: 11px;

        padding: 10px 15px;

        font-size: 12px;
        font-weight: 600;

        cursor: pointer;

        transition: all 0.2s ease;
    }

    .stock-filter-btn:hover {
        border-color: #FFD43B;
    }

    .stock-filter-btn.active {
        background: #FFD43B;

        color: #111318;

        border-color: #FFD43B;

        font-weight: 800;
    }

    /* =====================================
       TABEL
    ===================================== */

    .stock-table-container {
        overflow-x: auto;
    }

    #stockTable {
        width: 100% !important;

        border-collapse: separate;

        border-spacing: 0;
    }

    #stockTable thead th {
        font-size: 12px;
        font-weight: 700;

        padding: 16px 14px;

        white-space: nowrap;
    }

    #stockTable tbody td {
        padding: 17px 14px;

        font-size: 13px;

        vertical-align: middle;
    }

    #stockTable tbody tr:hover {
        background: rgba(255,212,59,0.07);
    }

    .stock-code {
        display: inline-block;

        background: #DFEAFF;

        color: #2758C6;

        padding: 7px 11px;

        border-radius: 9px;

        font-size: 11px;
        font-weight: 800;
    }

    .stock-date {
        white-space: nowrap;

        font-size: 12px;
        font-weight: 600;
    }

    /* =====================================
       INFORMASI PRODUK
    ===================================== */

    .stock-product {
        display: flex;
        align-items: center;

        gap: 15px;

        min-width: 230px;
    }

    .stock-photo {
        width: 85px;
        height: 70px;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        background: #F0F2F7;

        border-radius: 14px;

        overflow: hidden;

        color: #8791A6;

        font-size: 24px;
    }

    .stock-photo img {
        width: 100%;
        height: 100%;

        object-fit: contain;

        padding: 6px;

        transition: transform 0.3s ease;
    }

    .stock-photo:hover img {
        transform: scale(1.13);
    }

    .stock-product-name {
        font-size: 13px;
        font-weight: 800;

        color: var(--garage-text);

        line-height: 1.5;

        margin-bottom: 5px;
    }

    .stock-product-spec {
        font-size: 11px;

        color: var(--garage-muted);

        line-height: 1.6;
    }

    .stock-old-icon {
        background: #FFF1BF;
        color: #936000;
    }

    .stock-old-name {
        font-size: 13px;
        font-weight: 700;

        color: var(--garage-muted);

        margin-bottom: 5px;
    }

    /* =====================================
       BADGE JUMLAH
    ===================================== */

    .stock-qty {
        display: inline-flex;
        align-items: center;

        gap: 5px;

        background: #D9F7EA;

        color: #087A52;

        padding: 8px 12px;

        border-radius: 10px;

        font-weight: 800;

        font-size: 12px;

        white-space: nowrap;
    }

    .stock-archive {
        display: inline-flex;
        align-items: center;

        gap: 5px;

        background: #FFF1BF;

        color: #936000;

        padding: 8px 12px;

        border-radius: 10px;

        font-size: 11px;
        font-weight: 700;

        white-space: nowrap;
    }

    .stock-price {
        color: var(--garage-muted);

        font-size: 13px;
        font-weight: 600;

        white-space: nowrap;
    }

    .stock-total {
        color: var(--garage-text);

        font-size: 13px;
        font-weight: 800;

        white-space: nowrap;
    }

    /* =====================================
       TOMBOL DETAIL
    ===================================== */

    .stock-detail-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        background: #DFEAFF;

        color: #2758C6;

        padding: 10px 15px;

        border-radius: 11px;

        font-size: 12px;
        font-weight: 700;

        text-decoration: none;

        white-space: nowrap;

        transition: all 0.25s ease;
    }

    .stock-detail-btn:hover {
        background: #346CF5;

        color: white;

        transform: translateY(-3px);
    }

    /* =====================================
       DARK MODE
    ===================================== */

    html[data-bs-theme="dark"] .stock-stat-blue {
        background: #1B3158;
        color: #9EC3FF;
    }

    html[data-bs-theme="dark"] .stock-stat-green {
        background: #143B32;
        color: #75E6BB;
    }

    html[data-bs-theme="dark"] .stock-stat-yellow {
        background: #40351C;
        color: #FFDA70;
    }

    html[data-bs-theme="dark"] .stock-stat-red {
        background: #47242F;
        color: #FFA3B8;
    }

    html[data-bs-theme="dark"] .stock-stat-icon {
        background: rgba(255,255,255,0.10);
    }

    html[data-bs-theme="dark"] .stock-photo {
        background: #292E3A;
    }

    html[data-bs-theme="dark"] .stock-notice {
        background: #40351C;
        color: #FFDA70;
        border-color: #594920;
    }

    /* =====================================
       RESPONSIVE
    ===================================== */

    @media (max-width: 1200px) {

        .stock-statistics {
            grid-template-columns: repeat(2, 1fr);
        }

        .stock-summary {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {

        .stock-wrapper {
            padding: 16px;
        }

        .stock-header h1 {
            font-size: 24px;
        }

        .stock-statistics {
            gap: 12px;
        }

        .stock-stat {
            flex-direction: column;
            align-items: flex-start;

            padding: 17px;
            gap: 12px;
        }

        .stock-stat-icon {
            width: 45px;
            height: 45px;

            font-size: 21px;
        }

        .stock-stat-content h3 {
            font-size: 20px;
        }

        .stock-summary {
            grid-template-columns: 1fr;

            padding: 22px;
        }

        .stock-panel-header {
            padding: 18px;
        }

        .stock-panel-body {
            padding: 15px;
        }

        .stock-filter-btn {
            padding: 9px 12px;

            font-size: 11px;
        }
    }

</style>

<div class="stock-wrapper">

    <!-- =====================================
         HEADER
    ====================================== -->

    <div class="stock-header">

        <div>

            <h1>Manajemen Stok</h1>

            <p>
                Pantau persediaan sepatu dan riwayat
                barang masuk 807 Garage.
            </p>

        </div>

        <a href="index.php?page=halaman/stok/tambah"
           class="stock-add-btn">

            <i class="bi bi-plus-circle"></i>

            Tambah Stok

        </a>

    </div>

    <!-- =====================================
         STATISTIK
    ====================================== -->

    <div class="stock-statistics">

        <!-- Total Produk -->

        <div class="stock-stat stock-stat-blue">

            <div class="stock-stat-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="stock-stat-content">

                <p>Total Produk</p>

                <h3>

                    <?= number_format(
                        $ringkasan['total_produk'],
                        0,
                        ',',
                        '.'
                    ); ?>

                </h3>

            </div>

        </div>

        <!-- Total Stok -->

        <div class="stock-stat stock-stat-green">

            <div class="stock-stat-icon">

                <i class="bi bi-boxes"></i>

            </div>

            <div class="stock-stat-content">

                <p>Total Stok</p>

                <h3>

                    <?= number_format(
                        $ringkasan['total_stok'],
                        0,
                        ',',
                        '.'
                    ); ?>

                    Pasang

                </h3>

            </div>

        </div>

        <!-- Stok Menipis -->

        <div class="stock-stat stock-stat-yellow">

            <div class="stock-stat-icon">

                <i class="bi bi-exclamation-triangle"></i>

            </div>

            <div class="stock-stat-content">

                <p>Stok Menipis</p>

                <h3>

                    <?= (int) $ringkasan['menipis']; ?>

                </h3>

            </div>

        </div>

        <!-- Stok Habis -->

        <div class="stock-stat stock-stat-red">

            <div class="stock-stat-icon">

                <i class="bi bi-x-circle"></i>

            </div>

            <div class="stock-stat-content">

                <p>Stok Habis</p>

                <h3>

                    <?= (int) $ringkasan['habis']; ?>

                </h3>

            </div>

        </div>

    </div>

    <!-- =====================================
         RINGKASAN STOK MASUK
    ====================================== -->

    <div class="stock-summary">

        <div class="stock-watermark">

            807

        </div>

        <!-- Riwayat -->

        <div class="stock-summary-item">

            <div class="stock-summary-icon">

                <i class="bi bi-clock-history"></i>

            </div>

            <div>

                <small>Total Riwayat</small>

                <h3>

                    <?= $totalRiwayat; ?> Catatan

                </h3>

            </div>

        </div>

        <!-- Jumlah Masuk -->

        <div class="stock-summary-item">

            <div class="stock-summary-icon">

                <i class="bi bi-box-arrow-in-down"></i>

            </div>

            <div>

                <small>Stok Masuk Tercatat</small>

                <h3>

                    <?= number_format(
                        $totalStokMasuk,
                        0,
                        ',',
                        '.'
                    ); ?>

                    Pasang

                </h3>

            </div>

        </div>

        <!-- Total Biaya -->

        <div class="stock-summary-item">

            <div class="stock-summary-icon">

                <i class="bi bi-wallet2"></i>

            </div>

            <div>

                <small>Biaya Pembelian Tercatat</small>

                <h3 class="stock-cost">

                    <?= $rupiah($totalBiaya); ?>

                </h3>

            </div>

        </div>

    </div>

    <!-- =====================================
         INFORMASI DATA LAMA
    ====================================== -->

    <?php if ($totalArsip > 0): ?>

        <div class="stock-notice">

            <i class="bi bi-info-circle-fill"></i>

            <div>

                <strong>

                    <?= $totalArsip; ?> riwayat perlu diperiksa

                </strong>

                Beberapa riwayat belum memiliki informasi
                produk atau jumlah stok yang lengkap.
                Data tersebut tidak dihitung dalam total
                stok masuk dan biaya pembelian tercatat.

            </div>

        </div>

    <?php endif; ?>

    <!-- =====================================
         PANEL RIWAYAT
    ====================================== -->

    <div class="stock-panel">

        <div class="stock-panel-header">

            <div class="stock-panel-title">

                <div class="stock-panel-icon">

                    <i class="bi bi-box-arrow-in-down"></i>

                </div>

                <div>

                    <h3>Riwayat Stok Masuk</h3>

                    <p>
                        Informasi penambahan persediaan produk.
                    </p>

                </div>

            </div>

            <!-- FILTER -->

            <div class="stock-filter">

                <button type="button"
                        class="stock-filter-btn active"
                        data-filter="">

                    Semua

                </button>

                <button type="button"
                        class="stock-filter-btn"
                        data-filter="Lengkap">

                    <i class="bi bi-check-circle me-1"></i>

                    Lengkap

                </button>

                <button type="button"
                        class="stock-filter-btn"
                        data-filter="Arsip">

                    <i class="bi bi-archive me-1"></i>

                    Arsip (<?= $totalArsip; ?>)

                </button>

            </div>

        </div>

        <div class="stock-panel-body">

            <div class="stock-table-container">

                <table id="stockTable"
                       class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th class="text-center">
                                No
                            </th>

                            <th>Kode Stok</th>

                            <th>Tanggal Masuk</th>

                            <th>Informasi Produk</th>

                            <th class="text-center">
                                Qty
                            </th>

                            <th>Harga Beli</th>

                            <th>Total Biaya</th>

                            <th class="text-center">
                                Aksi
                            </th>

                            <th>Status Data</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $no = 1;

                        foreach ($dataStok as $row):

                            $qty = (int) ($row['qty'] ?? 0);

                            $foto = $fotoProduk($row);

                            $produkAda =
                                $row['produk_terhubung'] !== null;

                            $dataLengkap =
                                $produkAda && $qty > 0;

                            $totalHarga =
                                (float) $row['harga_beli'] * $qty;

                        ?>

                            <tr>

                                <!-- NOMOR -->

                                <td class="text-center">

                                    <?= $no++; ?>

                                </td>

                                <!-- KODE STOK -->

                                <td>

                                    <span class="stock-code">

                                        <?= $esc(
                                            $row['kode_stok'] ?? '-'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td data-order="<?= $esc(
                                    $row['tgl_masuk'] ?? ''
                                ); ?>">

                                    <span class="stock-date">

                                        <i class="bi bi-calendar3 me-1"></i>

                                        <?= !empty($row['tgl_masuk'])
                                            ? date(
                                                'd-m-Y',
                                                strtotime(
                                                    $row['tgl_masuk']
                                                )
                                            )
                                            : '-'; ?>

                                    </span>

                                </td>

                                <!-- PRODUK -->

                                <td>

                                    <?php if ($produkAda): ?>

                                        <div class="stock-product">

                                            <div class="stock-photo">

                                                <?php if ($foto): ?>

                                                    <img src="<?= $esc($foto); ?>"
                                                         alt="<?= $esc(
                                                             $row['nm_produk']
                                                         ); ?>"
                                                         loading="lazy">

                                                <?php else: ?>

                                                    <i class="bi bi-image"></i>

                                                <?php endif; ?>

                                            </div>

                                            <div>

                                                <div class="stock-product-name">

                                                    <?= $esc(
                                                        $row['nm_produk']
                                                    ); ?>

                                                </div>

                                                <div class="stock-product-spec">

                                                    <?= $esc(
                                                        $row['nm_brand'] ?? '-'
                                                    ); ?>

                                                    • EU

                                                    <?= $esc(
                                                        $row['nm_ukuran'] ?? '-'
                                                    ); ?>

                                                    •

                                                    <?= $esc(
                                                        $row['nm_warna'] ?? '-'
                                                    ); ?>

                                                </div>

                                            </div>

                                        </div>

                                    <?php else: ?>

                                        <div class="stock-product">

                                            <div class="stock-photo stock-old-icon">

                                                <i class="bi bi-archive"></i>

                                            </div>

                                            <div>

                                                <div class="stock-old-name">

                                                    Arsip Stok

                                                </div>

                                                <div class="stock-product-spec">

                                                    ID Barang:

                                                    <?= $esc(
                                                        $row['kd_barang'] ?? '-'
                                                    ); ?>

                                                    <br>

                                                    Produk belum terhubung

                                                </div>

                                            </div>

                                        </div>

                                    <?php endif; ?>

                                </td>

                                <!-- QTY -->

                                <td class="text-center"
                                    data-order="<?= $qty; ?>">

                                    <?php if ($qty > 0): ?>

                                        <span class="stock-qty">

                                            <i class="bi bi-plus-lg"></i>

                                            <?= $qty; ?> Pasang

                                        </span>

                                    <?php else: ?>

                                        <span class="stock-archive">

                                            <i class="bi bi-archive"></i>

                                            Tidak tercatat

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- HARGA BELI -->

                                <td data-order="<?= (float) $row['harga_beli']; ?>">

                                    <span class="stock-price">

                                        <?= $rupiah(
                                            $row['harga_beli']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TOTAL BIAYA -->

                                <td data-order="<?= $totalHarga; ?>">

                                    <span class="stock-total">

                                        <?= $qty > 0
                                            ? $rupiah($totalHarga)
                                            : '-'; ?>

                                    </span>

                                </td>

                                <!-- AKSI -->

                                <td class="text-center">

                                    <a href="index.php?page=halaman/stok/detail&id=<?= (int) $row['kd_stok']; ?>"
                                       class="stock-detail-btn">

                                        <i class="bi bi-eye"></i>

                                        Detail

                                    </a>

                                </td>

                                <!-- STATUS FILTER -->

                                <td>

                                    <?= $dataLengkap
                                        ? 'Lengkap'
                                        : 'Arsip'; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- =====================================
     DATATABLES
====================================== -->

<script src="https://cdn.datatables.net/3.1.5/js/dataTables.js"></script>

<script>

(() => {

    if (typeof DataTable === 'undefined') {
        return;
    }

    const tabelStok = new DataTable('#stockTable', {

        pageLength: 10,

        order: [],

        autoWidth: false,

        columnDefs: [

            {
                targets: [0, 7],
                orderable: false,
                searchable: false
            },

            {
                targets: 8,
                visible: false,
                searchable: true
            }

        ],

        language: {

            search: "Cari Stok:",

            searchPlaceholder: "Kode atau nama produk",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ riwayat",

            infoEmpty: "Belum ada riwayat stok",

            infoFiltered: "(difilter dari _MAX_ riwayat)",

            zeroRecords: "Riwayat stok tidak ditemukan",

            emptyTable: "Belum ada riwayat stok",

            paginate: {

                first: "Pertama",

                last: "Terakhir",

                next: "Berikutnya",

                previous: "Sebelumnya"

            }

        }

    });

    // =====================================
    // FILTER RIWAYAT
    // =====================================

    const tombolFilter = document.querySelectorAll(
        '.stock-filter-btn'
    );

    tombolFilter.forEach(button => {

        button.addEventListener('click', () => {

            tombolFilter.forEach(item => {

                item.classList.remove('active');

            });

            button.classList.add('active');

            const filter = button.dataset.filter;

            tabelStok.column(8)
                .search(filter)
                .draw();

        });

    });

})();

</script>