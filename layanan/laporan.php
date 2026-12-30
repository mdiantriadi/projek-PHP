<?php
if (!defined('LAYANAN') || !$staf) {
    exit;
}

function tanggal($field, $default)
{
    $s = $_GET[$field] ?? '';
    $tgl = is_string($s) ? DateTime::createFromFormat('!Y-m-d', $s) : false;
    return $tgl && $tgl->format('Y-m-d') === $s ? $s : $default;
}

$awal = tanggal('awal', date('Y-01-01'));
$akhir = tanggal('akhir', date('Y-m-d'));
if ($awal > $akhir) {
    [$awal, $akhir] = [$akhir, $awal];
}

// Penjualan bersih barang, tanpa ongkir atau pesanan yang telah dikembalikan.
$rows = $q("SELECT 'Kasir' AS kanal, p.invoice AS nomor, p.tgl_bayar AS waktu,
                   SUM(d.harga_jual * d.qty) AS nilai
            FROM pembayaran p
            JOIN detail_pembayaran d ON p.kd_pembayaran=d.kd_pembayaran
            WHERE p.status='Lunas' AND p.tgl_bayar>=? AND p.tgl_bayar<DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY p.kd_pembayaran, p.invoice, p.tgl_bayar
            UNION ALL
            SELECT 'Online', o.kode_pesanan, b.tanggal_verifikasi, o.subtotal
            FROM pesanan_online o JOIN pembayaran_online b ON o.id_pesanan=b.id_pesanan
            WHERE b.status_pembayaran='Lunas' AND b.tanggal_verifikasi>=?
              AND b.tanggal_verifikasi<DATE_ADD(?, INTERVAL 1 DAY)
            ORDER BY waktu DESC", [$awal, $akhir, $awal, $akhir])->fetch_all(MYSQLI_ASSOC);

$omzet = ['Online'=>0, 'Kasir'=>0];
$totalOnline = 0;
foreach ($rows as $row) {
    $omzet[$row['kanal']] += $row['nilai'];
    if ($row['kanal'] === 'Online') {
        $totalOnline++;
    }
}
$jumlah = array_sum($omzet);
$statistik = $q("SELECT status_pesanan, COUNT(*) AS jumlah FROM pesanan_online
    WHERE tanggal_pesanan>=? AND tanggal_pesanan<DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY status_pesanan ORDER BY jumlah DESC", [$awal, $akhir])->fetch_all(MYSQLI_ASSOC);
?>
<form method="get" class="grid">
    <input type="hidden" name="admin" value="1">
    <label>Mulai<input type="date" name="awal" value="<?= $awal ?>"></label>
    <label>Sampai<input type="date" name="akhir" value="<?= $akhir ?>"></label>
    <button>Tampilkan</button>
    <button type="button" class="netral" onclick="window.print()">Cetak / PDF</button>
</form>
<section class="gelap">
    <small>OMZET BARANG LUNAS · <?= $awal ?> – <?= $akhir ?></small>
    <h2><?= harga($jumlah) ?></h2>
    <div class="baris">
        <?php foreach ($omzet as $kanal => $nilai): ?>
            <div><?= $kanal ?> · <?= $kanal === 'Online' ? $totalOnline : count($rows)-$totalOnline ?> transaksi
                <br><strong><?= harga($nilai) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<section>
    <h3>Pesanan online menurut tanggal pemesanan</h3>
    <?php if (!$statistik): ?><p>Belum ada pesanan pada periode ini.</p><?php endif; ?>
    <?php foreach ($statistik as $s): ?>
        <p><?= teks($s['status_pesanan']) ?> · <?= (int) $s['jumlah'] ?></p>
        <progress value="<?= $s['jumlah'] ?>" max="<?= $statistik[0]['jumlah'] ?>"></progress>
    <?php endforeach; ?>
</section>
<section>
    <h3>Rincian transaksi</h3>
    <p>Menurut waktu pelunasan, sesudah diskon, tanpa ongkir dan retur yang disetujui.</p>
    <?php foreach ($rows as $row): ?>
        <div class="baris produk">
            <div><?= teks($row['nomor']) ?><p><?= teks($row['waktu']) ?> · <?= $row['kanal'] ?></p></div>
            <strong><?= harga($row['nilai']) ?></strong>
        </div>
    <?php endforeach; ?>
</section>
