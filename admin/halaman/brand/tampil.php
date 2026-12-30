<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            b.kd_brand,
            b.kode_brand,
            b.nm_brand,
            b.keterangan,
            COUNT(p.kd_produk) AS jumlah_produk,
            COALESCE(SUM(p.stok), 0) AS total_stok
          FROM brand b
          LEFT JOIN produk p
              ON b.kd_brand = p.kd_brand
          GROUP BY
              b.kd_brand,
              b.kode_brand,
              b.nm_brand,
              b.keterangan
          ORDER BY b.kode_brand ASC";

$dataBrand = tampilData($query);

$totalBrand = count($dataBrand);
$brandDigunakan = 0;
$totalProdukBrand = 0;
$totalStokBrand = 0;

foreach ($dataBrand as $row) {

    if ((int) $row['jumlah_produk'] > 0) {
        $brandDigunakan++;
    }

    $totalProdukBrand += (int) $row['jumlah_produk'];
    $totalStokBrand += (int) $row['total_stok'];
}

$brandKosong = $totalBrand - $brandDigunakan;

$escapeBrand = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$inisialBrand = static function ($nama) {

    $kata = preg_split(
        '/\s+/u',
        trim($nama),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    if (!$kata) {
        return '?';
    }

    $huruf = static function ($text) {

        return function_exists('mb_substr')
            ? mb_substr($text, 0, 1, 'UTF-8')
            : substr($text, 0, 1);
    };

    $inisial = $huruf($kata[0]);

    if (count($kata) > 1) {
        $inisial .= $huruf($kata[1]);
    }

    return function_exists('mb_strtoupper')
        ? mb_strtoupper($inisial, 'UTF-8')
        : strtoupper($inisial);
};

$statistikBrand = [
    [
        'judul' => 'Total Brand',
        'jumlah' => $totalBrand,
        'icon' => 'award',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Brand Digunakan',
        'jumlah' => $brandDigunakan,
        'icon' => 'patch-check',
        'warna' => 'green'
    ],
    [
        'judul' => 'Total Produk',
        'jumlah' => $totalProdukBrand,
        'icon' => 'box-seam',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Total Stok',
        'jumlah' => number_format(
            $totalStokBrand,
            0,
            ',',
            '.'
        ) . ' Pasang',
        'icon' => 'boxes',
        'warna' => 'yellow'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

/* ====================================
   807 GARAGE - MANAJEMEN BRAND
==================================== */

.brand-page {
    --br-text: var(--garage-text, #191e2d);
    --br-muted: var(--garage-muted, #778197);
    --br-card: var(--garage-card, #ffffff);
    --br-border: var(--garage-border, #e7ebf3);
    --br-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.brand-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

.brand-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--br-text);
    margin: 0 0 7px;
}

.brand-heading p {
    font-size: 13px;
    color: var(--br-muted);
    margin: 0;
}

.brand-add-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 13px 21px;
    border-radius: 14px;
    background: #ffd43b;
    color: #111318;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: all .25s ease;
}

.brand-add-btn:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255, 196, 0, .22);
}

/* STATISTIK */

.brand-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.brand-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.brand-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30, 41, 59, .08);
}

.brand-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    background: rgba(255, 255, 255, .55);
    font-size: 27px;
}

.brand-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.brand-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

.brand-blue {
    background: #dfeaff;
    color: #2454d8;
}

.brand-green {
    background: #d8f7eb;
    color: #00835d;
}

.brand-purple {
    background: #eee2ff;
    color: #7839ca;
}

.brand-yellow {
    background: #fff2bf;
    color: #966000;
}

/* PANEL */

.brand-panel {
    background: var(--br-card);
    border: 1px solid var(--br-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27, 39, 65, .05);
}

.brand-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--br-border);
}

.brand-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.brand-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #996000;
    font-size: 22px;
}

.brand-panel-title h3 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    color: var(--br-text);
    margin: 0 0 4px;
}

.brand-panel-title p {
    color: var(--br-muted);
    font-size: 12px;
    margin: 0;
}

.brand-panel-body {
    padding: 24px;
}

/* FILTER */

.brand-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.brand-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 15px;
    border: 1px solid var(--br-border);
    border-radius: 12px;
    background: var(--br-bg);
    color: var(--br-text);
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.brand-filter:hover {
    border-color: #ffd43b;
}

.brand-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.brand-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.brand-page #myTable thead th {
    background: var(--br-bg) !important;
    color: var(--br-muted) !important;
    border: none !important;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    padding: 16px 22px 16px 14px;
}

.brand-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.brand-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.brand-page #myTable tbody td {
    vertical-align: middle;
    padding: 18px 14px;
    border-bottom: 1px solid var(--br-border);
    color: var(--br-text);
}

.brand-page #myTable tbody tr:hover td {
    background: rgba(255, 212, 59, .08);
}

/* IDENTITAS BRAND */

.brand-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 165px;
}

.brand-avatar {
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 17px;
    font-size: 21px;
    font-weight: 800;
    letter-spacing: -1px;
    transition: all .25s ease;
}

.brand-profile:hover .brand-avatar {
    transform: rotate(-7deg) scale(1.05);
}

.brand-avatar-0 {
    background: #171a22;
    color: #ffd43b;
}

.brand-avatar-1 {
    background: #ffe1e7;
    color: #ca2446;
}

.brand-avatar-2 {
    background: #dfeaff;
    color: #2557d7;
}

.brand-avatar-3 {
    background: #eee2ff;
    color: #793aca;
}

.brand-avatar-4 {
    background: #d8f7eb;
    color: #00835d;
}

.brand-avatar-5 {
    background: #fff2bf;
    color: #986000;
}

.brand-name {
    color: var(--br-text);
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 6px;
}

.brand-code {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border-radius: 8px;
    background: #e1ebff;
    color: #2455d8;
    font-size: 11px;
    font-weight: 700;
}

.brand-description {
    color: var(--br-muted);
    font-size: 13px;
    line-height: 1.7;
    min-width: 200px;
    max-width: 450px;
    overflow-wrap: anywhere;
}

/* JUMLAH PRODUK */

.brand-product-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: #eee2ff;
    color: #7535c5;
    padding: 9px 13px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.brand-product-empty {
    background: #e9edf4;
    color: #64748b;
}

.brand-stock {
    font-size: 14px;
    font-weight: 800;
    color: var(--br-text);
    white-space: nowrap;
}

.brand-stock small {
    color: var(--br-muted);
    font-size: 11px;
    font-weight: 500;
}

/* STATUS */

.brand-status {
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

.brand-status-used {
    background: #d8f7eb;
    color: #007d57;
}

.brand-status-empty {
    background: #fff2bf;
    color: #946000;
}

/* AKSI */

.brand-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.brand-actions form {
    margin: 0;
}

.brand-action {
    display: inline-grid;
    place-items: center;
    height: 39px;
    width: 39px;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    text-decoration: none;
    transition: all .2s ease;
}

.brand-action:not(:disabled):hover {
    transform: translateY(-3px);
}

.brand-edit {
    background: #fff2bf;
    color: #976200;
}

.brand-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.brand-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.brand-delete:hover {
    background: #e63252;
    color: #ffffff;
}

.brand-locked {
    background: #e9edf4;
    color: #7e899d;
    cursor: not-allowed;
}

/* INFORMASI */

.brand-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 20px;
    padding: 17px 20px;
    background: var(--br-card);
    border: 1px solid var(--br-border);
    border-radius: 16px;
    color: var(--br-muted);
    font-size: 12px;
    line-height: 1.7;
}

.brand-note i {
    font-size: 20px;
    color: #3271ed;
}

.brand-note strong {
    display: block;
    color: var(--br-text);
    margin-bottom: 3px;
}

/* DATATABLES */

.brand-page .dt-container {
    font-size: 13px;
    color: var(--br-text);
}

.brand-page .dt-search input,
.brand-page .dt-length select {
    background: var(--br-card) !important;
    color: var(--br-text) !important;
    padding: 10px 13px !important;
    border: 1px solid var(--br-border) !important;
    border-radius: 12px !important;
    outline: none;
}

.brand-page .dt-search input {
    width: 210px;
}

.brand-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255, 212, 59, .18);
}

.brand-page .dt-info {
    font-size: 12px;
    color: var(--br-muted);
}

/* DARK MODE */

[data-bs-theme="dark"] .brand-page {
    --br-card: #1c2029;
    --br-bg: #252b36;
    --br-border: #343b49;
    --br-text: #f4f6fb;
    --br-muted: #adb6c7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .brand-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .brand-heading h1 {
        font-size: 24px;
    }

    .brand-stat-grid {
        gap: 12px;
    }

    .brand-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .brand-stat-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        font-size: 21px;
    }

    .brand-stat-label {
        font-size: 11px;
    }

    .brand-stat-value {
        font-size: 21px;
    }

    .brand-panel-header,
    .brand-panel-body {
        padding: 16px;
    }

    .brand-filter {
        font-size: 11px;
        padding: 9px 12px;
    }

    .brand-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .brand-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .brand-add-btn {
        width: 100%;
    }

}

@media (prefers-reduced-motion: reduce) {

    .brand-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="brand-page pb-0">

            <div class="brand-heading">

                <div>

                    <h1>Manajemen Brand</h1>

                    <p>
                        Kelola koleksi brand dan pantau ketersediaan
                        produk 807 Garage.
                    </p>

                </div>

                <a href="index.php?page=halaman/brand/tambah"
                   class="brand-add-btn">

                    <i class="bi bi-plus-circle"></i>

                    Tambah Brand

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="brand-page">

            <!-- STATISTIK -->

            <div class="brand-stat-grid">

                <?php foreach ($statistikBrand as $info) { ?>

                    <div class="brand-stat brand-<?= $info['warna']; ?>">

                        <div class="brand-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="brand-stat-label">

                                <?= $info['judul']; ?>

                            </div>

                            <div class="brand-stat-value">

                                <?= $info['jumlah']; ?>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- PANEL BRAND -->

            <div class="brand-panel">

                <div class="brand-panel-header">

                    <div class="brand-panel-title">

                        <div class="brand-panel-icon">

                            <i class="bi bi-award"></i>

                        </div>

                        <div>

                            <h3>Daftar Brand</h3>

                            <p>
                                Informasi brand yang terdaftar
                                dalam katalog produk.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="brand-filters">

                        <button type="button"
                                class="brand-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>

                            Semua

                        </button>

                        <button type="button"
                                class="brand-filter"
                                data-filter="Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Digunakan (<?= $brandDigunakan; ?>)

                        </button>

                        <button type="button"
                                class="brand-filter"
                                data-filter="Belum Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-archive"></i>

                            Belum Digunakan (<?= $brandKosong; ?>)

                        </button>

                    </div>

                </div>

                <!-- TABLE -->

                <div class="brand-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">
                                        No
                                    </th>

                                    <th>
                                        Brand
                                    </th>

                                    <th>
                                        Keterangan
                                    </th>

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

                                foreach ($dataBrand as $row) {

                                    $id = (int) $row['kd_brand'];

                                    $nama = $row['nm_brand'];

                                    $kode = $row['kode_brand'];

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $stok =
                                        (int) $row['total_stok'];

                                    $digunakan = $jumlahProduk > 0;

                                    $inisial = $inisialBrand($nama);

                                    $warnaAvatar = ($no - 1) % 6;

                                    $statusBrand = $digunakan
                                        ? 'Digunakan'
                                        : 'Belum Digunakan';

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- IDENTITAS BRAND -->

                                        <td data-order="<?= $escapeBrand($kode); ?>"
                                            data-search="<?= $escapeBrand($nama . ' ' . $kode); ?>">

                                            <div class="brand-profile">

                                                <div class="brand-avatar brand-avatar-<?= $warnaAvatar; ?>">

                                                    <?= $escapeBrand($inisial); ?>

                                                </div>

                                                <div>

                                                    <div class="brand-name">

                                                        <?= $escapeBrand($nama); ?>

                                                    </div>

                                                    <span class="brand-code">

                                                        <?= $escapeBrand($kode); ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- KETERANGAN -->

                                        <td>

                                            <div class="brand-description">

                                                <?= $escapeBrand(
                                                    $row['keterangan']
                                                    ?: 'Belum ada keterangan.'
                                                ); ?>

                                            </div>

                                        </td>

                                        <!-- JUMLAH PRODUK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <span class="brand-product-count <?= !$digunakan ? 'brand-product-empty' : ''; ?>">

                                                <i class="bi bi-box-seam"></i>

                                                <?= $jumlahProduk; ?>
                                                Produk

                                            </span>

                                        </td>

                                        <!-- TOTAL STOK -->

                                        <td class="text-center"
                                            data-order="<?= $stok; ?>">

                                            <div class="brand-stock">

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
                                            data-search="<?= $statusBrand; ?>">

                                            <?php if ($digunakan) { ?>

                                                <span class="brand-status brand-status-used">

                                                    <i class="bi bi-check-circle"></i>

                                                    Digunakan

                                                </span>

                                            <?php } else { ?>

                                                <span class="brand-status brand-status-empty">

                                                    <i class="bi bi-dash-circle"></i>

                                                    Belum Digunakan

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="brand-actions">

                                                <a href="index.php?page=halaman/brand/edit&id=<?= $id; ?>"
                                                   class="brand-action brand-edit"
                                                   title="Edit Brand"
                                                   aria-label="Edit <?= $escapeBrand($nama); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if ($digunakan) { ?>

                                                    <span title="Brand masih digunakan oleh produk">

                                                        <button type="button"
                                                                class="brand-action brand-locked"
                                                                aria-label="Brand masih digunakan"
                                                                disabled>

                                                            <i class="bi bi-lock"></i>

                                                        </button>

                                                    </span>

                                                <?php } else { ?>

                                                    <form action="index.php?page=halaman/brand/hapus"
                                                          method="POST"
                                                          onsubmit="return confirm('Yakin ingin menghapus brand ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= $id; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeBrand($_SESSION['csrf_token'] ?? ''); ?>">

                                                        <button type="submit"
                                                                name="hapus"
                                                                value="1"
                                                                class="brand-action brand-delete"
                                                                title="Hapus Brand"
                                                                aria-label="Hapus <?= $escapeBrand($nama); ?>">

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

            <div class="brand-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Brand</strong>

                    Brand yang masih digunakan oleh produk tidak
                    dapat dihapus. Jumlah produk dan stok diperbarui
                    berdasarkan data produk yang terdaftar.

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

            search: "Cari Brand:",

            searchPlaceholder: "Nama atau kode brand",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ brand",

            infoEmpty: "Tidak ada data brand",

            infoFiltered: "(disaring dari _MAX_ brand)",

            zeroRecords: "Brand tidak ditemukan",

            emptyTable: "Belum ada brand",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const filters = document.querySelectorAll('.brand-filter');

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