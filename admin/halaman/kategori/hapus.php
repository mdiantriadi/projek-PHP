<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $kd_kategori = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$kd_kategori || $kd_kategori < 1) {

        $pesan = "ID kategori tidak valid!";

    } else {

        try {

            // Mengecek apakah kategori digunakan oleh produk
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk FROM produk
                 WHERE kd_kategori = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "i", $kd_kategori);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Kategori tidak dapat dihapus karena masih digunakan oleh produk!";

            } else {

                // Menghapus data kategori
                $sql = "DELETE FROM kategori
                        WHERE kd_kategori = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $kd_kategori
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Data kategori berhasil dihapus!";

                } else {

                    $pesan = "Data kategori tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Data kategori gagal dihapus!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}
?>

<script>
    alert(<?= json_encode($pesan); ?>);
    window.location.replace(
        'index.php?page=halaman/kategori/tampil'
    );
</script>