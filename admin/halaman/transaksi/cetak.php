<?php

require_once __DIR__ . "/../../auth.php";

if (!in_array(
    $_SESSION['level'] ?? '',
    ['Admin', 'Kasir'],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak!");
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    exit("ID transaksi tidak valid!");
}

// Data pembayaran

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
    exit("Transaksi tidak ditemukan!");
}

// Detail pembelian

$detail = mysqli_prepare(
    $conn,
    "SELECT
        d.*,
        p.nm_produk,
        p.kode_produk,
        u.nm_ukuran,
        w.nm_warna

    FROM detail_pembayaran d

    LEFT JOIN produk p
        ON d.kd_produk = p.kd_produk

    LEFT JOIN ukuran u
        ON p.kd_ukuran = u.kd_ukuran

    LEFT JOIN warna w
        ON p.kd_warna = w.kd_warna

    WHERE d.kd_pembayaran = ?

    ORDER BY d.kd_detail_pembayaran ASC"
);

mysqli_stmt_bind_param($detail, "i", $id);

mysqli_stmt_execute($detail);

$items = mysqli_fetch_all(
    mysqli_stmt_get_result($detail),
    MYSQLI_ASSOC
);

mysqli_stmt_close($detail);

// Total transaksi

$total = 0;
$totalQty = 0;

foreach ($items as $item) {

    $total += $item['harga_jual'] * $item['qty'];

    $totalQty += $item['qty'];
}

$uangBayar = (float) ($data['uang_bayar'] ?? 0);

$kembalian = (float) ($data['kembalian'] ?? 0);

$status = $data['status'] ?? '-';

$rupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

$esc = static function ($teks) {

    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Nota <?= $esc($data['invoice']); ?> | 807 Garage
    </title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;

            background: #F3F5F9;
            color: #191D29;

            padding: 35px 16px;

            min-height: 100vh;
        }

        .receipt-container {
            max-width: 440px;
            margin: auto;
        }

        .receipt {
            background: #FFFFFF;

            border-radius: 25px;

            overflow: hidden;

            box-shadow:
                0 15px 50px rgba(20,30,50,0.10);
        }

        /* HEADER STRUK */

        .receipt-header {
            position: relative;
            overflow: hidden;

            background: linear-gradient(
                130deg,
                #111318,
                #292E3B
            );

            padding: 30px 24px;

            text-align: center;

            color: #FFFFFF;
        }

        .receipt-logo {
            width: 55px;
            height: 55px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #FFD43B;

            color: #111318;

            font-size: 27px;

            border-radius: 17px;

            margin: 0 auto 13px;
        }

        .receipt-header h1 {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;

            margin-bottom: 7px;
        }

        .receipt-header h1 span {
            color: #FFD43B;
        }

        .receipt-header p {
            color: #CBD0DB;

            font-size: 11px;
            font-weight: 600;

            letter-spacing: 2px;
        }

        /* STATUS */

        .receipt-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            margin-top: 18px;

            padding: 8px 16px;

            font-size: 11px;
            font-weight: 800;

            border-radius: 30px;
        }

        .paid {
            background: #D9F7EA;
            color: #087A52;
        }

        .pending {
            background: #FFF1BF;
            color: #936000;
        }

        .other {
            background: #FFE2E8;
            color: #B91C40;
        }

        /* ISI STRUK */

        .receipt-body {
            padding: 25px;
        }

        .receipt-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;

            gap: 15px;

            font-size: 12px;

            line-height: 1.6;

            margin-bottom: 11px;
        }

        .receipt-row span {
            color: #737B8C;
        }

        .receipt-row strong {
            font-weight: 700;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .receipt-divider {
            border-top: 1.5px dashed #D9DDE5;
            margin: 20px 0;
        }

        .receipt-title {
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 18px;
        }

        /* PRODUK */

        .receipt-product {
            margin-bottom: 19px;

            break-inside: avoid;
        }

        .receipt-product-name {
            font-size: 13px;
            font-weight: 800;

            margin-bottom: 6px;

            line-height: 1.5;
        }

        .receipt-product-spec {
            color: #737B8C;

            font-size: 11px;

            margin-bottom: 6px;
        }

        .receipt-product-price {
            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 10px;

            font-size: 12px;

            color: #737B8C;
        }

        .receipt-product-price strong {
            color: #191D29;
            font-weight: 800;
        }

        /* TOTAL */

        .receipt-total {
            background: #FFF3C4;

            color: #805500;

            border-radius: 15px;

            padding: 18px;

            margin-bottom: 20px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            flex-wrap: wrap;

            gap: 8px;

            break-inside: avoid;
        }

        .receipt-total span {
            font-size: 13px;
            font-weight: 700;
        }

        .receipt-total strong {
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .receipt-change {
            color: #087A52;
        }

        /* FOOTER */

        .receipt-footer {
            text-align: center;

            padding-top: 5px;
        }

        .receipt-footer h3 {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 9px;
        }

        .receipt-footer p {
            color: #737B8C;

            font-size: 12px;

            line-height: 1.7;
        }

        .receipt-slogan {
            margin-top: 18px;

            font-size: 12px;
            font-weight: 800;

            letter-spacing: 0.5px;
        }

        /* TOMBOL CETAK */

        .receipt-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .receipt-actions button,
        .receipt-actions a {
            flex: 1;

            display: flex;
            align-items: center;
            justify-content: center;

            gap: 8px;

            padding: 15px;

            border: none;

            border-radius: 14px;

            font-family: inherit;

            font-size: 13px;
            font-weight: 800;

            text-decoration: none;

            cursor: pointer;

            transition: all 0.25s ease;
        }

        .btn-print {
            background: #FFD43B;
            color: #111318;
        }

        .btn-print:hover {
            background: #FFCA13;
            transform: translateY(-3px);
        }

        .btn-back {
            background: #FFFFFF;
            color: #191D29;
        }

        .btn-back:hover {
            background: #E5E7EB;
        }

        /* =====================================
           MODE CETAK THERMAL
        ===================================== */

        @media print {

            @page {
                margin: 3mm;
            }

            * {
                background: transparent !important;
                color: #000000 !important;
                box-shadow: none !important;
            }

            body {
                padding: 0;
                margin: 0;

                min-height: auto;

                font-family: 'Courier New', monospace;

                font-size: 11px;
            }

            .receipt-container {
                width: 100%;
                max-width: 72mm;

                margin: 0 auto;
            }

            .receipt {
                border-radius: 0;
                overflow: visible;
            }

            .receipt-actions,
            .receipt-logo,
            .receipt-status i {
                display: none !important;
            }

            .receipt-header {
                padding: 5px 0 10px;

                border-bottom: 1px dashed #000000;
            }

            .receipt-header h1 {
                font-size: 20px;
                letter-spacing: 0;
            }

            .receipt-header p {
                font-size: 11px;
                letter-spacing: 1px;
            }

            .receipt-status {
                padding: 4px 8px;
                margin-top: 8px;

                font-size: 11px;

                border: 1px solid #000000;
                border-radius: 0;
            }

            .receipt-body {
                padding: 10px 0;
            }

            .receipt-row {
                font-size: 11px;
                gap: 6px;
                margin-bottom: 5px;
            }

            .receipt-divider {
                margin: 10px 0;
                border-top: 1px dashed #000000;
            }

            .receipt-title {
                font-size: 12px;
                margin-bottom: 10px;
            }

            .receipt-product {
                margin-bottom: 10px;
            }

            .receipt-product-name {
                font-size: 11px;
                margin-bottom: 3px;
            }

            .receipt-product-spec {
                font-size: 10px;
                margin-bottom: 3px;
            }

            .receipt-product-price {
                font-size: 11px;
            }

            .receipt-total {
                padding: 5px 0;
                margin-bottom: 8px;
            }

            .receipt-total span,
            .receipt-total strong {
                font-size: 13px;
                letter-spacing: 0;
            }

            .receipt-footer h3 {
                font-size: 13px;
            }

            .receipt-footer p,
            .receipt-slogan {
                font-size: 10px;
            }

            .receipt-slogan {
                margin-top: 10px;
            }
        }

    </style>

</head>

<body>

    <main class="receipt-container">

        <div class="receipt">

            <!-- HEADER -->

            <div class="receipt-header">

                <div class="receipt-logo">

                    <i class="bi bi-shop"></i>

                </div>

                <h1>

                    <span>807</span> GARAGE

                </h1>

                <p>NOTA PENJUALAN</p>

                <?php if ($status === 'Lunas'): ?>

                    <div class="receipt-status paid">

                        <i class="bi bi-check-circle-fill"></i>

                        LUNAS

                    </div>

                <?php elseif ($status === 'Menunggu'): ?>

                    <div class="receipt-status pending">

                        <i class="bi bi-clock-fill"></i>

                        MENUNGGU PEMBAYARAN

                    </div>

                <?php else: ?>

                    <div class="receipt-status other">

                        <?= $esc(strtoupper($status)); ?>

                    </div>

                <?php endif; ?>

            </div>

            <!-- ISI STRUK -->

            <div class="receipt-body">

                <div class="receipt-row">

                    <span>Invoice</span>

                    <strong>

                        <?= $esc($data['invoice']); ?>

                    </strong>

                </div>

                <div class="receipt-row">

                    <span>ID Transaksi</span>

                    <strong>#<?= $id; ?></strong>

                </div>

                <div class="receipt-row">

                    <span>Tanggal</span>

                    <strong>

                        <?= !empty($data['tgl_bayar'])
                            ? date(
                                'd-m-Y',
                                strtotime($data['tgl_bayar'])
                            )
                            : '-'; ?>

                    </strong>

                </div>

                <div class="receipt-row">

                    <span>Metode</span>

                    <strong>

                        <?= $esc(
                            $data['metode_pembayaran'] ?? '-'
                        ); ?>

                    </strong>

                </div>

                <div class="receipt-divider"></div>

                <!-- DAFTAR PRODUK -->

                <div class="receipt-title">

                    Rincian Pembelian

                </div>

                <?php foreach ($items as $item): ?>

                    <?php

                    $subtotal =
                        $item['harga_jual'] * $item['qty'];

                    ?>

                    <div class="receipt-product">

                        <div class="receipt-product-name">

                            <?= $esc(
                                $item['nm_produk']
                                ?? 'Produk tidak ditemukan'
                            ); ?>

                        </div>

                        <div class="receipt-product-spec">

                            <?= $esc(
                                $item['kode_produk'] ?? '-'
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

                        <div class="receipt-product-price">

                            <span>

                                <?= (int) $item['qty']; ?>

                                ×

                                <?= $rupiah(
                                    $item['harga_jual']
                                ); ?>

                            </span>

                            <strong>

                                <?= $rupiah($subtotal); ?>

                            </strong>

                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="receipt-divider"></div>

                <!-- RINGKASAN -->

                <div class="receipt-row">

                    <span>Jumlah Produk</span>

                    <strong>

                        <?= (int) $totalQty; ?> Pasang

                    </strong>

                </div>

                <div class="receipt-total">

                    <span>TOTAL</span>

                    <strong>

                        <?= $rupiah($total); ?>

                    </strong>

                </div>

                <div class="receipt-row">

                    <span>Bayar</span>

                    <strong>

                        <?= $uangBayar > 0
                            ? $rupiah($uangBayar)
                            : '-'; ?>

                    </strong>

                </div>

                <div class="receipt-row">

                    <span>Kembalian</span>

                    <strong class="receipt-change">

                        <?= $uangBayar > 0
                            ? $rupiah($kembalian)
                            : '-'; ?>

                    </strong>

                </div>

                <div class="receipt-divider"></div>

                <!-- FOOTER -->

                <div class="receipt-footer">

                    <?php if ($status === 'Lunas'): ?>

                        <h3>Terima kasih!</h3>

                        <p>
                            Terima kasih telah berbelanja
                            di 807 Garage.
                            <br>
                            Sampai jumpa kembali.
                        </p>

                    <?php else: ?>

                        <h3>Informasi Transaksi</h3>

                        <p>
                            Nota ini belum menjadi
                            bukti pembayaran lunas.
                        </p>

                    <?php endif; ?>

                    <div class="receipt-slogan">

                        Every Step Starts Here.

                    </div>

                </div>

            </div>

        </div>

        <!-- TOMBOL -->

        <div class="receipt-actions">

            <a href="../../index.php?page=halaman/transaksi/detail&id=<?= $id; ?>"
               class="btn-back">

                <i class="bi bi-arrow-left"></i>

                Kembali

            </a>

            <button type="button"
                    class="btn-print"
                    onclick="window.print()">

                <i class="bi bi-printer"></i>

                Cetak Nota

            </button>

        </div>

    </main>

</body>

</html>