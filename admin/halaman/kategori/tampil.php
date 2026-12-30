<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            k.kd_kategori,
            k.kode_kategori,
            k.nm_kategori,
            k.keterangan,
            COUNT(p.kd_produk) AS jumlah_produk,
            COALESCE(SUM(p.stok), 0) AS total_stok
          FROM kategori k
          LEFT JOIN produk p
              ON k.kd_kategori = p.kd_kategori
          GROUP BY
              k.kd_kategori,
              k.kode_kategori,
              k.nm_kategori,
              k.keterangan
          ORDER BY k.kode_kategori ASC";

$dataKategori = tampilData($query);

$totalKategori = count($dataKategori);
$kategoriDigunakan = 0;
$totalProdukKategori = 0;
$totalStokKategori = 0;

foreach ($dataKategori as $row) {

    if ((int) $row['jumlah_produk'] > 0) {
        $kategoriDigunakan++;
    }

    $totalProdukKategori += (int) $row['jumlah_produk'];
    $totalStokKategori += (int) $row['total_stok'];
}

$kategoriKosong = $totalKategori - $kategoriDigunakan;

$escapeKategori = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$temaKategori = static function ($nama) {

    $nama = strtolower(trim((string) $nama));

    if (strpos($nama, 'sneaker') !== false) {
        return ['lightning-charge', 'blue'];
    }

    if (
        strpos($nama, 'running') !== false ||
        strpos($nama, 'olahraga') !== false
    ) {
        return ['activity', 'green'];
    }

    if (
        strpos($nama, 'formal') !== false ||
        strpos($nama, 'pantofel') !== false
    ) {
        return ['briefcase', 'purple'];
    }

    if (
        strpos($nama, 'boot') !== false ||
        strpos($nama, 'safety') !== false
    ) {
        return ['shield-check', 'yellow'];
    }

    if (
        strpos($nama, 'sandal') !== false ||
        strpos($nama, 'slip') !== false
    ) {
        return ['sun', 'pink'];
    }

    return ['tags', 'gray'];
};

$statistikKategori = [
    [
        'judul' => 'Total Kategori',
        'jumlah' => $totalKategori,
        'icon' => 'tags',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Kategori Digunakan',
        'jumlah' => $kategoriDigunakan,
        'icon' => 'patch-check',
        'warna' => 'green'
    ],
    [
        'judul' => 'Total Produk',
        'jumlah' => $totalProdukKategori,
        'icon' => 'box-seam',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Total Stok',
        'jumlah' => number_format(
            $totalStokKategori, 0, ',', '.'
        ) . ' Pasang',
        'icon' => 'boxes',
        'warna' => 'yellow'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

/* ===================================
   807 GARAGE - MANAJEMEN KATEGORI
=================================== */

.cat-page {
    --cat-text: var(--garage-text, #191e2d);
    --cat-muted: var(--garage-muted, #778197);
    --cat-card: var(--garage-card, #ffffff);
    --cat-border: var(--garage-border, #e7ebf3);
    --cat-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.cat-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.cat-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--cat-text);
    margin: 0 0 7px;
}

.cat-heading p {
    font-size: 13px;
    color: var(--cat-muted);
    margin: 0;
}

.cat-add {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 21px;
    background: #ffd43b;
    color: #111318;
    border-radius: 14px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all .25s ease;
}

.cat-add:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

/* STATISTIK */

.cat-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.cat-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.cat-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30,41,59,.08);
}

.cat-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: rgba(255,255,255,.55);
    font-size: 27px;
}

.cat-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.cat-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

/* WARNA */

.cat-blue {
    background: #dfeaff;
    color: #2454d8;
}

.cat-green {
    background: #d8f7eb;
    color: #00835d;
}

.cat-purple {
    background: #eee2ff;
    color: #7839ca;
}

.cat-yellow {
    background: #fff2bf;
    color: #966000;
}

.cat-pink {
    background: #ffe2e8;
    color: #cc2446;
}

.cat-gray {
    background: #e9edf4;
    color: #586579;
}

/* PANEL */

.cat-panel {
    background: var(--cat-card);
    border: 1px solid var(--cat-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05);
}

.cat-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--cat-border);
}

.cat-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.cat-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #996000;
    font-size: 22px;
}

.cat-panel-title h3 {
    color: var(--cat-text);
    font-weight: 800;
    font-size: 18px;
    letter-spacing: -.4px;
    margin: 0 0 4px;
}

.cat-panel-title p {
    color: var(--cat-muted);
    font-size: 12px;
    margin: 0;
}

.cat-panel-body {
    padding: 24px;
}

/* FILTER */

.cat-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.cat-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--cat-bg);
    color: var(--cat-text);
    border: 1px solid var(--cat-border);
    border-radius: 12px;
    padding: 10px 15px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.cat-filter:hover {
    border-color: #ffd43b;
}

.cat-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.cat-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.cat-page #myTable thead th {
    background: var(--cat-bg) !important;
    color: var(--cat-muted) !important;
    border: none !important;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    padding: 16px 22px 16px 14px;
}

.cat-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.cat-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.cat-page #myTable tbody td {
    padding: 18px 14px;
    vertical-align: middle;
    border-bottom: 1px solid var(--cat-border);
    color: var(--cat-text);
}

.cat-page #myTable tbody tr:hover td {
    background: rgba(255,212,59,.08);
}

/* IDENTITAS KATEGORI */

.cat-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 200px;
}

.cat-avatar {
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    font-size: 25px;
    transition: all .25s ease;
}

.cat-profile:hover .cat-avatar {
    transform: rotate(-7deg) scale(1.08);
}

.cat-name {
    font-size: 14px;
    font-weight: 800;
    color: var(--cat-text);
    margin-bottom: 6px;
}

.cat-code {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 8px;
    background: #e1ebff;
    color: #2455d8;
    font-size: 11px;
    font-weight: 700;
}

.cat-description {
    font-size: 13px;
    color: var(--cat-muted);
    line-height: 1.7;
    min-width: 180px;
    max-width: 400px;
    overflow-wrap: anywhere;
}

/* JUMLAH PRODUK */

.cat-product {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 9px 13px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.cat-stock {
    font-size: 14px;
    font-weight: 800;
    color: var(--cat-text);
    white-space: nowrap;
}

.cat-stock small {
    font-size: 11px;
    font-weight: 500;
    color: var(--cat-muted);
}

/* STATUS */

.cat-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* TOMBOL AKSI */

.cat-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
}

.cat-actions form {
    margin: 0;
}

.cat-action {
    width: 39px;
    height: 39px;
    display: inline-grid;
    place-items: center;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    text-decoration: none;
    transition: all .2s ease;
}

.cat-action:not(:disabled):hover {
    transform: translateY(-3px);
}

.cat-edit {
    background: #fff2bf;
    color: #976200;
}

.cat-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.cat-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.cat-delete:hover {
    background: #e63252;
    color: #ffffff;
}

.cat-locked {
    background: #e9edf4;
    color: #7e899d;
    cursor: not-allowed;
}

/* INFORMASI */

.cat-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 20px;
    padding: 17px 20px;
    background: var(--cat-card);
    border: 1px solid var(--cat-border);
    border-radius: 16px;
    color: var(--cat-muted);
    font-size: 12px;
    line-height: 1.7;
}

.cat-note i {
    font-size: 20px;
    color: #3271ed;
}

.cat-note strong {
    display: block;
    color: var(--cat-text);
    margin-bottom: 3px;
}

/* DATATABLES */

.cat-page .dt-container {
    font-size: 13px;
    color: var(--cat-text);
}

.cat-page .dt-search input,
.cat-page .dt-length select {
    background: var(--cat-card) !important;
    color: var(--cat-text) !important;
    border: 1px solid var(--cat-border) !important;
    border-radius: 12px !important;
    padding: 10px 13px !important;
    outline: none;
}

.cat-page .dt-search input {
    width: 210px;
}

.cat-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255,212,59,.18);
}

.cat-page .dt-info {
    font-size: 12px;
    color: var(--cat-muted);
}

/* DARK MODE */

[data-bs-theme="dark"] .cat-page {
    --cat-card: #1c2029;
    --cat-bg: #252b36;
    --cat-border: #343b49;
    --cat-text: #f4f6fb;
    --cat-muted: #adb6c7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .cat-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .cat-heading h1 {
        font-size: 24px;
    }

    .cat-stat-grid {
        gap: 12px;
    }

    .cat-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .cat-stat-icon {
        width: 42px;
        height: 42px;
        font-size: 21px;
        border-radius: 13px;
    }

    .cat-stat-label {
        font-size: 11px;
    }

    .cat-stat-value {
        font-size: 21px;
    }

    .cat-panel-header,
    .cat-panel-body {
        padding: 16px;
    }

    .cat-filter {
        padding: 9px 12px;
        font-size: 11px;
    }

    .cat-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .cat-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .cat-add {
        width: 100%;
    }

}

@media (prefers-reduced-motion: reduce) {

    .cat-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="cat-page pb-0">

            <div class="cat-heading">

                <div>

                    <h1>Manajemen Kategori</h1>

                    <p>
                        Kelola kategori sepatu dan kelompokkan
                        koleksi produk 807 Garage.
                    </p>

                </div>

                <a href="index.php?page=halaman/kategori/tambah"
                   class="cat-add">

                    <i class="bi bi-plus-circle"></i>

                    Tambah Kategori

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="cat-page">

            <!-- STATISTIK -->

            <div class="cat-stat-grid">

                <?php foreach ($statistikKategori as $info) { ?>

                    <div class="cat-stat cat-<?= $info['warna']; ?>">

                        <div class="cat-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="cat-stat-label">

                                <?= $info['judul']; ?>

                            </div>

                            <div class="cat-stat-value">

                                <?= $info['jumlah']; ?>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- PANEL KATEGORI -->

            <div class="cat-panel">

                <div class="cat-panel-header">

                    <div class="cat-panel-title">

                        <div class="cat-panel-icon">

                            <i class="bi bi-tags"></i>

                        </div>

                        <div>

                            <h3>Daftar Kategori</h3>

                            <p>
                                Informasi kategori dan jumlah
                                produk yang terdaftar.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="cat-filters">

                        <button type="button"
                                class="cat-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>

                            Semua

                        </button>

                        <button type="button"
                                class="cat-filter"
                                data-filter="Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Digunakan (<?= $kategoriDigunakan; ?>)

                        </button>

                        <button type="button"
                                class="cat-filter"
                                data-filter="Belum Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-archive"></i>

                            Belum Digunakan (<?= $kategoriKosong; ?>)

                        </button>

                    </div>

                </div>

                <!-- TABEL -->

                <div class="cat-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">No</th>

                                    <th>Kategori</th>

                                    <th>Keterangan</th>

                                    <th class="text-center">
                                        Jumlah Produk
                                    </th>

                                    <th class="text-center">
                                        Total Stok
                                    </th>

                                    <th class="text-center">
                                        Status
                                    </th>

                                    <th class="text-center">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $no = 1;

                                foreach ($dataKategori as $row) {

                                    $id = (int) $row['kd_kategori'];

                                    $nama = $row['nm_kategori'];

                                    $kode = $row['kode_kategori'];

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $stok =
                                        (int) $row['total_stok'];

                                    $digunakan = $jumlahProduk > 0;

                                    [$icon, $warna] =
                                        $temaKategori($nama);

                                    $status = $digunakan
                                        ? 'Digunakan'
                                        : 'Belum Digunakan';

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- KATEGORI -->

                                        <td data-order="<?= $escapeKategori($kode); ?>"
                                            data-search="<?= $escapeKategori($nama . ' ' . $kode); ?>">

                                            <div class="cat-profile">

                                                <div class="cat-avatar cat-<?= $warna; ?>">

                                                    <i class="bi bi-<?= $icon; ?>"></i>

                                                </div>

                                                <div>

                                                    <div class="cat-name">

                                                        <?= $escapeKategori($nama); ?>

                                                    </div>

                                                    <span class="cat-code">

                                                        <?= $escapeKategori($kode); ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- KETERANGAN -->

                                        <td>

                                            <div class="cat-description">

                                                <?= $escapeKategori(
                                                    $row['keterangan']
                                                    ?: 'Belum ada keterangan.'
                                                ); ?>

                                            </div>

                                        </td>

                                        <!-- JUMLAH PRODUK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <span class="cat-product <?= $digunakan ? 'cat-purple' : 'cat-gray'; ?>">

                                                <i class="bi bi-box-seam"></i>

                                                <?= $jumlahProduk; ?>
                                                Produk

                                            </span>

                                        </td>

                                        <!-- TOTAL STOK -->

                                        <td class="text-center"
                                            data-order="<?= $stok; ?>">

                                            <div class="cat-stock">

                                                <?= number_format(
                                                    $stok,
                                                    0,
                                                    ',',
                                                    '.'
                                                ); ?>

                                                <small>Pasang</small>

                                            </div>

                                        </td>

                                        <!-- STATUS -->

                                        <td class="text-center"
                                            data-search="<?= $status; ?>">

                                            <?php if ($digunakan) { ?>

                                                <span class="cat-status cat-green">

                                                    <i class="bi bi-check-circle"></i>

                                                    Digunakan

                                                </span>

                                            <?php } else { ?>

                                                <span class="cat-status cat-yellow">

                                                    <i class="bi bi-dash-circle"></i>

                                                    Belum Digunakan

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="cat-actions">

                                                <a href="index.php?page=halaman/kategori/edit&id=<?= $id; ?>"
                                                   class="cat-action cat-edit"
                                                   title="Edit Kategori"
                                                   aria-label="Edit <?= $escapeKategori($nama); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if ($digunakan) { ?>

                                                    <span title="Kategori masih digunakan oleh produk">

                                                        <button type="button"
                                                                class="cat-action cat-locked"
                                                                aria-label="Kategori masih digunakan"
                                                                disabled>

                                                            <i class="bi bi-lock"></i>

                                                        </button>

                                                    </span>

                                                <?php } else { ?>

                                                    <form action="index.php?page=halaman/kategori/hapus"
                                                          method="POST"
                                                          onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= $id; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeKategori($_SESSION['csrf_token'] ?? ''); ?>">

                                                        <button type="submit"
                                                                name="hapus"
                                                                value="1"
                                                                class="cat-action cat-delete"
                                                                title="Hapus Kategori"
                                                                aria-label="Hapus <?= $escapeKategori($nama); ?>">

                                                            <i class="bi bi-trash3"></i>

                                                        </button>

                                                    </form>

                                                <?php } ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

            <!-- INFORMASI -->

            <div class="cat-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Kategori</strong>

                    Kategori yang masih digunakan oleh produk
                    tidak dapat dihapus. Jumlah produk dan stok
                    mengikuti data persediaan yang terdaftar.

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.datatables.net/3.1.5/js/dataTables.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const table = new DataTable('#myTable', {

        pageLength: 10,

        autoWidth: false,

        order: [[1, 'asc']],

        columnDefs: [

            {
                targets: [0, 6],
                orderable: false,
                searchable: false
            }

        ],

        language: {

            search: "Cari Kategori:",

            searchPlaceholder: "Nama atau kode kategori",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ kategori",

            infoEmpty: "Tidak ada kategori",

            infoFiltered: "(disaring dari _MAX_ kategori)",

            zeroRecords: "Kategori tidak ditemukan",

            emptyTable: "Belum ada kategori",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const filters = document.querySelectorAll('.cat-filter');

    filters.forEach(function (button) {

        button.addEventListener('click', function () {

            filters.forEach(function (item) {

                item.classList.remove('active');

                item.setAttribute('aria-pressed', 'false');

            });

            this.classList.add('active');

            this.setAttribute('aria-pressed', 'true');

            const filter = this.dataset.filter;

            if (filter === 'semua') {

                table.column(5).search('').draw();

            } else {

                table.column(5).search(filter, {
                    exact: true
                }).draw();

            }

        });

    });

});

</script>