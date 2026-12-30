<?php

require_once __DIR__ . "/../../auth.php";

// ==========================================
// VALIDASI ADMIN
// ==========================================

if (($_SESSION['level'] ?? '') !== 'Admin') {

    echo '<div class="alert alert-danger m-3">
            Akses ditolak!
          </div>';

    return;
}

// ==========================================
// ZONA WAKTU
// ==========================================

$zonaWaktu = new DateTimeZone('Asia/Jakarta');

$sekarang = new DateTimeImmutable('now', $zonaWaktu);

$hariIni = $sekarang->format('Y-m-d');

$awalBulan = $sekarang->format('Y-m-01');

$awalTahun = $sekarang->format('Y-01-01');

$tujuhHari = $sekarang
    ->modify('-6 days')
    ->format('Y-m-d');

// ==========================================
// FILTER TANGGAL
// ==========================================

$tanggalAwal = $_GET['tanggal_awal'] ?? $awalTahun;

$tanggalAkhir = $_GET['tanggal_akhir'] ?? $hariIni;

$pesan = "";

$validTanggal = static function ($tanggal) {

    if (!is_string($tanggal)) {
        return false;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return false;
    }

    $cek = DateTime::createFromFormat(
        '!Y-m-d',
        $tanggal
    );

    return $cek &&
        $cek->format('Y-m-d') === $tanggal;
};

if (
    !$validTanggal($tanggalAwal) ||
    !$validTanggal($tanggalAkhir) ||
    $tanggalAwal > $tanggalAkhir
) {

    $pesan = "Rentang tanggal tidak valid. Filter dikembalikan ke tahun ini.";

    $tanggalAwal = $awalTahun;

    $tanggalAkhir = $hariIni;
}

// ==========================================
// QUERY LAPORAN PENJUALAN
// ==========================================

$sql = "SELECT
            p.kd_pembayaran,
            p.invoice,
            p.tgl_bayar,
            p.metode_pembayaran,
            p.status,

            SUM(d.qty) AS jumlah_produk,

            SUM(
                d.harga_jual * d.qty
            ) AS omzet,

            SUM(
                d.harga_beli * d.qty
            ) AS modal,

            SUM(
                (d.harga_jual - d.harga_beli) * d.qty
            ) AS keuntungan

        FROM pembayaran p

        INNER JOIN detail_pembayaran d
            ON p.kd_pembayaran = d.kd_pembayaran

        WHERE p.status = 'Lunas'

        AND p.tgl_bayar >= ?

        AND p.tgl_bayar < DATE_ADD(?, INTERVAL 1 DAY)

        GROUP BY
            p.kd_pembayaran,
            p.invoice,
            p.tgl_bayar,
            p.metode_pembayaran,
            p.status

        ORDER BY
            p.tgl_bayar DESC,
            p.kd_pembayaran DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $tanggalAwal,
    $tanggalAkhir
);

mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);

$dataLaporan = mysqli_fetch_all(
    $hasil,
    MYSQLI_ASSOC
);

mysqli_stmt_close($stmt);

// ==========================================
// PERHITUNGAN KEUANGAN
// ==========================================

$totalTransaksi = count($dataLaporan);

$totalProduk = 0;

$totalOmzet = 0;

$totalModal = 0;

$totalKeuntungan = 0;

$grafikPenjualan = [];

$grafikMetode = [];

foreach ($dataLaporan as $row) {

    $totalProduk += (int) $row['jumlah_produk'];

    $totalOmzet += (float) $row['omzet'];

    $totalModal += (float) $row['modal'];

    $totalKeuntungan += (float) $row['keuntungan'];

    // Grafik penjualan per bulan

    $bulan = substr($row['tgl_bayar'], 0, 7);

    if (!isset($grafikPenjualan[$bulan])) {

        $grafikPenjualan[$bulan] = [
            'omzet' => 0,
            'modal' => 0
        ];
    }

    $grafikPenjualan[$bulan]['omzet'] +=
        (float) $row['omzet'];

    $grafikPenjualan[$bulan]['modal'] +=
        (float) $row['modal'];

    // Grafik metode pembayaran

    $metode = $row['metode_pembayaran']
        ?: 'Lainnya';

    if (!isset($grafikMetode[$metode])) {

        $grafikMetode[$metode] = 0;
    }

    $grafikMetode[$metode]++;
}

ksort($grafikPenjualan);

// ==========================================
// MARGIN KEUNTUNGAN
// ==========================================

$margin = $totalOmzet > 0
    ? ($totalKeuntungan / $totalOmzet) * 100
    : 0;

$rataTransaksi = $totalTransaksi > 0
    ? $totalOmzet / $totalTransaksi
    : 0;

// ==========================================
// DATA GRAFIK
// ==========================================

$namaBulan = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'Mei',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Agu',
    9 => 'Sep',
    10 => 'Okt',
    11 => 'Nov',
    12 => 'Des'
];

$labelGrafik = [];

$dataOmzet = [];

$dataModal = [];

foreach ($grafikPenjualan as $bulan => $nilai) {

    $angkaBulan = (int) substr($bulan, 5, 2);

    $tahun = substr($bulan, 0, 4);

    $labelGrafik[] =
        $namaBulan[$angkaBulan] . ' ' . $tahun;

    $dataOmzet[] = $nilai['omzet'];

    $dataModal[] = $nilai['modal'];
}

// ==========================================
// FORMAT OUTPUT
// ==========================================

$rupiah = static function ($angka) {

    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
};

$esc = static function ($teks) {

    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatTanggal = static function ($tanggal) {

    return date(
        'd-m-Y',
        strtotime($tanggal)
    );
};

// Status keuntungan

if ($totalKeuntungan > 0) {

    $judulLaba = 'Keuntungan Kotor';
    $warnaLaba = 'report-profit';
    $ikonLaba = 'bi-graph-up-arrow';

} elseif ($totalKeuntungan < 0) {

    $judulLaba = 'Kerugian Kotor';
    $warnaLaba = 'report-loss';
    $ikonLaba = 'bi-graph-down-arrow';

} else {

    $judulLaba = $totalTransaksi > 0
        ? 'Impas'
        : 'Belum Ada Penjualan';

    $warnaLaba = 'report-neutral';
    $ikonLaba = 'bi-dash-circle';
}

?>

<style>

    /* =====================================
       807 GARAGE - FINANCIAL DASHBOARD
    ===================================== */

    .report-wrapper {
        padding: 26px 34px 35px;
    }

    /* HEADER */

    .report-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 15px;

        margin-bottom: 25px;
    }

    .report-header h1 {
        color: var(--garage-text);

        font-size: 28px;
        font-weight: 800;

        letter-spacing: -1px;

        margin: 0 0 8px;
    }

    .report-header p {
        color: var(--garage-muted);

        font-size: 13px;

        margin: 0;
    }

    .report-print-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;

        gap: 9px;

        background: #FFD43B;
        color: #111318;

        padding: 14px 21px;

        border: none;
        border-radius: 14px;

        font-size: 13px;
        font-weight: 800;

        cursor: pointer;

        transition: all 0.25s ease;
    }

    .report-print-btn:hover {
        background: #FFCA13;

        transform: translateY(-3px);

        box-shadow:
            0 8px 22px rgba(255,212,59,0.30);
    }

    /* =====================================
       FILTER LAPORAN
    ===================================== */

    .report-filter {
        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        border-radius: 22px;

        padding: 23px;

        margin-bottom: 25px;

        box-shadow: var(--garage-shadow);
    }

    .report-filter-title {
        font-size: 16px;
        font-weight: 800;

        color: var(--garage-text);

        margin-bottom: 18px;
    }

    .report-period {
        display: flex;
        flex-wrap: wrap;

        gap: 9px;

        margin-bottom: 20px;
    }

    .report-period-btn {
        padding: 10px 16px;

        background: var(--garage-bg);

        border: 1px solid var(--garage-border);

        color: var(--garage-text);

        border-radius: 12px;

        font-size: 12px;
        font-weight: 600;

        cursor: pointer;

        transition: all 0.2s ease;
    }

    .report-period-btn:hover,
    .report-period-btn.active {
        background: #FFD43B;

        border-color: #FFD43B;

        color: #111318;
    }

    .report-filter-form {
        display: grid;

        grid-template-columns:
            1fr 1fr auto auto;

        align-items: end;

        gap: 15px;
    }

    .report-filter-form label {
        display: block;

        margin-bottom: 9px;

        font-size: 13px;
        font-weight: 700;

        color: var(--garage-text);
    }

    .report-filter-form input {
        width: 100%;

        min-width: 0;

        height: 47px;

        background: var(--garage-bg);

        border: 1px solid var(--garage-border);

        border-radius: 13px;

        padding: 0 15px;

        font-size: 13px;

        color: var(--garage-text);

        outline: none;
    }

    .report-filter-form input:focus {
        border-color: #FFD43B;

        box-shadow:
            0 0 0 4px rgba(255,212,59,0.15);
    }

    .report-filter-form .btn {
        height: 47px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 8px;
    }

    /* =====================================
       STATISTIK
    ===================================== */

    .report-statistics {
        display: grid;

        grid-template-columns: repeat(4, 1fr);

        gap: 18px;

        margin-bottom: 25px;
    }

    .report-stat {
        display: flex;
        align-items: center;

        gap: 15px;

        padding: 22px;

        border-radius: 20px;

        min-height: 115px;

        transition: all 0.25s ease;
    }

    .report-stat:hover {
        transform: translateY(-5px);

        box-shadow:
            0 12px 25px rgba(0,0,0,0.08);
    }

    .report-blue {
        background: #DFEAFF;
        color: #2758C6;
    }

    .report-purple {
        background: #EEE3FF;
        color: #7540C0;
    }

    .report-green {
        background: #D9F7EA;
        color: #087A52;
    }

    .report-yellow {
        background: #FFF1BF;
        color: #936000;
    }

    .report-stat-icon {
        width: 50px;
        height: 50px;

        display: flex;
        align-items: center;
        justify-content: center;

        flex-shrink: 0;

        background: rgba(255,255,255,0.55);

        border-radius: 15px;

        font-size: 24px;
    }

    .report-stat-content {
        min-width: 0;
    }

    .report-stat-content p {
        font-size: 12px;
        font-weight: 600;

        margin: 0 0 8px;
    }

    .report-stat-content h3 {
        font-size: 21px;
        font-weight: 800;

        letter-spacing: -0.6px;

        margin: 0;

        overflow-wrap: anywhere;
    }

    /* =====================================
       BANNER KEUANGAN
    ===================================== */

    .report-finance {
        position: relative;

        overflow: hidden;

        display: grid;

        grid-template-columns: 1.3fr 1fr 1fr;

        align-items: center;

        gap: 25px;

        background: linear-gradient(
            120deg,
            #111318,
            #202530,
            #303744
        );

        padding: 32px 36px;

        border-radius: 24px;

        margin-bottom: 25px;

        box-shadow:
            0 10px 30px rgba(0,0,0,0.10);
    }

    .report-watermark {
        position: absolute;

        right: 30px;
        top: 50%;

        transform:
            translateY(-50%) skew(-10deg);

        font-size: 160px;
        font-weight: 800;

        letter-spacing: -14px;

        color: rgba(255,255,255,0.04);

        pointer-events: none;
        user-select: none;
    }

    .report-finance-item {
        position: relative;
        z-index: 2;

        min-width: 0;
    }

    .report-finance-item p {
        display: flex;
        align-items: center;

        gap: 8px;

        font-size: 13px;

        color: #C4CBD9;

        margin: 0 0 12px;
    }

    .report-finance-item h2 {
        font-size: 29px;

        font-weight: 800;

        letter-spacing: -1px;

        margin: 0;

        overflow-wrap: anywhere;
    }

    .report-finance-item h3 {
        color: #FFFFFF;

        font-size: 23px;
        font-weight: 800;

        margin: 0;

        overflow-wrap: anywhere;
    }

    .report-profit {
        color: #6EE7B7;
    }

    .report-loss {
        color: #FF8197;
    }

    .report-neutral {
        color: #FFD43B;
    }

    .report-finance-item .report-average {
        color: #FFD43B;
    }

    /* =====================================
       GRAFIK
    ===================================== */

    .report-chart-grid {
        display: grid;

        grid-template-columns:
            minmax(0, 1.7fr)
            minmax(280px, 1fr);

        gap: 22px;

        margin-bottom: 25px;
    }

    .report-panel {
        background: var(--garage-card);

        border: 1px solid var(--garage-border);

        border-radius: 22px;

        box-shadow: var(--garage-shadow);

        overflow: hidden;

        min-width: 0;
    }

    .report-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 12px;

        padding: 22px 24px;

        border-bottom: 1px solid var(--garage-border);
    }

    .report-panel-header h3 {
        font-size: 16px;
        font-weight: 800;

        color: var(--garage-text);

        margin: 0;
    }

    .report-panel-header small {
        font-size: 11px;

        color: var(--garage-muted);
    }

    .report-panel-body {
        padding: 23px;
    }

    .report-chart {
        position: relative;

        height: 300px;

        width: 100%;
    }

    .report-empty {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;

        gap: 12px;

        min-height: 240px;

        text-align: center;

        color: var(--garage-muted);

        font-size: 13px;
    }

    .report-empty i {
        font-size: 45px;
    }

    /* =====================================
       TABEL LAPORAN
    ===================================== */

    .report-table-container {
        overflow-x: auto;
    }

    .report-table {
        width: 100%;

        border-collapse: separate;
        border-spacing: 0;
    }

    .report-table thead th {
        background: var(--garage-bg);

        color: var(--garage-muted);

        font-size: 12px;
        font-weight: 700;

        padding: 16px 14px;

        white-space: nowrap;
    }

    .report-table thead th:first-child {
        border-radius: 12px 0 0 12px;
    }

    .report-table thead th:last-child {
        border-radius: 0 12px 12px 0;
    }

    .report-table tbody td {
        padding: 18px 14px;

        border-bottom: 1px solid var(--garage-border);

        font-size: 13px;

        color: var(--garage-text);

        vertical-align: middle;
    }

    .report-table tbody tr:hover {
        background: rgba(255,212,59,0.07);
    }

    .report-invoice {
        display: inline-block;

        background: #DFEAFF;

        color: #2758C6;

        padding: 7px 11px;

        border-radius: 9px;

        font-weight: 800;

        font-size: 11px;

        white-space: nowrap;
    }

    .report-id {
        display: block;

        margin-top: 5px;

        font-size: 11px;

        color: var(--garage-muted);
    }

    .report-method {
        display: inline-flex;
        align-items: center;

        gap: 7px;

        padding: 8px 11px;

        border-radius: 10px;

        font-size: 11px;
        font-weight: 700;

        white-space: nowrap;
    }

    .method-cash {
        background: #D9F7EA;
        color: #087A52;
    }

    .method-transfer {
        background: #DFEAFF;
        color: #2758C6;
    }

    .method-qris {
        background: #EEE3FF;
        color: #7540C0;
    }

    .method-other {
        background: #E5E7EB;
        color: #374151;
    }

    .report-price {
        font-weight: 600;
        white-space: nowrap;
    }

    .report-positive {
        color: #087F59 !important;

        font-weight: 800;

        white-space: nowrap;
    }

    .report-negative {
        color: #DC3545 !important;

        font-weight: 800;

        white-space: nowrap;
    }

    .report-detail-btn {
        width: 37px;
        height: 37px;

        display: inline-flex;
        align-items: center;
        justify-content: center;

        background: #DFEAFF;

        color: #2758C6;

        border-radius: 11px;

        font-size: 16px;

        text-decoration: none;

        transition: all 0.2s ease;
    }

    .report-detail-btn:hover {
        background: #346CF5;

        color: white;

        transform: translateY(-3px);
    }

    .report-table tfoot td {
        padding: 18px 14px;

        background: var(--garage-bg);

        font-size: 13px;

        font-weight: 800;

        color: var(--garage-text);

        white-space: nowrap;
    }

    .report-period-label {
        background: #FFF1BF;

        color: #936000;

        padding: 9px 14px;

        border-radius: 10px;

        font-size: 12px;
        font-weight: 700;
    }

    .report-print-heading,
    .report-signature {
        display: none;
    }

    /* =====================================
       DARK MODE
    ===================================== */

    html[data-bs-theme="dark"] .report-blue {
        background: #1B3158;
        color: #9EC3FF;
    }

    html[data-bs-theme="dark"] .report-purple {
        background: #32264D;
        color: #D1ACFF;
    }

    html[data-bs-theme="dark"] .report-green {
        background: #143B32;
        color: #75E6BB;
    }

    html[data-bs-theme="dark"] .report-yellow {
        background: #40351C;
        color: #FFDA70;
    }

    html[data-bs-theme="dark"] .report-stat-icon {
        background: rgba(255,255,255,0.10);
    }

    html[data-bs-theme="dark"] .report-positive {
        color: #75E6BB !important;
    }

    html[data-bs-theme="dark"] .report-negative {
        color: #FF91A5 !important;
    }

    /* =====================================
       RESPONSIVE
    ===================================== */

    @media (max-width: 1200px) {

        .report-statistics {
            grid-template-columns: repeat(2, 1fr);
        }

        .report-finance-item h2 {
            font-size: 24px;
        }

        .report-finance-item h3 {
            font-size: 20px;
        }
    }

    @media (max-width: 950px) {

        .report-chart-grid {
            grid-template-columns: 1fr;
        }

        .report-finance {
            grid-template-columns: 1fr 1fr;
        }

        .report-filter-form {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) {

        .report-wrapper {
            padding: 16px;
        }

        .report-header h1 {
            font-size: 24px;
        }

        .report-statistics {
            gap: 12px;
        }

        .report-stat {
            flex-direction: column;

            align-items: flex-start;

            padding: 17px;
            gap: 12px;
        }

        .report-stat-icon {
            width: 45px;
            height: 45px;

            font-size: 21px;
        }

        .report-stat-content h3 {
            font-size: 17px;
        }

        .report-finance {
            grid-template-columns: 1fr;

            padding: 24px;
        }

        .report-filter {
            padding: 17px;
        }

        .report-panel-body {
            padding: 16px;
        }

        .report-panel-header {
            padding: 18px;
        }

        .report-chart {
            height: 250px;
        }
    }

    /* =====================================
       MODE CETAK LAPORAN
    ===================================== */

    @media print {

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        body,
        html {
            background: white !important;
            color: black !important;

            font-size: 11px;
        }

        .app-sidebar,
        .app-header,
        .app-footer,
        .report-header,
        .report-filter,
        .report-chart-grid,
        .report-watermark,
        .report-stat-icon,
        .report-no-print,
        .sidebar-overlay {
            display: none !important;
        }

        .app-wrapper,
        .app-main,
        .app-content,
        .container-fluid,
        .report-wrapper {
            display: block !important;

            width: 100% !important;

            max-width: none !important;

            margin: 0 !important;

            padding: 0 !important;

            background: white !important;

            overflow: visible !important;
        }

        .report-print-heading {
            display: block;

            text-align: center;

            padding-bottom: 15px;

            border-bottom: 2px solid black;

            margin-bottom: 20px;
        }

        .report-print-heading h1 {
            font-size: 23px;

            font-weight: 800;

            margin-bottom: 7px;
        }

        .report-print-heading h3 {
            font-size: 16px;

            margin-bottom: 8px;
        }

        .report-statistics {
            grid-template-columns: repeat(4, 1fr);

            gap: 10px;

            margin-bottom: 15px;
        }

        .report-stat {
            background: white !important;

            color: black !important;

            border: 1px solid #777;

            border-radius: 5px;

            min-height: auto;

            padding: 12px;

            box-shadow: none !important;
        }

        .report-stat-content h3 {
            font-size: 15px;
        }

        .report-finance {
            display: grid;

            grid-template-columns: repeat(3, 1fr);

            background: white !important;

            color: black !important;

            border: 1px solid #777;

            padding: 15px;

            border-radius: 5px;

            box-shadow: none !important;

            margin-bottom: 20px;
        }

        .report-finance * {
            color: black !important;
        }

        .report-finance-item h2,
        .report-finance-item h3 {
            font-size: 16px;
        }

        .report-panel {
            overflow: visible !important;

            background: white !important;

            border: none !important;

            box-shadow: none !important;
        }

        .report-panel-header,
        .report-panel-body {
            padding: 0;

            margin-bottom: 12px;
        }

        .report-panel-header h3 {
            color: black !important;
        }

        .report-table-container {
            overflow: visible !important;
        }

        .report-table {
            border-collapse: collapse;

            width: 100%;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #555 !important;

            background: white !important;

            color: black !important;

            padding: 8px !important;

            font-size: 10px !important;

            white-space: normal;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tfoot {
            display: table-row-group;
        }

        .report-table tr {
            break-inside: avoid;
        }

        .report-invoice,
        .report-method,
        .report-period-label,
        .report-id {
            background: transparent !important;

            color: black !important;

            padding: 0;

            font-size: 10px;
        }

        .report-signature {
            display: block;

            text-align: center;

            width: 220px;

            margin-top: 35px;

            margin-left: auto;

            break-inside: avoid;
        }

        .report-signature-name {
            margin-top: 65px;

            font-weight: 700;

            text-decoration: underline;
        }
    }

</style>

<div class="report-wrapper">

    <!-- JUDUL CETAK -->

    <div class="report-print-heading">

        <h1>807 GARAGE</h1>

        <h3>LAPORAN PENJUALAN SEPATU</h3>

        <p>

            Periode

            <?= $formatTanggal($tanggalAwal); ?>

            sampai

            <?= $formatTanggal($tanggalAkhir); ?>

        </p>

    </div>

    <!-- HEADER -->

    <div class="report-header">

        <div>

            <h1>Laporan Penjualan</h1>

            <p>
                Pantau performa penjualan dan kondisi
                keuangan 807 Garage.
            </p>

        </div>

        <button type="button"
                class="report-print-btn"
                onclick="window.print()">

            <i class="bi bi-printer"></i>

            Cetak Laporan

        </button>

    </div>

    <!-- PESAN -->

    <?php if ($pesan !== ''): ?>

        <div class="alert alert-warning report-no-print">

            <?= $esc($pesan); ?>

        </div>

    <?php endif; ?>

    <!-- FILTER -->

    <div class="report-filter">

        <div class="report-filter-title">

            <i class="bi bi-sliders me-2"></i>

            Filter Periode

        </div>

        <div class="report-period">

            <button type="button"
                    class="report-period-btn <?= $tanggalAwal === $hariIni &&
                        $tanggalAkhir === $hariIni
                        ? 'active' : ''; ?>"
                    data-awal="<?= $hariIni; ?>">

                Hari Ini

            </button>

            <button type="button"
                    class="report-period-btn <?= $tanggalAwal === $tujuhHari &&
                        $tanggalAkhir === $hariIni
                        ? 'active' : ''; ?>"
                    data-awal="<?= $tujuhHari; ?>">

                7 Hari Terakhir

            </button>

            <button type="button"
                    class="report-period-btn <?= $tanggalAwal === $awalBulan &&
                        $tanggalAkhir === $hariIni
                        ? 'active' : ''; ?>"
                    data-awal="<?= $awalBulan; ?>">

                Bulan Ini

            </button>

            <button type="button"
                    class="report-period-btn <?= $tanggalAwal === $awalTahun &&
                        $tanggalAkhir === $hariIni
                        ? 'active' : ''; ?>"
                    data-awal="<?= $awalTahun; ?>">

                Tahun Ini

            </button>

        </div>

        <form method="GET"
              action="index.php"
              id="formLaporan"
              class="report-filter-form">

            <input type="hidden"
                   name="page"
                   value="halaman/laporan/tampil">

            <div>

                <label for="tanggalAwal">

                    Tanggal Awal

                </label>

                <input type="date"
                       id="tanggalAwal"
                       name="tanggal_awal"
                       value="<?= $esc($tanggalAwal); ?>"
                       required>

            </div>

            <div>

                <label for="tanggalAkhir">

                    Tanggal Akhir

                </label>

                <input type="date"
                       id="tanggalAkhir"
                       name="tanggal_akhir"
                       value="<?= $esc($tanggalAkhir); ?>"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-primary">

                <i class="bi bi-search"></i>

                Tampilkan

            </button>

            <a href="index.php?page=halaman/laporan/tampil"
               class="btn btn-secondary">

                <i class="bi bi-arrow-counterclockwise"></i>

                Reset

            </a>

        </form>

    </div>

    <!-- STATISTIK -->

    <div class="report-statistics">

        <!-- Transaksi -->

        <div class="report-stat report-blue">

            <div class="report-stat-icon">

                <i class="bi bi-receipt"></i>

            </div>

            <div class="report-stat-content">

                <p>Transaksi Lunas</p>

                <h3>

                    <?= number_format(
                        $totalTransaksi,
                        0,
                        ',',
                        '.'
                    ); ?>

                </h3>

            </div>

        </div>

        <!-- Terjual -->

        <div class="report-stat report-purple">

            <div class="report-stat-icon">

                <i class="bi bi-bag-check"></i>

            </div>

            <div class="report-stat-content">

                <p>Produk Terjual</p>

                <h3>

                    <?= number_format(
                        $totalProduk,
                        0,
                        ',',
                        '.'
                    ); ?>

                    Pasang

                </h3>

            </div>

        </div>

        <!-- Omzet -->

        <div class="report-stat report-green">

            <div class="report-stat-icon">

                <i class="bi bi-cash-stack"></i>

            </div>

            <div class="report-stat-content">

                <p>Total Omzet</p>

                <h3>

                    <?= $rupiah($totalOmzet); ?>

                </h3>

            </div>

        </div>

        <!-- Modal -->

        <div class="report-stat report-yellow">

            <div class="report-stat-icon">

                <i class="bi bi-wallet2"></i>

            </div>

            <div class="report-stat-content">

                <p>Total Modal Terjual</p>

                <h3>

                    <?= $rupiah($totalModal); ?>

                </h3>

            </div>

        </div>

    </div>

    <!-- BANNER KEUANGAN -->

    <div class="report-finance">

        <div class="report-watermark">

            807

        </div>

        <div class="report-finance-item">

            <p>

                <i class="bi <?= $ikonLaba; ?>"></i>

                <?= $judulLaba; ?>

            </p>

            <h2 class="<?= $warnaLaba; ?>">

                <?= $rupiah(abs($totalKeuntungan)); ?>

            </h2>

        </div>

        <div class="report-finance-item">

            <p>

                <i class="bi bi-percent"></i>

                Margin Laba Kotor

            </p>

            <h2 class="<?= $warnaLaba; ?>">

                <?= $totalOmzet > 0
                    ? number_format(
                        $margin,
                        2,
                        ',',
                        '.'
                    ) . '%'
                    : '-'; ?>

            </h2>

        </div>

        <div class="report-finance-item">

            <p>

                <i class="bi bi-bar-chart"></i>

                Rata-rata Transaksi

            </p>

            <h3 class="report-average">

                <?= $rupiah($rataTransaksi); ?>

            </h3>

        </div>

    </div>

    <!-- =====================================
         GRAFIK PENJUALAN
    ====================================== -->

    <div class="report-chart-grid">

        <!-- Grafik Omzet -->

        <div class="report-panel">

            <div class="report-panel-header">

                <h3>

                    <i class="bi bi-bar-chart-line me-2"></i>

                    Grafik Penjualan

                </h3>

                <small>

                    Omzet dan modal per bulan aktif

                </small>

            </div>

            <div class="report-panel-body">

                <?php if ($totalTransaksi > 0): ?>

                    <div class="report-chart">

                        <canvas id="grafikLaporanPenjualan"></canvas>

                    </div>

                <?php else: ?>

                    <div class="report-empty">

                        <i class="bi bi-bar-chart"></i>

                        Belum ada transaksi pada periode ini.

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- Grafik Metode Pembayaran -->

        <div class="report-panel">

            <div class="report-panel-header">

                <h3>

                    <i class="bi bi-pie-chart me-2"></i>

                    Metode Pembayaran

                </h3>

            </div>

            <div class="report-panel-body">

                <?php if ($totalTransaksi > 0): ?>

                    <div class="report-chart">

                        <canvas id="grafikLaporanMetode"></canvas>

                    </div>

                <?php else: ?>

                    <div class="report-empty">

                        <i class="bi bi-pie-chart"></i>

                        Belum ada data pembayaran.

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- =====================================
         RINCIAN PENJUALAN
    ====================================== -->

    <div class="report-panel">

        <div class="report-panel-header">

            <h3>

                <i class="bi bi-file-earmark-bar-graph me-2"></i>

                Rincian Penjualan

            </h3>

            <div class="report-period-label">

                <?= $formatTanggal($tanggalAwal); ?>

                s/d

                <?= $formatTanggal($tanggalAkhir); ?>

            </div>

        </div>

        <div class="report-panel-body">

            <div class="report-table-container">

                <table class="report-table">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Invoice</th>

                            <th>Tanggal</th>

                            <th>Metode</th>

                            <th>Qty</th>

                            <th>Modal</th>

                            <th>Omzet</th>

                            <th>Laba/Rugi</th>

                            <th class="report-no-print">

                                Aksi

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($dataLaporan)): ?>

                            <tr>

                                <td colspan="9"
                                    class="text-center py-5">

                                    Tidak ada transaksi lunas
                                    pada periode ini.

                                </td>

                            </tr>

                        <?php endif; ?>

                        <?php

                        $no = 1;

                        foreach ($dataLaporan as $row):

                            $metode =
                                $row['metode_pembayaran']
                                ?: 'Lainnya';

                            $laba = (float) $row['keuntungan'];

                            switch ($metode) {

                                case 'Tunai':

                                    $kelasMetode = 'method-cash';

                                    $ikonMetode = 'bi-cash-stack';

                                    break;

                                case 'Transfer':

                                    $kelasMetode = 'method-transfer';

                                    $ikonMetode = 'bi-bank';

                                    break;

                                case 'QRIS':

                                    $kelasMetode = 'method-qris';

                                    $ikonMetode = 'bi-qr-code-scan';

                                    break;

                                default:

                                    $kelasMetode = 'method-other';

                                    $ikonMetode = 'bi-wallet2';
                            }

                        ?>

                            <tr>

                                <td>

                                    <?= $no++; ?>

                                </td>

                                <td>

                                    <span class="report-invoice">

                                        <?= $esc(
                                            $row['invoice']
                                        ); ?>

                                    </span>

                                    <span class="report-id">

                                        ID #<?= (int)
                                            $row['kd_pembayaran']; ?>

                                    </span>

                                </td>

                                <td class="text-nowrap">

                                    <?= $formatTanggal(
                                        $row['tgl_bayar']
                                    ); ?>

                                </td>

                                <td>

                                    <span class="report-method <?= $kelasMetode; ?>">

                                        <i class="bi <?= $ikonMetode; ?>"></i>

                                        <?= $esc($metode); ?>

                                    </span>

                                </td>

                                <td>

                                    <?= (int) $row['jumlah_produk']; ?>

                                </td>

                                <td class="report-price">

                                    <?= $rupiah($row['modal']); ?>

                                </td>

                                <td class="report-price">

                                    <?= $rupiah($row['omzet']); ?>

                                </td>

                                <td class="<?= $laba >= 0
                                    ? 'report-positive'
                                    : 'report-negative'; ?>">

                                    <?= $laba < 0 ? '- ' : ''; ?>

                                    <?= $rupiah(abs($laba)); ?>

                                </td>

                                <td class="report-no-print">

                                    <a href="index.php?page=halaman/transaksi/detail&id=<?= (int) $row['kd_pembayaran']; ?>"
                                       class="report-detail-btn"
                                       title="Detail transaksi"
                                       aria-label="Detail transaksi">

                                        <i class="bi bi-eye"></i>

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr>

                            <td colspan="4"
                                class="text-center">

                                TOTAL

                            </td>

                            <td>

                                <?= $totalProduk; ?>

                            </td>

                            <td>

                                <?= $rupiah($totalModal); ?>

                            </td>

                            <td>

                                <?= $rupiah($totalOmzet); ?>

                            </td>

                            <td class="<?= $totalKeuntungan >= 0
                                ? 'report-positive'
                                : 'report-negative'; ?>">

                                <?= $totalKeuntungan < 0
                                    ? '- '
                                    : ''; ?>

                                <?= $rupiah(
                                    abs($totalKeuntungan)
                                ); ?>

                            </td>

                            <td class="report-no-print"></td>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>

    </div>

    <!-- TANDA TANGAN CETAK -->

    <div class="report-signature">

        <p>

            Dicetak pada

            <?= $sekarang->format('d-m-Y'); ?>

        </p>

        <p>Administrator</p>

        <div class="report-signature-name">

            <?= $esc(
                $_SESSION['nama_lengkap']
                ?? 'Administrator'
            ); ?>

        </div>

    </div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // FILTER PERIODE CEPAT
    // =====================================

    const formLaporan =
        document.getElementById('formLaporan');

    const tanggalAwal =
        document.getElementById('tanggalAwal');

    const tanggalAkhir =
        document.getElementById('tanggalAkhir');

    document.querySelectorAll(
        '.report-period-btn'
    ).forEach(button => {

        button.addEventListener('click', function () {

            tanggalAwal.value = this.dataset.awal;

            tanggalAkhir.value =
                <?= json_encode($hariIni); ?>;

            formLaporan.requestSubmit();

        });

    });

    // =====================================
    // VALIDASI TANGGAL
    // =====================================

    formLaporan.addEventListener('submit', function (event) {

        if (tanggalAwal.value > tanggalAkhir.value) {

            event.preventDefault();

            alert(
                'Tanggal awal tidak boleh melebihi tanggal akhir!'
            );
        }

    });

    // =====================================
    // GRAFIK PENJUALAN
    // =====================================

    const canvasPenjualan =
        document.getElementById('grafikLaporanPenjualan');

    const canvasMetode =
        document.getElementById('grafikLaporanMetode');

    if (!canvasPenjualan || !canvasMetode) {
        return;
    }

    if (typeof Chart === 'undefined') {

        document.querySelectorAll(
            '.report-chart'
        ).forEach(container => {

            container.textContent =
                'Grafik tidak dapat dimuat. Periksa koneksi internet.';

        });

        return;
    }

    const labels = <?= json_encode($labelGrafik); ?>;

    const omzet = <?= json_encode($dataOmzet); ?>;

    const modal = <?= json_encode($dataModal); ?>;

    const labelMetode = <?= json_encode(
        array_keys($grafikMetode),
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT
    ); ?>;

    const jumlahMetode = <?= json_encode(
        array_values($grafikMetode)
    ); ?>;

    const formatRupiah = angka => {

        return 'Rp ' +
            new Intl.NumberFormat('id-ID')
                .format(angka);
    };

    const warnaTeks = getComputedStyle(
        document.documentElement
    ).getPropertyValue('--garage-muted').trim()
        || '#737B8C';

    // Grafik batang

    const grafikPenjualan = new Chart(
        canvasPenjualan,
        {

            type: 'bar',

            data: {

                labels: labels,

                datasets: [

                    {

                        label: 'Omzet',

                        data: omzet,

                        backgroundColor: '#10B981',

                        hoverBackgroundColor: '#059669',

                        borderRadius: 9,

                        borderSkipped: false,

                        maxBarThickness: 48

                    },

                    {

                        label: 'Modal',

                        data: modal,

                        backgroundColor: '#FFD43B',

                        hoverBackgroundColor: '#F5C518',

                        borderRadius: 9,

                        borderSkipped: false,

                        maxBarThickness: 48

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {

                    mode: 'index',

                    intersect: false

                },

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            usePointStyle: true,

                            padding: 22,

                            color: warnaTeks,

                            font: {

                                family: 'Plus Jakarta Sans',

                                size: 12,

                                weight: 600

                            }

                        }

                    },

                    tooltip: {

                        backgroundColor: '#111318',

                        padding: 14,

                        cornerRadius: 12,

                        callbacks: {

                            label: function (context) {

                                return context.dataset.label +
                                    ': ' +
                                    formatRupiah(
                                        context.parsed.y
                                    );

                            }

                        }

                    }

                },

                scales: {

                    x: {

                        grid: {

                            display: false

                        },

                        ticks: {

                            color: warnaTeks

                        }

                    },

                    y: {

                        beginAtZero: true,

                        grid: {

                            color: 'rgba(150,150,150,0.12)'

                        },

                        ticks: {

                            color: warnaTeks,

                            callback: function (value) {

                                if (value >= 1000000) {

                                    return 'Rp ' +
                                        new Intl.NumberFormat(
                                            'id-ID'
                                        ).format(
                                            value / 1000000
                                        ) +
                                        ' jt';
                                }

                                return formatRupiah(value);
                            }

                        }

                    }

                }

            }

        }
    );

    // =====================================
    // GRAFIK METODE PEMBAYARAN
    // =====================================

    const warnaMetode = {

        Tunai: '#10B981',

        Transfer: '#346CF5',

        QRIS: '#8B5CF6'

    };

    const grafikMetode = new Chart(
        canvasMetode,
        {

            type: 'doughnut',

            data: {

                labels: labelMetode,

                datasets: [

                    {

                        data: jumlahMetode,

                        backgroundColor: labelMetode.map(
                            metode => warnaMetode[metode]
                                || '#FFD43B'
                        ),

                        borderWidth: 0,

                        hoverOffset: 9,

                        spacing: 4

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '72%',

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            usePointStyle: true,

                            padding: 20,

                            color: warnaTeks,

                            font: {

                                family: 'Plus Jakarta Sans',

                                size: 12,

                                weight: 600

                            }

                        }

                    },

                    tooltip: {

                        backgroundColor: '#111318',

                        padding: 14,

                        cornerRadius: 12,

                        callbacks: {

                            label: function (context) {

                                return context.label +
                                    ': ' +
                                    context.parsed +
                                    ' transaksi';

                            }

                        }

                    }

                }

            }

        }
    );

    // Menyesuaikan grafik ketika dark mode berubah

    const observer = new MutationObserver(() => {

        const warnaBaru = getComputedStyle(
            document.documentElement
        ).getPropertyValue('--garage-muted').trim()
            || '#737B8C';

        grafikPenjualan.options.plugins.legend.labels.color =
            warnaBaru;

        grafikPenjualan.options.scales.x.ticks.color =
            warnaBaru;

        grafikPenjualan.options.scales.y.ticks.color =
            warnaBaru;

        grafikMetode.options.plugins.legend.labels.color =
            warnaBaru;

        grafikPenjualan.update();

        grafikMetode.update();

    });

    observer.observe(document.documentElement, {

        attributes: true,

        attributeFilter: ['data-bs-theme']

    });

});

</script>