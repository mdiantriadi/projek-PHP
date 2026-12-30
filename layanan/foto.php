<?php
// Foto akun disimpan di luar folder website dan hanya disajikan ke pemilik sesi.
if (!defined('LAYANAN') || $staf || !$akun) {
    exit;
}

$folderFoto = dirname(__DIR__, 3) . '/807-foto-profil';
$fileFoto = $folderFoto . '/' . (int) $uid . '.foto';

if (isset($_GET['foto'])) {
    if (!is_file($fileFoto)) {
        http_response_code(404);
        exit;
    }
    $tipe = (new finfo(FILEINFO_MIME_TYPE))->file($fileFoto);
    if (!in_array($tipe, ['image/png', 'image/jpeg'], true)) {
        http_response_code(415);
        exit;
    }
    header('Content-Type: ' . $tipe);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    readfile($fileFoto);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isi('aksi') === 'foto') {
    if (!hash_equals($token, isi('token'))) {
        http_response_code(403);
        exit;
    }
    $gambar = $_FILES['foto'] ?? [];
    $tmp = $gambar['tmp_name'] ?? '';
    if (($gambar['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) ||
        filesize($tmp) > 2097152) {
        arah('profil', 'Pilih JPG atau PNG hingga 2 MB.');
    }
    $info = @getimagesize($tmp);
    if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg'], true) ||
        (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== $info['mime'] ||
        max($info[0], $info[1]) > 4096) {
        arah('profil', 'Foto harus JPG atau PNG, maksimal 4096 piksel per sisi.');
    }
    if (!is_dir($folderFoto) && !@mkdir($folderFoto, 0700, true)) {
        arah('profil', 'Periksa izin tulis folder foto.');
    }
    arah('profil', @move_uploaded_file($tmp, $fileFoto) ? 'Foto berhasil diperbarui.' : 'Foto gagal disimpan.');
}
