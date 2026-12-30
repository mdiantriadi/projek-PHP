<?php

// ==========================================
// 807 GARAGE
// PROSES KERANJANG BELANJA
// ==========================================

// ==========================================
// 1. MENCEGAH AKSES LANGSUNG
// ==========================================

if (!defined('TOKO_807')) {

    http_response_code(403);

    exit('Akses tidak diizinkan.');
}

// ==========================================
// 2. TOKEN KEAMANAN CSRF
// ==========================================

$_SESSION['token'] ??= bin2hex(
    random_bytes(32)
);

// ==========================================
// 3. MENGAMBIL ID PELANGGAN
// ==========================================

$uid = $gagal
    ? null
    : ($_SESSION['id'] ?? null);

// ==========================================
// 4. MENGELOMPOKKAN DATA PRODUK
// ==========================================

$daftar = array_column(
    $produk,
    null,
    'kode_produk'
);

// ==========================================
// 5. MENGAMBIL DATA KERANJANG
// ==========================================

$tas = $uid
    ? ($_SESSION['tas'][$uid] ?? [])
    : [];

// ==========================================
// 6. MENGAMBIL PESAN NOTIFIKASI
// ==========================================

$pesan = $_SESSION['info_tas'] ?? '';

$jenisPesan = $_SESSION['jenis_tas'] ?? 'success';

unset($_SESSION['info_tas']);
unset($_SESSION['jenis_tas']);

// ==========================================
// 7. PROSES FORM KERANJANG
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================================
    // VALIDASI TOKEN KEAMANAN
    // ======================================

    if (

        !is_string($_POST['token'] ?? null)

        || !hash_equals(
            $_SESSION['token'],
            $_POST['token']
        )

    ) {

        http_response_code(403);

        exit('Sesi berubah. Silakan muat ulang halaman.');
    }

    // ======================================
    // MEMERIKSA KONEKSI DATABASE
    // ======================================

    if ($gagal) {

        http_response_code(503);

        exit('Katalog sedang tidak tersedia.');
    }

    // ======================================
    // MEMERIKSA LOGIN PELANGGAN
    // ======================================

    if (!$uid) {

        header('Location: akun/', true, 303);

        exit;
    }

    // ======================================
    // MENGAMBIL DATA FORM
    // ======================================

    $kode = is_string($_POST['kode'] ?? null)
        ? $_POST['kode']
        : '';

    $aksi = $_POST['aksi'] ?? '';

    $qty = filter_input(
        INPUT_POST,
        'qty',
        FILTER_VALIDATE_INT
    );

    // ======================================
    // MENGAMBIL STOK ASLI DARI DATABASE
    // ======================================

    $batas = max(
        0,
        (int) ($daftar[$kode]['stok'] ?? 0)
    );

    // ======================================
    // PESAN DEFAULT
    // ======================================

    $pesan = 'Jumlah produk tidak valid.';

    $jenisPesan = 'error';

    // ======================================
    // 8. MENGHAPUS PRODUK
    // ======================================

    if ($aksi === 'hapus') {

        if (isset($tas[$kode])) {

            unset($tas[$kode]);

            $pesan = 'Produk berhasil dihapus dari keranjang.';

            $jenisPesan = 'success';

        } else {

            $pesan = 'Produk tidak ditemukan di keranjang.';
        }
    }

    // ======================================
    // 9. MENGOSONGKAN KERANJANG
    // ======================================

    elseif ($aksi === 'kosongkan') {

        $tas = [];

        $pesan = 'Keranjang berhasil dikosongkan.';

        $jenisPesan = 'success';
    }

    // ======================================
    // 10. MENAMBAHKAN PRODUK
    // ======================================

    elseif (

        $aksi === 'tambah'

        && $qty !== false

        && $qty !== null

        && $qty > 0

    ) {

        // Mengambil jumlah produk sebelumnya

        $jumlahLama = $tas[$kode] ?? 0;

        // Menghitung jumlah produk terbaru

        $jumlahBaru = $jumlahLama + $qty;

        // Memeriksa keberadaan produk

        if (!isset($daftar[$kode])) {

            $pesan = 'Produk tidak ditemukan.';

        }

        // Memeriksa ketersediaan stok

        elseif ($batas <= 0) {

            $pesan = 'Maaf, stok produk sudah habis.';

        }

        // Memeriksa jumlah pembelian

        elseif ($jumlahBaru > $batas) {

            $pesan = 'Jumlah pembelian melebihi stok. '
                   . 'Stok tersedia '
                   . $batas
                   . ' pasang.';

        }

        // Menyimpan produk ke keranjang

        else {

            $tas[$kode] = $jumlahBaru;

            $pesan = 'Produk berhasil ditambahkan ke keranjang.';

            $jenisPesan = 'success';
        }
    }

    // ======================================
    // 11. MEMPERBARUI JUMLAH PRODUK
    // ======================================

    elseif (

        $aksi === 'ubah'

        && isset($tas[$kode])

        && $qty !== false

        && $qty !== null

        && $qty > 0

    ) {

        if ($qty > $batas) {

            $pesan = 'Stok tersedia hanya '
                   . $batas
                   . ' pasang.';

        } else {

            $tas[$kode] = $qty;

            $pesan = 'Jumlah produk berhasil diperbarui.';

            $jenisPesan = 'success';
        }
    }

    // ======================================
    // 12. MENYIMPAN SESSION KERANJANG
    // ======================================

    $_SESSION['tas'][$uid] = $tas;

    $_SESSION['info_tas'] = $pesan;

    $_SESSION['jenis_tas'] = $jenisPesan;

    // ======================================
    // 13. REDIRECT KE KERANJANG
    // ======================================

    header('Location: ./?tas=1#tas', true, 303);

    exit;
}
