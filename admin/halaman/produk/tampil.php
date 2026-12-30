<?php

// ==========================================
// MENGAMBIL DATA PRODUK
// ==========================================

$query = "SELECT
            p.*,
            b.nm_brand,
            k.nm_kategori,
            u.nm_ukuran,
            w.nm_warna,
            d.nm_distributor,
            f.path AS foto_produk

          FROM produk p

          LEFT JOIN brand b
              ON p.kd_brand = b.kd_brand

          LEFT JOIN kategori k
              ON p.kd_kategori = k.kd_kategori

          LEFT JOIN ukuran u
              ON p.kd_ukuran = u.kd_ukuran

          LEFT JOIN warna w
              ON p.kd_warna = w.kd_warna

          LEFT JOIN distributor d
              ON p.kd_distributor = d.kd_distributor

          LEFT JOIN foto f
              ON p.kd_foto = f.kd_foto

          ORDER BY p.kode_produk ASC";

$dataProduk = tampilData($query) ?: [];

// ==========================================
// STATISTIK PRODUK
// ==========================================

$totalProduk = count($dataProduk);
$totalStok = 0;
$stokMenipis = 0;
$stokHabis = 0;

foreach ($dataProduk as $produk) {

    $totalStok += (int) $produk['stok'];

    if ($produk['stok'] <= 0) {

        $stokHabis++;

    } elseif ($produk['stok'] <= 5) {

        $stokMenipis++;
    }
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
// MENGAMBIL FOTO PRODUK
// ==========================================

$fotoProduk = static function ($produk) {

    // Foto utama dari database

    $foto = basename($produk['foto_produk'] ?? '');

    $lokasiFoto = 'uploads/produk/' . $foto;

    if (
        $foto !== '' &&
        is_file(__DIR__ . '/../../' . $lokasiFoto)
    ) {

        return 'uploads/produk/' . rawurlencode($foto);
    }

    // Foto cadangan dari assets

    $kodeProduk = strtoupper(
        trim($produk['kode_produk'] ?? '')
    );

    $daftarFoto = [

        'PRD001' => '701.png',
        'PRD002' => '702.png'

    ];

    if (isset($daftarFoto[$kodeProduk])) {

        $gambar = $daftarFoto[$kodeProduk];

        $path = 'assets/img/' . $gambar;

        if (is_file(__DIR__ . '/../../' . $path)) {

            return $path;
        }
    }

    return null;
};

?>

<!-- DATATABLES CSS -->

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

    /* =====================================
       807 GARAGE - PRODUCT MANAGEMENT
    ===================================== */

    .product-wrapper {
        padding: 26px 34px 35px;
    }

    /* =====================================
       HEADER
    ===================================== */

    .product-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;

        gap: 15px;

        margin-bottom: 26px;
    }

    .product-header h1 {
        color: var(--garage-text);

        font-size: 28px;
        font-weight: 800;

        letter-spacing: -1px;

        margin: 0 0 8px;
    }

    .product-header p {
        font-size: 13px;

        color: var(--garage-muted);

        margin: 0;
    }

    .product-add-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 9px;

        background: #FFD43B;
        color: #111318;

        padding: 14px 21px;

        border-radius: 14px;

        font-size: 13px;
        font-weight: 800;

        text-decoration: none;

        transition: all 0.25s ease;
    }

    .product-add-btn:hover {
        background: #FFCA13;
        color: #111318;

        transform: translateY(-3px);

        box-shadow:
            0 8px 22px rgba(255,212,59,0.30);
    }

    /* =====================================
       STATISTIK PRODUK
    ===================================== */

    .product-statistics {
        display: grid;

        grid-template-columns: repeat(4, 1fr);

        gap: 18px;

        margin-bottom: 25px;
    }

    .product-stat {
        position: relative;

        display: flex;
        align-items: center;

        gap: 17px;

        padding: 23px;

        border-radius: 20px;

        min-height: 115px;

        overflow: hidden;

        transition: all 0.25s ease;
    }

    .product-stat:hover {
        transform: translateY(-5px);

        box-shadow:
            0 12px 25px rgba(0,0,0,0.08);
    }

    .product-stat-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .product-stat-green {
        background: #D9F7EA;
        color: #087A52;
    }

    .product-stat-yellow {
        background: #FFF1BF;
        color: #936000;
    }

    .product-stat-red {
        background: #FFE2E8;
        color: #B91C40;
    }

    .product-stat-icon {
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

    .product-stat-content {
        min-width: 0;
    }

    .product-stat-content p {
        font-weight: 600;
        font-size: 12px;

        margin-bottom: 7px;
    }

    .product-stat-content h3 {
        font-size: 25px;
        font-weight: 800;

        letter-spacing: -0.7px;

        margin: 0;

        overflow-wrap: anywhere;
    }

    /* =====================================
       CARD PRODUK
    ===================================== */

    .product-panel {
        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        border-radius: 22px;

        box-shadow: var(--garage-shadow);

        overflow: hidden;
    }

    .product-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;

        gap: 12px;

        padding: 23px 25px;

        border-bottom: 1px solid var(--garage-border);
    }

    .product-panel-title {
        display: flex;
        align-items: center;

        gap: 13px;
    }

    .product-panel-icon {
        width: 45px;
        height: 45px;

        display: flex;
        align-items: center;
        justify-content: center;

        background: #FFF1BF;

        color: #936000;

        border-radius: 13px;

        font-size: 21px;
    }

    .product-panel-title h3 {
        font-size: 17px;
        font-weight: 800;

        margin: 0 0 5px;

        color: var(--garage-text);
    }

    .product-panel-title p {
        font-size: 12px;

        margin: 0;

        color: var(--garage-muted);
    }

    .product-count {
        background: var(--garage-bg);

        color: var(--garage-text);

        padding: 10px 15px;

        border-radius: 12px;

        font-size: 12px;
        font-weight: 700;
    }

    .product-panel-body {
        padding: 23px;
    }

    /* =====================================
       TABEL PRODUK
    ===================================== */

    .product-table-container {
        overflow-x: auto;
    }

    #myTable {
        width: 100% !important;

        border-collapse: separate;

        border-spacing: 0;
    }

    #myTable thead th {
        padding: 16px 14px;

        font-size: 12px;

        font-weight: 700;

        white-space: nowrap;
    }

    #myTable tbody td {
        padding: 18px 14px;

        vertical-align: middle;

        font-size: 13px;
    }

    #myTable tbody tr {
        transition: background-color 0.2s ease;
    }

    #myTable tbody tr:hover {
        background: rgba(255,212,59,0.07);
    }

    /* =====================================
       FOTO PRODUK
    ===================================== */

    .product-photo {
        width: 110px;
        height: 90px;

        display: flex;
        align-items: center;
        justify-content: center;

        margin: auto;

        background: #F0F2F7;

        border-radius: 16px;

        overflow: hidden;

        transition: all 0.3s ease;
    }

    .product-photo img {
        width: 100%;
        height: 100%;

        object-fit: contain;

        padding: 7px;

        transition: transform 0.3s ease;
    }

    .product-photo:hover img {
        transform: scale(1.13);
    }

    .product-photo:hover {
        box-shadow:
            0 8px 20px rgba(0,0,0,0.09);
    }

    .product-no-photo {
        display: flex;
        flex-direction: column;
        align-items: center;

        gap: 6px;

        color: #8791A6;

        font-size: 10px;
    }

    .product-no-photo i {
        font-size: 28px;
    }

    /* =====================================
       INFORMASI PRODUK
    ===================================== */

    .product-code {
        display: inline-block;

        background: #DFEAFF;
        color: #2758C6;

        padding: 6px 10px;

        border-radius: 9px;

        font-size: 11px;
        font-weight: 800;

        margin-bottom: 8px;
    }

    .product-name {
        font-size: 14px;
        font-weight: 800;

        color: var(--garage-text);

        line-height: 1.5;

        margin-bottom: 5px;

        min-width: 150px;
    }

    .product-brand {
        font-size: 12px;

        color: var(--garage-muted);

        line-height: 1.6;
    }

    .product-specification {
        display: flex;
        flex-direction: column;

        gap: 8px;

        white-space: nowrap;
    }

    .product-specification span {
        display: flex;
        align-items: center;

        gap: 8px;

        font-size: 12px;
        font-weight: 600;

        color: var(--garage-text);
    }

    .product-specification i {
        font-size: 15px;
    }

    .product-buy-price {
        font-size: 13px;
        font-weight: 600;

        color: var(--garage-muted);

        white-space: nowrap;
    }

    .product-sell-price {
        font-size: 14px;

        font-weight: 800;

        color: #087F59;

        white-space: nowrap;
    }

    .product-stock-number {
        font-size: 16px;

        font-weight: 800;

        color: var(--garage-text);
    }

    /* =====================================
       STATUS STOK
    ===================================== */

    .product-status {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 8px 12px;

        border-radius: 10px;

        font-size: 11px;
        font-weight: 700;

        white-space: nowrap;
    }

    .product-ready {
        background: #D9F7EA;
        color: #087A52;
    }

    .product-low {
        background: #FFF1BF;
        color: #936000;
    }

    .product-empty {
        background: #FFE2E8;
        color: #B91C40;
    }

    /* =====================================
       TOMBOL AKSI
    ===================================== */

    .product-actions {
        display: flex;
        align-items: center;
        justify-content: center;

        gap: 7px;
    }

    .product-actions form {
        margin: 0;
    }

    .product-action-btn {
        width: 37px;
        height: 37px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        border: none;
        border-radius: 11px;

        font-size: 15px;

        text-decoration: none;

        cursor: pointer;

        transition: all 0.25s ease;
    }

    .product-action-btn:hover {
        transform: translateY(-3px);
    }

    .product-view {
        background: #DFEAFF;
        color: #2758C6;
    }

    .product-view:hover {
        background: #346CF5;
        color: white;
    }

    .product-edit {
        background: #FFF1BF;
        color: #936000;
    }

    .product-edit:hover {
        background: #FFD43B;
        color: #111318;
    }

    .product-delete {
        background: #FFE2E8;
        color: #B91C40;
    }

    .product-delete:hover {
        background: #F43F5E;
        color: white;
    }

    /* =====================================
       MODAL DETAIL PRODUK
    ===================================== */

    .product-modal .modal-content {
        border-radius: 24px !important;

        overflow: hidden;

        border: none !important;
    }

    .product-modal .modal-header {
        background: linear-gradient(
            120deg,
            #111318,
            #292E3B
        );

        color: white;

        padding: 23px 26px;

        border: none;
    }

    .product-modal .modal-title {
        font-weight: 800;

        font-size: 18px;
    }

    .product-modal .modal-title i {
        color: #FFD43B;
    }

    .product-modal .modal-body {
        padding: 27px;
    }

    .product-detail-photo {
        width: 100%;
        height: 250px;

        display: flex;
        justify-content: center;
        align-items: center;

        background: #F0F2F7;

        border-radius: 20px;

        overflow: hidden;
    }

    .product-detail-photo img {
        width: 100%;
        height: 100%;

        object-fit: contain;

        padding: 18px;

        transition: transform 0.3s ease;
    }

    .product-detail-photo:hover img {
        transform: scale(1.1);
    }

    .product-detail-name {
        font-size: 22px;

        font-weight: 800;

        color: var(--garage-text);

        line-height: 1.4;

        margin: 10px 0 18px;

        letter-spacing: -0.6px;
    }

    .product-detail-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;

        gap: 15px;

        padding: 11px 0;

        border-bottom: 1px dashed var(--garage-border);

        font-size: 13px;
    }

    .product-detail-row span {
        color: var(--garage-muted);
    }

    .product-detail-row strong {
        color: var(--garage-text);

        text-align: right;

        font-weight: 700;
    }

    .product-profit {
        margin-top: 18px;

        padding: 16px;

        border-radius: 15px;
    }

    .product-profit-positive {
        background: #D9F7EA;
        color: #087A52;
    }

    .product-profit-negative {
        background: #FFE2E8;
        color: #B91C40;
    }

    .product-profit small {
        display: block;

        font-size: 12px;
        font-weight: 600;

        margin-bottom: 7px;
    }

    .product-profit h4 {
        font-size: 21px;
        font-weight: 800;

        margin: 0;
    }

    .product-description {
        margin-top: 22px;

        padding: 18px;

        background: var(--garage-bg);

        border-radius: 15px;
    }

    .product-description h5 {
        font-size: 14px;

        font-weight: 800;

        color: var(--garage-text);

        margin-bottom: 10px;
    }

    .product-description p {
        font-size: 13px;

        color: var(--garage-muted);

        line-height: 1.8;

        margin: 0;

        overflow-wrap: anywhere;
    }

    /* =====================================
       DARK MODE
    ===================================== */

    html[data-bs-theme="dark"] .product-stat-blue {
        background: #1B3158;
        color: #9EC3FF;
    }

    html[data-bs-theme="dark"] .product-stat-green {
        background: #143B32;
        color: #75E6BB;
    }

    html[data-bs-theme="dark"] .product-stat-yellow {
        background: #40351C;
        color: #FFDA70;
    }

    html[data-bs-theme="dark"] .product-stat-red {
        background: #47242F;
        color: #FFA3B8;
    }

    html[data-bs-theme="dark"] .product-stat-icon {
        background: rgba(255,255,255,0.10);
    }

    html[data-bs-theme="dark"] .product-photo,
    html[data-bs-theme="dark"] .product-detail-photo {
        background: #292E3A;
    }

    html[data-bs-theme="dark"] .product-sell-price {
        color: #75E6BB;
    }

    /* =====================================
       RESPONSIVE
    ===================================== */

    @media (max-width: 1200px) {

        .product-statistics {
            grid-template-columns: repeat(2, 1fr);
        }

        .product-stat {
            padding: 20px;
        }
    }

    @media (max-width: 768px) {

        .product-wrapper {
            padding: 16px;
        }

        .product-header h1 {
            font-size: 24px;
        }

        .product-statistics {
            gap: 12px;
        }

        .product-stat {
            flex-direction: column;

            align-items: flex-start;

            padding: 17px;

            gap: 12px;
        }

        .product-stat-icon {
            width: 45px;
            height: 45px;
            font-size: 21px;
        }

        .product-stat-content h3 {
            font-size: 20px;
        }

        .product-panel-body {
            padding: 15px;
        }

        .product-panel-header {
            padding: 18px;
        }

        .product-photo {
            width: 85px;
            height: 70px;
        }

        .product-modal .modal-body {
            padding: 18px;
        }
    }

</style>

<div class="product-wrapper">

    <!-- =====================================
         HEADER PRODUK
    ====================================== -->

    <div class="product-header">

        <div>

            <h1>Manajemen Produk</h1>

            <p>
                Kelola koleksi sepatu, harga, dan
                ketersediaan stok 807 Garage.
            </p>

        </div>

        <a href="index.php?page=halaman/produk/tambah"
           class="product-add-btn">

            <i class="bi bi-plus-circle"></i>

            Tambah Produk

        </a>

    </div>

    <!-- =====================================
         STATISTIK PRODUK
    ====================================== -->

    <div class="product-statistics">

        <!-- Total Produk -->

        <div class="product-stat product-stat-blue">

            <div class="product-stat-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="product-stat-content">

                <p>Total Produk</p>

                <h3>

                    <?= number_format(
                        $totalProduk,
                        0,
                        ',',
                        '.'
                    ); ?>

                </h3>

            </div>

        </div>

        <!-- Total Stok -->

        <div class="product-stat product-stat-green">

            <div class="product-stat-icon">

                <i class="bi bi-boxes"></i>

            </div>

            <div class="product-stat-content">

                <p>Total Stok</p>

                <h3>

                    <?= number_format(
                        $totalStok,
                        0,
                        ',',
                        '.'
                    ); ?>

                    Pasang

                </h3>

            </div>

        </div>

        <!-- Stok Menipis -->

        <div class="product-stat product-stat-yellow">

            <div class="product-stat-icon">

                <i class="bi bi-exclamation-triangle"></i>

            </div>

            <div class="product-stat-content">

                <p>Stok Menipis</p>

                <h3><?= $stokMenipis; ?></h3>

            </div>

        </div>

        <!-- Stok Habis -->

        <div class="product-stat product-stat-red">

            <div class="product-stat-icon">

                <i class="bi bi-x-circle"></i>

            </div>

            <div class="product-stat-content">

                <p>Stok Habis</p>

                <h3><?= $stokHabis; ?></h3>

            </div>

        </div>

    </div>

    <!-- =====================================
         TABEL DATA PRODUK
    ====================================== -->

    <div class="product-panel">

        <div class="product-panel-header">

            <div class="product-panel-title">

                <div class="product-panel-icon">

                    <i class="bi bi-box-seam"></i>

                </div>

                <div>

                    <h3>Daftar Produk</h3>

                    <p>
                        Informasi seluruh produk yang terdaftar.
                    </p>

                </div>

            </div>

            <div class="product-count">

                <i class="bi bi-grid me-1"></i>

                <?= $totalProduk; ?> Produk

            </div>

        </div>

        <div class="product-panel-body">

            <div class="product-table-container">

                <table id="myTable"
                       class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th class="text-center">No</th>

                            <th class="text-center">Foto</th>

                            <th>Informasi Produk</th>

                            <th>Spesifikasi</th>

                            <th>Harga Beli</th>

                            <th>Harga Jual</th>

                            <th class="text-center">Stok</th>

                            <th class="text-center">Status</th>

                            <th class="text-center">Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $no = 1;

                        foreach ($dataProduk as $row):

                            $idProduk = (int) $row['kd_produk'];

                            $foto = $fotoProduk($row);

                            $stok = (int) $row['stok'];

                        ?>

                            <tr>

                                <!-- Nomor -->

                                <td class="text-center">

                                    <?= $no++; ?>

                                </td>

                                <!-- Foto Produk -->

                                <td class="text-center">

                                    <div class="product-photo">

                                        <?php if ($foto): ?>

                                            <img src="<?= $esc($foto); ?>"
                                                 alt="<?= $esc(
                                                     $row['nm_produk']
                                                 ); ?>"
                                                 loading="lazy">

                                        <?php else: ?>

                                            <div class="product-no-photo">

                                                <i class="bi bi-image"></i>

                                                Tanpa Foto

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </td>

                                <!-- Informasi Produk -->

                                <td>

                                    <span class="product-code">

                                        <?= $esc(
                                            $row['kode_produk'] ?? '-'
                                        ); ?>

                                    </span>

                                    <div class="product-name">

                                        <?= $esc($row['nm_produk']); ?>

                                    </div>

                                    <div class="product-brand">

                                        <?= $esc(
                                            $row['nm_brand'] ?? '-'
                                        ); ?>

                                        •

                                        <?= $esc(
                                            $row['nm_kategori'] ?? '-'
                                        ); ?>

                                    </div>

                                </td>

                                <!-- Spesifikasi -->

                                <td>

                                    <div class="product-specification">

                                        <span>

                                            <i class="bi bi-rulers text-primary"></i>

                                            EU <?= $esc(
                                                $row['nm_ukuran'] ?? '-'
                                            ); ?>

                                        </span>

                                        <span>

                                            <i class="bi bi-palette text-success"></i>

                                            <?= $esc(
                                                $row['nm_warna'] ?? '-'
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <!-- Harga Beli -->

                                <td data-order="<?= (float) $row['harga_beli']; ?>">

                                    <span class="product-buy-price">

                                        <?= $rupiah(
                                            $row['harga_beli']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- Harga Jual -->

                                <td data-order="<?= (float) $row['harga_jual']; ?>">

                                    <span class="product-sell-price">

                                        <?= $rupiah(
                                            $row['harga_jual']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- Jumlah Stok -->

                                <td class="text-center">

                                    <span class="product-stock-number">

                                        <?= $stok; ?>

                                    </span>

                                </td>

                                <!-- Status Stok -->

                                <td class="text-center">

                                    <?php if ($stok <= 0): ?>

                                        <span class="product-status product-empty">

                                            <i class="bi bi-x-circle"></i>

                                            Habis

                                        </span>

                                    <?php elseif ($stok <= 5): ?>

                                        <span class="product-status product-low">

                                            <i class="bi bi-exclamation-circle"></i>

                                            Menipis

                                        </span>

                                    <?php else: ?>

                                        <span class="product-status product-ready">

                                            <i class="bi bi-check-circle"></i>

                                            Tersedia

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- Tombol Aksi -->

                                <td>

                                    <div class="product-actions">

                                        <!-- Detail -->

                                        <button type="button"
                                                class="product-action-btn product-view"
                                                data-bs-toggle="modal"
                                                data-bs-target="#detailProduk<?= $idProduk; ?>"
                                                title="Detail Produk"
                                                aria-label="Detail Produk">

                                            <i class="bi bi-eye"></i>

                                        </button>

                                        <!-- Edit -->

                                        <a href="index.php?page=halaman/produk/edit&id=<?= $idProduk; ?>"
                                           class="product-action-btn product-edit"
                                           title="Edit Produk"
                                           aria-label="Edit Produk">

                                            <i class="bi bi-pencil-square"></i>

                                        </a>

                                        <!-- Hapus -->

                                        <form action="index.php?page=halaman/produk/hapus"
                                              method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= $idProduk; ?>">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= $esc(
                                                       $_SESSION['csrf_token'] ?? ''
                                                   ); ?>">

                                            <button type="submit"
                                                    name="hapus"
                                                    value="1"
                                                    class="product-action-btn product-delete"
                                                    title="Hapus Produk"
                                                    aria-label="Hapus Produk">

                                                <i class="bi bi-trash3"></i>

                                            </button>

                                        </form>

                                    </div>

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
     MODAL DETAIL PRODUK
====================================== -->

<?php foreach ($dataProduk as $row): ?>

    <?php

    $idProduk = (int) $row['kd_produk'];

    $foto = $fotoProduk($row);

    $keuntungan =
        $row['harga_jual'] - $row['harga_beli'];

    ?>

    <div class="modal fade product-modal"
         id="detailProduk<?= $idProduk; ?>"
         tabindex="-1"
         aria-labelledby="judulProduk<?= $idProduk; ?>"
         aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <!-- Header Modal -->

                <div class="modal-header">

                    <h5 class="modal-title"
                        id="judulProduk<?= $idProduk; ?>">

                        <i class="bi bi-box-seam me-2"></i>

                        Detail Produk

                    </h5>

                    <button type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Tutup">
                    </button>

                </div>

                <!-- Isi Modal -->

                <div class="modal-body">

                    <div class="row g-4">

                        <!-- Foto Produk -->

                        <div class="col-md-5">

                            <div class="product-detail-photo">

                                <?php if ($foto): ?>

                                    <img src="<?= $esc($foto); ?>"
                                         alt="<?= $esc(
                                             $row['nm_produk']
                                         ); ?>">

                                <?php else: ?>

                                    <div class="product-no-photo">

                                        <i class="bi bi-image"></i>

                                        Foto belum tersedia

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- Keuntungan -->

                            <div class="product-profit <?= $keuntungan >= 0
                                ? 'product-profit-positive'
                                : 'product-profit-negative'; ?>">

                                <small>

                                    <?php if ($keuntungan >= 0): ?>

                                        <i class="bi bi-graph-up-arrow me-1"></i>

                                        Keuntungan Kotor per Pasang

                                    <?php else: ?>

                                        <i class="bi bi-graph-down-arrow me-1"></i>

                                        Kerugian Kotor per Pasang

                                    <?php endif; ?>

                                </small>

                                <h4>

                                    <?= $rupiah(abs($keuntungan)); ?>

                                </h4>

                            </div>

                        </div>

                        <!-- Informasi Detail -->

                        <div class="col-md-7">

                            <span class="product-code">

                                <?= $esc(
                                    $row['kode_produk'] ?? '-'
                                ); ?>

                            </span>

                            <h3 class="product-detail-name">

                                <?= $esc($row['nm_produk']); ?>

                            </h3>

                            <div class="product-detail-row">

                                <span>Brand</span>

                                <strong>

                                    <?= $esc(
                                        $row['nm_brand'] ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Kategori</span>

                                <strong>

                                    <?= $esc(
                                        $row['nm_kategori'] ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Ukuran</span>

                                <strong>

                                    EU <?= $esc(
                                        $row['nm_ukuran'] ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Warna</span>

                                <strong>

                                    <?= $esc(
                                        $row['nm_warna'] ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Distributor</span>

                                <strong>

                                    <?= $esc(
                                        $row['nm_distributor'] ?? '-'
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Harga Beli</span>

                                <strong>

                                    <?= $rupiah(
                                        $row['harga_beli']
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Harga Jual</span>

                                <strong class="text-success">

                                    <?= $rupiah(
                                        $row['harga_jual']
                                    ); ?>

                                </strong>

                            </div>

                            <div class="product-detail-row">

                                <span>Stok</span>

                                <strong>

                                    <?= (int) $row['stok']; ?> Pasang

                                </strong>

                            </div>

                        </div>

                    </div>

                    <!-- Deskripsi Produk -->

                    <div class="product-description">

                        <h5>

                            <i class="bi bi-card-text me-1"></i>

                            Deskripsi Produk

                        </h5>

                        <p>

                            <?= nl2br(
                                $esc(
                                    !empty($row['deskripsi'])
                                        ? $row['deskripsi']
                                        : 'Belum ada deskripsi produk.'
                                )
                            ); ?>

                        </p>

                    </div>

                </div>

                <!-- Footer Modal -->

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        <i class="bi bi-x-lg me-1"></i>

                        Tutup

                    </button>

                    <a href="index.php?page=halaman/produk/edit&id=<?= $idProduk; ?>"
                       class="btn btn-primary">

                        <i class="bi bi-pencil-square me-1"></i>

                        Edit Produk

                    </a>

                </div>

            </div>

        </div>

    </div>

<?php endforeach; ?>

<!-- =====================================
     DATATABLES
====================================== -->

<script src="https://cdn.datatables.net/3.1.5/js/dataTables.js"></script>

<script>

    if (typeof DataTable !== 'undefined') {

        new DataTable('#myTable', {

            pageLength: 10,

            order: [],

            autoWidth: false,

            columnDefs: [

                {
                    targets: [0, 1, 8],
                    orderable: false,
                    searchable: false
                }

            ],

            language: {

                search: "Cari Produk:",

                searchPlaceholder: "Nama atau kode produk...",

                lengthMenu: "Tampilkan _MENU_ data",

                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ produk",

                infoEmpty: "Belum ada data produk",

                infoFiltered: "(difilter dari _MAX_ produk)",

                zeroRecords: "Produk tidak ditemukan",

                emptyTable: "Belum ada data produk",

                paginate: {

                    first: "Pertama",

                    last: "Terakhir",

                    next: "Berikutnya",

                    previous: "Sebelumnya"

                }

            }

        });

    }

</script>