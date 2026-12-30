<?php

require_once __DIR__ . "/../../auth.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// VALIDASI AKSES
// ==========================================

if (!in_array(
    $_SESSION['level'] ?? '',
    ['Admin', 'Kasir'],
    true
)) {
    echo '<div class="alert alert-danger">Akses ditolak.</div>';
    return;
}

$pesan = "";

// ==========================================
// SESSION KERANJANG
// ==========================================

if (!isset($_SESSION['keranjang_kasir'])) {
    $_SESSION['keranjang_kasir'] = [];
}

if (empty($_SESSION['token_kasir'])) {
    $_SESSION['token_kasir'] = bin2hex(random_bytes(32));
}

$keranjang = &$_SESSION['keranjang_kasir'];

$transaksiAktif = false;
$lockAktif = false;
$idBerhasil = null;

// ==========================================
// PROSES KERANJANG DAN PEMBAYARAN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';
    $token = $_POST['token'] ?? '';

    try {

        // Validasi token

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['token_kasir'], $token)
        ) {
            throw new RuntimeException(
                "Permintaan sudah diproses. Silakan coba kembali."
            );
        }

        $_SESSION['token_kasir'] = bin2hex(random_bytes(32));

        $id = filter_input(
            INPUT_POST,
            'id',
            FILTER_VALIDATE_INT
        );

        // ======================================
        // TAMBAH PRODUK
        // ======================================

        if ($aksi === 'tambah') {

            $qty = filter_input(
                INPUT_POST,
                'qty',
                FILTER_VALIDATE_INT
            );

            if (!$id || !$qty || $qty < 1) {
                throw new RuntimeException(
                    "Produk atau jumlah tidak valid!"
                );
            }

            $stmt = mysqli_prepare(
                $conn,
                "SELECT kd_produk, nm_produk, harga_jual, stok
                 FROM produk
                 WHERE kd_produk = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            mysqli_stmt_execute($stmt);

            $produk = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$produk) {
                throw new RuntimeException(
                    "Produk tidak ditemukan!"
                );
            }

            $jumlah = ($keranjang[$id]['qty'] ?? 0) + $qty;

            if ($jumlah > $produk['stok']) {
                throw new RuntimeException(
                    "Jumlah pembelian melebihi stok yang tersedia!"
                );
            }

            $keranjang[$id] = [
                'nama' => $produk['nm_produk'],
                'harga' => (int) round($produk['harga_jual']),
                'qty' => $jumlah
            ];
        }

        // ======================================
        // KURANGI PRODUK
        // ======================================

        elseif ($aksi === 'kurang') {

            if ($id && isset($keranjang[$id])) {

                $keranjang[$id]['qty']--;

                if ($keranjang[$id]['qty'] <= 0) {
                    unset($keranjang[$id]);
                }
            }
        }

        // ======================================
        // HAPUS PRODUK
        // ======================================

        elseif ($aksi === 'hapus') {

            if ($id) {
                unset($keranjang[$id]);
            }
        }

        // ======================================
        // KOSONGKAN KERANJANG
        // ======================================

        elseif ($aksi === 'kosongkan') {

            $keranjang = [];
        }

        // ======================================
        // PROSES PEMBAYARAN
        // ======================================

        elseif ($aksi === 'bayar') {

            if (empty($keranjang)) {
                throw new RuntimeException(
                    "Keranjang masih kosong!"
                );
            }

            $metode = $_POST['metode'] ?? '';

            if (!in_array(
                $metode,
                ['Tunai', 'Transfer', 'QRIS'],
                true
            )) {
                throw new RuntimeException(
                    "Metode pembayaran tidak valid!"
                );
            }

            $uangBayar = filter_input(
                INPUT_POST,
                'uang_bayar',
                FILTER_VALIDATE_INT
            );

            if (
                $metode !== 'Tunai' &&
                ($_POST['konfirmasi_bayar'] ?? '') !== '1'
            ) {
                throw new RuntimeException(
                    "Konfirmasi penerimaan pembayaran terlebih dahulu!"
                );
            }

            // Mengunci pembuatan ID transaksi

            $lock = mysqli_fetch_assoc(
                mysqli_query(
                    $conn,
                    "SELECT GET_LOCK(
                        'db807garage_kasir', 10
                    ) AS terkunci"
                )
            );

            if ((int) $lock['terkunci'] !== 1) {
                throw new RuntimeException(
                    "Kasir sedang diproses. Silakan coba kembali."
                );
            }

            $lockAktif = true;

            mysqli_begin_transaction($conn);

            $transaksiAktif = true;

            $total = 0;
            $items = [];

            ksort($keranjang);

            // Mengecek stok dan harga terbaru

            foreach ($keranjang as $idProduk => $item) {

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT
                        kd_produk,
                        nm_produk,
                        harga_jual,
                        harga_beli,
                        stok
                    FROM produk
                    WHERE kd_produk = ?
                    FOR UPDATE"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $idProduk
                );

                mysqli_stmt_execute($stmt);

                $produk = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt)
                );

                mysqli_stmt_close($stmt);

                if (!$produk) {
                    throw new RuntimeException(
                        "Salah satu produk tidak ditemukan!"
                    );
                }

                if ($item['qty'] < 1) {
                    throw new RuntimeException(
                        "Jumlah produk tidak valid!"
                    );
                }

                if ($item['qty'] > $produk['stok']) {

                    throw new RuntimeException(
                        "Stok " . $produk['nm_produk'] .
                        " tidak mencukupi!"
                    );
                }

                if (
                    (int) round($produk['harga_jual'])
                    !== $item['harga']
                ) {
                    throw new RuntimeException(
                        "Harga produk berubah. Hapus dan tambahkan kembali produk."
                    );
                }

                $total += $item['harga'] * $item['qty'];

                $items[] = [
                    'id' => (int) $idProduk,
                    'harga_jual' => $item['harga'],
                    'harga_beli' => (float) $produk['harga_beli'],
                    'qty' => $item['qty']
                ];
            }

            // Validasi uang pembayaran

            if ($metode === 'Tunai') {

                if (
                    $uangBayar === false ||
                    $uangBayar === null ||
                    $uangBayar < $total
                ) {
                    throw new RuntimeException(
                        "Uang pembayaran kurang!"
                    );
                }

            } else {

                $uangBayar = $total;
            }

            $kembalian = $uangBayar - $total;

            // Membuat ID pembayaran

            $hasilId = mysqli_fetch_assoc(
                mysqli_query(
                    $conn,
                    "SELECT
                        COALESCE(MAX(kd_pembayaran), 0) + 1
                        AS id_baru
                    FROM pembayaran"
                )
            );

            $idPembayaran = (int) $hasilId['id_baru'];

            $waktu = new DateTimeImmutable(
                'now',
                new DateTimeZone('Asia/Jakarta')
            );

            $invoice = "INV-" .
                $waktu->format('Ymd') . "-" .
                str_pad(
                    $idPembayaran,
                    5,
                    '0',
                    STR_PAD_LEFT
                );

            $tanggal = $waktu->format('Y-m-d');

            // Simpan pembayaran

            $sql = "INSERT INTO pembayaran
                    (
                        kd_pembayaran,
                        invoice,
                        tgl_bayar,
                        status,
                        total_bayar,
                        uang_bayar,
                        kembalian,
                        metode_pembayaran
                    )
                    VALUES (
                        ?, ?, ?, 'Lunas', ?, ?, ?, ?
                    )";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "issddds",
                $idPembayaran,
                $invoice,
                $tanggal,
                $total,
                $uangBayar,
                $kembalian,
                $metode
            );

            mysqli_stmt_execute($stmt);

            mysqli_stmt_close($stmt);

            // Membuat ID detail pembayaran

            $hasilDetail = mysqli_fetch_assoc(
                mysqli_query(
                    $conn,
                    "SELECT
                        COALESCE(
                            MAX(kd_detail_pembayaran), 0
                        ) AS id_terakhir
                    FROM detail_pembayaran"
                )
            );

            $idDetail = (int) $hasilDetail['id_terakhir'];

            foreach ($items as $item) {

                $idDetail++;

                $idProduk = $item['id'];
                $hargaJual = $item['harga_jual'];
                $hargaBeli = $item['harga_beli'];
                $qty = $item['qty'];

                // Simpan detail pembelian

                $sqlDetail = "INSERT INTO detail_pembayaran
                    (
                        kd_detail_pembayaran,
                        kd_pembayaran,
                        kd_produk,
                        harga_jual,
                        harga_beli,
                        qty
                    )
                    VALUES (?, ?, ?, ?, ?, ?)";

                $detail = mysqli_prepare(
                    $conn,
                    $sqlDetail
                );

                mysqli_stmt_bind_param(
                    $detail,
                    "iiiddi",
                    $idDetail,
                    $idPembayaran,
                    $idProduk,
                    $hargaJual,
                    $hargaBeli,
                    $qty
                );

                mysqli_stmt_execute($detail);

                mysqli_stmt_close($detail);

                // Kurangi stok produk

                $update = mysqli_prepare(
                    $conn,
                    "UPDATE produk
                    SET stok = stok - ?
                    WHERE kd_produk = ?
                    AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "iii",
                    $qty,
                    $idProduk,
                    $qty
                );

                mysqli_stmt_execute($update);

                if (mysqli_stmt_affected_rows($update) !== 1) {

                    throw new RuntimeException(
                        "Stok produk gagal diperbarui!"
                    );
                }

                mysqli_stmt_close($update);
            }

            // Simpan seluruh transaksi

            mysqli_commit($conn);

            $transaksiAktif = false;

            // Kosongkan keranjang setelah pembayaran

            $keranjang = [];

            $idBerhasil = $idPembayaran;

        } else {

            throw new RuntimeException(
                "Aksi tidak dikenali."
            );
        }

    } catch (Throwable $e) {

        if ($transaksiAktif) {
            mysqli_rollback($conn);
        }

        error_log($e->getMessage());

        if ($e instanceof mysqli_sql_exception) {

            $pesan = "Transaksi gagal. Silakan periksa database.";

        } elseif ($e instanceof RuntimeException) {

            $pesan = $e->getMessage();

        } else {

            $pesan = "Terjadi kesalahan saat memproses transaksi.";
        }

    } finally {

        if ($lockAktif) {

            mysqli_query(
                $conn,
                "SELECT RELEASE_LOCK('db807garage_kasir')"
            );
        }
    }

    // Redirect setelah transaksi berhasil

    if ($idBerhasil !== null) {

        echo "<script>
            alert('Transaksi berhasil!');
            window.location.replace(
                'index.php?page=halaman/transaksi/detail&id=$idBerhasil'
            );
        </script>";

        return;
    }

    // Redirect setelah perubahan keranjang

    if ($pesan === "") {

        echo "<script>
            window.location.replace(
                'index.php?page=halaman/transaksi/tambah'
            );
        </script>";

        return;
    }
}

// ==========================================
// MENGAMBIL DATA PRODUK
// ==========================================

$dataProduk = tampilData("
    SELECT
        p.*,
        b.nm_brand,
        k.nm_kategori,
        u.nm_ukuran,
        w.nm_warna,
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

    LEFT JOIN foto f
        ON p.kd_foto = f.kd_foto

    ORDER BY p.nm_produk ASC
") ?: [];

// Mengambil data kategori

$dataKategori = tampilData("
    SELECT kd_kategori, nm_kategori
    FROM kategori
    ORDER BY nm_kategori ASC
") ?: [];

// Menghitung total belanja

$totalBelanja = 0;
$totalQty = 0;

foreach ($keranjang as $item) {

    $totalBelanja += $item['harga'] * $item['qty'];

    $totalQty += $item['qty'];
}

// Token kasir

$tokenKasir = htmlspecialchars(
    $_SESSION['token_kasir'],
    ENT_QUOTES,
    'UTF-8'
);

// Informasi produk

$produkMap = [];

foreach ($dataProduk as $produk) {

    $produkMap[(int) $produk['kd_produk']] = $produk;
}

// Format Rupiah

$rupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

// Mengamankan output HTML

$esc = static function ($teks) {

    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Mengambil foto produk

$fotoProduk = static function ($produk) {

    // Prioritas pertama: foto dari database

    $foto = basename($produk['foto_produk'] ?? '');

    $lokasi = 'uploads/produk/' . $foto;

    if (
        $foto !== '' &&
        is_file(__DIR__ . '/../../' . $lokasi)
    ) {
        return 'uploads/produk/' . rawurlencode($foto);
    }

    // Prioritas kedua: foto dari assets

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

    // Jika foto tidak ditemukan

    return null;
};

?>

<style>

    /* =====================================
       807 GARAGE - MODERN POS
    ===================================== */

    .pos-wrapper {
        padding: 25px 30px 35px;
    }

    .pos-wrapper * {
        box-sizing: border-box;
    }

    .pos-wrapper [hidden] {
        display: none !important;
    }

    /* HEADER */

    .pos-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 25px;
    }

    .pos-header h1 {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -1px;
        color: var(--garage-text);
        margin: 0 0 8px;
    }

    .pos-header p {
        font-size: 13px;
        color: var(--garage-muted);
        margin: 0;
    }

    .pos-status {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 11px 17px;
        background: #D9F7EA;
        color: #087A52;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 700;
    }

    .pos-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #10B981;
        box-shadow: 0 0 0 4px rgba(16,185,129,0.12);
    }

    /* LAYOUT */

    .pos-layout {
        display: grid;
        grid-template-columns:
            minmax(0, 1.6fr)
            minmax(320px, 1fr);
        gap: 22px;
        align-items: start;
    }

    .pos-catalog {
        min-width: 0;
    }

    /* PENCARIAN */

    .pos-search {
        position: relative;
        margin-bottom: 18px;
    }

    .pos-search i {
        position: absolute;
        top: 50%;
        left: 19px;
        transform: translateY(-50%);
        font-size: 18px;
        color: var(--garage-muted);
    }

    .pos-search input {
        width: 100%;
        height: 54px;
        border: 1px solid var(--garage-border);
        border-radius: 16px;
        background: var(--garage-card);
        color: var(--garage-text);
        padding: 0 20px 0 50px;
        font-size: 13px;
        outline: none;
        transition: all 0.2s ease;
    }

    .pos-search input:focus {
        border-color: #FFD43B;
        box-shadow: 0 0 0 4px rgba(255,212,59,0.15);
    }

    /* KATEGORI */

    .pos-categories {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 10px;
        margin-bottom: 16px;
        scrollbar-width: thin;
    }

    .pos-category {
        flex-shrink: 0;
        border: 1px solid var(--garage-border);
        background: var(--garage-card);
        color: var(--garage-text);
        border-radius: 13px;
        padding: 11px 17px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .pos-category:hover {
        border-color: #FFD43B;
    }

    .pos-category.active {
        background: #FFD43B;
        color: #111318;
        border-color: #FFD43B;
        font-weight: 800;
    }

    /* KATALOG */

    .pos-catalog-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 17px;
    }

    .pos-catalog-title h3 {
        font-size: 18px;
        font-weight: 800;
        margin: 0;
        color: var(--garage-text);
    }

    .pos-product-count {
        font-size: 12px;
        color: var(--garage-muted);
    }

    .pos-products {
        display: grid;
        grid-template-columns:
            repeat(auto-fill, minmax(205px, 1fr));
        gap: 16px;
    }

    .pos-product-card {
        background: var(--garage-card);
        border: 1px solid var(--garage-border);
        border-radius: 20px;
        padding: 13px;
        box-shadow: var(--garage-shadow);
        display: flex;
        flex-direction: column;
        transition: all 0.25s ease;
        min-width: 0;
    }

    .pos-product-card:hover {
        transform: translateY(-5px);
        border-color: #FFD43B;
        box-shadow: 0 12px 30px rgba(0,0,0,0.08);
    }

    /* FOTO PRODUK */

    .pos-product-image {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 155px;
        background: #F0F2F7;
        border-radius: 15px;
        overflow: hidden;
        margin-bottom: 15px;
    }

    .pos-product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 12px;
        transition: transform 0.3s ease;
    }

    .pos-product-card:hover .pos-product-image img {
        transform: scale(1.09);
    }

    .pos-no-image {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        color: #8791A6;
        font-size: 11px;
    }

    .pos-no-image i {
        font-size: 37px;
    }

    /* BADGE STOK */

    .pos-stock {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 2;
        padding: 6px 10px;
        border-radius: 9px;
        font-size: 10px;
        font-weight: 800;
    }

    .pos-stock-ready {
        background: #D9F7EA;
        color: #087A52;
    }

    .pos-stock-low {
        background: #FFF1BF;
        color: #936000;
    }

    .pos-stock-empty {
        background: #FFE2E8;
        color: #B91C40;
    }

    /* INFORMASI PRODUK */

    .pos-product-body {
        display: flex;
        flex-direction: column;
        flex: 1;
        padding: 0 3px 3px;
    }

    .pos-product-brand {
        color: var(--garage-muted);
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .pos-product-name {
        color: var(--garage-text);
        font-size: 14px;
        font-weight: 800;
        line-height: 1.5;
        margin-bottom: 10px;
        overflow-wrap: anywhere;
    }

    .pos-product-spec {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-bottom: 15px;
    }

    .pos-spec {
        background: var(--garage-bg);
        color: var(--garage-muted);
        padding: 6px 9px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 600;
    }

    .pos-price {
        color: var(--garage-text);
        font-size: 17px;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-top: auto;
        margin-bottom: 14px;
    }

    /* TOMBOL TAMBAH */

    .pos-add-form {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pos-qty-input {
        width: 58px;
        height: 41px;
        border: 1px solid var(--garage-border);
        background: var(--garage-bg);
        color: var(--garage-text);
        border-radius: 11px;
        text-align: center;
        font-size: 13px;
        font-weight: 700;
        outline: none;
    }

    .pos-qty-input:focus {
        border-color: #FFD43B;
    }

    .pos-add-btn {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        height: 41px;
        background: #FFD43B;
        color: #111318;
        border: none;
        border-radius: 11px;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .pos-add-btn:hover:not(:disabled) {
        background: #FFCA13;
        transform: translateY(-2px);
    }

    .pos-add-btn:disabled {
        background: #E5E7EB;
        color: #737B8C;
        cursor: not-allowed;
    }

    /* KERANJANG */

    .pos-cart-panel {
        position: sticky;
        top: 20px;
        background: var(--garage-card);
        border: 1px solid var(--garage-border);
        border-radius: 22px;
        box-shadow: var(--garage-shadow);
        overflow: hidden;
        min-width: 0;
    }

    .pos-cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 20px;
        border-bottom: 1px solid var(--garage-border);
    }

    .pos-cart-title {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 16px;
        font-weight: 800;
        color: var(--garage-text);
    }

    .pos-cart-count {
        background: #FFD43B;
        color: #111318;
        padding: 5px 9px;
        font-size: 11px;
        border-radius: 9px;
    }

    .pos-clear {
        background: #FFE2E8;
        color: #B91C40;
        border: none;
        border-radius: 10px;
        padding: 8px 11px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .pos-clear:hover:not(:disabled) {
        background: #F43F5E;
        color: white;
    }

    .pos-clear:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .pos-cart-items {
        padding: 0 20px;
        max-height: 300px;
        overflow-y: auto;
    }

    /* KERANJANG KOSONG */

    .pos-cart-empty {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        min-height: 160px;
        padding: 25px 10px;
        text-align: center;
    }

    .pos-empty-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--garage-bg);
        color: var(--garage-muted);
        border-radius: 20px;
        font-size: 28px;
        margin-bottom: 15px;
    }

    .pos-cart-empty h4 {
        font-size: 14px;
        font-weight: 700;
        color: var(--garage-text);
        margin-bottom: 7px;
    }

    .pos-cart-empty p {
        color: var(--garage-muted);
        font-size: 12px;
        line-height: 1.6;
        margin: 0;
    }

    /* ITEM KERANJANG */

    .pos-cart-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 17px 0;
        border-bottom: 1px dashed var(--garage-border);
    }

    .pos-cart-photo {
        width: 62px;
        height: 62px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #F0F2F7;
        color: #8991A3;
        border-radius: 13px;
        overflow: hidden;
        font-size: 22px;
    }

    .pos-cart-photo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .pos-cart-info {
        flex: 1;
        min-width: 0;
    }

    .pos-cart-name {
        font-size: 13px;
        font-weight: 800;
        color: var(--garage-text);
        margin-bottom: 5px;
        overflow-wrap: anywhere;
    }

    .pos-cart-spec {
        font-size: 11px;
        color: var(--garage-muted);
        margin-bottom: 7px;
    }

    .pos-cart-price {
        font-size: 13px;
        font-weight: 800;
        color: var(--garage-text);
        margin-bottom: 10px;
    }

    .pos-cart-controls {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pos-cart-controls form {
        margin: 0;
    }

    .pos-qty-btn {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--garage-bg);
        color: var(--garage-text);
        border: 1px solid var(--garage-border);
        font-size: 16px;
        font-weight: 700;
        border-radius: 9px;
        cursor: pointer;
    }

    .pos-qty-btn:hover:not(:disabled) {
        background: #FFD43B;
        color: #111318;
    }

    .pos-qty-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .pos-qty-number {
        min-width: 18px;
        text-align: center;
        font-size: 13px;
        font-weight: 800;
    }

    .pos-delete-btn {
        width: 30px;
        height: 30px;
        border: none;
        background: #FFE2E8;
        color: #B91C40;
        border-radius: 9px;
        cursor: pointer;
    }

    .pos-delete-btn:hover {
        background: #F43F5E;
        color: white;
    }

    /* PEMBAYARAN */

    .pos-payment {
        padding: 20px;
    }

    .pos-total-box {
        position: relative;
        overflow: hidden;
        background: linear-gradient(
            120deg,
            #111318,
            #292E39
        );
        border-radius: 18px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .pos-total-box small {
        display: block;
        color: #CBD0DB;
        font-size: 12px;
        margin-bottom: 8px;
    }

    .pos-total-box h2 {
        color: #FFD43B;
        font-size: clamp(21px, 2vw, 28px);
        font-weight: 800;
        letter-spacing: -0.8px;
        margin: 0 0 8px;
        overflow-wrap: anywhere;
    }

    .pos-total-box p {
        font-size: 12px;
        color: #CBD0DB;
        margin: 0;
    }

    .pos-total-icon {
        position: absolute;
        right: 18px;
        bottom: 8px;
        color: rgba(255,255,255,0.07);
        font-size: 70px;
        pointer-events: none;
    }

    /* METODE PEMBAYARAN */

    .pos-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--garage-text);
        margin-bottom: 12px;
    }

    .pos-methods {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 9px;
        margin-bottom: 20px;
    }

    .pos-method {
        position: relative;
        cursor: pointer;
    }

    .pos-method input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
    }

    .pos-method-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 13px 5px;
        border: 1.5px solid var(--garage-border);
        background: var(--garage-card);
        color: var(--garage-text);
        border-radius: 13px;
        font-size: 11px;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .pos-method-box i {
        font-size: 22px;
    }

    .pos-method input:checked + .pos-method-box {
        background: #FFF3C4;
        color: #805500;
        border-color: #FFD43B;
    }

    .pos-method input:focus-visible + .pos-method-box {
        outline: 3px solid #B78000;
        outline-offset: 2px;
    }

    /* INPUT UANG */

    .pos-money-input {
        display: flex;
        align-items: center;
        border: 1px solid var(--garage-border);
        border-radius: 13px;
        background: var(--garage-bg);
        overflow: hidden;
    }

    .pos-money-input:focus-within {
        border-color: #FFD43B;
    }

    .pos-money-input span {
        padding-left: 15px;
        color: var(--garage-muted);
        font-weight: 700;
    }

    .pos-money-input input {
        flex: 1;
        width: 100%;
        min-width: 0;
        padding: 14px;
        border: none;
        outline: none;
        background: transparent;
        font-size: 15px;
        font-weight: 700;
        color: var(--garage-text);
    }

    .pos-money-shortcut {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 10px;
    }

    .pos-money-shortcut button {
        background: var(--garage-bg);
        color: var(--garage-text);
        border: 1px solid var(--garage-border);
        padding: 8px 11px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .pos-money-shortcut button:hover {
        background: #FFD43B;
        color: #111318;
    }

    /* KEMBALIAN */

    .pos-change {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 15px;
        margin-top: 17px;
        background: #D9F7EA;
        color: #087A52;
        border-radius: 13px;
        font-size: 13px;
    }

    .pos-change strong {
        font-size: 16px;
        font-weight: 800;
    }

    .pos-change.kurang {
        background: #FFE2E8;
        color: #B91C40;
    }

    .pos-confirm {
        background: #DFEAFF;
        color: #2758C6;
        padding: 16px;
        border-radius: 13px;
        font-size: 12px;
        line-height: 1.7;
    }

    .pos-confirm label {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        cursor: pointer;
    }

    .pos-confirm input {
        width: 17px;
        height: 17px;
        margin-top: 2px;
        flex-shrink: 0;
        accent-color: #2758C6;
    }

    /* TOMBOL BAYAR */

    .pos-pay-btn {
        width: 100%;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        padding: 16px;
        margin-top: 20px;
        background: #FFD43B;
        border: none;
        border-radius: 14px;
        color: #111318;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        transition: all 0.25s ease;
    }

    .pos-pay-btn:hover:not(:disabled) {
        background: #FFCA13;
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255,212,59,0.28);
    }

    .pos-pay-btn:disabled {
        background: #E5E7EB;
        color: #737B8C;
        cursor: not-allowed;
    }

    .pos-no-result {
        text-align: center;
        padding: 50px 20px;
        background: var(--garage-card);
        border-radius: 18px;
        color: var(--garage-muted);
    }

    .pos-no-result i {
        display: block;
        font-size: 40px;
        margin-bottom: 15px;
    }

    /* DARK MODE */

    html[data-bs-theme="dark"] .pos-product-image,
    html[data-bs-theme="dark"] .pos-cart-photo {
        background: #292E3A;
    }

    /* RESPONSIVE */

    @media (max-width: 1100px) {

        .pos-layout {
            grid-template-columns:
                minmax(0, 1fr)
                minmax(300px, 0.85fr);
        }

        .pos-products {
            grid-template-columns:
                repeat(auto-fill, minmax(175px, 1fr));
        }

        .pos-wrapper {
            padding: 20px;
        }

        .pos-product-image {
            height: 135px;
        }
    }

    @media (max-width: 850px) {

        .pos-layout {
            grid-template-columns: 1fr;
        }

        .pos-cart-panel {
            position: relative;
            top: auto;
        }

        .pos-wrapper {
            padding: 16px;
        }

        .pos-header h1 {
            font-size: 23px;
        }
    }

    @media (max-width: 480px) {

        .pos-products {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .pos-product-card {
            padding: 9px;
        }

        .pos-product-image {
            height: 115px;
        }

        .pos-product-name {
            font-size: 12px;
        }

        .pos-price {
            font-size: 14px;
        }

        .pos-add-form {
            flex-direction: column;
        }

        .pos-qty-input,
        .pos-add-btn {
            width: 100%;
            min-height: 38px;
        }

        .pos-stock {
            font-size: 9px;
            padding: 5px 7px;
        }
    }

/* Merapikan kategori produk */

.pos-categories {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    overflow: visible;
    padding-bottom: 0;
    margin-bottom: 22px;
}

.pos-category {
    padding: 10px 14px;
    font-size: 12px;
    border-radius: 12px;
    white-space: nowrap;
}

.pos-category:hover {
    transform: translateY(-2px);
    border-color: #FFD43B;
}

</style>

<div class="pos-wrapper">

    <!-- =====================================
         HEADER
    ====================================== -->

    <div class="pos-header">

        <div>

            <h1>Kasir 807 Garage</h1>

            <p>
                Pilih produk dan selesaikan transaksi pelanggan.
            </p>

        </div>

        <div class="pos-status">

            <span class="pos-status-dot"></span>

            Kasir Aktif

        </div>

    </div>

    <!-- PESAN ERROR -->

    <?php if ($pesan !== ''): ?>

        <div class="alert alert-danger" role="alert">

            <i class="bi bi-exclamation-circle me-2"></i>

            <?= $esc($pesan); ?>

        </div>

    <?php endif; ?>

    <div class="pos-layout">

        <!-- =====================================
             KATALOG PRODUK
        ====================================== -->

        <section class="pos-catalog">

            <!-- Pencarian Produk -->

            <div class="pos-search">

                <i class="bi bi-search"></i>

                <input type="search"
                       id="cariProduk"
                       aria-label="Cari produk"
                       placeholder="Cari nama, kode, brand atau warna sepatu...">

            </div>

            <!-- Filter Kategori -->

            <div class="pos-categories">

                <button type="button"
                        class="pos-category active"
                        data-kategori="semua"
                        aria-pressed="true">

                    <i class="bi bi-grid me-1"></i>

                    Semua

                </button>

                <?php foreach ($dataKategori as $kategori): ?>

                    <button type="button"
                            class="pos-category"
                            data-kategori="<?= $esc(
                                $kategori['kd_kategori']
                            ); ?>"
                            aria-pressed="false">

                        <?= $esc($kategori['nm_kategori']); ?>

                    </button>

                <?php endforeach; ?>

            </div>

            <!-- Judul Katalog -->

            <div class="pos-catalog-title">

                <h3>Katalog Produk</h3>

                <span class="pos-product-count"
                      id="jumlahProduk">

                    <?= count($dataProduk); ?> Produk

                </span>

            </div>

            <!-- Daftar Produk -->

            <div class="pos-products">

                <?php foreach ($dataProduk as $produk): ?>

                    <?php

                    $idProduk = (int) $produk['kd_produk'];

                    $stokProduk = (int) $produk['stok'];

                    $jumlahKeranjang =
                        (int) ($keranjang[$idProduk]['qty'] ?? 0);

                    $sisaStok = max(
                        0,
                        $stokProduk - $jumlahKeranjang
                    );

                    $foto = $fotoProduk($produk);

                    $kataKunci = implode(' ', [
                        $produk['nm_produk'] ?? '',
                        $produk['kode_produk'] ?? '',
                        $produk['nm_brand'] ?? '',
                        $produk['nm_kategori'] ?? '',
                        $produk['nm_ukuran'] ?? '',
                        $produk['nm_warna'] ?? ''
                    ]);

                    ?>

                    <article class="pos-product-card"
                             data-search="<?= $esc($kataKunci); ?>"
                             data-kategori="<?= $esc(
                                 $produk['kd_kategori'] ?? ''
                             ); ?>">

                        <!-- Foto Produk -->

                        <div class="pos-product-image">

                            <?php if ($foto): ?>

                                <img src="<?= $esc($foto); ?>"
                                     alt="<?= $esc(
                                         $produk['nm_produk']
                                     ); ?>"
                                     loading="lazy">

                            <?php else: ?>

                                <div class="pos-no-image">

                                    <i class="bi bi-image"></i>

                                    <span>Belum ada foto</span>

                                </div>

                            <?php endif; ?>

                            <!-- Informasi Stok -->

                            <?php if ($stokProduk <= 0): ?>

                                <span class="pos-stock pos-stock-empty">
                                    Habis
                                </span>

                            <?php elseif ($sisaStok <= 5): ?>

                                <span class="pos-stock pos-stock-low">

                                    Sisa <?= $sisaStok; ?>

                                </span>

                            <?php else: ?>

                                <span class="pos-stock pos-stock-ready">

                                    Stok <?= $sisaStok; ?>

                                </span>

                            <?php endif; ?>

                        </div>

                        <!-- Informasi Produk -->

                        <div class="pos-product-body">

                            <div class="pos-product-brand">

                                <?= $esc(
                                    $produk['nm_brand'] ?? '-'
                                ); ?>

                                •

                                <?= $esc(
                                    $produk['kode_produk'] ?? '-'
                                ); ?>

                            </div>

                            <div class="pos-product-name">

                                <?= $esc($produk['nm_produk']); ?>

                            </div>

                            <div class="pos-product-spec">

                                <span class="pos-spec">

                                    <i class="bi bi-rulers"></i>

                                    EU <?= $esc(
                                        $produk['nm_ukuran'] ?? '-'
                                    ); ?>

                                </span>

                                <span class="pos-spec">

                                    <i class="bi bi-palette"></i>

                                    <?= $esc(
                                        $produk['nm_warna'] ?? '-'
                                    ); ?>

                                </span>

                            </div>

                            <div class="pos-price">

                                <?= $rupiah(
                                    $produk['harga_jual']
                                ); ?>

                            </div>

                            <!-- Form Tambah Produk -->

                            <form method="POST"
                                  class="pos-add-form">

                                <input type="hidden"
                                       name="token"
                                       value="<?= $tokenKasir; ?>">

                                <input type="hidden"
                                       name="aksi"
                                       value="tambah">

                                <input type="hidden"
                                       name="id"
                                       value="<?= $idProduk; ?>">

                                <?php if ($sisaStok > 0): ?>

                                    <input type="number"
                                           class="pos-qty-input"
                                           name="qty"
                                           value="1"
                                           min="1"
                                           max="<?= $sisaStok; ?>"
                                           aria-label="Jumlah produk"
                                           required>

                                    <button type="submit"
                                            class="pos-add-btn">

                                        <i class="bi bi-plus-lg"></i>

                                        Tambah

                                    </button>

                                <?php else: ?>

                                    <button type="button"
                                            class="pos-add-btn"
                                            disabled>

                                        <?= $stokProduk <= 0
                                            ? 'Stok Habis'
                                            : 'Sudah Maksimal'; ?>

                                    </button>

                                <?php endif; ?>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- Produk Tidak Ditemukan -->

            <div class="pos-no-result"
                 id="produkKosong"
                 hidden>

                <i class="bi bi-search"></i>

                Produk tidak ditemukan.

            </div>

        </section>

        <!-- =====================================
             KERANJANG BELANJA
        ====================================== -->

        <aside class="pos-cart-panel">

            <div class="pos-cart-header">

                <div class="pos-cart-title">

                    <i class="bi bi-cart3"></i>

                    Keranjang

                    <span class="pos-cart-count">

                        <?= $totalQty; ?>

                    </span>

                </div>

                <!-- Kosongkan Keranjang -->

                <form method="POST"
                      onsubmit="return confirm('Kosongkan seluruh keranjang?')">

                    <input type="hidden"
                           name="token"
                           value="<?= $tokenKasir; ?>">

                    <input type="hidden"
                           name="aksi"
                           value="kosongkan">

                    <button type="submit"
                            class="pos-clear"
                            <?= empty($keranjang)
                                ? 'disabled'
                                : ''; ?>>

                        <i class="bi bi-trash3"></i>

                        Kosongkan

                    </button>

                </form>

            </div>

            <!-- Isi Keranjang -->

            <div class="pos-cart-items">

                <?php if (empty($keranjang)): ?>

                    <div class="pos-cart-empty">

                        <div class="pos-empty-icon">

                            <i class="bi bi-cart3"></i>

                        </div>

                        <h4>Keranjang masih kosong</h4>

                        <p>
                            Pilih sepatu dari katalog
                            untuk memulai transaksi.
                        </p>

                    </div>

                <?php else: ?>

                    <?php foreach ($keranjang as $id => $item): ?>

                        <?php

                        $id = (int) $id;

                        $infoProduk = $produkMap[$id] ?? [];

                        $fotoItem = $fotoProduk($infoProduk);

                        $stokItem =
                            (int) ($infoProduk['stok'] ?? 0);

                        ?>

                        <div class="pos-cart-item">

                            <!-- Foto -->

                            <div class="pos-cart-photo">

                                <?php if ($fotoItem): ?>

                                    <img src="<?= $esc($fotoItem); ?>"
                                         alt="<?= $esc($item['nama']); ?>">

                                <?php else: ?>

                                    <i class="bi bi-image"></i>

                                <?php endif; ?>

                            </div>

                            <!-- Informasi Keranjang -->

                            <div class="pos-cart-info">

                                <div class="pos-cart-name">

                                    <?= $esc($item['nama']); ?>

                                </div>

                                <div class="pos-cart-spec">

                                    EU <?= $esc(
                                        $infoProduk['nm_ukuran'] ?? '-'
                                    ); ?>

                                    •

                                    <?= $esc(
                                        $infoProduk['nm_warna'] ?? '-'
                                    ); ?>

                                </div>

                                <div class="pos-cart-price">

                                    <?= $rupiah(
                                        $item['harga'] * $item['qty']
                                    ); ?>

                                </div>

                                <div class="pos-cart-controls">

                                    <!-- Tombol Kurang -->

                                    <form method="POST">

                                        <input type="hidden"
                                               name="token"
                                               value="<?= $tokenKasir; ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="kurang">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= $id; ?>">

                                        <button type="submit"
                                                class="pos-qty-btn"
                                                aria-label="Kurangi jumlah">

                                            <i class="bi bi-dash"></i>

                                        </button>

                                    </form>

                                    <span class="pos-qty-number">

                                        <?= (int) $item['qty']; ?>

                                    </span>

                                    <!-- Tombol Tambah -->

                                    <form method="POST">

                                        <input type="hidden"
                                               name="token"
                                               value="<?= $tokenKasir; ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="tambah">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= $id; ?>">

                                        <input type="hidden"
                                               name="qty"
                                               value="1">

                                        <button type="submit"
                                                class="pos-qty-btn"
                                                aria-label="Tambah jumlah"
                                                <?= $item['qty'] >= $stokItem
                                                    ? 'disabled'
                                                    : ''; ?>>

                                            <i class="bi bi-plus"></i>

                                        </button>

                                    </form>

                                    <!-- Tombol Hapus -->

                                    <form method="POST">

                                        <input type="hidden"
                                               name="token"
                                               value="<?= $tokenKasir; ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="hapus">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= $id; ?>">

                                        <button type="submit"
                                                class="pos-delete-btn"
                                                aria-label="Hapus produk">

                                            <i class="bi bi-trash3"></i>

                                        </button>

                                    </form>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <!-- =====================================
                 PEMBAYARAN
            ====================================== -->

            <div class="pos-payment">

                <!-- Total Belanja -->

                <div class="pos-total-box">

                    <small>Total Belanja</small>

                    <h2>

                        <?= $rupiah($totalBelanja); ?>

                    </h2>

                    <p>

                        <?= $totalQty; ?> Pasang Sepatu

                    </p>

                    <i class="bi bi-wallet2 pos-total-icon"></i>

                </div>

                <form method="POST" id="formPembayaran">

                    <input type="hidden"
                           name="token"
                           value="<?= $tokenKasir; ?>">

                    <input type="hidden"
                           name="aksi"
                           value="bayar">

                    <div class="pos-label">

                        Metode Pembayaran

                    </div>

                    <div class="pos-methods">

                        <!-- Tunai -->

                        <label class="pos-method">

                            <input type="radio"
                                   name="metode"
                                   value="Tunai"
                                   checked>

                            <span class="pos-method-box">

                                <i class="bi bi-cash-stack"></i>

                                Tunai

                            </span>

                        </label>

                        <!-- Transfer -->

                        <label class="pos-method">

                            <input type="radio"
                                   name="metode"
                                   value="Transfer">

                            <span class="pos-method-box">

                                <i class="bi bi-bank"></i>

                                Transfer

                            </span>

                        </label>

                        <!-- QRIS -->

                        <label class="pos-method">

                            <input type="radio"
                                   name="metode"
                                   value="QRIS">

                            <span class="pos-method-box">

                                <i class="bi bi-qr-code-scan"></i>

                                QRIS

                            </span>

                        </label>

                    </div>

                    <!-- Pembayaran Tunai -->

                    <div id="bagianTunai">

                        <label class="pos-label"
                               for="uangBayar">

                            Uang Pembayaran

                        </label>

                        <div class="pos-money-input">

                            <span>Rp</span>

                            <input type="number"
                                   id="uangBayar"
                                   name="uang_bayar"
                                   placeholder="0"
                                   min="0"
                                   step="1"
                                   inputmode="numeric"
                                   required>

                        </div>

                        <!-- Nominal Cepat -->

                        <div class="pos-money-shortcut">

                            <button type="button"
                                    data-nominal="pas">

                                Uang Pas

                            </button>

                            <button type="button"
                                    data-nominal="50000">

                                +50rb

                            </button>

                            <button type="button"
                                    data-nominal="100000">

                                +100rb

                            </button>

                            <button type="button"
                                    data-nominal="1000000">

                                +1jt

                            </button>

                        </div>

                        <!-- Kembalian -->

                        <div class="pos-change"
                             id="boxKembalian"
                             aria-live="polite">

                            <span id="labelKembalian">

                                Kembalian

                            </span>

                            <strong id="nilaiKembalian">

                                Rp 0

                            </strong>

                        </div>

                    </div>

                    <!-- Pembayaran Non Tunai -->

                    <div class="pos-confirm"
                         id="bagianNonTunai"
                         hidden>

                        <label>

                            <input type="checkbox"
                                   name="konfirmasi_bayar"
                                   id="konfirmasiBayar"
                                   value="1"
                                   disabled>

                            <span>

                                Saya sudah memeriksa dan
                                memastikan pembayaran pelanggan
                                telah diterima.

                            </span>

                        </label>

                    </div>

                    <!-- Tombol Bayar -->

                    <button type="submit"
                            class="pos-pay-btn"
                            id="btnBayar"
                            disabled>

                        <i class="bi bi-wallet2"></i>

                        Proses Pembayaran

                    </button>

                </form>

            </div>

        </aside>

    </div>

</div>

<script>

(() => {

    // =====================================
    // PENCARIAN PRODUK
    // =====================================

    const pencarian =
        document.getElementById('cariProduk');

    const kategoriButtons =
        document.querySelectorAll('.pos-category');

    const produkCards =
        document.querySelectorAll('.pos-product-card');

    const jumlahProduk =
        document.getElementById('jumlahProduk');

    const produkKosong =
        document.getElementById('produkKosong');

    let kategoriAktif = 'semua';

    function filterProduk() {

        const kataKunci =
            pencarian.value.toLowerCase().trim();

        let jumlah = 0;

        produkCards.forEach(card => {

            const teks =
                card.dataset.search.toLowerCase();

            const kategori =
                card.dataset.kategori;

            const cocokNama =
                teks.includes(kataKunci);

            const cocokKategori =
                kategoriAktif === 'semua' ||
                kategori === kategoriAktif;

            const tampil =
                cocokNama && cocokKategori;

            card.hidden = !tampil;

            if (tampil) {
                jumlah++;
            }

        });

        jumlahProduk.textContent =
            jumlah + ' Produk';

        produkKosong.hidden = jumlah !== 0;
    }

    pencarian.addEventListener(
        'input',
        filterProduk
    );

    // =====================================
    // FILTER KATEGORI
    // =====================================

    kategoriButtons.forEach(button => {

        button.addEventListener('click', () => {

            kategoriButtons.forEach(item => {

                item.classList.remove('active');

                item.setAttribute(
                    'aria-pressed',
                    'false'
                );
            });

            button.classList.add('active');

            button.setAttribute(
                'aria-pressed',
                'true'
            );

            kategoriAktif =
                button.dataset.kategori;

            filterProduk();

        });

    });

    filterProduk();

    // =====================================
    // PEMBAYARAN
    // =====================================

    const totalBelanja =
        <?= (int) $totalBelanja; ?>;

    const totalQty =
        <?= (int) $totalQty; ?>;

    const uangBayar =
        document.getElementById('uangBayar');

    const nilaiKembalian =
        document.getElementById('nilaiKembalian');

    const labelKembalian =
        document.getElementById('labelKembalian');

    const boxKembalian =
        document.getElementById('boxKembalian');

    const bagianTunai =
        document.getElementById('bagianTunai');

    const bagianNonTunai =
        document.getElementById('bagianNonTunai');

    const konfirmasiBayar =
        document.getElementById('konfirmasiBayar');

    const btnBayar =
        document.getElementById('btnBayar');

    const formPembayaran =
        document.getElementById('formPembayaran');

    const metodePembayaran =
        document.querySelectorAll(
            'input[name="metode"]'
        );

    const tombolAwal = btnBayar.innerHTML;

    // Format Rupiah

    function formatRupiah(angka) {

        return 'Rp ' +
            new Intl.NumberFormat('id-ID')
                .format(angka);
    }

    // Mengambil metode pembayaran

    function getMetode() {

        return document.querySelector(
            'input[name="metode"]:checked'
        ).value;
    }

    // =====================================
    // HITUNG KEMBALIAN
    // =====================================

    function hitungKembalian() {

        const uang =
            Number(uangBayar.value) || 0;

        const selisih = uang - totalBelanja;

        if (selisih < 0) {

            labelKembalian.textContent =
                'Kekurangan';

            nilaiKembalian.textContent =
                formatRupiah(Math.abs(selisih));

            boxKembalian.classList.add('kurang');

        } else {

            labelKembalian.textContent =
                'Kembalian';

            nilaiKembalian.textContent =
                formatRupiah(selisih);

            boxKembalian.classList.remove('kurang');
        }

        validasiPembayaran();
    }

    // =====================================
    // VALIDASI PEMBAYARAN
    // =====================================

    function validasiPembayaran() {

        if (totalQty <= 0) {

            btnBayar.disabled = true;

            return;
        }

        if (getMetode() === 'Tunai') {

            const uang =
                Number(uangBayar.value);

            btnBayar.disabled =
                uangBayar.value === '' ||
                !Number.isSafeInteger(uang) ||
                uang < totalBelanja;

        } else {

            btnBayar.disabled =
                !konfirmasiBayar.checked;
        }
    }

    // =====================================
    // UBAH METODE PEMBAYARAN
    // =====================================

    function ubahMetode() {

        const tunai =
            getMetode() === 'Tunai';

        bagianTunai.hidden = !tunai;

        bagianNonTunai.hidden = tunai;

        uangBayar.required = tunai;

        uangBayar.disabled = !tunai;

        konfirmasiBayar.disabled = tunai;

        konfirmasiBayar.required = !tunai;

        konfirmasiBayar.checked = false;

        hitungKembalian();
    }

    metodePembayaran.forEach(metode => {

        metode.addEventListener(
            'change',
            ubahMetode
        );

    });

    uangBayar.addEventListener(
        'input',
        hitungKembalian
    );

    konfirmasiBayar.addEventListener(
        'change',
        validasiPembayaran
    );

    // =====================================
    // TOMBOL NOMINAL CEPAT
    // =====================================

    document.querySelectorAll(
        '[data-nominal]'
    ).forEach(button => {

        button.addEventListener('click', () => {

            const nominal =
                button.dataset.nominal;

            if (nominal === 'pas') {

                uangBayar.value = totalBelanja;

            } else {

                uangBayar.value =
                    (Number(uangBayar.value) || 0)
                    + Number(nominal);
            }

            hitungKembalian();

        });

    });

    // =====================================
    // KONFIRMASI PEMBAYARAN
    // =====================================

    formPembayaran.addEventListener(
        'submit',
        function (event) {

            validasiPembayaran();

            if (btnBayar.disabled) {

                event.preventDefault();

                return;
            }

            const konfirmasi = confirm(
                'Proses pembayaran ' +
                formatRupiah(totalBelanja) +
                ' melalui ' +
                getMetode() +
                '?'
            );

            if (!konfirmasi) {

                event.preventDefault();

                return;
            }

            btnBayar.disabled = true;

            btnBayar.innerHTML = `
                <span class="spinner-border
                             spinner-border-sm">
                </span>

                Memproses...
            `;
        }
    );

    // Mengembalikan tombol saat kembali ke halaman

    window.addEventListener('pageshow', () => {

        btnBayar.innerHTML = tombolAwal;

        ubahMetode();
    });

    ubahMetode();

})();

</script>