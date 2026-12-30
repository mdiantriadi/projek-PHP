<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = 'C:/xampp/htdocs/2TI02';
require $root . '/admin/koneksi.php';
$conn->set_charset('utf8mb4');

function nilai(string $sql, array $params = []): mixed
{
    global $conn;
    return $conn->execute_query($sql, $params)->fetch_row()[0] ?? null;
}

function referensi(string $tabel, string $nama): int
{
    global $conn;
    $id = nilai("SELECT kd_$tabel FROM $tabel WHERE nm_$tabel = ?", [$nama]);
    if ($id !== null) {
        return (int) $id;
    }

    if (!in_array($tabel, ['brand', 'warna'], true)) {
        throw new RuntimeException("Referensi $tabel belum ada: $nama");
    }

    $prefix = $tabel === 'brand' ? 'BRD' : 'WRN';
    $id = 1 + nilai("SELECT MAX(kd_$tabel) FROM $tabel");
    $no = 1 + nilai("SELECT MAX(CAST(SUBSTRING(kode_$tabel, 4) AS UNSIGNED))
                     FROM $tabel WHERE kode_$tabel REGEXP '^{$prefix}[0-9]+$'");
    $kode = sprintf('%s%03d', $prefix, $no);
    $sql = $tabel === 'brand'
        ? "INSERT INTO brand (kd_brand, kode_brand, nm_brand, keterangan)
           VALUES (?, ?, ?, 'Katalog simulasi 807 Garage')"
        : 'INSERT INTO warna (kd_warna, kode_warna, nm_warna) VALUES (?, ?, ?)';
    $conn->execute_query($sql, [$id, $kode, $nama]);
    return $id;
}

$items = json_decode(file_get_contents(__DIR__ . '/produk.json'), true, 512, JSON_THROW_ON_ERROR);
$folder = $root . '/admin/uploads/produk/';
if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
    exit("Folder foto tidak dapat dibuat.\n");
}

if (nilai("SELECT GET_LOCK('807_import', 5)") != 1) {
    exit("Pemasangan lain sedang berjalan.\n");
}

$conn->begin_transaction();
try {
    $distributor = nilai('SELECT kd_distributor FROM distributor WHERE kd_distributor = 10');
    if (!$distributor) {
        throw new RuntimeException('Distributor 10 belum tersedia. Periksa data distributor.');
    }

    $produk = (int) nilai('SELECT MAX(kd_produk) FROM produk');
    $foto = (int) nilai('SELECT MAX(kd_foto) FROM foto');
    $nomor = (int) nilai("SELECT MAX(CAST(SUBSTRING(kode_produk, 4) AS UNSIGNED))
                          FROM produk WHERE kode_produk REGEXP '^PRD[0-9]+$'");
    $baru = 0;
    foreach ($items as $item) {
        $file = $item['foto'];
        if (!preg_match('/^807-[a-f0-9]{16}\.(jpg|png|webp)$/D', $file)) {
            throw new RuntimeException('Nama file foto tidak valid.');
        }

        $asal = __DIR__ . '/foto/' . $file;
        $tujuan = $folder . $file;
        if (hash_file('sha256', $asal) !== $item['sha256']
            || (!file_exists($tujuan) && !copy($asal, $tujuan))
            || hash_file('sha256', $tujuan) !== $item['sha256']) {
            throw new RuntimeException("Periksa foto $file");
        }

        if (nilai('SELECT 1 FROM produk p JOIN foto f ON p.kd_foto = f.kd_foto
                   WHERE f.nm_foto = ? OR p.nm_produk = ? LIMIT 1', [$file, $item['nama']])) {
            continue;
        }

        $conn->execute_query(
            'INSERT INTO foto (kd_foto, nm_foto, path) VALUES (?, ?, ?)',
            [++$foto, $file, 'uploads/produk/' . $file]
        );
        $conn->execute_query(
            'INSERT INTO produk (
                kd_produk, kode_produk, kd_ukuran, kd_brand, kd_kategori, kd_warna,
                kd_foto, kd_distributor, nm_produk, harga_jual, harga_beli, deskripsi, stok
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                ++$produk,
                sprintf('PRD%03d', ++$nomor),
                referensi('ukuran', (string) $item['ukuran']),
                referensi('brand', $item['brand']),
                referensi('kategori', $item['kategori']),
                referensi('warna', $item['warna']),
                $foto,
                $distributor,
                $item['nama'],
                $item['jual'],
                $item['beli'],
                $item['kategori'] . ' • ' . $item['warna'] . ' • EU ' . $item['ukuran']
                    . '. Harga, ukuran dan stok simulasi.',
                $item['stok'],
            ]
        );
        ++$baru;
    }
    $conn->commit();
    echo "Produk baru: $baru. Dilewati: " . (count($items) - $baru) . PHP_EOL;
} catch (Throwable $e) {
    $conn->rollback();
    fwrite(STDERR, "Impor dibatalkan: {$e->getMessage()}\n");
    exit(1);
}
