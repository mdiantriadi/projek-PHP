<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            kd_user,
            nama_lengkap,
            username,
            email,
            no_telp,
            level,
            status
          FROM `user`
          ORDER BY kd_user ASC";

$dataUser = tampilData($query);

$totalUser = count($dataUser);
$totalAdmin = 0;
$totalKasir = 0;
$totalAktif = 0;

foreach ($dataUser as $row) {

    if ($row['level'] === 'Admin') {
        $totalAdmin++;
    }

    if ($row['level'] === 'Kasir') {
        $totalKasir++;
    }

    if ($row['status'] === 'Aktif') {
        $totalAktif++;
    }
}

$totalNonaktif = $totalUser - $totalAktif;

$escapeUser = static function ($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$inisialUser = static function ($nama) {

    $kata = preg_split(
        '/[\s_-]+/u',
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
        $inisial .= $huruf(end($kata));
    }

    return function_exists('mb_strtoupper')
        ? mb_strtoupper($inisial, 'UTF-8')
        : strtoupper($inisial);
};

$ringkasanUser = [
    [
        'judul' => 'Total Pengguna',
        'jumlah' => $totalUser,
        'icon' => 'people',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Administrator',
        'jumlah' => $totalAdmin,
        'icon' => 'shield-lock',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Kasir',
        'jumlah' => $totalKasir,
        'icon' => 'person-badge',
        'warna' => 'yellow'
    ],
    [
        'judul' => 'Akun Aktif',
        'jumlah' => $totalAktif,
        'icon' => 'person-check',
        'warna' => 'green'
    ]
];

?>

<link rel="stylesheet"
      href="https://cdn.datatables.net/3.1.5/css/dataTables.dataTables.css">

<style>

.user-page {
    --user-text: var(--garage-text, #191e2d);
    --user-muted: var(--garage-muted, #778197);
    --user-card: var(--garage-card, #ffffff);
    --user-border: var(--garage-border, #e7ebf3);
    --user-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.user-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 25px;
}

.user-heading h1 {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    color: var(--user-text);
    margin: 0 0 7px;
}

.user-heading p {
    color: var(--user-muted);
    font-size: 13px;
    margin: 0;
}

.user-add-btn {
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

.user-add-btn:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255, 196, 0, .22);
}

/* STATISTIK */

.user-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.user-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    border-radius: 21px;
    min-height: 115px;
    transition: all .25s ease;
}

.user-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30, 41, 59, .08);
}

.user-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: rgba(255, 255, 255, .55);
    border-radius: 17px;
    font-size: 27px;
}

.user-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.user-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

.user-blue {
    background: #dfeaff;
    color: #2454d8;
}

.user-purple {
    background: #eee2ff;
    color: #7839ca;
}

.user-yellow {
    background: #fff2bf;
    color: #966000;
}

.user-green {
    background: #d8f7eb;
    color: #00835d;
}

/* PANEL TABEL */

.user-panel {
    background: var(--user-card);
    border: 1px solid var(--user-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27, 39, 65, .05);
}

.user-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--user-border);
}

.user-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.user-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    background: #fff2bf;
    color: #9e6700;
    font-size: 22px;
}

.user-panel-title h3 {
    color: var(--user-text);
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    margin: 0 0 4px;
}

.user-panel-title p {
    color: var(--user-muted);
    font-size: 12px;
    margin: 0;
}

.user-panel-body {
    padding: 24px;
}

/* FILTER */

.user-filters {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.user-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    background: var(--user-bg);
    color: var(--user-text);
    border: 1px solid var(--user-border);
    border-radius: 12px;
    padding: 10px 15px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.user-filter:hover {
    border-color: #ffd43b;
}

.user-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.user-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.user-page #myTable thead th {
    background: var(--user-bg) !important;
    color: var(--user-muted) !important;
    font-size: 12px;
    font-weight: 700;
    border: none !important;
    white-space: nowrap;
    padding: 16px 22px 16px 14px;
}

.user-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.user-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.user-page #myTable tbody td {
    padding: 18px 14px;
    vertical-align: middle;
    border-bottom: 1px solid var(--user-border);
    color: var(--user-text);
}

.user-page #myTable tbody tr {
    transition: background .2s ease;
}

.user-page #myTable tbody tr:hover td {
    background: rgba(255, 212, 59, .08);
}

/* PROFIL */

.user-profile {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 170px;
}

.user-avatar {
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 15px;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.user-avatar-admin {
    background: #e9dfff;
    color: #7737c8;
}

.user-avatar-kasir {
    background: #fff1bc;
    color: #956000;
}

.user-avatar-default {
    background: #e7ecf5;
    color: #64748b;
}

.user-name {
    color: var(--user-text);
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 4px;
    overflow-wrap: anywhere;
}

.user-username {
    color: var(--user-muted);
    font-size: 12px;
    overflow-wrap: anywhere;
}

.user-self {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #00875a;
    font-size: 11px;
    font-weight: 700;
    margin-top: 5px;
}

/* KONTAK */

.user-contact {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    margin-bottom: 6px;
    overflow-wrap: anywhere;
}

.user-contact:last-child {
    margin-bottom: 0;
}

.user-contact i {
    color: var(--user-muted);
    font-size: 14px;
}

.user-contact-empty {
    color: var(--user-muted);
    font-size: 12px;
}

/* BADGE */

.user-badge {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.user-role-admin {
    background: #eee2ff;
    color: #7535c5;
}

.user-role-kasir {
    background: #fff2bf;
    color: #946000;
}

.user-role-empty {
    background: #e9edf4;
    color: #586579;
}

.user-active {
    background: #d8f7eb;
    color: #007d57;
}

.user-inactive {
    background: #ffe2e8;
    color: #cc2446;
}

.user-status-dot {
    height: 7px;
    width: 7px;
    background: currentColor;
    border-radius: 50%;
}

/* TOMBOL AKSI */

.user-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.user-actions form {
    margin: 0;
}

.user-action {
    height: 39px;
    width: 39px;
    display: inline-grid;
    place-items: center;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    text-decoration: none;
    transition: all .2s ease;
}

.user-action:hover {
    transform: translateY(-3px);
}

.user-edit {
    background: #fff2bf;
    color: #976200;
}

.user-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.user-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.user-delete:hover {
    background: #e63252;
    color: #fff;
}

/* CATATAN */

.user-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 20px;
    padding: 17px 20px;
    background: var(--user-card);
    border: 1px solid var(--user-border);
    border-radius: 16px;
    color: var(--user-muted);
    font-size: 12px;
    line-height: 1.7;
}

.user-note i {
    font-size: 19px;
    color: #3271ed;
}

.user-note strong {
    display: block;
    color: var(--user-text);
    margin-bottom: 3px;
}

/* DATATABLES */

.user-page .dt-container {
    font-size: 13px;
    color: var(--user-text);
}

.user-page .dt-search input,
.user-page .dt-length select {
    border: 1px solid var(--user-border) !important;
    border-radius: 12px !important;
    background: var(--user-card) !important;
    color: var(--user-text) !important;
    padding: 10px 13px !important;
    outline: none;
}

.user-page .dt-search input {
    width: 210px;
}

.user-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255, 212, 59, .18);
}

.user-page .dt-info {
    color: var(--user-muted);
    font-size: 12px;
}

/* DARK MODE */

[data-bs-theme="dark"] .user-page {
    --user-card: #1c2029;
    --user-bg: #252b36;
    --user-border: #343b49;
    --user-text: #f4f6fb;
    --user-muted: #adb6c7;
}

[data-bs-theme="dark"] .user-page .user-self {
    color: #5ee9b7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .user-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .user-heading h1 {
        font-size: 24px;
    }

    .user-stat-grid {
        gap: 12px;
    }

    .user-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .user-stat-icon {
        width: 42px;
        height: 42px;
        font-size: 21px;
        border-radius: 13px;
    }

    .user-stat-label {
        font-size: 11px;
    }

    .user-stat-value {
        font-size: 23px;
    }

    .user-panel-header,
    .user-panel-body {
        padding: 16px;
    }

    .user-filter {
        font-size: 11px;
        padding: 9px 12px;
    }

    .user-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 420px) {

    .user-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .user-add-btn {
        width: 100%;
    }

}

</style>

<div class="app-content-header">
    <div class="container-fluid">

        <div class="user-page">

            <div class="user-heading mb-0">

                <div>
                    <h1>Manajemen Pengguna</h1>

                    <p>
                        Kelola akun, hak akses, dan status pengguna 807 Garage.
                    </p>
                </div>

                <a href="index.php?page=halaman/user/tambah"
                   class="user-add-btn">

                    <i class="bi bi-person-plus"></i>
                    Tambah Pengguna

                </a>

            </div>

        </div>

    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <div class="user-page">

            <!-- STATISTIK -->

            <div class="user-stat-grid">

                <?php foreach ($ringkasanUser as $info) { ?>

                    <div class="user-stat user-<?= $info['warna']; ?>">

                        <div class="user-stat-icon">
                            <i class="bi bi-<?= $info['icon']; ?>"></i>
                        </div>

                        <div>

                            <div class="user-stat-label">
                                <?= $info['judul']; ?>
                            </div>

                            <div class="user-stat-value">
                                <?= $info['jumlah']; ?>
                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- DAFTAR PENGGUNA -->

            <div class="user-panel">

                <div class="user-panel-header">

                    <div class="user-panel-title">

                        <div class="user-panel-icon">
                            <i class="bi bi-people"></i>
                        </div>

                        <div>
                            <h3>Daftar Pengguna</h3>

                            <p>
                                Informasi akun yang terdaftar dalam sistem.
                            </p>
                        </div>

                    </div>

                    <div class="user-filters">

                        <button type="button"
                                class="user-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>
                            Semua

                        </button>

                        <button type="button"
                                class="user-filter"
                                data-filter="Admin"
                                aria-pressed="false">

                            <i class="bi bi-shield-lock"></i>
                            Admin

                        </button>

                        <button type="button"
                                class="user-filter"
                                data-filter="Kasir"
                                aria-pressed="false">

                            <i class="bi bi-person-badge"></i>
                            Kasir

                        </button>

                        <button type="button"
                                class="user-filter"
                                data-filter="Aktif"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>
                            Aktif

                        </button>

                        <button type="button"
                                class="user-filter"
                                data-filter="Nonaktif"
                                aria-pressed="false">

                            <i class="bi bi-x-circle"></i>
                            Nonaktif (<?= $totalNonaktif; ?>)

                        </button>

                    </div>

                </div>

                <div class="user-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>
                                    <th class="text-center">No</th>
                                    <th>Pengguna</th>
                                    <th>Informasi Kontak</th>
                                    <th>Hak Akses</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $no = 1;

                                foreach ($dataUser as $row) {

                                    $nama = trim(
                                        (string) $row['nama_lengkap']
                                    );

                                    if ($nama === '') {
                                        $nama = $row['username'];
                                    }

                                    $namaTampil = function_exists('mb_convert_case')
                                        ? mb_convert_case(
                                            $nama,
                                            MB_CASE_TITLE,
                                            'UTF-8'
                                        )
                                        : ucwords($nama);

                                    $inisial = $inisialUser($nama);

                                    $akunSaya =
                                        (int) $row['kd_user']
                                        ===
                                        (int) $_SESSION['kd_user'];

                                    $aktif = $row['status'] === 'Aktif';

                                    $level = $row['level'];

                                    if ($level === 'Admin') {

                                        $avatarClass = 'user-avatar-admin';
                                        $roleClass = 'user-role-admin';
                                        $roleIcon = 'shield-lock';
                                        $roleText = 'Admin';

                                    } elseif ($level === 'Kasir') {

                                        $avatarClass = 'user-avatar-kasir';
                                        $roleClass = 'user-role-kasir';
                                        $roleIcon = 'person-badge';
                                        $roleText = 'Kasir';

                                    } else {

                                        $avatarClass = 'user-avatar-default';
                                        $roleClass = 'user-role-empty';
                                        $roleIcon = 'question-circle';
                                        $roleText = 'Belum diatur';

                                    }

                                ?>

                                    <tr>

                                        <td class="text-center">
                                            <?= $no++; ?>
                                        </td>

                                        <td>

                                            <div class="user-profile">

                                                <div class="user-avatar <?= $avatarClass; ?>">

                                                    <?= $escapeUser($inisial); ?>

                                                </div>

                                                <div>

                                                    <div class="user-name">

                                                        <?= $escapeUser($namaTampil); ?>

                                                    </div>

                                                    <div class="user-username">

                                                        @<?= $escapeUser($row['username']); ?>

                                                    </div>

                                                    <?php if ($akunSaya) { ?>

                                                        <div class="user-self">

                                                            <i class="bi bi-patch-check-fill"></i>

                                                            Akun Anda

                                                        </div>

                                                    <?php } ?>

                                                </div>

                                            </div>

                                        </td>

                                        <td>

                                            <?php if (
                                                !empty($row['email'])
                                                || !empty($row['no_telp'])
                                            ) { ?>

                                                <?php if (!empty($row['email'])) { ?>

                                                    <div class="user-contact">

                                                        <i class="bi bi-envelope"></i>

                                                        <span>
                                                            <?= $escapeUser($row['email']); ?>
                                                        </span>

                                                    </div>

                                                <?php } ?>

                                                <?php if (!empty($row['no_telp'])) { ?>

                                                    <div class="user-contact">

                                                        <i class="bi bi-telephone"></i>

                                                        <span>
                                                            <?= $escapeUser($row['no_telp']); ?>
                                                        </span>

                                                    </div>

                                                <?php } ?>

                                            <?php } else { ?>

                                                <span class="user-contact-empty">

                                                    Belum dilengkapi

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <td data-search="<?= $roleText; ?>">

                                            <span class="user-badge <?= $roleClass; ?>">

                                                <i class="bi bi-<?= $roleIcon; ?>"></i>

                                                <?= $roleText; ?>

                                            </span>

                                        </td>

                                        <td data-search="<?= $aktif ? 'Aktif' : 'Nonaktif'; ?>">

                                            <span class="user-badge <?= $aktif ? 'user-active' : 'user-inactive'; ?>">

                                                <span class="user-status-dot"></span>

                                                <?= $aktif ? 'Aktif' : 'Nonaktif'; ?>

                                            </span>

                                        </td>

                                        <td>

                                            <div class="user-actions">

                                                <a href="index.php?page=halaman/user/edit&id=<?= (int) $row['kd_user']; ?>"
                                                   class="user-action user-edit"
                                                   title="Edit Pengguna"
                                                   aria-label="Edit <?= $escapeUser($nama); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if (!$akunSaya) { ?>

                                                    <form method="POST"
                                                          action="index.php?page=halaman/user/hapus"
                                                          onsubmit="return confirm('Yakin ingin menghapus akun pengguna ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= (int) $row['kd_user']; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeUser($_SESSION['csrf_token']); ?>">

                                                        <button type="submit"
                                                                class="user-action user-delete"
                                                                title="Hapus Pengguna"
                                                                aria-label="Hapus <?= $escapeUser($nama); ?>">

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

            <!-- INFORMASI HAK AKSES -->

            <div class="user-note">

                <i class="bi bi-shield-check"></i>

                <div>

                    <strong>Informasi Hak Akses</strong>

                    Administrator dapat mengelola data dan laporan toko.
                    Kasir dapat melayani transaksi penjualan dan pembayaran.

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

        order: [],

        autoWidth: false,

        columnDefs: [

            {
                targets: [0, 5],
                orderable: false,
                searchable: false
            }

        ],

        language: {

            search: "Cari Pengguna:",

            searchPlaceholder: "Nama atau username",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pengguna",

            infoEmpty: "Tidak ada pengguna",

            infoFiltered: "(disaring dari _MAX_ pengguna)",

            zeroRecords: "Pengguna tidak ditemukan",

            emptyTable: "Belum ada pengguna",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const filters = document.querySelectorAll('.user-filter');

    filters.forEach(function (button) {

        button.addEventListener('click', function () {

            filters.forEach(function (item) {

                item.classList.remove('active');

                item.setAttribute('aria-pressed', 'false');

            });

            this.classList.add('active');

            this.setAttribute('aria-pressed', 'true');

            const filter = this.dataset.filter;

            table.column(3).search('');
            table.column(4).search('');

            if (filter === 'Admin' || filter === 'Kasir') {

                table.column(3).search(filter, {
                    exact: true
                });

            }

            if (filter === 'Aktif' || filter === 'Nonaktif') {

                table.column(4).search(filter, {
                    exact: true
                });

            }

            table.draw();

        });

    });

});

</script>