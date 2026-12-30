<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus'])) {

    $kd_ukuran = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$kd_ukuran || $kd_ukuran < 1) {

        $pesan = "ID ukuran tidak valid!";

    } else {

        try {

            // Mengecek ukuran yang digunakan produk
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk FROM produk
                 WHERE kd_ukuran = ? LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $cek,
                "i",
                $kd_ukuran
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Ukuran tidak dapat dihapus karena masih digunakan oleh produk!";

            } else {

                // Menghapus ukuran
                $sql = "DELETE FROM ukuran
                        WHERE kd_ukuran = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $kd_ukuran
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Data ukuran berhasil dihapus!";

                } else {

                    $pesan = "Data ukuran tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Data ukuran gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}
?>

<script>
    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/ukuran/tampil'
    );
</script>