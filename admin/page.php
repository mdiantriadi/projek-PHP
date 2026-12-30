<?php

require_once __DIR__ . "/auth.php";

$page = $_GET['page'] ?? '';

if (!is_string($page)) {
    $page = '';
}

// Dashboard berdasarkan hak akses
if ($page === '') {

    if ($_SESSION['level'] === 'Admin') {

        include __DIR__ . "/home.php";

    } elseif ($_SESSION['level'] === 'Kasir') {

        include __DIR__ . "/home_kasir.php";

    } else {

        echo '<div class="alert alert-danger m-3">
                Hak akses tidak valid!
              </div>';
    }

    return;
}

// Halaman Admin dan Kasir
$halamanUmum = [
    'halaman/transaksi/tampil',
    'halaman/transaksi/tambah',
    'halaman/transaksi/detail',
    'halaman/pembayaran/tampil',
    'halaman/pembayaran/detail'
];

// Halaman khusus Admin
$halamanAdmin = [

    'halaman/kategori/tampil',
    'halaman/kategori/tambah',
    'halaman/kategori/edit',
    'halaman/kategori/hapus',

    'halaman/brand/tampil',
    'halaman/brand/tambah',
    'halaman/brand/edit',
    'halaman/brand/hapus',

    'halaman/ukuran/tampil',
    'halaman/ukuran/tambah',
    'halaman/ukuran/edit',
    'halaman/ukuran/hapus',

    'halaman/warna/tampil',
    'halaman/warna/tambah',
    'halaman/warna/edit',
    'halaman/warna/hapus',

    'halaman/distributor/tampil',
    'halaman/distributor/tambah',
    'halaman/distributor/edit',
    'halaman/distributor/hapus',

    'halaman/produk/tampil',
    'halaman/produk/tambah',
    'halaman/produk/edit',
    'halaman/produk/hapus',

    'halaman/stok/tampil',
    'halaman/stok/tambah',
    'halaman/stok/detail',

    'halaman/laporan/tampil',

    'halaman/user/tampil',
    'halaman/user/tambah',
    'halaman/user/edit',
    'halaman/user/hapus'
];

$halamanDiizinkan = $halamanUmum;

if ($_SESSION['level'] === 'Admin') {

    $halamanDiizinkan = array_merge(
        $halamanUmum,
        $halamanAdmin
    );
}

// Memeriksa hak akses
if (!in_array($page, $halamanDiizinkan, true)) {

    echo '
    <div class="container-fluid mt-5">

        <div class="text-center">

            <i class="bi bi-shield-lock display-1 text-danger"></i>

            <h2 class="fw-bold mt-3">
                Akses Ditolak
            </h2>

            <p class="text-secondary">
                Anda tidak memiliki izin membuka halaman ini.
            </p>

            <a href="index.php" class="btn btn-primary">

                <i class="bi bi-house-door"></i>
                Kembali ke Dashboard

            </a>

        </div>

    </div>';

    return;
}

// Memanggil halaman
$path = __DIR__ . "/" . $page . ".php";

if (is_file($path)) {

    include $path;

} else {

    echo '
    <div class="alert alert-warning m-3">

        <i class="bi bi-exclamation-triangle me-2"></i>
        Halaman belum tersedia.

    </div>';
}

?>