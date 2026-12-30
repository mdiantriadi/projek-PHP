<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus'])) {

    $kd_distributor = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$kd_distributor || $kd_distributor < 1) {

        $pesan = "ID distributor tidak valid!";

    } else {

        try {

            // Mengecek distributor yang digunakan produk
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk FROM produk
                 WHERE kd_distributor = ? LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $cek,
                "i",
                $kd_distributor
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Distributor tidak dapat dihapus karena masih digunakan oleh produk!";

            } else {

                // Menghapus distributor
                $sql = "DELETE FROM distributor
                        WHERE kd_distributor = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $kd_distributor
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Data distributor berhasil dihapus!";

                } else {

                    $pesan = "Data distributor tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Data distributor gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}
?>

<script>
    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/distributor/tampil'
    );
</script>