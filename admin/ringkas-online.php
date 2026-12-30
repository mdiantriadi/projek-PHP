<?php
if (!isset($conn) || ($_SESSION['level'] ?? '') !== 'Admin') {
    return;
}

// Tujuh hari kalender, termasuk hari ini.
$angka = array_fill_keys(['Sen','Sel','Rab','Kam','Jum','Sab','Min'], 0);
$zona = new DateTimeZone('Asia/Jakarta');
$hari = new DateTimeImmutable('today', $zona);
$minggu = [];
for ($i = 6; $i >= 0; $i--) {
    $minggu[$hari->modify("-$i days")->format('Y-m-d')] = 0;
}
$hasilOnline = $conn->execute_query(
    "SELECT DATE(tanggal_pesanan) AS tanggal, COUNT(*) AS jumlah
     FROM pesanan_online WHERE tanggal_pesanan >= ? AND tanggal_pesanan < ?
     GROUP BY DATE(tanggal_pesanan)",
    [array_key_first($minggu), $hari->modify('+1 day')->format('Y-m-d')]
);
foreach ($hasilOnline as $barisOnline) {
    $minggu[$barisOnline['tanggal']] = (int) $barisOnline['jumlah'];
}
$tugasOnline = $conn->query(
    "SELECT SUM(b.status_pembayaran='Menunggu Verifikasi') AS verifikasi,
            SUM(p.status_pesanan='Menunggu Konfirmasi') AS konfirmasi,
            SUM(p.status_pesanan='Diproses') AS kirim
     FROM pesanan_online p JOIN pembayaran_online b USING(id_pesanan)"
)->fetch_assoc();
?>
<div class="panel807">
    <div>
        <small>PESANAN ONLINE · 7 HARI</small>
        <h3><?= array_sum($minggu) ?> pesanan masuk</h3>
        <a href="../layanan/?admin=1&amp;menu=laporan">Lihat laporan gabungan ↗</a>
    </div>
    <div class="grafik807">
        <?php foreach ($minggu as $tgl => $volume): ?>
            <div title="<?= $tgl ?> · <?= $volume ?> pesanan">
                <?= $volume ?>
                <i style="height:<?= 3 + round(45 * $volume / max(1, max($minggu))) ?>px"></i>
                <?= array_keys($angka)[date('N', strtotime($tgl)) - 1] ?>
            </div>
        <?php endforeach; ?>
    </div>
    <a href="../pembayaran/?admin=1">
        <strong><?= (int) $tugasOnline['verifikasi'] ?></strong> Perlu verifikasi<br>
        <strong><?= (int) $tugasOnline['konfirmasi'] ?></strong> Konfirmasi COD<br>
        <strong><?= (int) $tugasOnline['kirim'] ?></strong> Siap dikirim
    </a>
</div>
