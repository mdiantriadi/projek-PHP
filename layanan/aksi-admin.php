<?php
if (!defined('LAYANAN') || !$staf) {
    exit;
}

if ($aksi === 'status' || $aksi === 'reset') {
    $data = $q('SELECT * FROM pelanggan WHERE id_pelanggan=? FOR UPDATE', [$id])->fetch_assoc();
    if (!$data) {
        throw new DomainException('Pelanggan tidak ditemukan.');
    }
    if ($aksi === 'status') {
        $nilai = $data['status'] === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $q('UPDATE pelanggan SET status=? WHERE id_pelanggan=?', [$nilai, $id]);
        $q('DELETE FROM pemulihan WHERE pelanggan=?', [$id]);
    } else {
        if (!$data['password_hash'] || $data['status'] !== 'Aktif' || isi('cek') !== 'ya') {
            throw new DomainException('Periksa identitas pemilik akun terlebih dahulu.');
        }
        $pesan = 'Kode sekali pakai pelanggan #' . $id . ' (15 menit) · ' . kodePemulihan($id, 15);
    }
} elseif (in_array($aksi, ['terima', 'tolak'], true)) {
    $retur = $q("SELECT r.pesanan FROM retur_online r
        JOIN pembayaran_online b ON b.id_pesanan=r.pesanan
        WHERE r.pesanan=? AND r.keputusan='Diajukan' AND b.status_pembayaran='Lunas'
        FOR UPDATE", [$id])->fetch_assoc();
    $catatan = isi('catatan');
    if (!$retur || !$catatan || mb_strlen($catatan) > 500) {
        throw new DomainException('Periksa status dan isi catatan keputusan.');
    }
    $keputusan = 'Ditolak';
    if ($aksi === 'terima') {
        if (isi('cek') !== 'ya') {
            throw new DomainException('Konfirmasi bahwa seluruh barang sudah kembali dan layak dijual.');
        }
        $items = $q('SELECT kode_produk, jumlah FROM detail_pesanan_online
            WHERE id_pesanan=? ORDER BY kode_produk', [$id]);
        if (!$items->num_rows) {
            throw new DomainException('Detail pesanan kosong.');
        }
        foreach ($items as $item) {
            $q('UPDATE produk SET stok=stok+? WHERE kode_produk=?', [$item['jumlah'], $item['kode_produk']]);
            if ($conn->affected_rows !== 1) {
                throw new DomainException('Periksa produk sebelum mengembalikan stok.');
            }
        }
        $q("UPDATE pembayaran_online SET status_pembayaran='Dikembalikan' WHERE id_pesanan=?", [$id]);
        $keputusan = 'Diterima';
    }
    $q('UPDATE retur_online SET keputusan=?, catatan=? WHERE pesanan=?', [$keputusan, $catatan, $id]);
    kabar($conn, $id, 'Retur ' . strtolower($keputusan) . '. Lihat catatan pada rincian pesanan.');
} else {
    throw new DomainException('Pilihan tidak tersedia.');
}
