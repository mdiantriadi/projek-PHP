<?php
if (!defined('LAYANAN')) {
    exit;
}

header('Cache-Control: no-store');
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$staf = isset($_GET['admin']);
$menu = is_string($_GET['menu'] ?? null)
    ? $_GET['menu']
    : ($staf ? 'laporan' : 'profil');

function teks($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isi($nama)
{
    return is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';
}

function harga($angka)
{
    return 'Rp' . number_format($angka, 0, ',', '.');
}

function arah($halaman, $pesan)
{
    global $staf;
    $_SESSION['kabar'] = $pesan;
    header('Location: ./?' . ($staf ? 'admin=1&' : '') . 'menu=' . rawurlencode($halaman), true, 303);
    exit;
}

if ($staf) {
    require __DIR__ . '/../admin/auth.php';
    if ($userLogin['level'] !== 'Admin') {
        http_response_code(403);
        exit('Khusus admin.');
    }
    $token = $_SESSION['csrf_token'];
    $links = ['laporan'=>'Penjualan', 'pelanggan'=>'Pelanggan', 'retur'=>'Retur'];
} else {
    session_name('GARAGEPEMBELI');
    session_start(['use_strict_mode'=>1, 'cookie_httponly'=>1, 'cookie_samesite'=>'Lax']);
    require __DIR__ . '/../admin/koneksi.php';
    $uid = $_SESSION['id'] ?? 0;
    $token = $_SESSION['token'] ??= bin2hex(random_bytes(32));
}
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
require __DIR__ . '/skema.php';
$q = fn($sql, $params = []) => $conn->execute_query($sql, $params);

if (!$staf) {
    $akun = $q("SELECT * FROM pelanggan WHERE id_pelanggan=? AND status='Aktif'", [$uid])->fetch_assoc();
    if (!$akun && $menu !== 'lupa') {
        header('Location: ../akun/');
        exit;
    }
    $links = $akun ? [
        'profil'=>'Profil', 'alamat'=>'Alamat', 'favorit'=>'Favorit',
        'kabar'=>'Notifikasi', 'sandi'=>'Kata sandi'
    ] : ['lupa'=>'Pulihkan akun'];
}
if (!isset($links[$menu])) {
    $menu = array_key_first($links);
}
$csrf = '<input type="hidden" name="token" value="' . teks($token) . '">';
$pesan = $_SESSION['kabar'] ?? '';
unset($_SESSION['kabar']);
$fields = [
    'penerima'=>'Penerima', 'no_hp_penerima'=>'Nomor HP', 'provinsi'=>'Provinsi',
    'kota_kabupaten'=>'Kota / Kabupaten', 'kecamatan'=>'Kecamatan', 'kelurahan'=>'Kelurahan',
    'kode_pos'=>'Kode pos', 'alamat_lengkap'=>'Alamat lengkap'
];

function kodePemulihan($id, $menit)
{
    global $q;
    $kode = bin2hex(random_bytes(24));
    $akhir = date('Y-m-d H:i:s', time() + $menit * 60);
    $q("REPLACE INTO pemulihan (pelanggan, kode, berlaku) VALUES (?, ?, ?)",
        [$id, hash('sha256', $kode), $akhir]);
    return $kode;
}

function kataBaru()
{
    $pw = $_POST['baru'] ?? '';
    if (!is_string($pw) || mb_strlen($pw) < 12 || strlen($pw) > 72 ||
        str_contains($pw, chr(0)) || $pw !== ($_POST['ulang'] ?? null)) {
        throw new DomainException('Kata sandi harus sama, minimal 12 karakter dan maksimal 72 byte.');
    }
    return password_hash($pw, PASSWORD_DEFAULT);
}

if (!$staf && $akun) {
    require __DIR__ . '/foto.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}
if (!hash_equals($token, isi('token'))) {
    http_response_code(403);
    exit('Muat ulang halaman.');
}

$aksi = isi('aksi');
$id = (int) isi('id');
try {
    $conn->begin_transaction();
    $pesan = 'Perubahan tersimpan.';
    if ($staf) {
        require __DIR__ . '/aksi-admin.php';
    } elseif (!$akun && $menu === 'lupa') {
        $hash = hash('sha256', isi('kode'));
        $data = $q("SELECT pelanggan FROM pemulihan WHERE kode=? AND berlaku>NOW() FOR UPDATE",
            [$hash])->fetch_assoc();
        if (!$data) {
            throw new DomainException('Kode tidak berlaku. Minta kode baru dari admin setelah verifikasi identitas.');
        }
        $q("UPDATE pelanggan SET password_hash=? WHERE id_pelanggan=? AND status='Aktif'",
            [kataBaru(), $data['pelanggan']]);
        $q('DELETE FROM pemulihan WHERE kode=?', [$hash]);
        $pesan = 'Kata sandi diperbarui. Silakan masuk kembali.';
    } elseif ($akun) {
        require __DIR__ . '/aksi-pembeli.php';
    }
    $conn->commit();
    arah($menu, $pesan);
} catch (Throwable $e) {
    $conn->rollback();
    $pesan = $e instanceof DomainException ? $e->getMessage() : 'Data gagal disimpan. Periksa kembali isian.';
}
