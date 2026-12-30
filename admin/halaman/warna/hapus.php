<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus'])) {

    $kd_warna = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$kd_warna || $kd_warna < 1) {

        $pesan = "ID warna tidak valid!";

    } else {

        try {

            // Mengecek penggunaan warna pada produk
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk FROM produk
                 WHERE kd_warna = ? LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $cek,
                "i",
                $kd_warna
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Warna tidak dapat dihapus karena masih digunakan oleh produk!";

            } else {

                // Menghapus data warna
                $sql = "DELETE FROM warna
                        WHERE kd_warna = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $kd_warna
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Data warna berhasil dihapus!";

                } else {

                    $pesan = "Data warna tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Data warna gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}
?>

<script>
    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/warna/tampil'
    );
</script>