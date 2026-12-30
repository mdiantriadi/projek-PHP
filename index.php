<?php

// ==========================================
// 807 GARAGE
// BERANDA TOKO ONLINE
// ==========================================

// ==========================================
// 1. PENGATURAN SESSION PEMBELI
// ==========================================

session_name('GARAGEPEMBELI');

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => !empty($_SERVER['HTTPS'])
                         && $_SERVER['HTTPS'] !== 'off',
]);

header('Cache-Control: no-store');

// ==========================================
// 2. KEAMANAN AKSES FILE
// ==========================================

define('TOKO_807', true);

// ==========================================
// 3. FUNGSI OUTPUT HTML
// ==========================================

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ==========================================
// 4. FUNGSI FORMAT RUPIAH
// ==========================================

function rupiah($value)
{
    return 'Rp' . number_format(
        (float) $value,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 5. FUNGSI FOTO PRODUK
// ==========================================

function fotoProduk($produk)
{
    // Foto dari database

    $file = basename(
        $produk['foto_produk'] ?? ''
    );

    $folder = 'admin/uploads/produk/';

    // Memeriksa file gambar

    if (
        preg_match('/\.(png|webp|jpe?g)$/i', $file)
        && is_file(__DIR__ . '/' . $folder . $file)
    ) {

        return $folder . rawurlencode($file);
    }

    // Foto cadangan

    $foto = [
        'PRD001' => '701.png',
        'PRD002' => '702.png',
    ];

    $kode = strtoupper(
        trim($produk['kode_produk'])
    );

    if (isset($foto[$kode])) {

        return 'admin/assets/img/' . $foto[$kode];
    }

    return null;
}

// ==========================================
// 6. INISIALISASI VARIABEL
// ==========================================

$nama   = '';
$produk = [];
$gagal  = false;

// ==========================================
// 7. KONEKSI DATABASE
// ==========================================

try {

    mysqli_report(
        MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
    );

    require __DIR__ . '/admin/koneksi.php';

    $conn->set_charset('utf8mb4');

    // ======================================
    // 8. MEMERIKSA AKUN PELANGGAN
    // ======================================

    if (isset($_SESSION['id'])) {

        $akun = $conn->execute_query(

            "SELECT
                id_pelanggan,
                nama_lengkap,
                email

             FROM pelanggan

             WHERE id_pelanggan = ?

             AND status = 'Aktif'

             LIMIT 1",

            [$_SESSION['id']]

        )->fetch_assoc();

        $nama = $akun['nama_lengkap'] ?? '';

        // Menghapus session akun nonaktif

        if (!$akun) {

            unset($_SESSION['id']);
        }
    }

    // ======================================
    // 9. MENGAMBIL DATA PRODUK
    // ======================================

    $query = "SELECT

                p.kode_produk,
                p.nm_produk,
                p.harga_jual,
                p.stok,
                p.deskripsi,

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

              ORDER BY p.kode_produk DESC";

    $produk = $conn->query($query)
                   ->fetch_all(MYSQLI_ASSOC);

} catch (Throwable $error) {

    error_log(
        'Katalog 807 Garage: '
        . $error->getMessage()
    );

    $gagal = true;
}

// ==========================================
// 10. MENGAMBIL KATEGORI PRODUK
// ==========================================

$kategori = array_unique(

    array_filter(

        array_column(
            $produk,
            'nm_kategori'
        )

    )

);

sort($kategori);

// ==========================================
// 11. MEMANGGIL PROSES KERANJANG
// ==========================================

require __DIR__ . '/keranjang/tas.php';

$ulasan = [];
$unread = 0;
if (!$gagal) {
    require __DIR__ . '/layanan/skema.php';
    foreach ($conn->query('SELECT kode, bintang, komentar FROM ulasan') as $row) {
        $ulasan[$row['kode']][] = $row;
    }
    if ($uid) {
        $unread = $conn->execute_query(
            'SELECT COUNT(*) FROM pemberitahuan WHERE pelanggan=? AND dibaca=0', [$uid]
        )->fetch_row()[0];
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        807 Garage | Koleksi Sepatu
    </title>

    <!-- =====================================
         BOOTSTRAP ICONS
    ====================================== -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- =====================================
         CSS TOKO ONLINE
    ====================================== -->

    <link rel="stylesheet"
          href="toko.css?v=4.0">

    <!-- =====================================
         JAVASCRIPT TOKO ONLINE
    ====================================== -->

    <script src="toko.js?v=2.0" defer></script>

</head>

<body>

    <!-- =====================================
         HEADER DAN NAVBAR
    ====================================== -->

    <header>

        <nav class="wrap">

            <!-- Logo Toko -->

            <a class="logo" href="./">

                <i class="bi bi-shop"></i>

                <b>807</b> GARAGE

            </a>

            <!-- Menu Koleksi -->

            <a href="#koleksi" class="menu-koleksi">

                Koleksi

            </a>

            <!-- =================================
                 PENCARIAN PRODUK
            ================================== -->

            <form role="search" action="#koleksi">

                <input type="search"
                       id="cari"
                       placeholder="Cari sepatu, merek, atau warna"
                       aria-label="Cari produk">

                <button type="submit"
                        aria-label="Cari">

                    <i class="bi bi-search"></i>

                </button>

            </form>

            <!-- =================================
                 MENU KERANJANG
            ================================== -->

            <a class="tas-link"
               href="<?= $uid ? './?tas=1#tas' : 'akun/'; ?>"
               aria-label="Keranjang belanja">

                <i class="bi bi-cart3"></i>

                <span class="tas-counter">

                    <?= array_sum($tas); ?>

                </span>

            </a>

            <!-- =================================
                 MENU AKUN
            ================================== -->

            <a class="akun" href="akun/">

                <i class="bi bi-person-circle"></i>

                <?php if ($nama): ?>

                    <?= e(
                        explode(' ', trim($nama))[0]
                    ); ?>

                <?php else: ?>

                    Masuk

                <?php endif; ?>

            </a>

        </nav>

    </header>

    <!-- =====================================
         KONTEN UTAMA
    ====================================== -->

    <main class="wrap">
        <?php if ($uid): ?>
            <div class="akses-toko">
                <a href="layanan/?menu=favorit"><i class="bi bi-heart"></i> Favorit</a>
                <a href="pesanan/"><i class="bi bi-bag"></i> Pesanan saya</a>
                <a href="layanan/?menu=kabar"><i class="bi bi-bell"></i> Notifikasi (<?= $unread ?>)</a>
            </div>
        <?php endif; ?>

        <!-- =================================
             KERANJANG BELANJA
        ================================== -->

        <?php

        require __DIR__ . '/keranjang/daftar_tas.php';

        ?>

        <!-- =================================
             HERO BANNER
        ================================== -->

        <section class="hero">

            <div>

                <small>

                    807 GARAGE
                    &nbsp; / &nbsp;
                    SNEAKERS &amp; SPORTSWEAR

                </small>

                <h1>

                    Every Step

                    <br>

                    <em>Starts Here.</em>

                </h1>

                <a href="#koleksi">

                    Lihat koleksi

                    <i class="bi bi-arrow-down-right"></i>

                </a>

            </div>

            <!-- Gambar Banner -->

            <img src="admin/assets/img/702.png"
                 alt="Koleksi sepatu 807 Garage">

        </section>

        <!-- =================================
             KOLEKSI PRODUK
        ================================== -->

        <section id="koleksi">

            <!-- Judul Koleksi -->

            <div class="judul">

                <h2>Koleksi Sepatu</h2>

                <span id="jumlah"
                      aria-live="polite">
                </span>

            </div>

            <!-- Database bermasalah -->

            <?php if ($gagal): ?>

                <p>

                    Katalog belum bisa dimuat.

                    <a href="./">Coba lagi</a>

                </p>

            <!-- Produk kosong -->

            <?php elseif (!$produk): ?>

                <p>Belum ada produk di katalog.</p>

            <?php else: ?>

                <!-- =========================
                     FILTER PRODUK
                ========================== -->

                <div class="filter">

                    <!-- Filter Kategori -->

                    <select id="kategori"
                            aria-label="Kategori">

                        <option value="">
                            Semua kategori
                        </option>

                        <?php foreach ($kategori as $item): ?>

                            <option value="<?= e($item); ?>">

                                <?= e($item); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <!-- Filter Harga -->

                    <select id="urut"
                            aria-label="Urutan produk">

                        <option value="0">
                            Urutan katalog
                        </option>

                        <option value="1">
                            Harga terendah
                        </option>

                        <option value="-1">
                            Harga tertinggi
                        </option>

                    </select>

                    <!-- Filter Stok -->

                    <label>

                        <input type="checkbox"
                               id="stok">

                        Stok tersedia

                    </label>

                    <!-- Reset Filter -->

                    <button type="button" id="reset">

                        <i class="bi bi-arrow-counterclockwise"></i>

                        Atur ulang

                    </button>

                </div>

                <!-- Produk tidak ditemukan -->

                <p id="kosong" hidden>

                    <i class="bi bi-search"></i>

                    Produk tidak ditemukan.
                    Coba kata lain atau atur ulang filter.

                </p>

                <!-- =========================
                     GRID PRODUK
                ========================== -->

                <div id="grid">

                    <?php foreach ($produk as $p): ?>

                        <?php

                        // Mengambil foto produk

                        $foto = fotoProduk($p);

                        // Mengambil stok produk

                        $stok = max(
                            0,
                            (int) $p['stok']
                        );

                        // Mengambil ukuran

                        $ukuran = !empty($p['nm_ukuran'])
                            ? 'EU ' . $p['nm_ukuran']
                            : '';

                        // Mengambil warna

                        $warna = $p['nm_warna'] ?? '';

                        // Menggabungkan ukuran dan warna

                        $varian = implode(

                            ' · ',

                            array_filter([
                                $ukuran,
                                $warna
                            ])

                        );

                        ?>

                        <!-- =====================
                             CARD PRODUK
                        ====================== -->

                        <article
                            data-kode="<?= e($p['kode_produk']); ?>"
                            data-kategori="<?= e($p['nm_kategori']); ?>"
                            data-harga="<?= (float) $p['harga_jual']; ?>"
                            data-stok="<?= $stok; ?>">

                            <!-- Foto Produk -->

                            <div class="foto">

                                <?php if ($foto): ?>

                                    <img src="<?= e($foto); ?>"
                                         alt="<?= e($p['nm_produk']); ?>"
                                         loading="lazy">

                                <?php else: ?>

                                    <i class="bi bi-image"></i>

                                <?php endif; ?>

                                <!-- Badge Stok -->

                                <span>

                                    <?php if ($stok > 0): ?>

                                        <?= $stok; ?> Pasang

                                    <?php else: ?>

                                        Habis

                                    <?php endif; ?>

                                </span>

                            </div>

                            <!-- Informasi Produk -->

                            <div class="info">

                                <small>

                                    <?= e($p['nm_brand']); ?>

                                    &bull;

                                    <?= e($p['nm_kategori']); ?>

                                </small>

                                <h3><?= e($p['nm_produk']); ?></h3>

                                <p><?= e($varian); ?></p>

                                <strong>

                                    <?= rupiah(
                                        $p['harga_jual']
                                    ); ?>

                                </strong>

                            </div>

                            <!-- Tombol Detail -->

                            <button type="button"
                                    class="detail"
                                    aria-label="Lihat detail <?= e($p['nm_produk']); ?>">

                                <i class="bi bi-arrow-up-right"></i>

                            </button>

                            <!-- =====================
                                 TEMPLATE DETAIL
                            ====================== -->

                            <template>

                                <!-- Deskripsi Produk -->

                                <p>

                                    <?= nl2br(
                                        e($p['deskripsi'])
                                    ); ?>

                                </p>

                                <!-- Kode Produk -->

                                <small><?= e($p['kode_produk']); ?></small>

                                <!-- Form Tambah Keranjang -->

                                <?php

                                require __DIR__
                                    . '/keranjang/pilih.php';

                                ?>

                                <?php if ($uid): ?>
                                    <form method="post" action="layanan/?menu=favorit">
                                        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                                        <input type="hidden" name="kode" value="<?= e($p['kode_produk']) ?>">
                                        <button class="suka807" name="aksi" value="favorit">♡ Simpan favorit</button>
                                    </form>
                                <?php endif; ?>
                                <?php foreach ($ulasan[$p['kode_produk']] ?? [] as $review): ?>
                                    <p><?= str_repeat('★', (int) $review['bintang']) ?> · <?= e($review['komentar']) ?></p>
                                <?php endforeach; ?>
                            </template>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <!-- =====================================
         MODAL DETAIL PRODUK
    ====================================== -->

    <dialog aria-label="Detail produk">

        <!-- Tombol Tutup -->

        <form method="dialog">

            <button aria-label="Tutup">

                <i class="bi bi-x-lg"></i>

            </button>

        </form>

        <!-- Isi Detail Produk -->

        <div id="isi"></div>

    </dialog>

    <!-- =====================================
         FOOTER WEBSITE
    ====================================== -->

    <footer class="wrap">

        <p>

            &copy; <?= date('Y'); ?>

            <strong>807 GARAGE</strong>

            All rights reserved.

        </p>

        <small>Sneakers &amp; Sportswear</small>

    </footer>

</body>

</html>
