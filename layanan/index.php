<?php
define('LAYANAN', true);
require __DIR__ . '/awal.php';
$prefix = $staf ? '?admin=1&amp;menu=' : '?menu=';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= teks($links[$menu]) ?> | 807 Garage</title>
    <link rel="stylesheet" href="../pembayaran/pembayaran.css">
    <link rel="stylesheet" href="layanan.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../tampilan/tema.css?v=4">
</head>
<body class="layanan807">
<?php
$pengelola = $staf;
$bagian = $staf ? $links[$menu] : 'Akun';
require __DIR__ . '/../tampilan/navigasi.php';
?>
<main>
    <small><?= $staf ? 'ADMIN / TOKO' : '807 GARAGE / PELANGGAN' ?></small>
    <h1><?= teks($links[$menu]) ?></h1>
    <div class="tabs">
        <?php foreach ($links as $key => $label): ?>
            <a href="<?= $prefix . $key ?>" class="<?= $menu === $key ? 'aktif' : '' ?>">
                <?= teks($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($pesan): ?>
        <p role="status"><?= teks($pesan) ?></p>
    <?php endif; ?>
    <?php require __DIR__ . ($staf ? '/admin.php' : '/pembeli.php'); ?>
</main>
</body>
</html>
