<?php
if (!isset($bagian)) {
    exit;
}

$tautan = $pengelola ? [
    ['../admin/', 'Dashboard', 'speedometer2'],
    ['../pembayaran/?admin=1', 'Pesanan online', 'bag-check'],
    ['../layanan/?admin=1&menu=pelanggan', 'Pelanggan', 'people'],
    ['../layanan/?admin=1&menu=retur', 'Retur', 'arrow-return-left'],
    ['../layanan/?admin=1&menu=laporan', 'Penjualan', 'bar-chart-line'],
] : [
    ['../#koleksi', 'Koleksi', 'grid'],
    ['../pesanan/', 'Pesanan Saya', 'bag'],
    ['../layanan/?menu=favorit', 'Favorit', 'heart'],
    ['../layanan/?menu=kabar', 'Notifikasi', 'bell'],
    ['../akun/', 'Akun', 'person-circle'],
];
?>
<header class="kepala807">
    <nav aria-label="Menu utama">
        <a class="merek807" href="<?= $pengelola ? '../admin/' : '../' ?>">
            <i class="bi bi-shop"></i> <b>807</b> GARAGE
        </a>
        <div>
            <?php foreach ($tautan as [$url, $label, $ikon]): ?>
                <a href="<?= htmlspecialchars($url) ?>" <?= $label === $bagian ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $ikon ?>"></i> <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
