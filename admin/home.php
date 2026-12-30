<?php

// Mengambil jumlah data
$ringkasan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM produk) AS produk,
        (SELECT COUNT(*) FROM kategori) AS kategori,
        (SELECT COUNT(*) FROM brand) AS brand,
        (SELECT COUNT(*) FROM distributor) AS distributor,
        (SELECT COALESCE(SUM(stok), 0) FROM produk) AS stok,
        (SELECT COUNT(*) FROM pembayaran
         WHERE status = 'Lunas') AS lunas,
        (SELECT COUNT(*) FROM pembayaran
         WHERE status = 'Menunggu') AS menunggu
"));

// Mengambil total pendapatan
$pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(d.harga_jual * d.qty), 0) AS total
    FROM detail_pembayaran d
    INNER JOIN pembayaran p
        ON d.kd_pembayaran = p.kd_pembayaran
    WHERE p.status = 'Lunas'
"));

// Mengambil data produk
$dataProduk = tampilData("
    SELECT
        p.kd_produk,
        p.nm_produk,
        p.harga_jual,
        p.stok,
        b.nm_brand,
        k.nm_kategori
    FROM produk p
    LEFT JOIN brand b
        ON p.kd_brand = b.kd_brand
    LEFT JOIN kategori k
        ON p.kd_kategori = k.kd_kategori
    ORDER BY p.kd_produk DESC
    LIMIT 5
");

// Grafik penjualan per bulan
$tahun = (int) date('Y');

$penjualanBulanan = array_fill(0, 12, 0);

$queryGrafik = mysqli_query($conn, "
    SELECT
        MONTH(p.tgl_bayar) AS bulan,
        SUM(d.harga_jual * d.qty) AS total
    FROM pembayaran p
    INNER JOIN detail_pembayaran d
        ON p.kd_pembayaran = d.kd_pembayaran
    WHERE p.status = 'Lunas'
    AND YEAR(p.tgl_bayar) = $tahun
    GROUP BY MONTH(p.tgl_bayar)
    ORDER BY bulan ASC
");

while ($row = mysqli_fetch_assoc($queryGrafik)) {
    $penjualanBulanan[$row['bulan'] - 1] = (float) $row['total'];
}

// Grafik produk berdasarkan kategori
$namaKategori = [];
$jumlahProduk = [];

$queryKategori = mysqli_query($conn, "
    SELECT
        k.nm_kategori,
        COUNT(p.kd_produk) AS jumlah
    FROM kategori k
    LEFT JOIN produk p
        ON k.kd_kategori = p.kd_kategori
    GROUP BY k.kd_kategori, k.nm_kategori
    ORDER BY k.nm_kategori ASC
");

while ($row = mysqli_fetch_assoc($queryKategori)) {
    $namaKategori[] = $row['nm_kategori'];
    $jumlahProduk[] = (int) $row['jumlah'];
}

?>

<!-- Header Dashboard Modern -->

<?php

$namaAdmin = $_SESSION['nama_lengkap'] ?? 'Admin';

$namaDepan = explode(' ', trim($namaAdmin))[0];

$namaDepan = ucfirst(strtolower($namaDepan));

?>

<div class="garage-dashboard-header">

    <div class="garage-hero">

        <!-- Dekorasi Background -->
        <div class="garage-circle circle-one"></div>
        <div class="garage-circle circle-two"></div>

        <div class="garage-watermark">
            807
        </div>

        <!-- Konten Banner -->
        <div class="garage-hero-content">

            <div class="garage-label">

                <span class="garage-dot"></span>

                807 GARAGE • ADMIN

            </div>

            <h1>

                <span id="sapaanAdmin">Halo</span>,
                <br>

                <span class="garage-name">

                    <?= htmlspecialchars($namaDepan); ?>!

                </span>

            </h1>

            <p>

                Pantau penjualan, kelola stok, dan
                kembangkan bisnismu hari ini.

            </p>

            <div class="garage-actions">

                <a href="index.php?page=halaman/transaksi/tambah"
                   class="garage-btn-primary">

                    <i class="bi bi-cart-plus"></i>

                    Mulai Transaksi

                </a>

                <a href="index.php?page=halaman/produk/tambah"
                   class="garage-btn-secondary">

                    <i class="bi bi-plus-lg"></i>

                    Tambah Produk

                </a>

            </div>

        </div>

        <!-- Gambar Sepatu -->
        <div class="garage-hero-image">

            <img src="assets/img/701.png"
                 alt="Sneaker 807 Garage"
                 onerror="this.style.display='none'">

        </div>

    </div>

    <!-- Judul Ringkasan -->
    <div class="garage-section-title">

        <div>

            <h3>Ringkasan Toko</h3>

            <p>Informasi terkini mengenai toko kamu.</p>

        </div>

        <a href="index.php?page=halaman/laporan/tampil"
           class="garage-report-link">

            Lihat Laporan

            <i class="bi bi-arrow-up-right"></i>

        </a>

    </div>

</div>

<script>

    function perbaruiSapaan() {

        const jam = new Date().getHours();

        let sapaan;

        if (jam >= 5 && jam < 11) {

            sapaan = 'Selamat pagi';

        } else if (jam >= 11 && jam < 15) {

            sapaan = 'Selamat siang';

        } else if (jam >= 15 && jam < 18) {

            sapaan = 'Selamat sore';

        } else {

            sapaan = 'Selamat malam';

        }

        document.getElementById('sapaanAdmin').textContent =
            sapaan;

    }

    perbaruiSapaan();

    setInterval(perbaruiSapaan, 60000);

</script>
<!-- Konten Dashboard -->
<div class="app-content">
    <div class="container-fluid">
        <?php require __DIR__ . '/ringkas-online.php'; ?>

        <!-- Informasi Master Data -->
        <div class="row g-3 mb-4">

            <!-- Total Produk -->
            <div class="col-lg-3 col-6">

                <div class="small-box text-bg-primary mb-0">

                    <div class="inner">

                        <h3><?= $ringkasan['produk']; ?></h3>

                        <p>Total Produk</p>

                    </div>

                    <i class="small-box-icon bi bi-box-seam"
                       style="font-size:70px;"></i>

                    <a href="index.php?page=halaman/produk/tampil"
                       class="small-box-footer link-light
                              link-underline-opacity-0">

                        Lihat Detail
                        <i class="bi bi-arrow-right-circle"></i>

                    </a>

                </div>

            </div>

            <!-- Total Kategori -->
            <div class="col-lg-3 col-6">

                <div class="small-box text-bg-success mb-0">

                    <div class="inner">

                        <h3><?= $ringkasan['kategori']; ?></h3>

                        <p>Total Kategori</p>

                    </div>

                    <i class="small-box-icon bi bi-tags-fill"
                       style="font-size:70px;"></i>

                    <a href="index.php?page=halaman/kategori/tampil"
                       class="small-box-footer link-light
                              link-underline-opacity-0">

                        Lihat Detail
                        <i class="bi bi-arrow-right-circle"></i>

                    </a>

                </div>

            </div>

            <!-- Total Brand -->
            <div class="col-lg-3 col-6">

                <div class="small-box text-bg-warning mb-0">

                    <div class="inner">

                        <h3><?= $ringkasan['brand']; ?></h3>

                        <p>Total Brand</p>

                    </div>

                    <i class="small-box-icon bi bi-award-fill"
                       style="font-size:70px;"></i>

                    <a href="index.php?page=halaman/brand/tampil"
                       class="small-box-footer link-dark
                              link-underline-opacity-0">

                        Lihat Detail
                        <i class="bi bi-arrow-right-circle"></i>

                    </a>

                </div>

            </div>

            <!-- Total Distributor -->
            <div class="col-lg-3 col-6">

                <div class="small-box text-bg-danger mb-0">

                    <div class="inner">

                        <h3><?= $ringkasan['distributor']; ?></h3>

                        <p>Total Distributor</p>

                    </div>

                    <i class="small-box-icon bi bi-truck"
                       style="font-size:70px;"></i>

                    <a href="index.php?page=halaman/distributor/tampil"
                       class="small-box-footer link-light
                              link-underline-opacity-0">

                        Lihat Detail
                        <i class="bi bi-arrow-right-circle"></i>

                    </a>

                </div>

            </div>

        </div>

        <!-- Informasi Penjualan -->
        <div class="row g-3 mb-4">

            <!-- Pendapatan -->
            <div class="col-lg-4 col-md-6">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-success">
                        <i class="bi bi-cash-stack"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Total Pendapatan
                        </span>

                        <span class="info-box-number fs-5">

                            Rp <?= number_format(
                                $pendapatan['total'],
                                0,
                                ',',
                                '.'
                            ); ?>

                        </span>

                    </div>

                </div>

            </div>

            <!-- Stok Produk -->
            <div class="col-lg-4 col-md-6">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-primary">
                        <i class="bi bi-boxes"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Total Stok Produk
                        </span>

                        <span class="info-box-number fs-5">

                            <?= $ringkasan['stok']; ?> Pasang

                        </span>

                    </div>

                </div>

            </div>

            <!-- Pembayaran Menunggu -->
            <div class="col-lg-4 col-md-12">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Menunggu Pembayaran
                        </span>

                        <span class="info-box-number fs-5">

                            <?= $ringkasan['menunggu']; ?> Transaksi

                        </span>

                    </div>

                </div>

            </div>

        </div>

        <!-- Grafik Dashboard -->
        <div class="row g-3 mb-4">

            <!-- Grafik Penjualan -->
            <div class="col-lg-8">

                <div class="card card-primary card-outline h-100">

                    <div class="card-header">

                        <h3 class="card-title">

                            <i class="bi bi-graph-up-arrow me-2"></i>

                            Grafik Penjualan Tahun <?= $tahun; ?>

                        </h3>

                    </div>

                    <div class="card-body">

                        <div style="height:320px; position:relative;">

                            <canvas id="grafikPenjualan"></canvas>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Grafik Kategori -->
            <div class="col-lg-4">

                <div class="card card-success card-outline h-100">

                    <div class="card-header">

                        <h3 class="card-title">

                            <i class="bi bi-pie-chart-fill me-2"></i>

                            Produk per Kategori

                        </h3>

                    </div>

                    <div class="card-body">

                        <div style="height:320px; position:relative;">

                            <?php if (array_sum($jumlahProduk) > 0) { ?>

                                <canvas id="grafikKategori"></canvas>

                            <?php } else { ?>

                                <p class="text-center text-secondary mt-5">
                                    Belum ada data produk.
                                </p>

                            <?php } ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Tabel Produk -->
        <div class="row">

            <div class="col-12">

                <div class="card card-primary card-outline mb-4">

                    <div class="card-header">

                        <h3 class="card-title">

                            <i class="bi bi-box-seam me-2"></i>

                            Daftar Produk

                        </h3>

                        <div class="card-tools">

                            <a href="index.php?page=halaman/produk/tampil"
                               class="btn btn-primary btn-sm">

                                Lihat Semua
                                <i class="bi bi-arrow-right"></i>

                            </a>

                        </div>

                    </div>

                    <div class="card-body">

                        <div class="table-responsive">

                            <table class="table table-bordered table-striped
                                          table-hover align-middle">

                                <thead class="table-dark">

                                    <tr>
                                        <th class="text-center">No</th>
                                        <th>Nama Produk</th>
                                        <th>Brand</th>
                                        <th>Kategori</th>
                                        <th>Harga Jual</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-center">Status</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php
                                    $no = 1;

                                    foreach ($dataProduk as $produk) {
                                    ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <td class="fw-semibold">

                                            <?= htmlspecialchars(
                                                $produk['nm_produk']
                                            ); ?>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $produk['nm_brand'] ?? '-'
                                            ); ?>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $produk['nm_kategori'] ?? '-'
                                            ); ?>

                                        </td>

                                        <td>

                                            Rp <?= number_format(
                                                $produk['harga_jual'],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>

                                        </td>

                                        <td class="text-center">

                                            <?= (int) $produk['stok']; ?>

                                        </td>

                                        <td class="text-center">

                                            <?php if ($produk['stok'] <= 0) { ?>

                                                <span class="badge text-bg-danger">
                                                    Habis
                                                </span>

                                            <?php } elseif ($produk['stok'] <= 5) { ?>

                                                <span class="badge text-bg-warning">
                                                    Stok Menipis
                                                </span>

                                            <?php } else { ?>

                                                <span class="badge text-bg-success">
                                                    Tersedia
                                                </span>

                                            <?php } ?>

                                        </td>

                                    </tr>

                                    <?php } ?>

                                    <?php if (empty($dataProduk)) { ?>

                                        <tr>

                                            <td colspan="7"
                                                class="text-center text-secondary">

                                                Belum ada data produk.

                                            </td>

                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</div>

<!-- Grafik Chart.js -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.error('Chart.js belum dimuat.');
        return;
    }

    // Grafik Penjualan Bulanan
    const grafikPenjualan =
        document.getElementById('grafikPenjualan');

    if (grafikPenjualan) {

        new Chart(grafikPenjualan, {

            type: 'bar',

            data: {

                labels: [
                    'Jan', 'Feb', 'Mar', 'Apr',
                    'Mei', 'Jun', 'Jul', 'Agu',
                    'Sep', 'Okt', 'Nov', 'Des'
                ],

                datasets: [{

                    label: 'Penjualan',

                    data: <?= json_encode($penjualanBulanan); ?>,

                    backgroundColor: 'rgba(13, 110, 253, 0.80)',

                    borderColor: '#0d6efd',

                    borderWidth: 1,

                    borderRadius: 6,

                    maxBarThickness: 45

                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label: function(context) {

                                return 'Rp ' +
                                    context.raw.toLocaleString('id-ID');

                            }

                        }

                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {

                            callback: function(value) {

                                return 'Rp ' +
                                    value.toLocaleString('id-ID');

                            }

                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }

    // Grafik Produk Berdasarkan Kategori
    const grafikKategori =
        document.getElementById('grafikKategori');

    if (grafikKategori) {

        new Chart(grafikKategori, {

            type: 'doughnut',

            data: {

                labels: <?= json_encode(
                    $namaKategori,
                    JSON_HEX_TAG | JSON_HEX_AMP
                ); ?>,

                datasets: [{

                    data: <?= json_encode($jumlahProduk); ?>,

                    backgroundColor: [
                        '#0d6efd',
                        '#198754',
                        '#ffc107',
                        '#dc3545',
                        '#6f42c1',
                        '#0dcaf0',
                        '#fd7e14',
                        '#20c997'
                    ],

                    borderWidth: 2,

                    hoverOffset: 8

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '65%',

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }

                    }

                }

            }

        });

    }

});

</script>