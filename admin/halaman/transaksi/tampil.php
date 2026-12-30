<?php

$query = "SELECT
            p.*,
            COALESCE(d.total, 0) AS total_transaksi,
            COALESCE(d.jumlah, 0) AS jumlah_produk

          FROM pembayaran p

          LEFT JOIN (
              SELECT
                  kd_pembayaran,
                  SUM(qty * harga_jual) AS total,
                  SUM(qty) AS jumlah
              FROM detail_pembayaran
              GROUP BY kd_pembayaran
          ) d

          ON p.kd_pembayaran = d.kd_pembayaran

          ORDER BY p.kd_pembayaran DESC";

$dataTransaksi = tampilData($query);

$totalTransaksi = count($dataTransaksi);

$totalPenjualan = 0;
$produkTerjual = 0;

foreach ($dataTransaksi as $row) {

    if ($row['status'] === 'Lunas') {

        $totalPenjualan += $row['total_transaksi'];
        $produkTerjual += $row['jumlah_produk'];

    }
}

?>

<div class="app-content-header">
    <div class="container-fluid">

        <div class="row">

            <div class="col-sm-6">

                <h1 class="mb-0 fs-3">
                    Transaksi Penjualan
                </h1>

            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item active">
                        Transaksi
                    </li>

                </ol>

            </div>

        </div>

    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-primary">
                        <i class="bi bi-receipt"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Total Transaksi
                        </span>

                        <span class="info-box-number fs-4">
                            <?= $totalTransaksi; ?>
                        </span>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-success">
                        <i class="bi bi-cash-stack"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Total Penjualan Lunas
                        </span>

                        <span class="info-box-number fs-5">

                            Rp <?= number_format(
                                $totalPenjualan, 0, ',', '.'
                            ); ?>

                        </span>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="info-box shadow-sm mb-0">

                    <span class="info-box-icon text-bg-warning">
                        <i class="bi bi-bag-check"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text">
                            Produk Terjual
                        </span>

                        <span class="info-box-number fs-4">
                            <?= $produkTerjual; ?> Pasang
                        </span>

                    </div>

                </div>

            </div>

        </div>

        <div class="card card-primary card-outline mb-4">

            <div class="card-header">

                <h3 class="card-title">

                    <i class="bi bi-cart3 me-2"></i>
                    Riwayat Transaksi

                </h3>

                <div class="card-tools">

                    <a href="index.php?page=halaman/transaksi/tambah"
                       class="btn btn-primary btn-sm">

                        <i class="bi bi-cart-plus"></i>
                        Transaksi Baru

                    </a>

                </div>

            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table id="myTable"
                           class="table table-bordered table-striped
                                  table-hover align-middle"
                           style="width:100%">

                        <thead class="table-dark">

                            <tr>

                                <th>No</th>
                                <th>Invoice</th>
                                <th>Tanggal</th>
                                <th>Jumlah Produk</th>
                                <th>Total Belanja</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php
                            $no = 1;

                            foreach ($dataTransaksi as $row) {
                            ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>

                                    <span class="badge text-bg-primary">

                                        <?= htmlspecialchars($row['invoice']); ?>

                                    </span>

                                    <small class="d-block text-secondary">

                                        ID #<?= (int) $row['kd_pembayaran']; ?>

                                    </small>

                                </td>

                                <td>

                                    <?= date(
                                        'd-m-Y',
                                        strtotime($row['tgl_bayar'])
                                    ); ?>

                                </td>

                                <td class="text-center">

                                    <?= (int) $row['jumlah_produk']; ?>
                                    Pasang

                                </td>

                                <td class="fw-bold text-success text-nowrap"
                                    data-order="<?= (float) $row['total_transaksi']; ?>">

                                    Rp <?= number_format(
                                        $row['total_transaksi'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $row['metode_pembayaran'] ?? '-'
                                    ); ?>

                                </td>

                                <td>

                                    <span class="badge <?= $row['status'] === 'Lunas'
                                        ? 'text-bg-success'
                                        : 'text-bg-warning'; ?>">

                                        <?= htmlspecialchars($row['status']); ?>

                                    </span>

                                </td>

                                <td>

                                    <div class="d-flex gap-2">

                                        <a href="index.php?page=halaman/transaksi/detail&id=<?= (int) $row['kd_pembayaran']; ?>"
                                           class="btn btn-info btn-sm"
                                           title="Detail">

                                            <i class="bi bi-eye"></i>

                                        </a>

                                        <a href="halaman/transaksi/cetak.php?id=<?= (int) $row['kd_pembayaran']; ?>"
                                           class="btn btn-secondary btn-sm"
                                           target="_blank"
                                           title="Cetak Nota">

                                            <i class="bi bi-printer"></i>

                                        </a>

                                    </div>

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

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<script src="https://cdn.datatables.net/3.1.5/js/dataTables.js"></script>

<script>

new DataTable('#myTable', {

    pageLength: 10,

    order: [],

    columnDefs: [
        {
            targets: [0, 7],
            orderable: false,
            searchable: false
        }
    ],

    language: {

        search: "Cari Transaksi:",
        lengthMenu: "Tampilkan _MENU_ data",
        info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
        infoEmpty: "Tidak ada data",
        infoFiltered: "(disaring dari _MAX_ data)",
        zeroRecords: "Transaksi tidak ditemukan",
        emptyTable: "Belum ada transaksi",

        paginate: {
            first: "Pertama",
            last: "Terakhir",
            next: "Berikutnya",
            previous: "Sebelumnya"
        }
    }

});

</script>