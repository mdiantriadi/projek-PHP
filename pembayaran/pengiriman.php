<?php

// Dipanggil setelah baris pesanan dan pembayaran dikunci dalam transaksi.
if (!defined('BAYAR_807')) {
    http_response_code(403);
    exit;
}

function prosesPengiriman(mysqli $conn, array $p, string $aksi, bool $admin): string
{
    $id = $p['id_pesanan'];
    $status = $p['status_pesanan'];
    $bayar = $p['status_pembayaran'];
    $cod = $p['metode_pembayaran'] === 'COD';

    if ($aksi === 'batal' && bolehBatal($p, $admin)) {
        // Kembalikan seluruh stok atau batalkan seluruh perubahan jika satu produk hilang.
        $detail = $conn->execute_query(
            "SELECT kode_produk, jumlah FROM detail_pesanan_online
             WHERE id_pesanan = ? ORDER BY kode_produk FOR UPDATE",
            [$id]
        );

        if (!$detail->num_rows) {
            throw new DomainException('Detail pesanan tidak ditemukan.');
        }

        foreach ($detail as $item) {
            $conn->execute_query(
                "UPDATE produk SET stok = stok + ? WHERE kode_produk = ?",
                [$item['jumlah'], $item['kode_produk']]
            );

            if ($conn->affected_rows !== 1) {
                throw new DomainException('Periksa kode produk. Stok belum dikembalikan.');
            }
        }

        $conn->execute_query(
            "UPDATE pembayaran_online SET status_pembayaran = 'Dibatalkan' WHERE id_pesanan = ?",
            [$id]
        );
        $conn->execute_query(
            "UPDATE pesanan_online SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ?",
            [$id]
        );

        return 'Pesanan dibatalkan dan stok dikembalikan.';
    }

    if ($admin && $aksi === 'kirim' && $status === 'Diproses' && ($cod || $bayar === 'Lunas')) {
        $resi = is_string($_POST['resi'] ?? null) ? trim($_POST['resi']) : '';

        if (!preg_match('/^[a-zA-Z0-9-]{5,50}$/D', $resi)) {
            throw new DomainException('Isi resi simulasi dengan 5–50 huruf, angka, atau tanda hubung.');
        }

        $conn->execute_query(
            "UPDATE pesanan_online
             SET status_pesanan = 'Dikirim', no_resi = ?, tanggal_dikirim = NOW()
             WHERE id_pesanan = ?",
            [strtoupper($resi), $id]
        );

        return 'Pesanan dikirim. Nomor resi sudah terlihat oleh pembeli.';
    }

    if ($status === 'Dikirim') {
        if ($admin && $aksi === 'terima_cod' && $cod && $bayar === 'Belum Dibayar') {
            $conn->execute_query(
                "UPDATE pembayaran_online
                 SET status_pembayaran = 'Lunas', tanggal_pembayaran = NOW(), tanggal_verifikasi = NOW()
                 WHERE id_pesanan = ?",
                [$id]
            );

            return 'Pembayaran COD simulasi dicatat. Pembeli dapat mengonfirmasi penerimaan.';
        }

        if (!$admin && $aksi === 'selesai' && $bayar === 'Lunas') {
            $conn->execute_query(
                "UPDATE pesanan_online
                 SET status_pesanan = 'Selesai', tanggal_selesai = NOW()
                 WHERE id_pesanan = ?",
                [$id]
            );

            return 'Pesanan selesai. Terima kasih sudah berbelanja.';
        }
    }

    throw new DomainException('Tindakan tidak tersedia untuk status pesanan ini.');
}

function bolehBatal(array $p, bool $admin): bool
{
    $status = $p['status_pesanan'];
    $belumBayar = in_array($p['status_pembayaran'], ['Belum Dibayar', 'Ditolak'], true);
    $awal = in_array($status, ['Menunggu Pembayaran', 'Menunggu Konfirmasi'], true);
    $codDiproses = $admin && $status === 'Diproses' && $p['metode_pembayaran'] === 'COD';

    return $belumBayar && ($awal || $codDiproses);
}
