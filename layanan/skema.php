<?php
// Tambahan untuk database toko lama, tanpa mengubah isi tabel sebelumnya.
if (!isset($conn)) {
    http_response_code(403);
    exit;
}

$conn->query("CREATE TABLE IF NOT EXISTS favorit (
    pelanggan BIGINT UNSIGNED NOT NULL,
    kode VARCHAR(100) NOT NULL,
    PRIMARY KEY (pelanggan, kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS ulasan (
    pesanan BIGINT UNSIGNED NOT NULL,
    kode VARCHAR(100) NOT NULL,
    bintang TINYINT NOT NULL,
    komentar VARCHAR(500) NOT NULL,
    PRIMARY KEY (pesanan, kode),
    INDEX (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS retur_online (
    pesanan BIGINT UNSIGNED PRIMARY KEY,
    alasan VARCHAR(500) NOT NULL,
    keputusan VARCHAR(30) NOT NULL DEFAULT 'Diajukan',
    catatan VARCHAR(500),
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS pemulihan (
    pelanggan BIGINT UNSIGNED PRIMARY KEY,
    kode CHAR(64) UNIQUE NOT NULL,
    berlaku DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS pemberitahuan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan BIGINT UNSIGNED NOT NULL,
    nomor VARCHAR(40) NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    dibaca TINYINT DEFAULT 0,
    dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (pelanggan, dibaca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function kabar(mysqli $conn, $id, $teks)
{
    $conn->execute_query(
        "INSERT INTO pemberitahuan (pelanggan, nomor, pesan)
         SELECT id_pelanggan, kode_pesanan, ? FROM pesanan_online WHERE id_pesanan = ?",
        [$teks, $id]
    );
}
