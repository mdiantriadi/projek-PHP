<?php
define('TOKO_807', true);
require __DIR__ . '/proses.php';

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <!-- Judul Halaman -->

    <title>Checkout | 807 Garage</title>

    <!-- ==================================
         CSS CHECKOUT
    =================================== -->

    <link rel="stylesheet" href="checkout.css">

    <!-- ==================================
         JAVASCRIPT CHECKOUT
    =================================== -->

    <script src="checkout.js?v=3" defer></script>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../tampilan/tema.css?v=4">
</head>

<body class="checkout807">
<?php
$pengelola = false;
$bagian = 'Checkout';
require __DIR__ . '/../tampilan/navigasi.php';
?>
<main>

        <!-- ==============================
             5. KONFIRMASI PESANAN BERHASIL
        =============================== -->

        <?php if ($sukses): ?>

            <section class="konfirmasi">
                <i class="bi bi-check-circle-fill berhasil807" aria-hidden="true"></i>

                <!-- Identitas Toko -->

                <small>807 GARAGE / PESANAN</small>

                <!-- Judul Konfirmasi -->

                <h1>Pesanan berhasil dibuat</h1>

                <!-- Kode Pesanan -->

                <strong><?= e($sukses['kode_pesanan']); ?></strong>

                <!-- Status Pesanan -->

                <p><?= e($sukses['status_pesanan']); ?></p>

                <!-- Total Pembayaran -->

                <h2><?= rp($sukses['total_pembayaran']); ?></h2>

                <!-- Metode dan Status Pembayaran -->

                <p>

                    <?= e($sukses['metode_pembayaran']); ?>

                    ·

                    <?= e($sukses['status_pembayaran']); ?>

                </p>

                <!-- Informasi Simulasi -->

                <p>

                    Simulasi tugas kuliah.
                    Tidak ada pembayaran atau pengiriman nyata.

                </p>

                <?php if ($sukses['status_pesanan'] === 'Menunggu Pembayaran'): ?>
                    <a class="tombol" href="../pembayaran/?kode=<?= rawurlencode($sukses['kode_pesanan']) ?>">
                        Lihat tagihan
                    </a>
                <?php endif; ?>

                <!-- Tombol Lihat Pesanan -->

                <a class="tombol"
                   href="../pesanan/?kode=<?= rawurlencode($sukses['kode_pesanan']); ?>#pilihan">

                    Lihat pesanan →

                </a>

                <!-- Tombol Lanjut Belanja -->

                <a class="tombol"
                   style="background: #eef1f7;"
                   href="../#koleksi">

                    Lanjut belanja

                </a>

            </section>

        <?php else: ?>

            <!-- ==========================
                 6. NAVIGASI KEMBALI
            =========================== -->

            <a href="../?tas=1#tas">

                ← Kembali ke keranjang

            </a>

            <!-- Judul Halaman -->

            <h1>Checkout</h1>

            <!-- ==========================
                 7. NOTIFIKASI PESAN ERROR
            =========================== -->

            <?php if ($pesan): ?>

                <p role="alert">

                    <?= e($pesan); ?>

                </p>

            <?php endif; ?>

            <!-- ==========================
                 8. FORM CHECKOUT
            =========================== -->

            <form method="POST" action="./">

                <!-- Token Keamanan CSRF -->

                <input type="hidden"
                       name="token"
                       value="<?= e($_SESSION['token']); ?>">

                <!-- Token Pencegah Pesanan Ganda -->

                <input type="hidden"
                       name="key"
                       value="<?= e($cek['key']); ?>">

                <!-- ======================
                     KOLOM SEBELAH KIRI
                ======================= -->

                <div>

                    <!-- ==================
                         9. ALAMAT PENGIRIMAN
                    =================== -->

                    <section>

                        <!-- Judul Alamat Pengiriman -->

                        <h2>

                            <i>01</i>

                            Alamat pengiriman

                        </h2>

                        <a href="../layanan/?menu=alamat">Kelola alamat →</a>
                        <?php if ($alamatSaya): ?>
                            <label>Gunakan alamat tersimpan
                                <select id="alamat-pilihan">
                                    <option value="">Pilih alamat</option>
                                    <?php foreach ($alamatSaya as $row): ?>
                                        <option value="<?= e(json_encode($row)) ?>">
                                            <?= e($row['penerima'] . ' · ' . $row['alamat_lengkap']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                        <!-- Form Alamat -->

                        <div class="grid">

                            <?php foreach ($kolom as $k => [$label, $max]): ?>

                                <label class="<?= $max >= 255 ? 'lebar' : ''; ?>">

                                    <!-- Nama Kolom -->

                                    <?= e($label); ?>

                                    <!-- Input Alamat dan Catatan -->

                                    <?php if ($max >= 255): ?>

                                        <textarea
                                            name="<?= $k; ?>"
                                            maxlength="<?= $max; ?>"
                                            <?= $k === 'alamat_lengkap'
                                                ? 'required'
                                                : ''; ?>
                                        ><?= e($a[$k]); ?></textarea>

                                    <?php else: ?>

                                        <!-- Input Data Penerima -->

                                        <input
                                            name="<?= $k; ?>"

                                            value="<?= e($a[$k]); ?>"

                                            maxlength="<?= $max; ?>"

                                            <?= $k !== 'kelurahan'
                                                ? 'required'
                                                : ''; ?>

                                            <?= $k === 'kode_pos'
                                                ? 'inputmode="numeric" pattern="[0-9]{5}"'
                                                : ''; ?>

                                            <?= $k === 'no_hp_penerima'
                                                ? 'type="tel" placeholder="08xxxxxxxxxx"'
                                                : ''; ?>
                                        >

                                    <?php endif; ?>

                                </label>

                            <?php endforeach; ?>

                        </div>

                        <!-- ==================
                             SIMPAN ALAMAT
                        =================== -->

                        <label>

                            <input
                                type="checkbox"

                                name="simpan"

                                value="1"

                                <?= isian('simpan') === '1'
                                    ? 'checked'
                                    : ''; ?>
                            >

                            Simpan alamat untuk pesanan berikutnya

                        </label>

                    </section>

                    <!-- ==================
                         10. PRODUK DIPESAN
                    =================== -->

                    <section>

                        <!-- Judul Produk -->

                        <h2>

                            <i>02</i>

                            Produk dipesan

                        </h2>

                        <!-- Menampilkan Produk dari Keranjang -->

                        <?php foreach ($items as $p): ?>

                            <article>

                                <!-- Informasi Produk -->

                                <div>

                                    <!-- Nama Produk -->

                                    <strong><?= e($p['nm_produk']); ?></strong>

                                    <!-- Ukuran dan Warna Produk -->

                                    <p>

                                        EU <?= e($p['nm_ukuran']); ?>

                                        ·

                                        <?= e($p['nm_warna']); ?>

                                    </p>

                                    <!-- Jumlah dan Harga Satuan -->

                                    <?= $p['qty']; ?>

                                    ×

                                    <?= rp($p['harga_jual']); ?>

                                </div>

                                <!-- Subtotal Harga Produk -->

                                <strong><?= rp($p['jumlah_harga']); ?></strong>

                            </article>

                        <?php endforeach; ?>

                    </section>

                </div>

                <!-- ======================
                     KOLOM SEBELAH KANAN
                ======================= -->

                <aside>

                    <!-- ==================
                         11. PENGIRIMAN
                         DAN PEMBAYARAN
                    =================== -->

                    <section>

                        <!-- Judul Pengiriman -->

                        <h2>

                            <i>03</i>

                            Pengiriman &amp; pembayaran

                        </h2>

                        <!-- ==================
                             PILIH JASA KURIR
                        =================== -->

                        <label>

                            Kurir reguler

                            <select name="kurir">

                                <?php foreach ($tarif as $jasa => $biaya): ?>

                                    <option
                                        value="<?= e($jasa); ?>"

                                        data-biaya="<?= $biaya; ?>"

                                        <?= $kurir === $jasa
                                            ? 'selected'
                                            : ''; ?>
                                    >

                                        <?= e($jasa); ?>

                                        ·

                                        <?= rp($biaya); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </label>

                        <!-- ==================
                             12. METODE PEMBAYARAN
                        =================== -->

                        <label>

                            Metode pembayaran

                            <select name="bayar">

                                <?php foreach ($metode as $m): ?>

                                    <option
                                        value="<?= e($m); ?>"

                                        <?= $bayar === $m
                                            ? 'selected'
                                            : ''; ?>
                                    >

                                        <?= e($m); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </label>

                        <!-- Informasi Pembayaran -->

                        <p>

                            Tarif dan pembayaran simulasi.
                            Jangan transfer uang.

                        </p>

                    </section>

                    <!-- ==================
                         13. RINGKASAN PESANAN
                    =================== -->

                    <section class="voucher807">
                        <label><i class="bi bi-ticket-perforated"></i> Voucher · GARAGE10
                            <input name="voucher" value="<?= e($voucher) ?>" placeholder="Kode voucher">
                        </label>
                        <p>Diskon 10% hingga Rp100.000</p>
                    </section>
                    <section class="total">

                        <!-- Judul Ringkasan -->

                        <h2>Ringkasan pesanan</h2>

                        <!-- ==================
                             SUBTOTAL PRODUK
                        =================== -->

                        <article>

                            Subtotal

                            <span
                                id="subtotal"
                                data-nilai="<?= $kotor; ?>"
                            >

                                <?= rp($kotor); ?>

                            </span>

                        </article>

                        <!-- ==================
                             ONGKOS KIRIM
                        =================== -->

                        <article>

                            Diskon <span id="diskon"><?= rp($diskon) ?></span>
                        </article>
                        <article>
                            Ongkir

                            <span id="ongkir">

                                <?= rp($tarif[$kurir]); ?>

                            </span>

                        </article>

                        <!-- ==================
                             TOTAL PEMBAYARAN
                        =================== -->

                        <article>

                            Total

                            <b id="total"
                               aria-live="polite">

                                <?= rp($total); ?>

                            </b>

                        </article>

                        <!-- ==================
                             INFORMASI JIKA
                             JAVASCRIPT NONAKTIF
                        =================== -->

                        <noscript>

                            Total di atas memakai tarif awal.

                            Jika kurir diganti, ongkir mengikuti
                            pilihan kurir.

                        </noscript>

                        <!-- ==================
                             14. TOMBOL BUAT PESANAN
                        =================== -->

                        <button
                            class="tombol"
                            type="submit"
                        >

                            Buat pesanan →

                        </button>

                    </section>

                </aside>

            </form>

        <?php endif; ?>

    </main>

</body>

</html>
