<?php

require_once __DIR__ . "/../../auth.php";

if (!in_array(
    $_SESSION['level'] ?? '',
    ['Admin', 'Kasir'],
    true
)) {
    echo '<div class="alert alert-danger m-3">
            Akses ditolak.
          </div>';
    return;
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    echo '<div class="alert alert-danger m-3">
            ID transaksi tidak valid!
          </div>';

    return;
}

// Mengambil data pembayaran

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pembayaran
     WHERE kd_pembayaran = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$data = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data) {

    echo '<div class="alert alert-warning m-3">
            Transaksi tidak ditemukan!
          </div>';

    return;
}

// Mengambil detail produk

$sql = "SELECT
            d.*,
            p.kode_produk,
            p.nm_produk,
            b.nm_brand,
            u.nm_ukuran,
            w.nm_warna,
            f.path AS foto_produk

        FROM detail_pembayaran d

        LEFT JOIN produk p
            ON d.kd_produk = p.kd_produk

        LEFT JOIN brand b
            ON p.kd_brand = b.kd_brand

        LEFT JOIN ukuran u
            ON p.kd_ukuran = u.kd_ukuran

        LEFT JOIN warna w
            ON p.kd_warna = w.kd_warna

        LEFT JOIN foto f
            ON p.kd_foto = f.kd_foto

        WHERE d.kd_pembayaran = ?

        ORDER BY d.kd_detail_pembayaran ASC";

$detail = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($detail, "i", $id);

mysqli_stmt_execute($detail);

$items = mysqli_fetch_all(
    mysqli_stmt_get_result($detail),
    MYSQLI_ASSOC
);

mysqli_stmt_close($detail);

// Format rupiah

$rupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

// Mengamankan output

$esc = static function ($teks) {

    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Menghitung total

$total = 0;
$totalQty = 0;

foreach ($items as $item) {

    $total += $item['harga_jual'] * $item['qty'];

    $totalQty += $item['qty'];
}

// Mengambil foto produk

$fotoProduk = static function ($produk) {

    $foto = basename($produk['foto_produk'] ?? '');

    $lokasi = 'uploads/produk/' . $foto;

    if (
        $foto !== '' &&
        is_file(__DIR__ . '/../../' . $lokasi)
    ) {
        return 'uploads/produk/' . rawurlencode($foto);
    }

    $kode = strtoupper(
        trim($produk['kode_produk'] ?? '')
    );

    $daftarFoto = [
        'PRD001' => '701.png',
        'PRD002' => '702.png'
    ];

    if (isset($daftarFoto[$kode])) {

        $path = 'assets/img/' . $daftarFoto[$kode];

        if (is_file(__DIR__ . '/../../' . $path)) {
            return $path;
        }
    }

    return null;
};

// Informasi pembayaran

$status = $data['status'] ?? '-';

$lunas = $status === 'Lunas';

$menunggu = $status === 'Menunggu';

$uangBayar = (float) ($data['uang_bayar'] ?? 0);

$kembalian = (float) ($data['kembalian'] ?? 0);

?>

<style>

    /* =====================================
       807 GARAGE - DETAIL TRANSAKSI
    ===================================== */

    .invoice-wrapper {
        padding: 26px 34px 35px;
        max-width: 1350px;
        margin: auto;
    }

    .invoice-navigation {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }

    .invoice-navigation-right {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .invoice-heading {
        margin-bottom: 25px;
    }

    .invoice-heading h1 {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -1px;
        color: var(--garage-text);
        margin-bottom: 8px;
    }

    .invoice-heading p {
        font-size: 13px;
        color: var(--garage-muted);
        margin: 0;
    }

    /* BANNER */

    .invoice-hero {
        position: relative;
        isolation: isolate;
        overflow: hidden;

        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 25px;

        padding: 35px 40px;

        border-radius: 24px;

        background: linear-gradient(
            120deg,
            #111318,
            #202530,
            #303744
        );

        color: #FFFFFF;

        margin-bottom: 24px;

        box-shadow: 0 12px 30px rgba(0,0,0,0.10);
    }

    .invoice-watermark {
        position: absolute;
        right: 26%;
        top: 50%;

        transform: translateY(-50%) skew(-10deg);

        font-size: 200px;
        font-weight: 800;
        letter-spacing: -14px;

        color: rgba(255,255,255,0.04);

        pointer-events: none;
        user-select: none;
        z-index: -1;
    }

    .invoice-brand {
        display: flex;
        align-items: center;
        gap: 10px;

        font-size: 26px;
        font-weight: 800;
        letter-spacing: -1px;

        margin-bottom: 15px;
    }

    .invoice-brand i,
    .invoice-brand span {
        color: #FFD43B;
    }

    .invoice-number {
        color: #FFD43B;
        font-size: 20px;
        font-weight: 800;
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }

    .invoice-date {
        font-size: 13px;
        color: #BFC6D2;
    }

    .invoice-hero-right {
        text-align: right;
    }

    .invoice-hero-right small {
        display: block;
        color: #BFC6D2;
        font-size: 13px;
        margin-bottom: 7px;
    }

    .invoice-hero-right h2 {
        color: #FFFFFF;
        font-size: 32px;
        font-weight: 800;
        letter-spacing: -1px;
        margin-bottom: 15px;
    }

    .invoice-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;

        padding: 9px 16px;

        border-radius: 30px;

        font-size: 12px;
        font-weight: 800;
    }

    .invoice-paid {
        background: #D9F7EA;
        color: #087A52;
    }

    .invoice-pending {
        background: #FFF1BF;
        color: #936000;
    }

    .invoice-cancel {
        background: #FFE2E8;
        color: #B91C40;
    }

    /* INFORMASI TRANSAKSI */

    .invoice-info {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin-bottom: 24px;
    }

    .invoice-info-item {
        display: flex;
        align-items: center;
        gap: 15px;

        background: var(--garage-card);
        border: 1px solid var(--garage-border);

        border-radius: 18px;

        padding: 20px;

        box-shadow: var(--garage-shadow);
    }

    .invoice-info-icon {
        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        width: 50px;
        height: 50px;

        border-radius: 15px;
        font-size: 23px;
    }

    .invoice-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .invoice-green {
        background: #D9F7EA;
        color: #087A52;
    }

    .invoice-yellow {
        background: #FFF1BF;
        color: #936000;
    }

    .invoice-info-item small {
        display: block;
        color: var(--garage-muted);
        font-size: 12px;
        margin-bottom: 5px;
    }

    .invoice-info-item strong {
        font-size: 15px;
        font-weight: 800;
        color: var(--garage-text);
    }

    /* DAFTAR PRODUK */

    .invoice-layout {
        display: grid;

        grid-template-columns:
            minmax(0, 1.5fr)
            minmax(300px, 1fr);

        align-items: start;
        gap: 22px;
    }

    .invoice-panel {
        background: var(--garage-card);
        border: 1px solid var(--garage-border);

        border-radius: 22px;

        padding: 24px;

        box-shadow: var(--garage-shadow);

        min-width: 0;
    }

    .invoice-panel h3 {
        color: var(--garage-text);

        font-size: 17px;
        font-weight: 800;

        margin-bottom: 22px;
    }

    .invoice-product {
        display: flex;
        align-items: center;
        gap: 17px;

        padding: 18px 0;

        border-bottom: 1px dashed var(--garage-border);
    }

    .invoice-product:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .invoice-product-image {
        width: 95px;
        height: 85px;

        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        background: #F0F2F7;

        color: #8991A3;

        border-radius: 16px;

        overflow: hidden;
        font-size: 28px;
    }

    .invoice-product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 6px;
    }

    .invoice-product-info {
        flex: 1;
        min-width: 0;
    }

    .invoice-product-code {
        display: inline-block;

        background: #DFEAFF;
        color: #2758C6;

        padding: 5px 9px;

        border-radius: 8px;
        font-size: 10px;
        font-weight: 700;

        margin-bottom: 8px;
    }

    .invoice-product-info h4 {
        font-size: 14px;
        font-weight: 800;

        color: var(--garage-text);

        margin-bottom: 6px;
        overflow-wrap: anywhere;
    }

    .invoice-product-info p {
        color: var(--garage-muted);

        font-size: 12px;
        line-height: 1.6;

        margin-bottom: 5px;
    }

    .invoice-product-price {
        text-align: right;
        color: var(--garage-text);
        font-weight: 800;
        font-size: 14px;
        white-space: nowrap;
    }

    /* RINGKASAN PEMBAYARAN */

    .invoice-summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 12px;

        margin-bottom: 18px;

        font-size: 13px;

        color: var(--garage-muted);
    }

    .invoice-summary-row strong {
        color: var(--garage-text);
        font-weight: 700;
        text-align: right;
    }

    .invoice-divider {
        border-top: 1px dashed var(--garage-border);
        margin: 20px 0;
    }

    .invoice-total {
        background: #FFF1BF;

        color: #805500;

        padding: 18px;

        border-radius: 15px;

        margin-top: 18px;
    }

    .invoice-total small {
        display: block;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .invoice-total h2 {
        font-size: 25px;
        font-weight: 800;
        letter-spacing: -0.8px;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .invoice-message {
        display: flex;
        align-items: center;
        gap: 12px;

        margin-top: 20px;

        padding: 15px 17px;

        border-radius: 14px;

        font-size: 12px;
        font-weight: 600;
        line-height: 1.6;
    }

    .invoice-message i {
        font-size: 19px;
    }

    .invoice-print {
        width: 100%;

        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;

        background: #FFD43B;

        color: #111318;

        font-size: 14px;
        font-weight: 800;

        padding: 15px;

        margin-top: 20px;

        border-radius: 14px;

        text-decoration: none;

        transition: all 0.25s ease;
    }

    .invoice-print:hover {
        background: #FFCA13;
        color: #111318;
        transform: translateY(-3px);

        box-shadow:
            0 8px 22px rgba(255,212,59,0.25);
    }

    @media (max-width: 1050px) {

        .invoice-layout {
            grid-template-columns: 1fr;
        }

        .invoice-info {
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
        }
    }

    @media (max-width: 768px) {

        .invoice-wrapper {
            padding: 16px;
        }

        .invoice-hero {
            padding: 25px;
        }

        .invoice-hero-right {
            text-align: left;
        }

        .invoice-hero-right h2 {
            font-size: 27px;
        }

        .invoice-info {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .invoice-panel {
            padding: 18px;
        }

        .invoice-product {
            flex-wrap: wrap;
            gap: 12px;
        }

        .invoice-product-image {
            width: 75px;
            height: 70px;
        }

        .invoice-product-price {
            width: 100%;
        }
    }

</style>

<div class="invoice-wrapper">

    <!-- NAVIGASI -->

    <div class="invoice-navigation">

        <a href="index.php?page=halaman/transaksi/tampil"
           class="btn btn-secondary">

            <i class="bi bi-arrow-left me-1"></i>

            Riwayat Transaksi

        </a>

        <div class="invoice-navigation-right">

            <a href="index.php?page=halaman/transaksi/tambah"
               class="btn btn-primary">

                <i class="bi bi-cart-plus me-1"></i>

                Transaksi Baru

            </a>

        </div>

    </div>

    <!-- JUDUL -->

    <div class="invoice-heading">

        <h1>Detail Transaksi</h1>

        <p>
            Informasi pembelian dan pembayaran pelanggan.
        </p>

    </div>

    <!-- BANNER INVOICE -->

    <div class="invoice-hero">

        <div class="invoice-watermark">
            807
        </div>

        <div>

            <div class="invoice-brand">

                <i class="bi bi-shop"></i>

                <div>
                    <span>807</span> GARAGE
                </div>

            </div>

            <div class="invoice-number">

                <?= $esc($data['invoice']); ?>

            </div>

            <div class="invoice-date">

                <i class="bi bi-calendar3 me-1"></i>

                <?= !empty($data['tgl_bayar'])
                    ? date(
                        'd-m-Y',
                        strtotime($data['tgl_bayar'])
                    )
                    : '-'; ?>

            </div>

        </div>

        <div class="invoice-hero-right">

            <small>Total Belanja</small>

            <h2><?= $rupiah($total); ?></h2>

            <span class="invoice-status
                <?= $lunas
                    ? 'invoice-paid'
                    : ($menunggu
                        ? 'invoice-pending'
                        : 'invoice-cancel'); ?>">

                <i class="bi <?= $lunas
                    ? 'bi-check-circle-fill'
                    : ($menunggu
                        ? 'bi-clock-fill'
                        : 'bi-x-circle-fill'); ?>">
                </i>

                <?= $esc(strtoupper($status)); ?>

            </span>

        </div>

    </div>

    <!-- INFORMASI TRANSAKSI -->

    <div class="invoice-info">

        <div class="invoice-info-item">

            <div class="invoice-info-icon invoice-blue">

                <i class="bi bi-receipt"></i>

            </div>

            <div>

                <small>ID Transaksi</small>

                <strong>#<?= $id; ?></strong>

            </div>

        </div>

        <div class="invoice-info-item">

            <div class="invoice-info-icon invoice-green">

                <i class="bi bi-credit-card"></i>

            </div>

            <div>

                <small>Metode Pembayaran</small>

                <strong>

                    <?= $esc(
                        $data['metode_pembayaran'] ?? '-'
                    ); ?>

                </strong>

            </div>

        </div>

        <div class="invoice-info-item">

            <div class="invoice-info-icon invoice-yellow">

                <i class="bi bi-bag-check"></i>

            </div>

            <div>

                <small>Jumlah Produk</small>

                <strong>

                    <?= (int) $totalQty; ?> Pasang

                </strong>

            </div>

        </div>

    </div>

    <!-- DAFTAR PEMBELIAN -->

    <div class="invoice-layout">

        <div class="invoice-panel">

            <h3>

                <i class="bi bi-bag me-2"></i>

                Produk yang Dibeli

            </h3>

            <?php if (empty($items)): ?>

                <div class="alert alert-warning">

                    Detail produk tidak tersedia.

                </div>

            <?php endif; ?>

            <?php foreach ($items as $item): ?>

                <?php

                $foto = $fotoProduk($item);

                $subtotal =
                    $item['harga_jual'] * $item['qty'];

                ?>

                <div class="invoice-product">

                    <div class="invoice-product-image">

                        <?php if ($foto): ?>

                            <img src="<?= $esc($foto); ?>"
                                 alt="<?= $esc(
                                     $item['nm_produk']
                                 ); ?>">

                        <?php else: ?>

                            <i class="bi bi-image"></i>

                        <?php endif; ?>

                    </div>

                    <div class="invoice-product-info">

                        <span class="invoice-product-code">

                            <?= $esc(
                                $item['kode_produk'] ?? '-'
                            ); ?>

                        </span>

                        <h4>

                            <?= $esc(
                                $item['nm_produk']
                                ?? 'Produk tidak ditemukan'
                            ); ?>

                        </h4>

                        <p>

                            <?= $esc(
                                $item['nm_brand'] ?? '-'
                            ); ?>

                            • EU

                            <?= $esc(
                                $item['nm_ukuran'] ?? '-'
                            ); ?>

                            •

                            <?= $esc(
                                $item['nm_warna'] ?? '-'
                            ); ?>

                        </p>

                        <p>

                            <?= (int) $item['qty']; ?>

                            ×

                            <?= $rupiah(
                                $item['harga_jual']
                            ); ?>

                        </p>

                    </div>

                    <div class="invoice-product-price">

                        <?= $rupiah($subtotal); ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- RINGKASAN PEMBAYARAN -->

        <div class="invoice-panel">

            <h3>

                <i class="bi bi-wallet2 me-2"></i>

                Ringkasan Pembayaran

            </h3>

            <div class="invoice-summary-row">

                <span>Jumlah Barang</span>

                <strong>

                    <?= (int) $totalQty; ?> Pasang

                </strong>

            </div>

            <div class="invoice-summary-row">

                <span>Total Belanja</span>

                <strong>

                    <?= $rupiah($total); ?>

                </strong>

            </div>

            <div class="invoice-divider"></div>

            <div class="invoice-summary-row">

                <span>Uang Pembayaran</span>

                <strong>

                    <?= $uangBayar > 0
                        ? $rupiah($uangBayar)
                        : '-'; ?>

                </strong>

            </div>

            <div class="invoice-summary-row">

                <span>Kembalian</span>

                <strong class="text-success">

                    <?= $uangBayar > 0
                        ? $rupiah($kembalian)
                        : '-'; ?>

                </strong>

            </div>

            <div class="invoice-total">

                <small>Total Tagihan</small>

                <h2><?= $rupiah($total); ?></h2>

            </div>

            <?php if ($lunas): ?>

                <div class="invoice-message invoice-paid">

                    <i class="bi bi-check-circle-fill"></i>

                    Pembayaran berhasil diselesaikan.

                </div>

            <?php elseif ($menunggu): ?>

                <div class="invoice-message invoice-pending">

                    <i class="bi bi-clock-fill"></i>

                    Menunggu pembayaran pelanggan.

                </div>

            <?php else: ?>

                <div class="invoice-message invoice-cancel">

                    <i class="bi bi-exclamation-circle-fill"></i>

                    Status transaksi <?= $esc($status); ?>.

                </div>

            <?php endif; ?>

            <!-- Tombol Cetak -->

            <a href="halaman/transaksi/cetak.php?id=<?= $id; ?>"
               target="_blank"
               rel="noopener"
               class="invoice-print">

                <i class="bi bi-printer"></i>

                Cetak Nota

            </a>

        </div>

    </div>

</div>