<?php
// Logika checkout. File ini dipanggil dari index.php.
if (!defined('TOKO_807')) {
    http_response_code(403);
    exit;
}

session_name('GARAGEPEMBELI');
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);
header('Cache-Control: no-store');

function pindah($url)
{
    header('Location: ' . $url, true, 303);
    exit;
}

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rp($v)
{
    return 'Rp' . number_format($v, 0, ',', '.');
}

function isian($k, $default = '')
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : '';
}

function kembali($pesan)
{
    $_SESSION['info_tas'] = $pesan;
    $_SESSION['jenis_tas'] = 'error';
    pindah('../?tas=1#tas');
}

$uid = $_SESSION['id'] ?? null;
if (!$uid) {
    pindah('../akun/');
}

$tarif = ['JNE' => 15000, 'J&T' => 18000, 'SiCepat' => 16000];
$metode = ['COD', 'Transfer Bank', 'QRIS'];
$kolom = [
    'penerima' => ['Nama penerima', 150],
    'no_hp_penerima' => ['Nomor HP', 20],
    'provinsi' => ['Provinsi', 100],
    'kota_kabupaten' => ['Kota / Kabupaten', 100],
    'kecamatan' => ['Kecamatan', 100],
    'kelurahan' => ['Kelurahan (opsional)', 100],
    'kode_pos' => ['Kode pos', 5],
    'alamat_lengkap' => ['Alamat lengkap', 500],
    'catatan' => ['Catatan (opsional)', 255]
];

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$_SESSION['token'] ??= bin2hex(random_bytes(32));
if ($post && !hash_equals($_SESSION['token'], isian('token'))) {
    http_response_code(403);
    exit('Sesi tidak valid. Buka ulang keranjang.');
}

$transaksi = false;
$pesan = '';
$sukses = null;

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/../admin/koneksi.php';
    $conn->set_charset('utf8mb4');
    require __DIR__ . '/../layanan/skema.php';
    $conn->query("SET time_zone = '+07:00'");
    date_default_timezone_set('Asia/Jakarta');
    $q = fn($sql, $params) => $conn->execute_query($sql, $params);

    $akun = $q("SELECT nama_lengkap FROM pelanggan
        WHERE id_pelanggan=? AND status='Aktif'", [$uid])->fetch_assoc();
    if (!$akun) {
        unset($_SESSION['id']);
        pindah('../akun/');
    }

    if (!$post && isset($_GET['pesanan']) && is_string($_GET['pesanan'])) {
        $sukses = $q("SELECT p.kode_pesanan,p.total_pembayaran,p.status_pesanan,
            b.metode_pembayaran,b.status_pembayaran
            FROM pesanan_online p JOIN pembayaran_online b USING(id_pesanan)
            WHERE p.id_pelanggan=? AND p.kode_pesanan=?",
            [$uid, $_GET['pesanan']])->fetch_assoc();
        if ($sukses) {
            return;
        }
    }

    $tas = $_SESSION['tas'][$uid] ?? [];
    if (!$tas) {
        kembali('Keranjang masih kosong.');
    }
    ksort($tas);

    $alamatSaya = $q("SELECT * FROM alamat_pelanggan WHERE id_pelanggan=?
        ORDER BY id_alamat DESC", [$uid])->fetch_all(MYSQLI_ASSOC);
    $daftarAlamat = array_column($alamatSaya, null, 'id_alamat');
    $pilihAlamat = (int) ($_GET['alamat'] ?? 0);
    $lama = $daftarAlamat[$pilihAlamat] ?? $alamatSaya[0] ?? [];
    $lama['penerima'] ??= $akun['nama_lengkap'];
    $lama['catatan'] = '';
    $a = [];
    foreach ($kolom as $k => [$label, $max]) {
        $a[$k] = isian($k, $post ? '' : ($lama[$k] ?? ''));
    }

    $kurir = isian('kurir', 'JNE');
    $bayar = isian('bayar', 'COD');
    if (!isset($tarif[$kurir]) || !in_array($bayar, $metode, true)) {
        http_response_code(400);
        exit('Pilihan pengiriman atau pembayaran tidak valid.');
    }

    // Kunci baris produk saat menyimpan agar stok tidak terjual dua kali.
    if ($post) {
        $conn->begin_transaction();
        $transaksi = true;
    }
    $items = [];
    $subtotal = 0;
    foreach ($tas as $kode => $qty) {
        $hasil = $q("SELECT p.kd_produk,p.kode_produk,p.nm_produk,p.harga_jual,
            p.stok,b.nm_brand,u.nm_ukuran,w.nm_warna,f.path AS foto
            FROM produk p
            LEFT JOIN brand b ON b.kd_brand=p.kd_brand
            LEFT JOIN ukuran u ON u.kd_ukuran=p.kd_ukuran
            LEFT JOIN warna w ON w.kd_warna=p.kd_warna
            LEFT JOIN foto f ON f.kd_foto=p.kd_foto
            WHERE p.kode_produk=?" . ($post ? ' FOR UPDATE' : ''), [$kode]);
        $p = $hasil->fetch_assoc();
        if ($hasil->num_rows !== 1 || !is_int($qty) || $qty < 1 ||
            $qty > (int) $p['stok'] || !is_numeric($p['harga_jual']) ||
            $p['harga_jual'] <= 0 || (int) $p['harga_jual'] != $p['harga_jual']) {
            if ($transaksi) {
                $conn->rollback();
            }
            kembali('Periksa kembali produk, harga, atau stok di keranjang.');
        }
        unset($p['stok']);
        $p['qty'] = $qty;
        $p['jumlah_harga'] = (int) $p['harga_jual'] * $qty;
        $subtotal += $p['jumlah_harga'];
        $items[] = $p;
    }
    // Harga tiap item tetap utuh. Subtotal pesanan mencatat nilai setelah diskon.
    $kotor = $subtotal;
    $voucher = strtoupper(isian('voucher'));
    $diskon = $voucher === 'GARAGE10' ? min(100000, intdiv($kotor, 10)) : 0;
    $subtotal -= $diskon;
    $total = $subtotal + $tarif[$kurir];

    // Token terikat pada isi keranjang dan harga yang ditampilkan.
    $sidik = hash('sha256', serialize([$uid, $items, $tarif]));
    $cek = $_SESSION['checkout807'] ?? [];
    if ($post && (($cek['sidik'] ?? '') !== $sidik ||
        !hash_equals($cek['key'] ?? '', isian('key')))) {
        $conn->rollback();
        kembali('Keranjang atau harga berubah. Silakan cek ulang sebelum memesan.');
    }
    if (($cek['sidik'] ?? '') !== $sidik) {
        $cek = ['sidik' => $sidik, 'key' => bin2hex(random_bytes(32))];
        $_SESSION['checkout807'] = $cek;
    }

    if ($post) {
        foreach ($kolom as $k => [$label, $max]) {
            if (($a[$k] === '' && !in_array($k, ['kelurahan','catatan'])) ||
                mb_strlen($a[$k], 'UTF-8') > $max) {
                throw new DomainException("Periksa kolom $label.");
            }
        }
        if (!preg_match('/^(?:08|[+]628)[0-9]{8,11}$/D', $a['no_hp_penerima'])) {
            throw new DomainException('Gunakan nomor HP berawalan 08 atau +628 tanpa spasi.');
        }
        if (!preg_match('/^[0-9]{5}$/D', $a['kode_pos'])) {
            throw new DomainException('Kode pos harus 5 angka.');
        }

        if ($voucher !== '' && $voucher !== 'GARAGE10') {
            throw new DomainException('Kode voucher tidak valid.');
        }
        $alamat = array_slice($a, 0, 8, true);
        if (isian('simpan') === '1' && array_diff_assoc($alamat, $lama)) {
            $q("INSERT INTO alamat_pelanggan
                (id_pelanggan,penerima,no_hp_penerima,provinsi,kota_kabupaten,
                 kecamatan,kelurahan,kode_pos,alamat_lengkap)
                VALUES (?,?,?,?,?,?,?,?,?)", [$uid, ...array_values($alamat)]);
        }

        $nomor = '807-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
        $status = $bayar === 'COD' ? 'Menunggu Konfirmasi' : 'Menunggu Pembayaran';
        $q("INSERT INTO pesanan_online
            (kode_pesanan,id_pelanggan,token_checkout,nama_penerima,no_hp_penerima,
             provinsi,kota_kabupaten,kecamatan,kelurahan,kode_pos,alamat_lengkap,
             jasa_pengiriman,layanan_pengiriman,subtotal,ongkir,total_pembayaran,
             catatan,status_pesanan)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [$nomor, $uid, $cek['key'],...array_values($alamat), $kurir,'Reguler',
             $subtotal, $tarif[$kurir], $total, $a['catatan'], $status]);
        $id = $conn->insert_id;

        foreach ($items as $p) {
            $q("UPDATE produk SET stok=stok-? WHERE kd_produk=? AND stok>=?",
                [$p['qty'], $p['kd_produk'], $p['qty']]);
            if ($conn->affected_rows !== 1) {
                throw new RuntimeException('Stok berubah');
            }
            $q("INSERT INTO detail_pesanan_online
                (id_pesanan,kode_produk,nama_produk,nama_brand,ukuran,warna,
                 foto_produk,harga,jumlah,subtotal) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$id, $p['kode_produk'], $p['nm_produk'], $p['nm_brand'], $p['nm_ukuran'],
                 $p['nm_warna'], $p['foto'], $p['harga_jual'], $p['qty'], $p['jumlah_harga']]);
        }

        $q("INSERT INTO pembayaran_online
            (id_pesanan,metode_pembayaran,jumlah_pembayaran,status_pembayaran)
            VALUES (?,?,?,'Belum Dibayar')", [$id, $bayar, $total]);
        kabar($conn, $id, 'Pesanan dibuat. ' . $status);
        $conn->commit();
        $transaksi = false;
        unset($_SESSION['tas'][$uid], $_SESSION['checkout807']);
        pindah('./?pesanan=' . rawurlencode($nomor));
    }
} catch (DomainException $ex) {
    if ($transaksi) {
        $conn->rollback();
    }
    $pesan = $ex->getMessage();
} catch (Throwable $ex) {
    if ($transaksi) {
        $conn->rollback();
    }
    error_log('Checkout 807: ' . $ex->getCode() . ' baris ' . $ex->getLine());
    http_response_code(500);
    exit('Checkout bermasalah. Periksa pesanan di database sebelum mencoba lagi. Kode '
        . (int) $ex->getCode() . ', baris ' . $ex->getLine());
}
