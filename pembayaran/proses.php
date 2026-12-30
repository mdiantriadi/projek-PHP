<?php
if (!defined('BAYAR_807')) {
    http_response_code(403);
    exit;
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/pengiriman.php';

$admin = isset($_GET['admin']);
$bank = ['BCA', 'BRI', 'BNI', 'Mandiri'];
$folder = 'C:/xampp/807-bukti/';
$kode = is_string($_GET['kode'] ?? null) ? $_GET['kode'] : '';
$baru = null;
$transaksi = false;

function h($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function uang($nilai)
{
    return 'Rp' . number_format((float) $nilai, 0, ',', '.');
}

function berhenti($teks, $status = 400)
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($teks);
}

function kembaliBayar($pesan)
{
    global $admin, $kode;
    $_SESSION['info_bayar'] = $pesan;
    header('Location: ./?' . ($admin ? 'admin=1' : 'kode='.rawurlencode($kode)), true, 303);
    exit;
}

// JPEG dan PNG saja. Nama asli tidak dipakai sebagai nama file.
function simpanBukti($folder)
{
    $foto = $_FILES['bukti'] ?? [];
    if (($foto['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($foto['tmp_name'])) {
        throw new DomainException('Pilih gambar JPG atau PNG maksimal 2 MB.');
    }
    $tmp = $foto['tmp_name'];
    $info = @getimagesize($tmp);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $tipe = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
    if (!$info || !isset($tipe[$mime]) || $info['mime'] !== $mime ||
        filesize($tmp) > 2097152 || max($info[0], $info[1]) > 4096) {
        throw new DomainException('Gunakan JPG atau PNG maksimal 2 MB dan 4096 piksel per sisi.');
    }
    if (!is_dir($folder) && !@mkdir($folder, 0700, true) && !is_dir($folder)) {
        throw new DomainException('Folder bukti belum bisa dibuat. Periksa izin tulis Apache.');
    }
    $nama = bin2hex(random_bytes(24)).'.'.$tipe[$mime];
    if (!@move_uploaded_file($tmp, $folder.$nama)) {
        throw new DomainException('Gambar gagal disimpan. Periksa izin folder bukti.');
    }
    return $nama;
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Pisahkan sesi pelanggan dari sesi staf.
    if ($admin) {
        require __DIR__.'/../admin/auth.php';
        if (($userLogin['level'] ?? '') !== 'Admin') {
            berhenti('Khusus admin.', 403);
        }
        $token = $_SESSION['csrf_token'];
    } else {
        session_name('GARAGEPEMBELI');
        session_start([
            'use_strict_mode' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
        ]);
        require __DIR__.'/../admin/koneksi.php';
        $uid = $_SESSION['id'] ?? 0;
        if (!$uid || !$conn->execute_query("SELECT id_pelanggan FROM pelanggan
            WHERE id_pelanggan=? AND status='Aktif'", [$uid])->fetch_assoc()) {
            header('Location: ../akun/');
            exit;
        }
        $token = $_SESSION['token'] ??= bin2hex(random_bytes(32));
    }
    $conn->set_charset('utf8mb4');
    require __DIR__ . '/../layanan/skema.php';
    $conn->query("SET time_zone = '+07:00'");
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $infoBayar = $_SESSION['info_bayar'] ?? '';
    unset($_SESSION['info_bayar']);

    $sql = "SELECT p.id_pesanan,p.kode_pesanan,p.status_pesanan,p.total_pembayaran,
        p.tanggal_pesanan, p.nama_penerima, p.no_hp_penerima, p.alamat_lengkap,
        p.kelurahan, p.kecamatan, p.kota_kabupaten, p.provinsi, p.kode_pos, p.catatan,
        p.jasa_pengiriman, p.subtotal, p.ongkir, p.no_resi, p.tanggal_dikirim, p.tanggal_selesai,
        b.metode_pembayaran,b.status_pembayaran,b.nama_bank,
        b.bukti_pembayaran,b.catatan_admin,b.jumlah_pembayaran
        FROM pesanan_online p JOIN pembayaran_online b ON b.id_pesanan=p.id_pesanan";

    if ($admin && $kode === '') {
        if ($post) {
            berhenti('Kode pesanan wajib diisi.');
        }
        $daftar = $conn->query($sql." ORDER BY (b.status_pembayaran='Menunggu Verifikasi') DESC,
            p.id_pesanan DESC");
        return;
    }

    if ($post) {
        if (!is_string($_POST['token'] ?? null) || !hash_equals($token, $_POST['token'])) {
            berhenti('Sesi tidak valid atau file terlalu besar. Buka ulang tagihan.', 403);
        }
        $conn->begin_transaction();
        $transaksi = true;
    }

    $sql .= ' WHERE p.kode_pesanan=?';
    $args = [$kode];
    if (!$admin) {
        $sql .= ' AND p.id_pelanggan=?';
        $args[] = $uid;
    }
    $p = $conn->execute_query($sql.($post ? ' FOR UPDATE' : ''), $args)->fetch_assoc();
    if (!$p) {
        if ($transaksi) {
            $conn->rollback();
        }
        berhenti('Pesanan tidak ditemukan.', 404);
    }

    $id = $p['id_pesanan'];
    $status = $p['status_pembayaran'];
    $cara = $p['metode_pembayaran'];
    $cod = $cara === 'COD';
    $menunggu = $p['status_pesanan'] === 'Menunggu Pembayaran';
    $unggah = !$cod && $menunggu && in_array($status, ['Belum Dibayar','Ditolak'], true);
    $cek = !$cod && $menunggu && $status === 'Menunggu Verifikasi';
    $konfirmasi = $cod && $p['status_pesanan'] === 'Menunggu Konfirmasi' && $status === 'Belum Dibayar';
    $nama = $p['bukti_pembayaran'] ?? '';
    $ada = preg_match('/^[a-f0-9]{48}\.(png|jpg)$/D', $nama) && is_file($folder.$nama);

    // Hanya pemilik pesanan atau admin yang bisa melihat gambar.
    if (!$post && isset($_GET['gambar'])) {
        if (!$ada) {
            berhenti('Bukti tidak ditemukan.', 404);
        }
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Content-Type: '.(str_ends_with($nama, '.png') ? 'image/png' : 'image/jpeg'));
        readfile($folder.$nama);
        exit;
    }

    if (!$post) {
        return;
    }

    $aksi = $_POST['aksi'] ?? '';
    if ($p['total_pembayaran'] != $p['jumlah_pembayaran']) {
        throw new DomainException('Nominal tidak sesuai. Periksa data tagihan.');
    }

    if (!$admin && $unggah && $aksi === 'unggah') {
        $pilih = $cara === 'Transfer Bank' ? ($_POST['bank'] ?? '') : null;
        if ($cara === 'Transfer Bank' && !in_array($pilih, $bank, true)) {
            throw new DomainException('Pilih bank simulasi.');
        }
        $baru = simpanBukti($folder);
        $conn->execute_query("UPDATE pembayaran_online SET nama_bank=?,bukti_pembayaran=?,
            status_pembayaran='Menunggu Verifikasi',tanggal_pembayaran=NOW(),
            tanggal_verifikasi=NULL,catatan_admin=NULL WHERE id_pesanan=?", [$pilih, $baru, $id]);
        $hasil = 'Bukti terkirim. Tunggu pemeriksaan admin.';
    } elseif ($admin && $cek && $aksi === 'tolak') {
        $alasan = is_string($_POST['alasan'] ?? null) ? trim($_POST['alasan']) : '';
        if ($alasan === '' || mb_strlen($alasan)>250) {
            throw new DomainException('Isi alasan penolakan, maksimal 250 karakter.');
        }
        $conn->execute_query("UPDATE pembayaran_online SET status_pembayaran='Ditolak',
            tanggal_verifikasi=NOW(),catatan_admin=? WHERE id_pesanan=?", [$alasan, $id]);
        $hasil = 'Bukti ditolak. Pembeli bisa mengunggah ulang.';
    } elseif ($admin && (($cek && $ada && $aksi === 'setuju') || ($konfirmasi && $aksi === 'cod'))) {
        if (!$cod) {
            $conn->execute_query("UPDATE pembayaran_online SET status_pembayaran='Lunas',
                tanggal_verifikasi=NOW(),catatan_admin=NULL WHERE id_pesanan=?", [$id]);
        }
        // Stok sudah berkurang saat checkout.
        $conn->execute_query("UPDATE pesanan_online SET status_pesanan='Diproses'
            WHERE id_pesanan=?", [$id]);
        $hasil = $cod ? 'COD dikonfirmasi. Pembayaran tetap belum lunas.' : 'Pembayaran simulasi disetujui.';
    } else {
        $hasil = prosesPengiriman($conn, $p, is_string($aksi) ? $aksi : '', $admin);
    }
    kabar($conn, $id, $hasil);
    $conn->commit();
    $transaksi = false;
    if ($baru && $ada) {
        @unlink($folder.$nama);
    }
    kembaliBayar($hasil);
} catch (Throwable $ex) {
    if ($transaksi) {
        $conn->rollback();
    }
    if ($baru) {
        @unlink($folder.$baru);
    }
    if ($ex instanceof DomainException) {
        kembaliBayar($ex->getMessage());
    }
    error_log('Pembayaran 807: '.$ex->getCode().' baris '.$ex->getLine());
    berhenti('Gagal memuat pembayaran. Periksa tabel dan log PHP.', 500);
}
