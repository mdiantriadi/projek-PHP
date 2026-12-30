<?php
if (!defined('LAYANAN') || $staf) {
    exit;
}
?>
<?php if ($menu === 'profil'): ?>
    <section class="profil807">
        <form method="post" enctype="multipart/form-data">
            <?= $csrf ?>
            <?php if (is_file($fileFoto)): ?>
                <img class="avatar807" src="?foto=1" alt="Foto profil">
            <?php else: ?>
                <div class="avatar807"><?= teks(mb_strtoupper(mb_substr($akun['nama_lengkap'], 0, 1))) ?></div>
            <?php endif; ?>
            <label>Foto profil · JPG atau PNG hingga 2 MB
                <input type="file" name="foto" accept="image/png,image/jpeg" required>
            </label>
            <button class="netral" name="aksi" value="foto">Simpan foto</button>
        </form>
        <form method="post">
            <h3>Informasi akun</h3>
            <p><?= teks($akun['email'] ?? $akun['no_hp']) ?></p>
            <?= $csrf ?>
            <label>Nama lengkap
                <input name="nama" required maxlength="150" value="<?= teks($akun['nama_lengkap']) ?>">
            </label>
            <button name="aksi" value="profil">Simpan profil</button>
        </form>
    </section>
<?php elseif ($menu === 'sandi' || $menu === 'lupa'): ?>
    <section>
        <?php if ($akun && !$akun['password_hash']): ?>
            Akun ini menggunakan Google. Kelola kata sandi melalui akun Google.
        <?php else: ?>
            <form method="post">
                <?= $csrf ?>
                <?php if ($akun): ?>
                    <label>Kata sandi saat ini
                        <input name="lama" type="password" autocomplete="current-password" required>
                    </label>
                <?php else: ?>
                    <p>Masukkan kode cadangan atau minta kode sekali pakai ke admin setelah membuktikan identitas.</p>
                    <label>Kode pemulihan
                        <input name="kode" autocomplete="one-time-code" required>
                    </label>
                <?php endif; ?>
                <label>Kata sandi baru · minimal 12 karakter
                    <input type="password" name="baru" autocomplete="new-password" minlength="12" required>
                </label>
                <label>Ulangi kata sandi
                    <input type="password" name="ulang" autocomplete="new-password" required>
                </label>
                <button name="aksi" value="sandi">Simpan kata sandi</button>
            </form>
            <?php if ($akun): ?>
                <form method="post">
                    <?= $csrf ?>
                    <label>Konfirmasi kata sandi untuk membuat kode cadangan baru
                        <input name="lama" type="password" autocomplete="current-password" required>
                    </label>
                    <button class="netral" name="aksi" value="cadangan">Ganti kode cadangan</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php elseif ($menu === 'alamat'): ?>
    <?php
    $alamat = $q('SELECT * FROM alamat_pelanggan WHERE id_pelanggan=? ORDER BY id_alamat DESC',
        [$uid])->fetch_all(MYSQLI_ASSOC);
    array_unshift($alamat, ['id_alamat'=>0]);
    ?>
    <?php foreach ($alamat as $a): ?>
        <section>
            <details>
                <summary><?= $a['id_alamat'] ? teks($a['penerima'].' · '.$a['alamat_lengkap']) : '+ Alamat baru' ?></summary>
                <form method="post">
                    <?= $csrf ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id_alamat'] ?>">
                    <div class="grid">
                        <?php foreach ($fields as $key => $label): ?>
                            <label><?= teks($label) ?>
                                <input name="<?= $key ?>" value="<?= teks($a[$key] ?? '') ?>"
                                       <?= $key === 'kelurahan' ? '' : 'required' ?>>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button name="aksi" value="alamat">Simpan alamat</button>
                    <?php if ($a['id_alamat']): ?>
                        <button class="tolak" name="aksi" value="hapus" formnovalidate>Hapus alamat</button>
                    <?php endif; ?>
                </form>
            </details>
            <?php if ($a['id_alamat']): ?>
                <a href="../checkout/?alamat=<?= (int) $a['id_alamat'] ?>">Gunakan saat checkout →</a>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php elseif ($menu === 'favorit'): ?>
    <?php $items = $q('SELECT p.* FROM favorit f JOIN produk p ON p.kode_produk=f.kode WHERE f.pelanggan=?', [$uid]); ?>
    <?php if (!$items->num_rows): ?>
        <section><a href="../#koleksi">Buka detail sepatu untuk menyimpan favorit →</a></section>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
        <section>
            <h3><?= teks($item['nm_produk']) ?></h3>
            <p><?= harga($item['harga_jual']) ?> · Stok <?= (int) $item['stok'] ?></p>
            <div class="grid">
                <form action="../" method="post">
                    <?= $csrf ?>
                    <input type="hidden" name="kode" value="<?= teks($item['kode_produk']) ?>">
                    <input type="hidden" name="qty" value="1">
                    <button name="aksi" value="tambah" <?= $item['stok'] < 1 ? 'disabled' : '' ?>>+ Keranjang</button>
                </form>
                <form method="post">
                    <?= $csrf ?>
                    <input type="hidden" name="kode" value="<?= teks($item['kode_produk']) ?>">
                    <input type="hidden" name="hapus" value="1">
                    <button class="netral" name="aksi" value="favorit">Hapus favorit</button>
                </form>
            </div>
        </section>
    <?php endforeach; ?>
<?php elseif ($menu === 'kabar'): ?>
    <?php $list = $q('SELECT * FROM pemberitahuan WHERE pelanggan=? ORDER BY id DESC LIMIT 100', [$uid]); ?>
    <?php if ($list->num_rows): ?>
        <form method="post"><?= $csrf ?><button name="aksi" value="baca">Tandai semua sudah dibaca</button></form>
    <?php else: ?>
        <section>Belum ada notifikasi baru.</section>
    <?php endif; ?>
    <?php foreach ($list as $n): ?>
        <section>
            <small><?= $n['dibaca'] ? '' : 'BARU · ' ?><?= teks($n['dibuat']) ?></small>
            <p><?= teks($n['pesan']) ?></p>
            <a href="../pembayaran/?kode=<?= rawurlencode($n['nomor']) ?>"><?= teks($n['nomor']) ?> →</a>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
