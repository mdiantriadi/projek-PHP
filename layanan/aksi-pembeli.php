<?php
if (!defined('LAYANAN') || !$akun || $staf) {
    exit;
}

switch ($aksi) {
    case 'profil':
        $nama = isi('nama');
        if (!$nama || mb_strlen($nama) > 150) {
            throw new DomainException('Periksa nama lengkap.');
        }
        $q('UPDATE pelanggan SET nama_lengkap=? WHERE id_pelanggan=?', [$nama, $uid]);
        break;

    case 'sandi':
    case 'cadangan':
        $lama = $_POST['lama'] ?? '';
        if (!is_string($lama) || !password_verify($lama, $akun['password_hash'] ?? '')) {
            throw new DomainException('Kata sandi lama salah.');
        }
        if ($aksi === 'cadangan') {
            $pesan = 'Simpan kode sekali pakai ini secara privat (90 hari) · ' . kodePemulihan($uid, 129600);
        } else {
            $q('UPDATE pelanggan SET password_hash=? WHERE id_pelanggan=?', [kataBaru(), $uid]);
            $q('DELETE FROM pemulihan WHERE pelanggan=?', [$uid]);
            session_regenerate_id(true);
        }
        break;

    case 'hapus':
        $q('DELETE FROM alamat_pelanggan WHERE id_alamat=? AND id_pelanggan=?', [$id, $uid]);
        break;

    case 'alamat':
        $data = [];
        foreach ($fields as $key => $label) {
            $v = isi($key);
            if (($v === '' && $key !== 'kelurahan') || mb_strlen($v) > ($key === 'alamat_lengkap' ? 500 : 100)) {
                throw new DomainException('Periksa isian ' . $label);
            }
            $data[] = $v;
        }
        if (!preg_match('/^(08|[+]628)[0-9]{8,11}$/D', $data[1]) || !preg_match('/^[0-9]{5}$/D', $data[6])) {
            throw new DomainException('Gunakan nomor HP Indonesia tanpa spasi dan kode pos 5 digit.');
        }
        // Nama kolom berasal dari daftar tetap di awal.php.
        $keys = array_keys($fields);
        if ($id) {
            $set = implode('=?, ', $keys) . '=?';
            $q("UPDATE alamat_pelanggan SET $set WHERE id_alamat=? AND id_pelanggan=?",
                [...$data, $id, $uid]);
        } else {
            $cols = implode(', ', $keys);
            $q("INSERT INTO alamat_pelanggan ($cols, id_pelanggan) VALUES (?,?,?,?,?,?,?,?,?)",
                [...$data, $uid]);
        }
        break;

    case 'favorit':
        $kode = isi('kode');
        if (isi('hapus')) {
            $q('DELETE FROM favorit WHERE pelanggan=? AND kode=?', [$uid, $kode]);
        } else {
            $q('INSERT IGNORE INTO favorit SELECT ?, kode_produk FROM produk WHERE kode_produk=?',
                [$uid, $kode]);
        }
        $menu = 'favorit';
        break;

    case 'baca':
        $q('UPDATE pemberitahuan SET dibaca=1 WHERE pelanggan=?', [$uid]);
        break;

    case 'ulasan':
    case 'retur':
        $order = $q("SELECT p.id_pesanan FROM pesanan_online p
            JOIN pembayaran_online b ON b.id_pesanan=p.id_pesanan
            WHERE p.id_pesanan=? AND p.id_pelanggan=? AND p.status_pesanan='Selesai'
            AND b.status_pembayaran='Lunas' FOR UPDATE", [$id, $uid])->fetch_assoc();
        $komentar = isi('komentar');
        if (!$order || !$komentar || mb_strlen($komentar) > 500) {
            throw new DomainException('Periksa pesanan dan isi keterangan.');
        }
        if ($aksi === 'retur') {
            if ($q('SELECT 1 FROM retur_online WHERE pesanan=?', [$id])->num_rows) {
                throw new DomainException('Retur sudah diajukan.');
            }
            $q('INSERT INTO retur_online (pesanan, alasan) VALUES (?,?)', [$id, $komentar]);
            kabar($conn, $id, 'Retur diajukan. Tunggu keputusan admin.');
        } else {
            $nilai = (int) isi('nilai');
            $kode = isi('kode');
            if ($nilai < 1 || $nilai > 5 || !$q('SELECT 1 FROM detail_pesanan_online
                WHERE id_pesanan=? AND kode_produk=?', [$id, $kode])->num_rows) {
                throw new DomainException('Periksa produk atau rating.');
            }
            $q('REPLACE INTO ulasan VALUES (?,?,?,?)', [$id, $kode, $nilai, $komentar]);
            $pesan = 'Ulasan tampil di detail produk.';
        }
        $menu = 'kabar';
        break;

    default:
        throw new DomainException('Pilihan tidak tersedia.');
}
