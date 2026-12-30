<?php
session_name('GARAGEPEMBELI');
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);
header('Cache-Control: no-store');

function loginDulu()
{
    header('Location: ../akun/');
    exit;
}

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rp($v)
{
    return 'Rp' . number_format((float) $v, 0, ',', '.');
}

function foto($item)
{
    $file = basename($item['foto_produk'] ?? '');
    $path = '../admin/uploads/produk/';
    if (preg_match('/\.(png|webp|jpe?g)$/i', $file) && is_file(__DIR__.'/'.$path.$file)) {
        return $path.rawurlencode($file);
    }
    $cadangan = ['PRD001' => '701.png', 'PRD002' => '702.png'];
    $nama = $cadangan[$item['kode_produk']] ?? '';
    return $nama && is_file(__DIR__.'/../admin/assets/img/'.$nama)
        ? '../admin/assets/img/'.$nama : '';
}

$uid = $_SESSION['id'] ?? null;
if (!$uid) {
    loginDulu();
}

$tabs = [
    'semua' => 'Semua Pesanan', 'bayar' => 'Belum Bayar',
    'konfirmasi' => 'Menunggu Konfirmasi', 'proses' => 'Diproses',
    'kirim' => 'Dikirim', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'
];
$status = [
    'Menunggu Pembayaran' => 'bayar', 'Menunggu Konfirmasi' => 'konfirmasi',
    'Diproses' => 'proses', 'Dikirim' => 'kirim', 'Selesai' => 'selesai',
    'Dibatalkan' => 'batal'
];
$filter = $_GET['status'] ?? 'semua';
if (!is_string($filter) || !isset($tabs[$filter])) $filter = 'semua';
$pilihan = $_GET['kode'] ?? '';
$orders = [];
$jumlah = array_fill_keys(array_keys($tabs), 0);

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__.'/../admin/koneksi.php';
    $conn->set_charset('utf8mb4');
    $akun = $conn->execute_query("SELECT nama_lengkap FROM pelanggan
        WHERE id_pelanggan=? AND status='Aktif'", [$uid])->fetch_assoc();
    if (!$akun) {
        unset($_SESSION['id']);
        loginDulu();
    }

    // Selalu batasi pesanan berdasarkan pemilik sesi.
    $rows = $conn->execute_query("SELECT p.*, b.metode_pembayaran,b.status_pembayaran
        FROM pesanan_online p
        LEFT JOIN pembayaran_online b ON b.id_pesanan=p.id_pesanan
        WHERE p.id_pelanggan=? ORDER BY p.id_pesanan DESC", [$uid]);

    foreach ($rows as $p) {
        $grup = $p['status_pembayaran'] === 'Menunggu Verifikasi'
            ? 'konfirmasi'
            : ($status[$p['status_pesanan']] ?? 'konfirmasi');
        $jumlah['semua']++;
        $jumlah[$grup]++;
        if ($filter !== 'semua' && $filter !== $grup) {
            continue;
        }
        $p['grup'] = $grup;
        $p['items'] = [];
        $orders[$p['id_pesanan']] = $p;
    }

    if ($orders) {
        $detail = $conn->execute_query("SELECT d.* FROM detail_pesanan_online d
            JOIN pesanan_online p ON p.id_pesanan=d.id_pesanan
            WHERE p.id_pelanggan=? ORDER BY d.id_detail", [$uid]);
        foreach ($detail as $d) {
            if (isset($orders[$d['id_pesanan']])) {
                $orders[$d['id_pesanan']]['items'][] = $d;
            }
        }
    }
} catch (Throwable $ex) {
    error_log('Pesanan 807: '.$ex->getCode().' baris '.$ex->getLine());
    http_response_code(500);
    exit('Riwayat belum bisa dimuat. Periksa koneksi dan tabel pesanan.');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya | 807 Garage</title>
    <link rel="stylesheet" href="pesanan.css">
    <script src="pesanan.js" defer></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../tampilan/tema.css?v=4">
</head>
<body class="riwayat807">
<?php
$pengelola = false;
$bagian = 'Pesanan Saya';
require __DIR__ . '/../tampilan/navigasi.php';
?>
<main>
    <small>807 GARAGE &nbsp; / &nbsp; AKUN SAYA</small>
    <h1>Pesanan Saya</h1>
    <div class="tabs">
        <?php foreach ($tabs as $key=>$title): ?>
            <a href="?status=<?= $key ?>" <?= $key === $filter ? 'aria-current="page"' : '' ?>>
                <?= e($title) ?> <span><?= $jumlah[$key] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if (!$orders): ?>
        <section class="kosong">
            <h2><?= $filter === 'semua' ? 'Belum ada pesanan' : 'Belum ada pesanan di kategori ini' ?></h2>
            <a class="btn" href="<?= $filter === 'semua' ? '../#koleksi' : './' ?>">
                <?= $filter === 'semua' ? 'Lihat koleksi' : 'Semua pesanan' ?> →
            </a>
        </section>
    <?php endif; ?>
    <?php foreach ($orders as $p):
        $aktif = $pilihan === $p['kode_pesanan'];
        $belum = $p['grup'] === 'bayar' && in_array($p['status_pembayaran'], ['Belum Dibayar','Ditolak'], true);
    ?>
        <section <?= $aktif ? 'id="pilihan"' : '' ?>>
            <div class="bar">
                <div><strong><?= e($p['kode_pesanan']) ?></strong>
                    <p><?= date('d/m/Y · H:i', strtotime($p['tanggal_pesanan'])) ?></p>
                </div>
                <span class="badge <?= $p['grup'] ?>">
                    <?= e($p['status_pembayaran'] === 'Menunggu Verifikasi'
                        ? 'Menunggu Verifikasi'
                        : $p['status_pesanan']) ?>
                </span>
            </div>
            <?php if ($p['grup'] !== 'batal'): ?>
                <?php
                $urutan = ['bayar'=>'Bayar', 'konfirmasi'=>'Konfirmasi', 'proses'=>'Diproses',
                           'kirim'=>'Dikirim', 'selesai'=>'Selesai'];
                if ($p['metode_pembayaran'] === 'COD') {
                    unset($urutan['bayar']);
                }
                $posisi = array_search($p['grup'], array_keys($urutan), true);
                ?>
                <ol class="alur807" aria-label="Tahapan pesanan">
                    <?php foreach (array_values($urutan) as $i => $langkah): ?>
                        <li class="<?= $i === $posisi ? 'kini' : ($i < $posisi ? 'lewat' : '') ?>"
                            <?= $i === $posisi ? 'aria-current="step"' : '' ?>>
                            <?= $langkah ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php foreach ($p['items'] as $item): $src = foto($item); ?>
                <article>
                    <?php if ($src): ?>
                        <img src="<?= e($src) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="placeholder">807</div>
                    <?php endif; ?>
                    <div>
                        <strong><?= e($item['nama_produk']) ?></strong>
                        <p>EU <?= e($item['ukuran']) ?> · <?= e($item['warna']) ?></p>
                        <p><?= (int) $item['jumlah'] ?> × <?= rp($item['harga']) ?></p>
                    </div>
                    <strong><?= rp($item['subtotal']) ?></strong>
                </article>
            <?php endforeach; ?>
            <div class="bar">
                <div><?= e($p['metode_pembayaran']) ?> · <?= e($p['status_pembayaran']) ?></div>
                <div>Total pesanan &nbsp; <strong class="harga"><?= rp($p['total_pembayaran']) ?></strong></div>
            </div>
            <details <?= $aktif ? 'open' : '' ?>>
                <summary>Detail pesanan</summary>
                <div class="grid">
                    <div>
                        <strong><?= e($p['nama_penerima']) ?> · <?= e($p['no_hp_penerima']) ?></strong>
                        <p><?= e(implode(', ', array_filter([$p['alamat_lengkap'], $p['kelurahan'],
                            $p['kecamatan'], $p['kota_kabupaten'], $p['provinsi'], $p['kode_pos']]))) ?></p>
                        <?php if ($p['catatan']): ?>
                            <p>Catatan · <?= e($p['catatan']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong><?= e($p['jasa_pengiriman'].' '.$p['layanan_pengiriman']) ?></strong>
                        <p>Resi · <?= e($p['no_resi'] ?: 'Belum tersedia') ?></p>
                        <p>Barang netto <?= rp($p['subtotal']) ?> + ongkir <?= rp($p['ongkir']) ?></p>
                    </div>
                </div>
                <?php if ($belum): ?>
                    <p class="note">Simulasi tugas kuliah. Pembayaran belum terhubung ke layanan bank atau QRIS. Jangan transfer uang.</p>
                <?php endif; ?>
            </details>
            <footer>
                <button type="button" data-kode="<?= e($p['kode_pesanan']) ?>" hidden>Salin nomor</button>
                <a class="btn" href="../pembayaran/?kode=<?= rawurlencode($p['kode_pesanan']) ?>">
                    <?= $belum ? 'Lihat tagihan' : 'Kelola pesanan' ?> →
                </a>
            </footer>
        </section>
    <?php endforeach; ?>
</main>
</body>
</html>
