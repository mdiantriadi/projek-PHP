<?php

$page = $_GET['page'] ?? '';

if (!is_string($page)) {
    $page = '';
}

$level = $_SESSION['level'] ?? '';

$namaLogin = $_SESSION['nama_lengkap'] ?? 'Pengguna';

$masterAktif = preg_match(
    '#^halaman/(kategori|brand|ukuran|warna|distributor)/#',
    $page
);

?>

<aside class="app-sidebar bg-body-secondary shadow"
       data-bs-theme="dark">

    <!-- Logo Website -->
    <div class="sidebar-brand">

        <a href="index.php" class="brand-link">

            <i class="bi bi-shop-window text-warning fs-3"></i>

            <span class="brand-text fw-bold ms-2">

                <span class="text-warning">807</span>
                GARAGE

            </span>

        </a>

    </div>

    <div class="sidebar-wrapper">

        <!-- Informasi Akun -->
        <div class="d-flex align-items-center p-3 border-bottom">

            <div class="me-3">

                <i class="bi bi-person-circle fs-1 text-warning"></i>

            </div>

            <div class="overflow-hidden">

                <div class="fw-bold text-white text-truncate">

                    <?= htmlspecialchars($namaLogin); ?>

                </div>

                <?php if ($level === 'Admin') { ?>

                    <span class="badge text-bg-primary">

                        <i class="bi bi-shield-lock me-1"></i>
                        Administrator

                    </span>

                <?php } else { ?>

                    <span class="badge text-bg-success">

                        <i class="bi bi-person-badge me-1"></i>
                        Kasir

                    </span>

                <?php } ?>

            </div>

        </div>

        <!-- Navigasi -->
        <nav class="mt-2">

            <ul class="nav sidebar-menu flex-column"
                data-lte-toggle="treeview"
                role="menu"
                data-accordion="false"
                id="navigation">

                <!-- Dashboard -->
                <li class="nav-header">MENU UTAMA</li>

                <li class="nav-item">

                    <a href="index.php"
                       class="nav-link <?= $page === '' ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-speedometer2"></i>

                        <p>Dashboard</p>

                    </a>

                </li>

                <!-- KHUSUS ADMIN -->
                <?php if ($level === 'Admin') { ?>

                <li class="nav-header">MANAJEMEN DATA</li>

                <li class="nav-item <?= $masterAktif ? 'menu-open' : ''; ?>">

                    <a href="#"
                       class="nav-link <?= $masterAktif ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-database-fill"></i>

                        <p>

                            Master Data

                            <i class="nav-arrow bi bi-chevron-right"></i>

                        </p>

                    </a>

                    <ul class="nav nav-treeview">

                        <!-- Kategori -->
                        <li class="nav-item">

                            <a href="index.php?page=halaman/kategori/tampil"
                               class="nav-link <?= str_starts_with($page, 'halaman/kategori/') ? 'active' : ''; ?>">

                                <i class="nav-icon bi bi-tags"></i>

                                <p>Data Kategori</p>

                            </a>

                        </li>

                        <!-- Brand -->
                        <li class="nav-item">

                            <a href="index.php?page=halaman/brand/tampil"
                               class="nav-link <?= str_starts_with($page, 'halaman/brand/') ? 'active' : ''; ?>">

                                <i class="nav-icon bi bi-award"></i>

                                <p>Data Brand</p>

                            </a>

                        </li>

                        <!-- Ukuran -->
                        <li class="nav-item">

                            <a href="index.php?page=halaman/ukuran/tampil"
                               class="nav-link <?= str_starts_with($page, 'halaman/ukuran/') ? 'active' : ''; ?>">

                                <i class="nav-icon bi bi-rulers"></i>

                                <p>Data Ukuran</p>

                            </a>

                        </li>

                        <!-- Warna -->
                        <li class="nav-item">

                            <a href="index.php?page=halaman/warna/tampil"
                               class="nav-link <?= str_starts_with($page, 'halaman/warna/') ? 'active' : ''; ?>">

                                <i class="nav-icon bi bi-palette"></i>

                                <p>Data Warna</p>

                            </a>

                        </li>

                        <!-- Distributor -->
                        <li class="nav-item">

                            <a href="index.php?page=halaman/distributor/tampil"
                               class="nav-link <?= str_starts_with($page, 'halaman/distributor/') ? 'active' : ''; ?>">

                                <i class="nav-icon bi bi-truck"></i>

                                <p>Data Distributor</p>

                            </a>

                        </li>

                    </ul>

                </li>

                <!-- Produk -->
                <li class="nav-header">MANAJEMEN PRODUK</li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/produk/tampil"
                       class="nav-link <?= str_starts_with($page, 'halaman/produk/') ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-box-seam"></i>

                        <p>Data Produk</p>

                    </a>

                </li>

                <!-- Stok Produk -->
                <li class="nav-item">

                    <a href="index.php?page=halaman/stok/tampil"
                       class="nav-link <?= str_starts_with($page, 'halaman/stok/') ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-boxes"></i>

                        <p>Stok Produk</p>

                    </a>

                </li>

                <?php } ?>

                <!-- ADMIN DAN KASIR -->
                <li class="nav-header">TRANSAKSI</li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/transaksi/tambah"
                       class="nav-link <?= $page === 'halaman/transaksi/tambah' ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-cart-plus-fill"></i>

                        <p>Kasir</p>

                    </a>

                </li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/transaksi/tampil"
                       class="nav-link <?= in_array($page, [
                           'halaman/transaksi/tampil',
                           'halaman/transaksi/detail'
                       ], true) ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-receipt"></i>

                        <p>Data Transaksi</p>

                    </a>

                </li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/pembayaran/tampil"
                       class="nav-link <?= str_starts_with($page, 'halaman/pembayaran/') ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-credit-card"></i>

                        <p>Pembayaran</p>

                    </a>

                </li>

                <!-- KHUSUS ADMIN -->
                <?php if ($level === 'Admin') { ?>

                <li class="nav-item">
                    <a href="../pembayaran/?admin=1" class="nav-link">
                        <i class="nav-icon bi bi-bag-check"></i>
                        <p>Pesanan Online</p>
                    </a>
                </li>

                <?php foreach (['laporan'=>'Statistik & Laporan', 'pelanggan'=>'Pelanggan', 'retur'=>'Retur Online'] as $tujuan => $label): ?>
                    <li class="nav-item">
                        <a href="../layanan/?admin=1&amp;menu=<?= $tujuan ?>" class="nav-link">
                            <i class="nav-icon bi bi-grid"></i>
                            <p><?= $label ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-header">LAPORAN</li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/laporan/tampil"
                       class="nav-link <?= str_starts_with($page, 'halaman/laporan/') ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-bar-chart-line"></i>

                        <p>Laporan Penjualan</p>

                    </a>

                </li>

                <li class="nav-header">PENGATURAN</li>

                <li class="nav-item">

                    <a href="index.php?page=halaman/user/tampil"
                       class="nav-link <?= str_starts_with($page, 'halaman/user/') ? 'active' : ''; ?>">

                        <i class="nav-icon bi bi-people"></i>

                        <p>Data Pengguna</p>

                    </a>

                </li>

                <?php } ?>

                <!-- Logout -->
                <li class="nav-header">AKUN</li>

                <li class="nav-item">

                    <form action="logout.php"
                          method="POST"
                          onsubmit="return confirm('Yakin ingin keluar dari aplikasi?')">

                        <input type="hidden"
                               name="token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <button type="submit"
                                class="nav-link text-danger border-0
                                       w-100 text-start bg-transparent">

                            <i class="nav-icon bi bi-box-arrow-right"></i>

                            Logout

                        </button>

                    </form>

                </li>

            </ul>

        </nav>

    </div>

</aside>
