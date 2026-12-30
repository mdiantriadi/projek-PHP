<?php
define('BAYAR_807', true);
require __DIR__.'/proses.php';
$judul = $admin ? 'Pesanan online' : 'Rincian pesanan';
$kembali = $admin ? '../admin/' : '../pesanan/';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $judul ?> | 807 Garage</title>
    <link rel="stylesheet" href="pembayaran.css">
    <script src="pembayaran.js?v=4" defer></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../tampilan/tema.css?v=4">
</head>
<body class="<?= isset($daftar) ? 'pesanan807' : 'detail807' ?>">
<?php
$pengelola = $admin;
$bagian = $admin ? 'Pesanan online' : 'Pesanan Saya';
require __DIR__ . '/../tampilan/navigasi.php';
?>
<main>
    <small>807 GARAGE &nbsp; / &nbsp; SIMULASI</small>
    <h1><?= $judul ?></h1>
    <?php if ($infoBayar): ?>
        <p role="status"><?= h($infoBayar) ?></p>
    <?php endif; ?>

    <?php if (isset($daftar)): ?>
        <?php
            $ringkas = $conn->query(
                "SELECT COUNT(*) AS jumlah,
                        SUM(b.status_pembayaran = 'Menunggu Verifikasi') AS antre,
                        SUM(IF(b.status_pembayaran = 'Lunas', p.subtotal, 0)) AS penjualan
                 FROM pesanan_online p
                 JOIN pembayaran_online b ON p.id_pesanan = b.id_pesanan"
            )->fetch_assoc();
        ?>
        <section class="gelap baris">
            <div>Pesanan<br><strong><?= (int) $ringkas['jumlah'] ?></strong></div>
            <div>Perlu verifikasi<br><strong><?= (int) $ringkas['antre'] ?></strong></div>
            <div>Penjualan lunas tanpa ongkir<br><strong><?= uang($ringkas['penjualan']) ?></strong></div>
        </section>
        <div class="pilih807">
            <input id="cari" type="search" aria-label="Cari pesanan" placeholder="Cari kode, nama atau metode pembayaran">
            <select id="filter807" aria-label="Status pesanan">
                <option value="">Semua status</option>
                <?php foreach (['Menunggu Verifikasi','Menunggu Pembayaran','Menunggu Konfirmasi',
                                'Diproses','Dikirim','Selesai','Dibatalkan','Dikembalikan','Ditolak'] as $opsi): ?>
                    <option><?= $opsi ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <p id="jumlah807" role="status"><?= $daftar->num_rows ?> pesanan · Prioritas verifikasi di atas</p>
        <?php if (!$daftar->num_rows): ?>
            <section>Belum ada tagihan.</section>
        <?php endif; ?>
        <?php foreach ($daftar as $row): ?>
            <section class="baris" data-pesanan>
                <div>
                    <strong><?= h($row['kode_pesanan']) ?> · <?= h($row['nama_penerima']) ?></strong>
                    <p><?= h($row['metode_pembayaran']) ?> · <?= uang($row['total_pembayaran']) ?></p>
                    <?php
                    $warna = match ($row['status_pembayaran']) {
                        'Lunas' => 'selesai807',
                        'Ditolak', 'Dibatalkan', 'Dikembalikan' => 'batal807',
                        default => ''
                    };
                    ?>
                    <span class="status807 <?= $warna ?>">
                        <?= h($row['status_pesanan']) ?> · <?= h($row['status_pembayaran']) ?>
                    </span>
                </div>
                <a class="btn" href="?admin=1&amp;kode=<?= rawurlencode($row['kode_pesanan']) ?>">Periksa →</a>
            </section>
        <?php endforeach; ?>
    <?php else: ?>
        <?php if ($admin): ?>
            <a href="?admin=1">← Semua tagihan</a>
        <?php endif; ?>
        <section class="gelap">
            <div class="baris">
                <strong><?= h($kode) ?></strong>
                <span><?= h($status) ?></span>
            </div>
            <h2><?= uang($p['total_pembayaran']) ?></h2>
            <?= h($cara) ?> <?= h($p['nama_bank']) ?> · <?= h($p['status_pesanan']) ?>
        </section>

        <?php require __DIR__ . '/detail.php'; ?>
        <?php require __DIR__ . '/../layanan/purnajual.php'; ?>

        <?php if ($p['catatan_admin']): ?>
            <p class="tolak">Catatan admin · <?= h($p['catatan_admin']) ?></p>
        <?php endif; ?>

        <?php if ($ada): ?>
            <section>
                <h3>Bukti yang dikirim</h3>
                <img src="?<?= $admin ? 'admin=1&amp;' : '' ?>kode=<?= rawurlencode($kode) ?>&amp;gambar=1"
                     alt="Bukti pembayaran simulasi">
            </section>
        <?php endif; ?>

        <?php if (!$admin && $unggah): ?>
            <section>
                <h3>Kirim bukti simulasi</h3>
                <p>Gunakan gambar contoh tanpa data pribadi. Jangan transfer uang atau mengunggah bukti transaksi asli.</p>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <?php if ($cara === 'Transfer Bank'): ?>
                        <label>Bank simulasi
                            <select name="bank" required>
                                <option value="">Pilih bank</option>
                                <?php foreach ($bank as $b): ?>
                                    <option><?= h($b) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <label>Gambar JPG atau PNG · maksimal 2 MB
                        <input type="file" name="bukti" accept="image/jpeg,image/png" required>
                    </label>
                    <img id="preview" hidden alt="Pratinjau gambar">
                    <button name="aksi" value="unggah">Kirim bukti →</button>
                </form>
            </section>
        <?php elseif ($admin && ($cek || $konfirmasi)): ?>
            <section>
                <h3>Keputusan admin</h3>
                <form method="post">
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <?php if ($konfirmasi): ?>
                        <button name="aksi" value="cod">Konfirmasi pesanan COD</button>
                    <?php else: ?>
                        <?php if ($ada): ?>
                            <button name="aksi" value="setuju" formnovalidate>Setujui pembayaran simulasi</button>
                        <?php else: ?>
                            <p>Bukti tidak ditemukan. Minta pembeli mengunggah ulang.</p>
                        <?php endif; ?>
                        <label>Alasan jika ditolak
                            <textarea name="alasan" maxlength="250" required></textarea>
                        </label>
                        <button class="tolak" name="aksi" value="tolak">Tolak bukti</button>
                    <?php endif; ?>
                </form>
            </section>
        <?php elseif ($cod && $status === 'Belum Dibayar'): ?>
            <p>COD tidak memerlukan unggahan bukti. Pembayaran disimulasikan saat barang diterima.</p>
        <?php elseif ($status === 'Menunggu Verifikasi'): ?>
            <p>Bukti sedang diperiksa admin. Kamu bisa mengecek hasilnya di Pesanan Saya.</p>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
