<?php
$pesan = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$kd_warna = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$kd_warna || $kd_warna < 1) {

    echo '<div class="alert alert-danger m-3">
            ID warna tidak valid!
          </div>';

    return;
}

try {

    // Mengambil data warna
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM warna WHERE kd_warna = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $kd_warna);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if (!$data) {

        echo '<div class="alert alert-warning m-3">
                Data warna tidak ditemukan!
                <a href="index.php?page=halaman/warna/tampil">
                    Kembali
                </a>
              </div>';

        return;
    }

    $kodeWarna = $data['kode_warna'] ?? '-';
    $warna = $data['nm_warna'];

    // Proses update data warna
    if (isset($_POST['submit'])) {

        $warna = trim($_POST['warna'] ?? '');

        if ($warna === "") {

            $pesan = "Nama warna harus diisi!";

        } elseif (mb_strlen($warna) > 225) {

            $pesan = "Nama warna maksimal 225 karakter!";

        } else {

            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_warna FROM warna
                 WHERE nm_warna = ?
                 AND kd_warna != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $warna,
                $kd_warna
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama warna sudah tersedia!";

            } else {

                $sql = "UPDATE warna SET
                        nm_warna = ?
                        WHERE kd_warna = ?";

                $update = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $update,
                    "si",
                    $warna,
                    $kd_warna
                );

                mysqli_stmt_execute($update);

                echo "<script>
                    alert('Data warna berhasil diubah!');
                    window.location.replace(
                        'index.php?page=halaman/warna/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    if (!isset($warna)) {

        echo '<div class="alert alert-danger m-3">
                Gagal mengambil data warna!
              </div>';

        return;
    }

    $pesan = "Data warna gagal diubah!";
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Edit Warna</h1>
            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="index.php?page=halaman/warna/tampil">
                            Data Warna
                        </a>
                    </li>

                    <li class="breadcrumb-item active">
                        Edit Warna
                    </li>

                </ol>

            </div>

        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">

                <div class="card card-warning card-outline mb-4">

                    <div class="card-header">

                        <h3 class="card-title">
                            <i class="bi bi-pencil-square me-2"></i>
                            Form Edit Warna
                        </h3>

                    </div>

                    <form method="POST">

                        <div class="card-body">

                            <?php if ($pesan !== "") { ?>

                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <?= htmlspecialchars($pesan); ?>
                                </div>

                            <?php } ?>

                            <!-- Kode Warna -->
                            <div class="mb-3">

                                <label for="kode_warna"
                                       class="form-label fw-bold">
                                    Kode Warna
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-upc-scan"></i>
                                    </span>

                                    <input type="text"
                                           id="kode_warna"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeWarna); ?>"
                                           readonly>

                                </div>

                                <small class="text-muted">
                                    Kode warna tidak dapat diubah.
                                </small>

                            </div>

                            <!-- Nama Warna -->
                            <div class="mb-3">

                                <label for="warna"
                                       class="form-label fw-bold">

                                    Nama Warna
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-palette"></i>
                                    </span>

                                    <input type="text"
                                           name="warna"
                                           id="warna"
                                           class="form-control"
                                           maxlength="225"
                                           value="<?= htmlspecialchars($warna); ?>"
                                           required>

                                </div>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-warning">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan Perubahan

                            </button>

                            <a href="index.php?page=halaman/warna/tampil"
                               class="btn btn-secondary">

                                <i class="bi bi-arrow-left me-1"></i>
                                Batal

                            </a>

                        </div>

                    </form>

                </div>

            </div>
        </div>
    </div>
</div>