<?php
if (!defined('BAYAR_807') || $p['status_pesanan'] !== 'Selesai') {
    return;
}

$retur = $conn->execute_query('SELECT * FROM retur_online WHERE pesanan=?', [$id])->fetch_assoc();
?>
<section>
    <h3>Retur seluruh pesanan</h3>
    <?php if ($retur): ?>
        <strong><?= h($retur['keputusan']) ?></strong>
        <p><?= h($retur['alasan']) ?></p>
        <p><?= h($retur['catatan']) ?></p>
    <?php elseif (!$admin && $status === 'Lunas'): ?>
        <form method="post" action="../layanan/?menu=kabar">
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <label>Alasan retur<textarea required name="komentar" maxlength="500"></textarea></label>
            <button value="retur" name="aksi">Ajukan retur</button>
        </form>
    <?php else: ?>
        <p>Belum ada pengajuan.</p>
    <?php endif; ?>
</section>
<?php if (!$admin && $status === 'Lunas'): ?>
    <section>
        <h3>Ulasan pembelian</h3>
        <?php foreach ($produkPesanan as $item): ?>
            <form method="post" action="../layanan/?menu=kabar">
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="kode" value="<?= h($item['kode_produk']) ?>">
                <label><?= h($item['nama_produk']) ?>
                    <select name="nilai" required>
                        <option value="">Pilih rating</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>"><?= $i ?> bintang</option>
                        <?php endfor; ?>
                    </select>
                </label>
                <textarea name="komentar" placeholder="Ulasan publik" maxlength="500" required></textarea>
                <button name="aksi" value="ulasan">Simpan ulasan</button>
            </form>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
