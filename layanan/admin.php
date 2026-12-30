<?php
if (!defined('LAYANAN') || !$staf) {
    exit;
}
?>
<?php if ($menu === 'pelanggan'): ?>
    <?php require __DIR__ . '/pelanggan.php'; ?>
<?php elseif ($menu === 'retur'): ?>
    <?php
    $rows = $q("SELECT r.*, p.kode_pesanan, p.total_pembayaran FROM retur_online r
                JOIN pesanan_online p ON p.id_pesanan=r.pesanan ORDER BY r.dibuat DESC");
    ?>
    <?php if (!$rows->num_rows): ?><section>Belum ada permintaan retur.</section><?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <section>
            <a href="../pembayaran/?admin=1&amp;kode=<?= rawurlencode($row['kode_pesanan']) ?>">
                <?= teks($row['kode_pesanan']) ?> · <?= harga($row['total_pembayaran']) ?> →
            </a>
            <p><?= teks($row['alasan']) ?></p>
            <strong><?= teks($row['keputusan']) ?></strong>
            <p><?= teks($row['catatan']) ?></p>
            <?php if ($row['keputusan'] === 'Diajukan'): ?>
                <form method="post">
                    <?= $csrf ?>
                    <input type="hidden" name="id" value="<?= $row['pesanan'] ?>">
                    <label>Catatan keputusan<textarea name="catatan" maxlength="500" required></textarea></label>
                    <label><input type="checkbox" name="cek" value="ya"> Semua barang sudah kembali dan layak dijual.</label>
                    <button name="aksi" value="terima">Kembalikan stok dan dana simulasi</button>
                    <button name="aksi" value="tolak" class="tolak">Tolak retur</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php else: ?>
    <?php require __DIR__ . '/laporan.php'; ?>
<?php endif; ?>
