<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['hapus'])) {

    $kd_brand = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$kd_brand || $kd_brand < 1) {

        $pesan = "ID brand tidak valid!";

    } else {

        try {

            // Mengecek penggunaan brand pada produk
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk FROM produk
                 WHERE kd_brand = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "i", $kd_brand);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Brand tidak dapat dihapus karena masih digunakan oleh produk!";

            } else {

                $sql = "DELETE FROM brand WHERE kd_brand = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $kd_brand
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Data brand berhasil dihapus!";

                } else {

                    $pesan = "Data brand tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Data brand gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}
?>

<script>
    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/brand/tampil'
    );
</script>