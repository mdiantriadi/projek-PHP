<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus'])) {

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {

        $pesan = "ID produk tidak valid!";

    } else {

        try {

            // Memeriksa riwayat transaksi
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk
                 FROM detail_pembayaran
                 WHERE kd_produk = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "i", $id);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            // Memeriksa keranjang belanja
            $cekKeranjang = mysqli_prepare(
                $conn,
                "SELECT kd_produk
                 FROM keranjang_belanja
                 WHERE kd_produk = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $cekKeranjang,
                "i",
                $id
            );

            mysqli_stmt_execute($cekKeranjang);
            mysqli_stmt_store_result($cekKeranjang);

            // Memeriksa riwayat stok
            $cekStok = mysqli_prepare(
                $conn,
                "SELECT kd_barang
                 FROM stok_produk
                 WHERE kd_barang = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($cekStok, "i", $id);
            mysqli_stmt_execute($cekStok);
            mysqli_stmt_store_result($cekStok);

            // Produk dengan riwayat online masih dibutuhkan saat pembatalan.
            $online = $conn->execute_query(
                "SELECT 1
                 FROM detail_pesanan_online d
                 JOIN produk p ON p.kode_produk = d.kode_produk
                 WHERE p.kd_produk = ?
                 LIMIT 1",
                [$id]
            );

            if ($online->num_rows > 0) {
                $pesan = "Produk memiliki riwayat pesanan online!";
            } elseif (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Produk tidak dapat dihapus karena memiliki riwayat transaksi!";

            } elseif (mysqli_stmt_num_rows($cekKeranjang) > 0) {

                $pesan = "Produk masih berada dalam keranjang belanja!";

            } elseif (mysqli_stmt_num_rows($cekStok) > 0) {

                $pesan = "Produk memiliki riwayat stok!";

            } else {

                $sql = "DELETE FROM produk
                        WHERE kd_produk = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $id
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Produk berhasil dihapus!";

                } else {

                    $pesan = "Produk tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Produk gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}

?>

<script>

    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/produk/tampil'
    );

</script>
