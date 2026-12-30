<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

$query = "SELECT
            w.kd_warna,
            w.kode_warna,
            w.nm_warna,
            COUNT(p.kd_produk) AS jumlah_produk,
            COALESCE(SUM(p.stok), 0) AS total_stok
          FROM warna w
          LEFT JOIN produk p
              ON w.kd_warna = p.kd_warna
          GROUP BY
              w.kd_warna,
              w.kode_warna,
              w.nm_warna
          ORDER BY w.kode_warna ASC";

$dataWarna = tampilData($query);

// DAFTAR WARNA

$daftarWarna = [
    'hitam'       => '#000000',
    'putih'       => '#FFFFFF',
    'merah'       => '#DC3545',
    'biru'        => '#0D6EFD',
    'hijau'       => '#198754',
    'kuning'      => '#FFC107',
    'abu-abu'     => '#808080',
    'abu abu'     => '#808080',
    'abu'         => '#808080',
    'coklat'      => '#8B4513',
    'cokelat'     => '#8B4513',
    'ungu'        => '#800080',
    'pink'        => '#FFC0CB',
    'merah muda'  => '#FFC0CB',
    'orange'      => '#FF8C00',
    'oranye'      => '#FF8C00',
    'jingga'      => '#FF8C00',
    'navy'        => '#000080',
    'biru dongker'=> '#000080',
    'biru muda'   => '#87CEEB',
    'biru tua'    => '#00008B',
    'hijau muda'  => '#90EE90',
    'hijau tua'   => '#006400',
    'cream'       => '#FFFDD0',
    'krem'        => '#FFFDD0',
    'silver'      => '#C0C0C0',
    'perak'       => '#C0C0C0',
    'emas'        => '#FFD700',
    'gold'        => '#FFD700',
    'maroon'      => '#800000',
    'marun'       => '#800000',
    'beige'       => '#F5F5DC',
    'khaki'       => '#C3B091',
    'olive'       => '#808000',
    'tosca'       => '#40E0D0',
    'toska'       => '#40E0D0',
    'lavender'    => '#E6E6FA',
    'mint'        => '#98FF98',
    'lilac'       => '#C8A2C8',
    'black'       => '#000000',
    'white'       => '#FFFFFF',
    'red'         => '#DC3545',
    'blue'        => '#0D6EFD',
    'green'       => '#198754',
    'grey'        => '#808080',
    'gray'        => '#808080',
    'brown'       => '#8B4513',
    'yellow'      => '#FFC107',
    'purple'      => '#800080'
];

$escapeWarna = static function ($value) {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$totalWarna = count($dataWarna);
// Perkiraan warna utama katalog untuk tampilan admin.
$warnaKatalog = [
    'taupe' => '#988575',
    'black' => '#000000',
    'oyster tonal' => '#E4DFD4',
    'sandcastle' => '#D6BC96',
    'carafe tonal' => '#584438',
    'thyme' => '#727A54',
    'iron' => '#515559',
    'leopard pecan' => '#A77346',
    'antique white' => '#FAEBD7',
    'high shine black' => '#101010',
    'tobacco brown' => '#825335',
    'basalt grey' => '#62666B',
    'desert buck whale grey' => '#77797E',
    'dark tea' => '#624939',
    'taupe sand' => '#B9A48B',
    'midnight' => '#172039',
    'light gray' => '#D3D3D3',
    'cognac' => '#A75B32',
    'latte cream' => '#E8D3B7',
    'cinnamon' => '#B86A38',
    'tobacco' => '#865736',
    'charlestown' => '#783E2E',
    'brown' => '#804020',
    'chocolate' => '#573324',
    'chestnut' => '#954535',
    'dark brown' => '#42291D',
    'black & white' => '#111111',
    'tan matte' => '#C19063',
    'burnt copper' => '#B6643B',
    'arizona adobe' => '#9A6043',
    'black matte' => '#191919',
    'black oil tan' => '#211E1B',
    'vintage tobacco' => '#926442',
    'mocha' => '#775446',
    'color #77' => '#733A32',
    'walnut' => '#70472F',
    'stone rambler' => '#847569',
    'dark roast' => '#412C26',
    'metallic silver' => '#C0C0C0',
    'desert khaki' => '#C6B38A',
    'wheat gold' => '#D9A753',
    'sail' => '#F5F1E6',
    'white' => '#FFFFFF',
    'court purple' => '#592C88',
    'baltic blue' => '#2177AC',
    'sundial' => '#F1AD31',
    'wolf grey' => '#A2A3A5',
    'volt ice' => '#D9FC79',
    'midnight turquoise' => '#126460',
    'twine' => '#C6A572',
    'pine green' => '#186449',
    'cave stone' => '#777169',
    'malachite' => '#168854',
    'chlorophyll' => '#6EB638',
    'grey fog' => '#D9DBDD',
    'baroque brown' => '#573E36',
    'cream ii' => '#F5E9CD',
    'varsity red' => '#C51E35',
    'anthracite' => '#36393E',
    'hi-res yellow' => '#F8ED25',
    'charcoal' => '#36454F',
    'purple' => '#800080',
    'ice purple' => '#D9CCEC',
    'cloud white' => '#F5F6F7',
    'preloved prown' => '#90694E',
    'core black' => '#161616',
    'silver metallic' => '#C0C0C0',
    'solar gold' => '#F4BD32',
    'aurora coffee' => '#67483A',
    'halo gold' => '#EACB89',
    'dark marine' => '#193152',
    'off white' => '#FAF7ED',
    'olive strata' => '#858568',
    'red' => '#FF0000',
    'better scarlet' => '#E52C36',
    'court green' => '#26754A',
    'core white' => '#F6F5F2',
    'gold metallic' => '#CBA34D',
    'night navy' => '#18233D',
    'cream white' => '#FFF7E5',
    'yellow' => '#FFFF00',
    'shock pink' => '#FF479D',
    'chalk white' => '#F6F2E9',
    'timberwolf' => '#D7D2CA',
    'mushroom' => '#A69788',
    'morel' => '#847563',
    'black metallic' => '#1C1C21',
    'sea salt' => '#F4F0E6',
    'wind chime' => '#D6D7D2',
    'sport green' => '#238352',
    'shadow blue' => '#536880',
    'medusa green' => '#548F70',
    'vintage indigo' => '#465681',
    'quicksand' => '#C5A888',
    'bark' => '#674733',
    'clear sky' => '#83C8EC',
    'navy' => '#000080',
    'light mushroom' => '#C8BDAF',
    'light arctic grey' => '#D5DCE2',
    'grey' => '#808080',
    'champagne beige' => '#E9D7BC',
    'marshmallow' => '#FAF5ED',
    'fluro lime' => '#C2F941',
    'suede leather' => '#AE8768',
    'cow marshmallow' => '#F4EADE',
    'floral river taupe' => '#9A887B',
    'floral' => '#CB8498',
    'corduroy black' => '#181818',
    'checkerboard black' => '#141414',
    'bordeaux' => '#701C32',
    'soft sage' => '#ABC1A6',
    'gloss leather brogue bordeaux' => '#681F33',
    'india ink' => '#283344',
    'mango mojito' => '#F5AA27',
    'kona brown' => '#734831',
    'aquatic' => '#209BAC',
    'heat fire' => '#F84E25',
    'red clay' => '#B95742',
    'new navy' => '#182942',
    'fresh mint' => '#A1E4CE',
    'pale plum' => '#D6B6D6',
    'ravish' => '#CE2365',
    'bluemazing' => '#2869D4',
    'chocolate brown' => '#563426',
    'bitter chocolate' => '#422924',
    'beige' => '#F5F5DC',
    'deeva peach' => '#FFB792',
    'sea glass' => '#A7D7CA',
    'cool light gray' => '#D5DBE0',
    'red rhythm' => '#D7333E',
    'toasted almond' => '#D9B695',
    'rosy outlook' => '#E5A1AF',
];

$warnaDigunakan = 0;
$totalProdukWarna = 0;
$totalStokWarna = 0;

foreach ($dataWarna as $index => $row) {

    $nama = strtolower(trim($row['nm_warna']));

    $dataWarna[$index]['hex'] =
        $daftarWarna[$nama]
        ?? $warnaKatalog[trim(explode('/', $nama, 2)[0])]
        ?? null;

    if ((int) $row['jumlah_produk'] > 0) {
        $warnaDigunakan++;
    }

    $totalProdukWarna += (int) $row['jumlah_produk'];
    $totalStokWarna += (int) $row['total_stok'];
}

$warnaKosong = $totalWarna - $warnaDigunakan;

$statistikWarna = [
    [
        'judul' => 'Total Warna',
        'jumlah' => $totalWarna,
        'icon' => 'palette',
        'warna' => 'blue'
    ],
    [
        'judul' => 'Warna Digunakan',
        'jumlah' => $warnaDigunakan,
        'icon' => 'patch-check',
        'warna' => 'green'
    ],
    [
        'judul' => 'Total Produk',
        'jumlah' => $totalProdukWarna,
        'icon' => 'box-seam',
        'warna' => 'purple'
    ],
    [
        'judul' => 'Total Stok',
        'jumlah' => number_format(
            $totalStokWarna, 0, ',', '.'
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
   807 GARAGE - MANAJEMEN WARNA
=================================== */

.color-page {
    --cl-text: var(--garage-text, #191e2d);
    --cl-muted: var(--garage-muted, #778197);
    --cl-card: var(--garage-card, #ffffff);
    --cl-border: var(--garage-border, #e7ebf3);
    --cl-bg: var(--garage-bg, #f4f6fa);

    padding-bottom: 25px;
}

/* HEADER */

.color-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.color-heading h1 {
    color: var(--cl-text);
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1px;
    margin: 0 0 7px;
}

.color-heading p {
    color: var(--cl-muted);
    font-size: 13px;
    margin: 0;
}

.color-add {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    padding: 13px 21px;
    border-radius: 14px;
    background: #ffd43b;
    color: #111318;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all .25s ease;
}

.color-add:hover {
    background: #ffca0a;
    color: #111318;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

/* STATISTIK */

.color-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.color-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 23px;
    min-height: 115px;
    border-radius: 21px;
    transition: all .25s ease;
}

.color-stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(30,41,59,.08);
}

.color-stat-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: rgba(255,255,255,.55);
    border-radius: 17px;
    font-size: 27px;
}

.color-stat-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
}

.color-stat-value {
    font-size: 27px;
    font-weight: 800;
    letter-spacing: -.8px;
    line-height: 1.3;
}

/* WARNA PASTEL */

.cl-blue {
    background: #dfeaff;
    color: #2454d8;
}

.cl-green {
    background: #d8f7eb;
    color: #00835d;
}

.cl-purple {
    background: #eee2ff;
    color: #7839ca;
}

.cl-yellow {
    background: #fff2bf;
    color: #966000;
}

.cl-gray {
    background: #e9edf4;
    color: #586579;
}

/* COLOR PALETTE */

.color-explorer {
    position: relative;
    overflow: hidden;
    padding: 28px 30px;
    margin-bottom: 25px;
    border-radius: 23px;
    background:
        radial-gradient(
            circle at 85% 30%,
            rgba(255,212,59,.08),
            transparent 30%
        ),
        linear-gradient(
            120deg,
            #111318,
            #212632,
            #303746
        );
    box-shadow: 0 10px 30px rgba(20,25,35,.12);
}

.color-explorer::before {
    content: "807";
    position: absolute;
    right: 25px;
    top: 50%;
    transform: translateY(-50%) skew(-10deg);
    font-size: 180px;
    font-weight: 900;
    letter-spacing: -12px;
    line-height: 1;
    color: rgba(255,255,255,.04);
    pointer-events: none;
}

.color-explorer-content {
    position: relative;
    z-index: 1;
}

.color-explorer-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.color-explorer-title {
    display: flex;
    align-items: center;
    gap: 14px;
}

.color-explorer-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: rgba(255,212,59,.13);
    color: #ffd43b;
    font-size: 24px;
}

.color-explorer-title h3 {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.5px;
    color: #ffffff;
    margin: 0 0 5px;
}

.color-explorer-title p {
    color: #b6bfce;
    font-size: 12px;
    margin: 0;
}

.color-explorer-total {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 12px 17px;
    border-radius: 14px;
    background: rgba(255,212,59,.12);
    border: 1px solid rgba(255,212,59,.2);
    color: #ffd43b;
    font-size: 13px;
    font-weight: 700;
}

/* PILIHAN WARNA */

.color-options {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

.color-option {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    min-width: 125px;
    min-height: 143px;
    padding: 16px 20px;
    gap: 8px;
    background: rgba(255,255,255,.065);
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 19px;
    color: #ffffff;
    cursor: pointer;
    transition: all .25s ease;
}

.color-option:hover {
    transform: translateY(-5px);
    background: rgba(255,255,255,.11);
    border-color: #ffd43b;
}

.color-option.active {
    background: rgba(255,212,59,.12);
    border-color: #ffd43b;
    box-shadow: 0 0 0 2px rgba(255,212,59,.12);
}

.color-option.active::after {
    content: "✓";
    position: absolute;
    top: 10px;
    right: 10px;
    width: 19px;
    height: 19px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #ffd43b;
    color: #111318;
    font-size: 12px;
    font-weight: 800;
}

.color-circle {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    flex-shrink: 0;
    border: 3px solid rgba(255,255,255,.35);
    box-shadow: 0 4px 14px rgba(0,0,0,.24);
    transition: transform .25s ease;
}

.color-option:hover .color-circle {
    transform: scale(1.12);
}

.color-circle-all {
    background: conic-gradient(
        #ff5b68,
        #ffcb45,
        #56db9a,
        #4385ff,
        #aa72ef,
        #ff5b68
    );
}

.color-unknown {
    background: repeating-linear-gradient(
        45deg,
        #a0a8b8,
        #a0a8b8 6px,
        #dce1ea 6px,
        #dce1ea 12px
    );
}

.color-option-name {
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
}

.color-option.active .color-option-name {
    color: #ffd43b;
}

.color-option-stock {
    color: #bdc6d5;
    font-size: 11px;
    font-weight: 500;
}

/* PANEL TABEL */

.color-panel {
    background: var(--cl-card);
    border: 1px solid var(--cl-border);
    border-radius: 23px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05);
}

.color-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--cl-border);
}

.color-panel-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.color-panel-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    background: #fff2bf;
    color: #996000;
    border-radius: 14px;
    font-size: 22px;
}

.color-panel-title h3 {
    color: var(--cl-text);
    font-size: 18px;
    font-weight: 800;
    letter-spacing: -.4px;
    margin: 0 0 4px;
}

.color-panel-title p {
    color: var(--cl-muted);
    font-size: 12px;
    margin: 0;
}

.color-panel-body {
    padding: 24px;
}

/* FILTER */

.color-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.color-filter {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    padding: 10px 15px;
    background: var(--cl-bg);
    color: var(--cl-text);
    border: 1px solid var(--cl-border);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    transition: all .2s ease;
}

.color-filter:hover {
    border-color: #ffd43b;
}

.color-filter.active {
    background: #ffd43b;
    border-color: #ffd43b;
    color: #111318;
    font-weight: 700;
}

/* TABEL */

.color-page #myTable {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0;
    font-size: 13px;
}

.color-page #myTable thead th {
    background: var(--cl-bg) !important;
    color: var(--cl-muted) !important;
    border: none !important;
    font-size: 12px;
    font-weight: 700;
    padding: 16px 22px 16px 14px;
    white-space: nowrap;
}

.color-page #myTable thead th:first-child {
    border-radius: 13px 0 0 13px;
}

.color-page #myTable thead th:last-child {
    border-radius: 0 13px 13px 0;
}

.color-page #myTable tbody td {
    padding: 18px 14px;
    vertical-align: middle;
    border-bottom: 1px solid var(--cl-border);
    color: var(--cl-text);
}

.color-page #myTable tbody tr:hover td {
    background: rgba(255,212,59,.08);
}

/* PROFIL WARNA */

.color-profile {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 155px;
}

.color-preview-wrap {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: var(--cl-bg);
    border: 1px solid var(--cl-border);
    border-radius: 17px;
}

.color-preview {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    border: 1px solid rgba(125,135,155,.3);
    box-shadow: 0 3px 8px rgba(0,0,0,.1);
    transition: transform .25s ease;
}

.color-profile:hover .color-preview {
    transform: scale(1.15);
}

.color-name {
    color: var(--cl-text);
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 5px;
}

.color-code {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 8px;
    background: #e1ebff;
    color: #2455d8;
    font-size: 11px;
    font-weight: 700;
}

/* HEX CODE */

.color-hex {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: var(--cl-bg);
    color: var(--cl-text);
    border: 1px solid var(--cl-border);
    border-radius: 12px;
    padding: 10px 13px;
    font-family: Consolas, monospace;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
}

.color-hex:hover {
    border-color: #ffd43b;
    transform: translateY(-2px);
}

.color-hex i {
    color: var(--cl-muted);
}

.color-hex.copied {
    background: #d8f7eb;
    color: #007d57;
    border-color: #a6ecd4;
}

.color-hex.copied i {
    color: #007d57;
}

.color-hex-empty {
    font-size: 12px;
    color: var(--cl-muted);
}

/* BADGE */

.color-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 11px;
    font-weight: 700;
    font-size: 11px;
    white-space: nowrap;
}

.color-stock {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.color-stock small {
    color: var(--cl-muted);
    font-size: 11px;
    font-weight: 500;
}

/* AKSI */

.color-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
}

.color-actions form {
    margin: 0;
}

.color-action {
    width: 39px;
    height: 39px;
    display: inline-grid;
    place-items: center;
    border: none;
    border-radius: 12px;
    text-decoration: none;
    font-size: 16px;
    transition: all .2s ease;
}

.color-action:not(:disabled):hover {
    transform: translateY(-3px);
}

.color-edit {
    background: #fff2bf;
    color: #976200;
}

.color-edit:hover {
    background: #ffd43b;
    color: #111318;
}

.color-delete {
    background: #ffe2e8;
    color: #dc2647;
}

.color-delete:hover {
    background: #e63252;
    color: #ffffff;
}

.color-locked {
    background: #e9edf4;
    color: #7e899d;
    cursor: not-allowed;
}

/* DATATABLES */

.color-page .dt-container {
    font-size: 13px;
    color: var(--cl-text);
}

.color-page .dt-search input,
.color-page .dt-length select {
    background: var(--cl-card) !important;
    color: var(--cl-text) !important;
    border: 1px solid var(--cl-border) !important;
    border-radius: 12px !important;
    padding: 10px 13px !important;
    outline: none;
}

.color-page .dt-search input {
    width: 210px;
}

.color-page .dt-search input:focus {
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 3px rgba(255,212,59,.18);
}

.color-page .dt-info {
    font-size: 12px;
    color: var(--cl-muted);
}

/* INFORMASI */

.color-note {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 17px 20px;
    margin-top: 20px;
    background: var(--cl-card);
    border: 1px solid var(--cl-border);
    border-radius: 16px;
    color: var(--cl-muted);
    font-size: 12px;
    line-height: 1.7;
}

.color-note i {
    font-size: 20px;
    color: #3271ed;
}

.color-note strong {
    display: block;
    color: var(--cl-text);
    margin-bottom: 3px;
}

/* DARK MODE */

[data-bs-theme="dark"] .color-page {
    --cl-card: #1c2029;
    --cl-bg: #252b36;
    --cl-border: #343b49;
    --cl-text: #f4f6fb;
    --cl-muted: #adb6c7;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .color-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 767px) {

    .color-heading h1 {
        font-size: 24px;
    }

    .color-stat-grid {
        gap: 12px;
    }

    .color-stat {
        padding: 16px;
        gap: 10px;
        min-height: 100px;
    }

    .color-stat-icon {
        width: 42px;
        height: 42px;
        font-size: 21px;
        border-radius: 13px;
    }

    .color-stat-label {
        font-size: 11px;
    }

    .color-stat-value {
        font-size: 21px;
    }

    .color-explorer {
        padding: 20px;
    }

    .color-options {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .color-option {
        min-width: 0;
        min-height: 125px;
        padding: 14px 6px;
    }

    .color-circle {
        width: 42px;
        height: 42px;
    }

    .color-option-name {
        font-size: 12px;
    }

    .color-option-stock {
        font-size: 10px;
    }

    .color-panel-header,
    .color-panel-body {
        padding: 16px;
    }

    .color-filter {
        font-size: 11px;
        padding: 9px 12px;
    }

    .color-page .dt-search input {
        width: 165px;
    }

}

@media (max-width: 480px) {

    .color-stat {
        flex-direction: column;
        align-items: flex-start;
    }

    .color-add {
        width: 100%;
    }

    .color-options {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (prefers-reduced-motion: reduce) {

    .color-page * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<!-- HEADER -->

<div class="app-content-header">

    <div class="container-fluid">

        <div class="color-page pb-0">

            <div class="color-heading">

                <div>

                    <h1>Manajemen Warna</h1>

                    <p>
                        Kelola pilihan warna dan pantau
                        koleksi produk 807 Garage.
                    </p>

                </div>

                <a href="index.php?page=halaman/warna/tambah"
                   class="color-add">

                    <i class="bi bi-plus-circle"></i>

                    Tambah Warna

                </a>

            </div>

        </div>

    </div>

</div>

<!-- CONTENT -->

<div class="app-content">

    <div class="container-fluid">

        <div class="color-page">

            <!-- STATISTIK -->

            <div class="color-stat-grid">

                <?php foreach ($statistikWarna as $info) { ?>

                    <div class="color-stat cl-<?= $info['warna']; ?>">

                        <div class="color-stat-icon">

                            <i class="bi bi-<?= $info['icon']; ?>"></i>

                        </div>

                        <div>

                            <div class="color-stat-label">

                                <?= $info['judul']; ?>

                            </div>

                            <div class="color-stat-value">

                                <?= $info['jumlah']; ?>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <!-- COLOR PALETTE -->

            <div class="color-explorer">

                <div class="color-explorer-content">

                    <div class="color-explorer-header">

                        <div class="color-explorer-title">

                            <div class="color-explorer-icon">

                                <i class="bi bi-palette"></i>

                            </div>

                            <div>

                                <h3>Color Palette</h3>

                                <p>
                                    Pilih warna untuk melihat
                                    ketersediaan produk.
                                </p>

                            </div>

                        </div>

                        <div class="color-explorer-total">

                            <i class="bi bi-palette2"></i>

                            <?= $totalWarna; ?> Pilihan Warna

                        </div>

                    </div>

                    <div class="color-options">

                        <!-- SEMUA WARNA -->

                        <button type="button"
                                class="color-option active"
                                data-color=""
                                aria-pressed="true">

                            <span class="color-circle color-circle-all"></span>

                            <span class="color-option-name">

                                Semua Warna

                            </span>

                            <span class="color-option-stock">

                                <?= $totalProdukWarna; ?> Produk

                            </span>

                        </button>

                        <!-- PILIHAN WARNA -->

                        <?php foreach ($dataWarna as $row) {

                            $hex = $row['hex'];

                            $stok = (int) $row['total_stok'];

                            $jumlahProduk =
                                (int) $row['jumlah_produk'];

                        ?>

                            <button type="button"
                                    class="color-option"
                                    data-color="<?= $escapeWarna($row['kode_warna']); ?>"
                                    aria-pressed="false">

                                <?php if ($hex !== null) { ?>

                                    <span class="color-circle"
                                          style="background-color: <?= $hex; ?>;">
                                    </span>

                                <?php } else { ?>

                                    <span class="color-circle color-unknown"></span>

                                <?php } ?>

                                <span class="color-option-name">

                                    <?= $escapeWarna($row['nm_warna']); ?>

                                </span>

                                <span class="color-option-stock">

                                    <?php if ($jumlahProduk > 0) { ?>

                                        <?= number_format(
                                            $stok,
                                            0,
                                            ',',
                                            '.'
                                        ); ?> Pasang

                                    <?php } else { ?>

                                        Belum digunakan

                                    <?php } ?>

                                </span>

                            </button>

                        <?php } ?>

                    </div>

                </div>

            </div>

            <!-- DAFTAR WARNA -->

            <div class="color-panel">

                <div class="color-panel-header">

                    <div class="color-panel-title">

                        <div class="color-panel-icon">

                            <i class="bi bi-palette"></i>

                        </div>

                        <div>

                            <h3>Daftar Warna</h3>

                            <p>
                                Informasi warna dan persediaan
                                produk yang terdaftar.
                            </p>

                        </div>

                    </div>

                    <!-- FILTER -->

                    <div class="color-filters">

                        <button type="button"
                                class="color-filter active"
                                data-filter="semua"
                                aria-pressed="true">

                            <i class="bi bi-grid"></i>

                            Semua

                        </button>

                        <button type="button"
                                class="color-filter"
                                data-filter="Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-check-circle"></i>

                            Digunakan (<?= $warnaDigunakan; ?>)

                        </button>

                        <button type="button"
                                class="color-filter"
                                data-filter="Belum Digunakan"
                                aria-pressed="false">

                            <i class="bi bi-archive"></i>

                            Belum Digunakan (<?= $warnaKosong; ?>)

                        </button>

                    </div>

                </div>

                <!-- TABEL -->

                <div class="color-panel-body">

                    <div class="table-responsive">

                        <table id="myTable"
                               class="table align-middle"
                               style="width:100%">

                            <thead>

                                <tr>

                                    <th class="text-center">
                                        No
                                    </th>

                                    <th>Warna</th>

                                    <th>HEX utama (perkiraan)</th>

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

                                    <th>Kode Filter</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $no = 1;

                                foreach ($dataWarna as $row) {

                                    $id = (int) $row['kd_warna'];

                                    $kode = $row['kode_warna'];

                                    $nama = $row['nm_warna'];

                                    $hex = $row['hex'];

                                    $jumlahProduk =
                                        (int) $row['jumlah_produk'];

                                    $stok =
                                        (int) $row['total_stok'];

                                    $digunakan = $jumlahProduk > 0;

                                    $status = $digunakan
                                        ? 'Digunakan'
                                        : 'Belum Digunakan';

                                ?>

                                    <tr>

                                        <td class="text-center">

                                            <?= $no++; ?>

                                        </td>

                                        <!-- NAMA WARNA -->

                                        <td data-order="<?= $escapeWarna($kode); ?>"
                                            data-search="<?= $escapeWarna($nama . ' ' . $kode); ?>">

                                            <div class="color-profile">

                                                <div class="color-preview-wrap">

                                                    <?php if ($hex !== null) { ?>

                                                        <div class="color-preview"
                                                             style="background-color: <?= $hex; ?>;">
                                                        </div>

                                                    <?php } else { ?>

                                                        <div class="color-preview color-unknown"></div>

                                                    <?php } ?>

                                                </div>

                                                <div>

                                                    <div class="color-name">

                                                        <?= $escapeWarna($nama); ?>

                                                    </div>

                                                    <span class="color-code">

                                                        <?= $escapeWarna($kode); ?>

                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <!-- HEX CODE -->

                                        <td data-search="<?= $escapeWarna($hex ?? ''); ?>">

                                            <?php if ($hex !== null) { ?>

                                                <button type="button"
                                                        class="color-hex"
                                                        data-hex="<?= $hex; ?>"
                                                        title="Salin kode HEX"
                                                        aria-label="Salin kode <?= $hex; ?>">

                                                    <span><?= $hex; ?></span>

                                                    <i class="bi bi-copy"></i>

                                                </button>

                                            <?php } else { ?>

                                                <span class="color-hex-empty">

                                                    Belum tersedia

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <!-- JUMLAH PRODUK -->

                                        <td class="text-center"
                                            data-order="<?= $jumlahProduk; ?>">

                                            <span class="color-badge <?= $digunakan ? 'cl-purple' : 'cl-gray'; ?>">

                                                <i class="bi bi-box-seam"></i>

                                                <?= $jumlahProduk; ?>
                                                Produk

                                            </span>

                                        </td>

                                        <!-- STOK -->

                                        <td class="text-center"
                                            data-order="<?= $stok; ?>">

                                            <div class="color-stock">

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

                                                <span class="color-badge cl-green">

                                                    <i class="bi bi-check-circle"></i>

                                                    Digunakan

                                                </span>

                                            <?php } else { ?>

                                                <span class="color-badge cl-yellow">

                                                    <i class="bi bi-dash-circle"></i>

                                                    Belum Digunakan

                                                </span>

                                            <?php } ?>

                                        </td>

                                        <!-- AKSI -->

                                        <td>

                                            <div class="color-actions">

                                                <a href="index.php?page=halaman/warna/edit&id=<?= $id; ?>"
                                                   class="color-action color-edit"
                                                   title="Edit Warna"
                                                   aria-label="Edit warna <?= $escapeWarna($nama); ?>">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <?php if ($digunakan) { ?>

                                                    <span title="Warna masih digunakan oleh produk">

                                                        <button type="button"
                                                                class="color-action color-locked"
                                                                aria-label="Warna masih digunakan"
                                                                disabled>

                                                            <i class="bi bi-lock"></i>

                                                        </button>

                                                    </span>

                                                <?php } else { ?>

                                                    <form action="index.php?page=halaman/warna/hapus"
                                                          method="POST"
                                                          onsubmit="return confirm('Yakin ingin menghapus warna ini?')">

                                                        <input type="hidden"
                                                               name="id"
                                                               value="<?= $id; ?>">

                                                        <input type="hidden"
                                                               name="token"
                                                               value="<?= $escapeWarna($_SESSION['csrf_token'] ?? ''); ?>">

                                                        <button type="submit"
                                                                name="hapus"
                                                                value="1"
                                                                class="color-action color-delete"
                                                                title="Hapus Warna"
                                                                aria-label="Hapus warna <?= $escapeWarna($nama); ?>">

                                                            <i class="bi bi-trash3"></i>

                                                        </button>

                                                    </form>

                                                <?php } ?>

                                            </div>

                                        </td>

                                        <!-- KOLOM FILTER TERSEMBUNYI -->

                                        <td><?= $escapeWarna($kode); ?></td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                    <div id="colorFeedback"
                         class="visually-hidden"
                         role="status"
                         aria-live="polite">
                    </div>

                </div>

            </div>

            <!-- INFORMASI -->

            <div class="color-note">

                <i class="bi bi-info-circle"></i>

                <div>

                    <strong>Informasi Warna</strong>

                    Klik kode HEX untuk menyalin warna.
                    Preview mengikuti nama warna yang terdaftar.
                    Warna yang masih digunakan oleh produk
                    tidak dapat dihapus.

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
            },

            {
                targets: [7],
                visible: false,
                searchable: true
            }

        ],

        language: {

            search: "Cari Warna:",

            searchPlaceholder: "Nama, kode atau HEX",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ warna",

            infoEmpty: "Tidak ada warna",

            infoFiltered: "(disaring dari _MAX_ warna)",

            zeroRecords: "Warna tidak ditemukan",

            emptyTable: "Belum ada warna",

            paginate: {

                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"

            }

        }

    });

    const colorOptions =
        document.querySelectorAll('.color-option');

    const filters =
        document.querySelectorAll('.color-filter');

    function setActive(elements, selected) {

        elements.forEach(function (item) {

            const active = item === selected;

            item.classList.toggle('active', active);

            item.setAttribute(
                'aria-pressed',
                active ? 'true' : 'false'
            );

        });

    }

    // FILTER COLOR PALETTE

    colorOptions.forEach(function (button) {

        button.addEventListener('click', function () {

            setActive(colorOptions, this);

            setActive(filters, filters[0]);

            const kode = this.dataset.color;

            table.search('');

            table.column(5).search('');

            table.column(7).search(kode, {
                exact: true
            });

            table.draw();

        });

    });

    // FILTER PENGGUNAAN WARNA

    filters.forEach(function (button) {

        button.addEventListener('click', function () {

            setActive(filters, this);

            setActive(colorOptions, colorOptions[0]);

            const filter = this.dataset.filter;

            table.search('');

            table.column(7).search('');

            if (filter === 'semua') {

                table.column(5).search('');

            } else {

                table.column(5).search(filter, {
                    exact: true
                });

            }

            table.draw();

        });

    });

    // SALIN KODE HEX

    document.getElementById('myTable')
        .addEventListener('click', async function (event) {

            const button = event.target.closest('.color-hex');

            if (!button) {
                return;
            }

            const hex = button.dataset.hex;

            const feedback =
                document.getElementById('colorFeedback');

            try {

                await navigator.clipboard.writeText(hex);

                button.classList.add('copied');

                const icon = button.querySelector('i');

                icon.className = 'bi bi-check-lg';

                const label = button.querySelector('span');

                label.textContent = 'Tersalin!';

                feedback.textContent =
                    'Kode warna ' + hex + ' berhasil disalin.';

                clearTimeout(button.copyTimer);

                button.copyTimer = setTimeout(function () {

                    button.classList.remove('copied');

                    label.textContent = hex;

                    icon.className = 'bi bi-copy';

                }, 1800);

            } catch (error) {

                window.prompt(
                    'Salin kode warna berikut dengan Ctrl + C',
                    hex
                );

            }

        });

});

</script>