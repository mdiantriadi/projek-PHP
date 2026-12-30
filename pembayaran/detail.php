<?php
if (!defined('BAYAR_807')) {
    http_response_code(403);
    exit;
}

$produkPesanan = $conn->execute_query(
    "SELECT kode_produk, nama_produk, ukuran, warna, jumlah, subtotal
     FROM detail_pesanan_online WHERE id_pesanan = ? ORDER BY id_detail",
    [$id]
);
?>

<section>
    <small>807 GARAGE / INVOICE SIMULASI</small>
    <h3>Rincian pesanan</h3>
    <?php $kotor = 0; ?>

    <?php foreach ($produkPesanan as $item): ?>
        <?php $kotor += $item['subtotal']; ?>
        <div class="baris produk">
            <div>
                <strong><?= h($item['nama_produk']) ?></strong>
                <p>
                    EU <?= h($item['ukuran']) ?> · <?= h($item['warna']) ?>
                    · <?= (int) $item['jumlah'] ?> pasang
                </p>
            </div>
            <strong><?= uang($item['subtotal']) ?></strong>
        </div>
    <?php endforeach; ?>

    <?php if ($kotor > $p['subtotal']): ?>
        <p>Diskon GARAGE10 · −<?= uang($kotor - $p['subtotal']) ?></p>
    <?php endif; ?>
    <strong>Total tagihan <?= uang($p['total_pembayaran']) ?></strong>
    <p>Ongkir <?= uang($p['ongkir']) ?> · <?= h($p['jasa_pengiriman']) ?> reguler</p>
    <strong><?= h($p['nama_penerima']) ?> · <?= h($p['no_hp_penerima']) ?></strong>
    <p>
        <?= h(implode(', ', array_filter([
            $p['alamat_lengkap'], $p['kelurahan'], $p['kecamatan'],
            $p['kota_kabupaten'], $p['provinsi'], $p['kode_pos']
        ]))) ?>
    </p>

    <?php if ($p['catatan']): ?>
        <p>Catatan pembeli · <?= h($p['catatan']) ?></p>
    <?php endif; ?>

    <div class="riwayat">
        <p>Dibuat · <?= h($p['tanggal_pesanan']) ?></p>
        <?php if ($p['tanggal_dikirim']): ?>
            <p>Dikirim · <?= h($p['tanggal_dikirim']) ?> · Resi <?= h($p['no_resi']) ?></p>
        <?php endif; ?>
        <?php if ($p['tanggal_selesai']): ?>
            <p>Selesai · <?= h($p['tanggal_selesai']) ?></p>
        <?php endif; ?>
    </div>

    <?php if ($admin && $p['status_pesanan'] === 'Diproses'): ?>
        <form method="post">
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <label>
                Nomor resi simulasi
                <input name="resi" placeholder="Contoh GARAGE-80701" required maxlength="50">
            </label>
            <button name="aksi" value="kirim">Tandai dikirim</button>
        </form>
    <?php endif; ?>

    <?php if ($p['status_pesanan'] === 'Dikirim'): ?>
        <?php if ($admin && $cod && $status === 'Belum Dibayar'): ?>
            <form method="post" data-pastikan="Catat penerimaan pembayaran COD simulasi?">
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <button name="aksi" value="terima_cod">Catat pembayaran COD</button>
            </form>
        <?php elseif (!$admin && $status === 'Lunas'): ?>
            <form method="post" data-pastikan="Pesanan sudah diterima dan sesuai?">
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <button name="aksi" value="selesai">Pesanan sudah diterima</button>
            </form>
        <?php elseif (!$admin && $cod): ?>
            <p>Tunggu admin mencatat pembayaran COD sebelum menyelesaikan pesanan.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (bolehBatal($p, $admin)): ?>
        <form method="post" data-pastikan="Batalkan pesanan dan kembalikan stok?">
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <button class="tolak" name="aksi" value="batal">Batalkan pesanan</button>
        </form>
    <?php endif; ?>

    <button type="button" class="cetak" id="cetak">Cetak rincian / PDF</button>
</section>
