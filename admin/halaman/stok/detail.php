<?php

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    echo '<div class="alert alert-danger m-3">
            ID stok tidak valid!
          </div>';

    return;
}

$sql = "SELECT
            s.*,
            p.kode_produk,
            p.nm_produk,
            p.stok,
            b.nm_brand,
            k.nm_kategori,
            u.nm_ukuran,
            w.nm_warna,
            d.nm_distributor

        FROM stok_produk s

        LEFT JOIN produk p
            ON s.kd_barang = p.kd_produk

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

        WHERE s.kd_stok = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($hasil);

if (!$data) {

    echo '<div class="alert alert-warning m-3">
            Data stok tidak ditemukan!
          </div>';

    return;
}

$totalBiaya = $data['qty'] * $data['harga_beli'];

?>

<div class="app-content-header">
    <div class="container-fluid">

        <div class="row">

            <div class="col-sm-6">

                <h1 class="mb-0 fs-3">
                    Detail Stok Masuk
                </h1>

            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="index.php?page=halaman/stok/tampil">
                            Stok Produk
                        </a>
                    </li>

                    <li class="breadcrumb-item active">
                        Detail
                    </li>

                </ol>

            </div>

        </div>

    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <div class="card card-primary card-outline mb-4">

            <div class="card-header">

                <h3 class="card-title">

                    <i class="bi bi-receipt me-2"></i>
                    Informasi Stok Masuk

                </h3>

                <div class="card-tools">

                    <span class="badge text-bg-primary fs-6">

                        <?= htmlspecialchars(
                            $data['kode_stok'] ?? '-'
                        ); ?>

                    </span>

                </div>

            </div>

            <div class="card-body">

                <div class="row">

                    <!-- Informasi Produk -->
                    <div class="col-md-6">

                        <h5 class="text-primary fw-bold mb-3">

                            <i class="bi bi-box-seam me-2"></i>
                            Informasi Produk

                        </h5>

                        <table class="table table-bordered">

                            <tr>
                                <th>Kode Produk</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['kode_produk'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Nama Produk</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['nm_produk']
                                        ?? 'Produk tidak ditemukan'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Brand</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['nm_brand'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Kategori</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['nm_kategori'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Ukuran</th>
                                <td>
                                    EU <?= htmlspecialchars(
                                        $data['nm_ukuran'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Warna</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['nm_warna'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Distributor Saat Ini</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $data['nm_distributor'] ?? '-'
                                    ); ?>
                                </td>
                            </tr>

                        </table>

                    </div>

                    <!-- Informasi Stok -->
                    <div class="col-md-6">

                        <h5 class="text-success fw-bold mb-3">

                            <i class="bi bi-boxes me-2"></i>
                            Informasi Penerimaan

                        </h5>

                        <table class="table table-bordered">

                            <tr>
                                <th>Tanggal Masuk</th>

                                <td>
                                    <?= date(
                                        'd-m-Y',
                                        strtotime($data['tgl_masuk'])
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Jumlah Masuk</th>

                                <td class="fw-bold text-success">

                                    <?= $data['qty'] > 0
                                        ? '+' . (int) $data['qty'] . ' Pasang'
                                        : 'Tidak tercatat'; ?>

                                </td>
                            </tr>

                            <tr>
                                <th>Stok Saat Ini</th>

                                <td>

                                    <?= $data['stok'] !== null
                                        ? (int) $data['stok'] . ' Pasang'
                                        : '-'; ?>

                                </td>
                            </tr>

                            <tr>
                                <th>Harga Beli</th>

                                <td>
                                    Rp <?= number_format(
                                        $data['harga_beli'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Harga Jual</th>

                                <td>
                                    Rp <?= number_format(
                                        $data['harga_jual'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>
                                </td>
                            </tr>

                        </table>

                        <div class="alert alert-success">

                            <small>Total Biaya Pembelian</small>

                            <h3 class="fw-bold mb-0 mt-2">

                                <?= $data['qty'] > 0
                                    ? 'Rp ' . number_format(
                                        $totalBiaya, 0, ',', '.'
                                    )
                                    : 'Tidak tercatat'; ?>

                            </h3>

                        </div>

                    </div>

                </div>

            </div>

            <div class="card-footer">

                <a href="index.php?page=halaman/stok/tampil"
                   class="btn btn-secondary">

                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali

                </a>

                <button onclick="window.print()"
                        class="btn btn-primary float-end">

                    <i class="bi bi-printer me-1"></i>
                    Cetak

                </button>

            </div>

        </div>

    </div>
</div>

<style>

@media print {

    .app-sidebar,
    .app-header,
    .app-footer,
    .card-footer,
    .breadcrumb {
        display: none !important;
    }

    .app-main {
        margin: 0 !important;
        width: 100% !important;
    }

    .card {
        box-shadow: none !important;
    }

}

</style>