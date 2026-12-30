<?php

// ==========================================
// 807 GARAGE
// FORM PEMILIHAN JUMLAH PRODUK
// ==========================================

if (!defined('TOKO_807')) {

    http_response_code(403);

    exit('Akses tidak diizinkan.');
}

?>

<!-- ======================================
     PEMBELI SUDAH LOGIN DAN STOK TERSEDIA
======================================= -->

<?php if ($uid && $stok > 0): ?>

    <form class="beli" method="POST">

        <!-- Token Keamanan -->

        <input type="hidden"
               name="token"
               value="<?= e($_SESSION['token']); ?>">

        <!-- Kode Produk -->

        <input type="hidden"
               name="kode"
               value="<?= e($p['kode_produk']); ?>">

        <!-- Jenis Aksi -->

        <input type="hidden"
               name="aksi"
               value="tambah">

        <!-- ==================================
             PILIH JUMLAH PRODUK
        =================================== -->

        <div class="ringkas">

            <b>Jumlah</b>

            <div class="pilih-qty">

                <!-- Tombol Kurang -->

                <button type="button"
                        data-step="-1"
                        aria-label="Kurangi jumlah">

                    &minus;

                </button>

                <!-- Input Jumlah -->

                <input type="number"
                       name="qty"
                       min="1"
                       max="<?= $stok; ?>"
                       value="1"
                       aria-label="Jumlah pembelian"
                       required>

                <!-- Tombol Tambah -->

                <button type="button"
                        data-step="1"
                        aria-label="Tambah jumlah">

                    +

                </button>

            </div>

        </div>

        <!-- ==================================
             SUBTOTAL PEMBELIAN
        =================================== -->

        <div class="ringkas">

            <span>Subtotal</span>

            <output>

                <?= rupiah($p['harga_jual']); ?>

            </output>

        </div>

        <!-- ==================================
             TOMBOL MASUKKAN KERANJANG
        =================================== -->

        <button type="submit">

            <i class="bi bi-cart-plus"></i>

            Masukkan ke Keranjang

        </button>

    </form>

<!-- ======================================
     PEMBELI BELUM LOGIN
======================================= -->

<?php elseif ($stok > 0): ?>

    <a class="masuk-tas" href="akun/">

        <i class="bi bi-person"></i>

        Masuk untuk Berbelanja

    </a>

<!-- ======================================
     STOK PRODUK HABIS
======================================= -->

<?php else: ?>

    <div class="produk-habis">

        <i class="bi bi-x-circle"></i>

        Maaf, stok produk sudah habis.

    </div>

<?php endif; ?>
