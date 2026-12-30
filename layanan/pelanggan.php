<?php
if (!defined('LAYANAN') || !$staf) {
    exit;
}

$kata = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
$filter = in_array($_GET['status'] ?? null, ['Aktif', 'Nonaktif'], true) ? $_GET['status'] : '';
$pola = '%' . $kata . '%';
$ringkas = $q("SELECT COUNT(*) AS jumlah, SUM(status='Aktif') AS aktif FROM pelanggan")->fetch_assoc();
$rows = $q("SELECT id_pelanggan, nama_lengkap, email, no_hp, status, password_hash IS NOT NULL AS sandi
            FROM pelanggan WHERE (nama_lengkap LIKE ? OR email LIKE ? OR no_hp LIKE ?)
            AND (?='' OR status=?) ORDER BY id_pelanggan DESC", [$pola, $pola, $pola, $filter, $filter]);
?>
<div class="metrik807">
    <?php foreach ([
        ['people', 'Total pelanggan', $ringkas['jumlah']],
        ['person-check', 'Akun aktif', $ringkas['aktif']],
        ['person-dash', 'Nonaktif', $ringkas['jumlah'] - $ringkas['aktif']]
    ] as [$ikon, $label, $nilai]): ?>
        <div>
            <i class="bi bi-<?= $ikon ?>"></i>
            <?= $label ?>
            <strong><?= (int) $nilai ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<section class="direktori">
    <form method="get" class="pencarian">
        <input type="hidden" name="admin" value="1">
        <input type="hidden" name="menu" value="pelanggan">
        <input name="cari" type="search" aria-label="Cari pelanggan" value="<?= teks($kata) ?>"
               placeholder="Cari nama, email atau nomor HP">
        <select name="status" aria-label="Status akun">
            <option value="">Semua status</option>
            <?php foreach (['Aktif','Nonaktif'] as $pilih): ?>
                <option <?= $filter === $pilih ? 'selected' : '' ?>><?= $pilih ?></option>
            <?php endforeach; ?>
        </select>
        <button><i class="bi bi-search"></i> Cari</button>
        <a href="?admin=1&amp;menu=pelanggan">Atur ulang</a>
    </form>
    <p><?= $rows->num_rows ?> pelanggan ditemukan</p>
    <div class="baris807 judul807">
        <span>Pelanggan</span><span>Kontak</span><span>Status</span><span>Pengelolaan</span>
    </div>
    <?php foreach ($rows as $row): ?>
        <?php $aktif = $row['status'] === 'Aktif'; ?>
        <div class="baris807">
            <div class="orang807">
                <span><?= teks(mb_strtoupper(mb_substr($row['nama_lengkap'], 0, 1))) ?></span>
                <div><strong><?= teks($row['nama_lengkap']) ?></strong><p>#<?= (int) $row['id_pelanggan'] ?></p></div>
            </div>
            <div><?= teks($row['email'] ?? $row['no_hp']) ?></div>
            <div><span class="label807 <?= $aktif ? 'aktif807' : '' ?>">● <?= teks($row['status']) ?></span></div>
            <details>
                <summary>Kelola akun</summary>
                <form method="post">
                    <?= $csrf ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id_pelanggan'] ?>">
                    <button class="netral" name="aksi" value="status"
                            onclick="return confirm('Ubah status akun pelanggan ini?')">
                        <?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> akun
                    </button>
                </form>
                <?php if ($row['sandi'] && $aktif): ?>
                    <form method="post">
                        <?= $csrf ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id_pelanggan'] ?>">
                        <label><input type="checkbox" name="cek" value="ya" required>
                            Identitas pemilik sudah saya verifikasi langsung.
                        </label>
                        <button name="aksi" value="reset">Kode pemulihan 15 menit</button>
                    </form>
                <?php endif; ?>
            </details>
        </div>
    <?php endforeach; ?>
</section>
