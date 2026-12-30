<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = filter_input(
        INPUT_POST,
        'id',
        FILTER_VALIDATE_INT
    );

    $token = $_POST['token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $pesan = "Permintaan tidak valid!";

    } elseif (!$id || $id < 1) {

        $pesan = "ID pengguna tidak valid!";

    } elseif ($id == $_SESSION['kd_user']) {

        $pesan = "Anda tidak dapat menghapus akun sendiri!";

    } else {

        try {

            // Memeriksa keterkaitan dengan keranjang
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_user
                 FROM keranjang_belanja
                 WHERE kd_user = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "i", $id);

            mysqli_stmt_execute($cek);

            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Pengguna masih memiliki data keranjang. Nonaktifkan akun jika diperlukan.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM `user`
                     WHERE kd_user = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $id
                );

                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) > 0) {

                    $pesan = "Pengguna berhasil dihapus!";

                } else {

                    $pesan = "Pengguna tidak ditemukan!";
                }
            }

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());

            $pesan = "Pengguna gagal dihapus karena masih terhubung dengan data lain!";
        }
    }

} else {

    $pesan = "Permintaan tidak valid!";
}

?>

<script>

    alert(<?= json_encode($pesan); ?>);

    window.location.replace(
        'index.php?page=halaman/user/tampil'
    );

</script>