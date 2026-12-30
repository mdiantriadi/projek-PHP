<?php

// ==========================================
// 807 GARAGE
// HALAMAN KERANJANG BELANJA
// ==========================================

if (!defined('TOKO_807')) {

    http_response_code(403);

    exit('Akses tidak diizinkan.');
}

?>

<?php if (isset($_GET['tas']) && !$gagal && $uid): ?>

    <section id="tas">

        <!-- ==================================
             HEADER KERANJANG
        =================================== -->

        <div class="tas-header">

            <div>

                <h2>

                    <i class="bi bi-cart3"></i>

                    Keranjang Belanja

                </h2>

                <p>
                    Periksa produk sebelum melanjutkan pembelian.
                </p>

            </div>

            <span class="tas-badge">

                <?= array_sum($tas); ?> Pasang

            </span>

        </div>

        <!-- ==================================
             NOTIFIKASI KERANJANG
        =================================== -->

        <?php if ($pesan !== ''): ?>

            <div class="tas-notifikasi <?= e($jenisPesan); ?>"
                 role="status">

                <?php if ($jenisPesan === 'success'): ?>

                    <i class="bi bi-check-circle-fill"></i>

                <?php else: ?>

                    <i class="bi bi-exclamation-circle-fill"></i>

                <?php endif; ?>

                <?= e($pesan); ?>

            </div>

        <?php endif; ?>

        <!-- ==================================
             KERANJANG KOSONG
        =================================== -->

        <?php if (empty($tas)): ?>

            <div class="tas-kosong">

                <i class="bi bi-cart-x"></i>

                <h3>Keranjang kamu masih kosong</h3>

                <p>
                    Yuk, temukan sepatu favoritmu di 807 Garage.
                </p>

                <a href="./#koleksi">

                    Mulai Belanja

                    <i class="bi bi-arrow-right"></i>

                </a>

            </div>

        <?php else: ?>

            <?php

            // ==================================
            // INISIALISASI TOTAL PEMBELIAN
            // ==================================

            $total = 0;

            $jumlahBarang = 0;

            ?>

            <!-- ==================================
                 DAFTAR PRODUK KERANJANG
            =================================== -->

            <?php foreach ($tas as $kode => $qty): ?>

                <?php

                // Mengambil informasi produk

                $item = $daftar[$kode] ?? null;

                // Mengambil stok terbaru

                $max = max(
                    0,
                    (int) ($item['stok'] ?? 0)
                );

                // Memeriksa ketersediaan stok

                $valid = $item && $max >= $qty;

                // Menghitung subtotal

                $subtotal = $valid
                    ? $qty * $item['harga_jual']
                    : 0;

                // Menghitung total belanja

                $total += $subtotal;

                // Menghitung jumlah barang valid

                if ($valid) {

                    $jumlahBarang += $qty;

                }

                // Mengambil gambar produk

                $src = $item
                    ? fotoProduk($item)
                    : null;

                ?>

                <form class="baris" method="POST">

                    <!-- Token Keamanan -->

                    <input type="hidden"
                           name="token"
                           value="<?= e($_SESSION['token']); ?>">

                    <!-- Kode Produk -->

                    <input type="hidden"
                           name="kode"
                           value="<?= e($kode); ?>">

                    <!-- ==========================
                         FOTO PRODUK
                    =========================== -->

                    <div class="tas-foto">

                        <?php if ($src): ?>

                            <img src="<?= e($src); ?>"
                                 alt="<?= e($item['nm_produk']); ?>">

                        <?php else: ?>

                            <i class="bi bi-image"></i>

                        <?php endif; ?>

                    </div>

                    <!-- ==========================
                         INFORMASI PRODUK
                    =========================== -->

                    <div class="tas-produk">

                        <small><?= e($kode); ?></small>

                        <h3>

                            <?= e(
                                $item['nm_produk']
                                ?? 'Produk tidak tersedia'
                            ); ?>

                        </h3>

                        <?php if ($item): ?>

                            <p>

                                <?= e($item['nm_brand']); ?>

                                &bull;

                                EU <?= e($item['nm_ukuran']); ?>

                                &bull;

                                <?= e($item['nm_warna']); ?>

                            </p>

                            <strong>

                                <?= rupiah(
                                    $item['harga_jual']
                                ); ?>

                            </strong>

                        <?php endif; ?>

                        <!-- Informasi stok tidak mencukupi -->

                        <?php if (!$valid): ?>

                            <p class="tas-error">

                                Stok tersisa <?= $max; ?> pasang.

                                Produk belum dihitung dalam total.

                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- ==========================
                         JUMLAH BARANG
                    =========================== -->

                    <?php if ($max > 0): ?>

                        <div class="tas-jumlah">

                            <label>

                                Jumlah

                                <input type="number"
                                       name="qty"
                                       min="1"
                                       max="<?= $max; ?>"
                                       value="<?= min($qty, $max); ?>"
                                       required>

                            </label>

                            <button type="submit"
                                    name="aksi"
                                    value="ubah">

                                <i class="bi bi-arrow-repeat"></i>

                                Perbarui

                            </button>

                        </div>

                    <?php endif; ?>

                    <!-- ==========================
                         SUBTOTAL PRODUK
                    =========================== -->

                    <div class="tas-subtotal">

                        <small>Subtotal</small>

                        <strong><?= rupiah($subtotal); ?></strong>

                    </div>

                    <!-- ==========================
                         TOMBOL HAPUS PRODUK
                    =========================== -->

                    <button type="submit"
                            name="aksi"
                            value="hapus"
                            class="tas-hapus"
                            aria-label="Hapus produk"
                            formnovalidate>

                        <i class="bi bi-trash3"></i>

                    </button>

                </form>

            <?php endforeach; ?>

            <!-- ==================================
                 RINGKASAN BELANJA
            =================================== -->

            <div class="tas-ringkasan">

                <div>

                    <small>Total Pembelian</small>

                    <h2><?= rupiah($total); ?></h2>

                    <p><?= $jumlahBarang; ?> Pasang Sepatu</p>

                </div>

                <div class="tas-aksi">

                <!-- Tombol Checkout -->

<a href="checkout/" class="btn-checkout">

    <i class="bi bi-bag-check-fill"></i>

    Checkout

    <i class="bi bi-arrow-right"></i>

</a>

                    <!-- Lanjut Belanja -->

                    <a href="./#koleksi">

                        <i class="bi bi-arrow-left"></i>

                        Lanjut Belanja

                    </a>

                    <!-- Kosongkan Keranjang -->

                    <form method="POST"
                          class="form-kosongkan">

                        <input type="hidden"
                               name="token"
                               value="<?= e($_SESSION['token']); ?>">

                        <button type="submit"
                                name="aksi"
                                value="kosongkan">

                            <i class="bi bi-trash3"></i>

                            Kosongkan Keranjang

                        </button>

                    </form>

                </div>

            </div>

        <?php endif; ?>

    </section>

<?php endif; ?>
