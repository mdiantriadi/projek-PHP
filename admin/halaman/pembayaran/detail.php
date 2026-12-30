<?php

require_once __DIR__ . "/../../auth.php";

if (!in_array(
    $_SESSION['level'] ?? '',
    ['Admin', 'Kasir'],
    true
)) {
    exit("Akses ditolak!");
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    echo '<div class="alert alert-danger m-3">
            ID pembayaran tidak valid!
          </div>';

    return;
}

// INFORMASI PEMBAYARAN

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pembayaran
     WHERE kd_pembayaran = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($stmt);

if (!$data) {

    echo '<div class="alert alert-warning m-3">
            Data pembayaran tidak ditemukan!
          </div>';

    return;
}

// INFORMASI PRODUK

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

        WHERE d.kd_pembayaran = ?";

$detail = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($detail, "i", $id);
mysqli_stmt_execute($detail);

$hasilDetail = mysqli_stmt_get_result($detail);

$dataDetail = mysqli_fetch_all(
    $hasilDetail,
    MYSQLI_ASSOC
);

mysqli_stmt_close($detail);

// PERHITUNGAN

$total = 0;
$totalQty = 0;

foreach ($dataDetail as $row) {

    $total += $row['harga_jual'] * $row['qty'];

    $totalQty += (int) $row['qty'];
}

$status = trim((string) $data['status']);

$lunas = $status === 'Lunas';

$menunggu = $status === 'Menunggu';

$invoice = trim((string) $data['invoice']);

$metode = trim(
    (string) ($data['metode_pembayaran'] ?? '')
);

$uangBayar = $data['uang_bayar'] ?? 0;

$kembalian = $data['kembalian'] ?? 0;

$tanggal = strtotime(
    (string) $data['tgl_bayar']
);

// FORMAT RUPIAH

$rupiah = static function ($nominal) {

    return 'Rp ' . number_format(
        $nominal,
        0,
        ',',
        '.'
    );
};

// ESCAPE OUTPUT

$esc = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

// FOTO PRODUK

$fotoProduk = static function ($produk) {

    $foto = basename(
        $produk['foto_produk'] ?? ''
    );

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

// STATUS PEMBAYARAN

if ($lunas) {

    $tema = 'success';
    $ikonStatus = 'check-lg';
    $judulStatus = 'Pembayaran Berhasil';
    $deskripsiStatus = 'Transaksi telah selesai dan tercatat.';
    $labelNominal = 'Total Pembayaran';

} elseif ($menunggu) {

    $tema = 'pending';
    $ikonStatus = 'clock';
    $judulStatus = 'Menunggu Pembayaran';
    $deskripsiStatus = 'Pembayaran belum diselesaikan.';
    $labelNominal = 'Total Tagihan';

} else {

    $tema = 'other';
    $ikonStatus = 'exclamation-lg';
    $judulStatus = $status ?: 'Status Belum Tercatat';
    $deskripsiStatus = 'Silakan periksa status transaksi.';
    $labelNominal = 'Total Transaksi';

}

// IKON METODE PEMBAYARAN

switch (strtolower($metode)) {

    case 'tunai':

        $ikonMetode = 'cash-stack';
        break;

    case 'transfer':

        $ikonMetode = 'bank';
        break;

    case 'qris':

        $ikonMetode = 'qr-code';
        break;

    default:

        $ikonMetode = 'credit-card';
        break;
}

?>

<style>

/* ======================================
   807 GARAGE - DETAIL PEMBAYARAN
====================================== */

.pd-page {
    --pd-text: var(--garage-text, #191e2d);
    --pd-muted: var(--garage-muted, #778197);
    --pd-card: var(--garage-card, #ffffff);
    --pd-border: var(--garage-border, #e7ebf3);
    --pd-bg: var(--garage-bg, #f4f6fa);

    max-width: 830px;
    margin: 0 auto;
    padding: 28px 0 35px;
}

/* NAVIGASI */

.pd-nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 24px;
}

.pd-back,
.pd-new {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 18px;
    border-radius: 13px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all .25s ease;
}

.pd-back {
    background: var(--pd-card);
    border: 1px solid var(--pd-border);
    color: var(--pd-text);
}

.pd-back:hover {
    background: #e7ebf3;
    color: #111318;
    transform: translateY(-2px);
}

.pd-new {
    background: #ffd43b;
    color: #111318;
}

.pd-new:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-2px);
}

.pd-heading {
    margin-bottom: 23px;
}

.pd-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--pd-text);
    margin: 0 0 7px;
}

.pd-heading p {
    font-size: 13px;
    color: var(--pd-muted);
    margin: 0;
}

/* KARTU UTAMA */

.pd-receipt {
    background: var(--pd-card);
    border-radius: 26px;
    border: 1px solid var(--pd-border);
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(27,39,65,.08);
}

/* HEADER PEMBAYARAN */

.pd-hero {
    position: relative;
    overflow: hidden;
    padding: 32px 30px 38px;
    text-align: center;
    background:
        radial-gradient(
            circle at 50% 30%,
            rgba(255,212,59,.08),
            transparent 50%
        ),
        linear-gradient(
            135deg,
            #111318,
            #1b202a,
            #303746
        );
}

.pd-hero::before {
    content: "807";
    position: absolute;
    right: -18px;
    top: 50%;
    transform: translateY(-50%) skew(-10deg);
    color: rgba(255,255,255,.035);
    font-size: 230px;
    font-weight: 900;
    letter-spacing: -15px;
    line-height: 1;
    pointer-events: none;
}

.pd-hero-content {
    position: relative;
    z-index: 1;
}

.pd-brand {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.7px;
    color: #ffffff;
    margin-bottom: 28px;
}

.pd-brand i {
    color: #ffd43b;
    font-size: 24px;
}

.pd-brand span {
    color: #ffd43b;
}

/* ICON STATUS */

.pd-status-wrap {
    width: 100px;
    height: 100px;
    margin: 0 auto 23px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    animation: pdAppear .5s ease;
}

.pd-status-icon {
    width: 76px;
    height: 76px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    font-size: 40px;
}

.pd-success .pd-status-wrap {
    background: rgba(16,185,129,.13);
    border: 1px solid rgba(16,185,129,.22);
}

.pd-success .pd-status-icon {
    background: #10b981;
    color: #ffffff;
    box-shadow: 0 0 30px rgba(16,185,129,.3);
}

.pd-pending .pd-status-wrap {
    background: rgba(255,212,59,.13);
    border: 1px solid rgba(255,212,59,.22);
}

.pd-pending .pd-status-icon {
    background: #ffd43b;
    color: #111318;
    box-shadow: 0 0 30px rgba(255,212,59,.25);
}

.pd-other .pd-status-wrap {
    background: rgba(251,113,133,.13);
}

.pd-other .pd-status-icon {
    background: #fb7185;
    color: #ffffff;
}

@keyframes pdAppear {

    from {
        opacity: 0;
        transform: scale(.7);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }

}

.pd-status-title {
    color: #ffffff;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -.5px;
    margin-bottom: 8px;
}

.pd-status-description {
    font-size: 13px;
    color: #bac3d3;
    margin-bottom: 25px;
}

.pd-amount-label {
    font-size: 12px;
    color: #bac3d3;
    margin-bottom: 5px;
}

.pd-amount {
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.5px;
    color: #ffd43b;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.pd-invoice-copy {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-top: 20px;
    padding: 10px 17px;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 12px;
    background: rgba(255,255,255,.07);
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
    overflow-wrap: anywhere;
}

.pd-invoice-copy:hover {
    background: rgba(255,212,59,.12);
    border-color: #ffd43b;
    color: #ffd43b;
}

.pd-invoice-copy.copied {
    color: #53e5ad;
    border-color: #53e5ad;
}

/* INFORMASI TRANSAKSI */

.pd-body {
    padding: 30px;
}

.pd-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 28px;
}

.pd-info {
    display: flex;
    align-items: center;
    gap: 12px;
    border-radius: 17px;
    padding: 16px;
    background: var(--pd-bg);
    min-width: 0;
}

.pd-info-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 13px;
    font-size: 20px;
}

.pd-blue {
    background: #dfeaff;
    color: #2454d8;
}

.pd-green {
    background: #d8f7eb;
    color: #00835d;
}

.pd-yellow {
    background: #fff2bf;
    color: #966000;
}

.pd-info-label {
    font-size: 11px;
    color: var(--pd-muted);
    margin-bottom: 5px;
}

.pd-info-value {
    font-size: 13px;
    font-weight: 800;
    color: var(--pd-text);
    overflow-wrap: anywhere;
}

/* PRODUK */

.pd-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 17px;
    font-weight: 800;
    letter-spacing: -.3px;
    color: var(--pd-text);
    margin-bottom: 20px;
}

.pd-section-title i {
    font-size: 19px;
}

.pd-product {
    display: flex;
    align-items: center;
    gap: 17px;
    padding: 17px 0;
    border-bottom: 1px dashed var(--pd-border);
}

.pd-product:first-child {
    padding-top: 0;
}

.pd-product-image {
    width: 95px;
    height: 82px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: #eff2f7;
    overflow: hidden;
}

.pd-product-image img {
    width: 100%;
    height: 100%;
    max-height: 82px;
    padding: 8px;
    object-fit: contain;
    transition: transform .25s ease;
}

.pd-product-image:hover img {
    transform: scale(1.08);
}

.pd-product-image i {
    color: #929db2;
    font-size: 28px;
}

.pd-product-info {
    flex: 1;
    min-width: 0;
}

.pd-product-code {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    background: #e1ebff;
    color: #2455d8;
    border-radius: 8px;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 7px;
}

.pd-product-name {
    color: var(--pd-text);
    font-size: 14px;
    font-weight: 800;
    line-height: 1.5;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}

.pd-product-spec {
    color: var(--pd-muted);
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 5px;
}

.pd-product-qty {
    color: var(--pd-muted);
    font-size: 12px;
}

.pd-product-price {
    color: var(--pd-text);
    font-weight: 800;
    font-size: 15px;
    white-space: nowrap;
}

.pd-separator {
    border: none;
    border-top: 1px dashed var(--pd-border);
    margin: 27px 0;
    opacity: 1;
}

/* RINGKASAN */

.pd-summary {
    margin-top: 28px;
}

.pd-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 17px;
    font-size: 13px;
    color: var(--pd-muted);
}

.pd-row strong {
    color: var(--pd-text);
    font-weight: 700;
    text-align: right;
}

.pd-row .pd-change {
    color: #00835d;
    font-weight: 800;
}

.pd-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    background: #fff2bf;
    border-radius: 17px;
    padding: 20px;
    margin-top: 22px;
}

.pd-total-label {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #946000;
    font-size: 14px;
    font-weight: 700;
}

.pd-total-number {
    color: #825300;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -.8px;
    overflow-wrap: anywhere;
}

/* NOTIFIKASI */

.pd-message {
    display: flex;
    align-items: flex-start;
    gap: 13px;
    border-radius: 16px;
    padding: 17px 19px;
    margin-top: 20px;
    font-size: 12px;
    line-height: 1.7;
}

.pd-message i {
    font-size: 20px;
    flex-shrink: 0;
}

.pd-message strong {
    display: block;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 3px;
}

.pd-message-success {
    background: #d8f7eb;
    color: #007951;
}

.pd-message-pending {
    background: #fff2bf;
    color: #895700;
}

.pd-message-other {
    background: #ffe2e8;
    color: #bd2441;
}

/* FOOTER */

.pd-footer {
    text-align: center;
    border-top: 1px dashed var(--pd-border);
    padding: 24px 20px;
    color: var(--pd-muted);
    font-size: 12px;
}

.pd-footer strong {
    display: block;
    color: var(--pd-text);
    font-size: 14px;
    margin-bottom: 5px;
}

.pd-footer-brand {
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 1px;
    margin-top: 12px;
}

/* TOMBOL BAWAH */

.pd-buttons {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-top: 22px;
}

.pd-buttons.single {
    grid-template-columns: 1fr;
}

.pd-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border-radius: 15px;
    padding: 16px 20px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all .25s ease;
}

.pd-button:hover {
    transform: translateY(-3px);
}

.pd-button-secondary {
    background: var(--pd-card);
    border: 1px solid var(--pd-border);
    color: var(--pd-text);
}

.pd-button-secondary:hover {
    background: #e9edf4;
    color: #111318;
}

.pd-button-primary {
    background: #ffd43b;
    color: #111318;
}

.pd-button-primary:hover {
    color: #111318;
    background: #ffca0a;
    box-shadow: 0 8px 20px rgba(255,196,0,.2);
}

/* DARK MODE */

[data-bs-theme="dark"] .pd-page {
    --pd-card: #1c2029;
    --pd-bg: #252b36;
    --pd-border: #343b49;
    --pd-text: #f4f6fb;
    --pd-muted: #adb6c7;
}

[data-bs-theme="dark"] .pd-row .pd-change {
    color: #53e5ad;
}

/* RESPONSIVE */

@media (max-width: 767px) {

    .pd-page {
        padding-top: 20px;
    }

    .pd-heading h1 {
        font-size: 24px;
    }

    .pd-hero {
        padding: 25px 18px 30px;
    }

    .pd-body {
        padding: 20px;
    }

    .pd-info-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .pd-info {
        padding: 14px;
    }

    .pd-status-title {
        font-size: 20px;
    }

    .pd-product {
        gap: 12px;
    }

    .pd-product-image {
        width: 74px;
        height: 70px;
    }

    .pd-product-image img {
        max-height: 70px;
    }

    .pd-product-name {
        font-size: 13px;
    }

    .pd-product-price {
        font-size: 13px;
    }

    .pd-total-number {
        font-size: 21px;
    }

    .pd-nav {
        gap: 10px;
    }

    .pd-back,
    .pd-new {
        padding: 11px 14px;
        font-size: 12px;
    }

}

@media (max-width: 480px) {

    .pd-product {
        display: grid;
        grid-template-columns: 70px 1fr;
    }

    .pd-product-price {
        grid-column: 2;
    }

    .pd-buttons {
        grid-template-columns: 1fr;
    }

    .pd-total {
        padding: 16px;
    }

    .pd-status-wrap {
        width: 86px;
        height: 86px;
    }

    .pd-status-icon {
        width: 65px;
        height: 65px;
        font-size: 33px;
    }

}

@media (prefers-reduced-motion: reduce) {

    .pd-page * {
        animation: none !important;
        transition: none !important;
        transform: none !important;
    }

}

</style>

<div class="app-content">

    <div class="container-fluid">

        <div class="pd-page">

            <!-- NAVIGASI -->

            <div class="pd-nav">

                <a href="index.php?page=halaman/pembayaran/tampil"
                   class="pd-back">

                    <i class="bi bi-arrow-left"></i>

                    Riwayat Pembayaran

                </a>

                <a href="index.php?page=halaman/transaksi/tambah"
                   class="pd-new">

                    <i class="bi bi-cart-plus"></i>

                    Transaksi Baru

                </a>

            </div>

            <!-- JUDUL -->

            <div class="pd-heading">

                <h1>Detail Pembayaran</h1>

                <p>
                    Informasi pembayaran dan rincian pembelian.
                </p>

            </div>

            <!-- KARTU PEMBAYARAN -->

            <div class="pd-receipt">

                <!-- STATUS PEMBAYARAN -->

                <div class="pd-hero pd-<?= $tema; ?>">

                    <div class="pd-hero-content">

                        <div class="pd-brand">

                            <i class="bi bi-shop-window"></i>

                            <div>

                                <span>807</span> GARAGE

                            </div>

                        </div>

                        <div class="pd-status-wrap">

                            <div class="pd-status-icon">

                                <i class="bi bi-<?= $ikonStatus; ?>"></i>

                            </div>

                        </div>

                        <div class="pd-status-title">

                            <?= $esc($judulStatus); ?>

                        </div>

                        <div class="pd-status-description">

                            <?= $esc($deskripsiStatus); ?>

                        </div>

                        <div class="pd-amount-label">

                            <?= $esc($labelNominal); ?>

                        </div>

                        <div class="pd-amount">

                            <?= $rupiah($total); ?>

                        </div>

                        <!-- SALIN INVOICE -->

                        <?php if ($invoice !== '') { ?>

                            <button type="button"
                                    class="pd-invoice-copy"
                                    id="copyInvoice"
                                    data-invoice="<?= $esc($invoice); ?>"
                                    title="Salin nomor invoice">

                                <i class="bi bi-receipt"></i>

                                <span id="invoiceText"
                                      aria-live="polite">

                                    <?= $esc($invoice); ?>

                                </span>

                                <i class="bi bi-copy"
                                   id="copyIcon"></i>

                            </button>

                        <?php } ?>

                    </div>

                </div>

                <!-- BODY -->

                <div class="pd-body">

                    <!-- INFORMASI TRANSAKSI -->

                    <div class="pd-info-grid">

                        <div class="pd-info">

                            <div class="pd-info-icon pd-blue">

                                <i class="bi bi-receipt"></i>

                            </div>

                            <div>

                                <div class="pd-info-label">
                                    ID Pembayaran
                                </div>

                                <div class="pd-info-value">
                                    #<?= $id; ?>
                                </div>

                            </div>

                        </div>

                        <div class="pd-info">

                            <div class="pd-info-icon pd-green">

                                <i class="bi bi-<?= $ikonMetode; ?>"></i>

                            </div>

                            <div>

                                <div class="pd-info-label">
                                    Metode Pembayaran
                                </div>

                                <div class="pd-info-value">

                                    <?= $esc(
                                        $metode ?: 'Belum tercatat'
                                    ); ?>

                                </div>

                            </div>

                        </div>

                        <div class="pd-info">

                            <div class="pd-info-icon pd-yellow">

                                <i class="bi bi-calendar3"></i>

                            </div>

                            <div>

                                <div class="pd-info-label">
                                    Tanggal Transaksi
                                </div>

                                <div class="pd-info-value">

                                    <?= $tanggal !== false
                                        ? date('d-m-Y', $tanggal)
                                        : '-'; ?>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- PRODUK -->

                    <div class="pd-section-title">

                        <i class="bi bi-bag"></i>

                        Rincian Pembelian

                    </div>

                    <div>

                        <?php if (empty($dataDetail)) { ?>

                            <div class="alert alert-warning">

                                Rincian produk tidak ditemukan.

                            </div>

                        <?php } ?>

                        <?php foreach ($dataDetail as $item) {

                            $foto = $fotoProduk($item);

                            $subtotal =
                                $item['harga_jual'] * $item['qty'];

                        ?>

                            <div class="pd-product">

                                <!-- FOTO PRODUK -->

                                <div class="pd-product-image">

                                    <?php if ($foto) { ?>

                                        <img src="<?= $esc($foto); ?>"
                                             alt="<?= $esc($item['nm_produk'] ?? 'Produk'); ?>">

                                    <?php } else { ?>

                                        <i class="bi bi-image"></i>

                                    <?php } ?>

                                </div>

                                <!-- INFORMASI PRODUK -->

                                <div class="pd-product-info">

                                    <span class="pd-product-code">

                                        <?= $esc(
                                            $item['kode_produk'] ?? '-'
                                        ); ?>

                                    </span>

                                    <div class="pd-product-name">

                                        <?= $esc(
                                            $item['nm_produk']
                                            ?? 'Produk tidak ditemukan'
                                        ); ?>

                                    </div>

                                    <div class="pd-product-spec">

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

                                    </div>

                                    <div class="pd-product-qty">

                                        <?= (int) $item['qty']; ?>

                                        ×

                                        <?= $rupiah(
                                            $item['harga_jual']
                                        ); ?>

                                    </div>

                                </div>

                                <!-- SUBTOTAL -->

                                <div class="pd-product-price">

                                    <?= $rupiah($subtotal); ?>

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                    <!-- RINGKASAN PEMBAYARAN -->

                    <div class="pd-summary">

                        <div class="pd-section-title">

                            <i class="bi bi-wallet2"></i>

                            Ringkasan Pembayaran

                        </div>

                        <div class="pd-row">

                            <span>Jumlah Barang</span>

                            <strong>

                                <?= $totalQty; ?> Pasang

                            </strong>

                        </div>

                        <div class="pd-row">

                            <span>Total Belanja</span>

                            <strong>

                                <?= $rupiah($total); ?>

                            </strong>

                        </div>

                        <div class="pd-row">

                            <span>Metode Pembayaran</span>

                            <strong>

                                <?= $esc(
                                    $metode ?: 'Belum tercatat'
                                ); ?>

                            </strong>

                        </div>

                        <?php if ($lunas) { ?>

                            <hr class="pd-separator">

                            <div class="pd-row">

                                <span>Uang Pembayaran</span>

                                <strong>

                                    <?= $uangBayar > 0
                                        ? $rupiah($uangBayar)
                                        : 'Belum tercatat'; ?>

                                </strong>

                            </div>

                            <?php if (
                                strtolower($metode) === 'tunai'
                            ) { ?>

                                <div class="pd-row">

                                    <span>Kembalian</span>

                                    <strong class="pd-change">

                                        <?= $uangBayar > 0
                                            ? $rupiah($kembalian)
                                            : '-'; ?>

                                    </strong>

                                </div>

                            <?php } ?>

                        <?php } ?>

                        <!-- TOTAL -->

                        <div class="pd-total">

                            <div class="pd-total-label">

                                <i class="bi bi-wallet2"></i>

                                <?= $esc($labelNominal); ?>

                            </div>

                            <div class="pd-total-number">

                                <?= $rupiah($total); ?>

                            </div>

                        </div>

                        <!-- NOTIFIKASI -->

                        <?php if ($lunas) { ?>

                            <div class="pd-message pd-message-success">

                                <i class="bi bi-check-circle-fill"></i>

                                <div>

                                    <strong>
                                        Pembayaran Lunas
                                    </strong>

                                    Pembayaran telah tercatat.
                                    Nota pembelian dapat dicetak.

                                </div>

                            </div>

                        <?php } elseif ($menunggu) { ?>

                            <div class="pd-message pd-message-pending">

                                <i class="bi bi-hourglass-split"></i>

                                <div>

                                    <strong>
                                        Menunggu Pembayaran
                                    </strong>

                                    Transaksi ini belum lunas dan
                                    belum masuk ke total pendapatan.

                                </div>

                            </div>

                        <?php } else { ?>

                            <div class="pd-message pd-message-other">

                                <i class="bi bi-exclamation-circle"></i>

                                <div>

                                    <strong>

                                        <?= $esc($judulStatus); ?>

                                    </strong>

                                    Silakan periksa kembali
                                    informasi pembayaran.

                                </div>

                            </div>

                        <?php } ?>

                    </div>

                </div>

                <!-- FOOTER -->

                <div class="pd-footer">

                    <strong>807 GARAGE</strong>

                    <?php if ($lunas) { ?>

                        Terima kasih telah berbelanja di 807 Garage.

                    <?php } else { ?>

                        Informasi transaksi penjualan 807 Garage.

                    <?php } ?>

                    <div class="pd-footer-brand">

                        EVERY STEP STARTS HERE.

                    </div>

                </div>

            </div>

            <!-- TOMBOL BAWAH -->

            <div class="pd-buttons <?= !$lunas ? 'single' : ''; ?>">

                <a href="index.php?page=halaman/pembayaran/tampil"
                   class="pd-button pd-button-secondary">

                    <i class="bi bi-arrow-left"></i>

                    Kembali

                </a>

                <?php if ($lunas) { ?>

                    <a href="halaman/transaksi/cetak.php?id=<?= $id; ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="pd-button pd-button-primary">

                        <i class="bi bi-printer"></i>

                        Cetak Nota

                    </a>

                <?php } ?>

            </div>

        </div>

    </div>

</div>

<script>

(function () {

    const button = document.getElementById('copyInvoice');

    if (!button) {
        return;
    }

    const invoiceText =
        document.getElementById('invoiceText');

    const icon =
        document.getElementById('copyIcon');

    const invoice = button.dataset.invoice;

    let timer;

    button.addEventListener('click', async function () {

        try {

            await navigator.clipboard.writeText(invoice);

            button.classList.add('copied');

            invoiceText.textContent = 'Invoice tersalin!';

            icon.className = 'bi bi-check-lg';

            clearTimeout(timer);

            timer = setTimeout(function () {

                button.classList.remove('copied');

                invoiceText.textContent = invoice;

                icon.className = 'bi bi-copy';

            }, 1800);

        } catch (error) {

            window.prompt(
                'Salin nomor invoice dengan Ctrl + C',
                invoice
            );

        }

    });

})();

</script>