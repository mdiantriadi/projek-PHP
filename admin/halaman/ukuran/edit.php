<?php
$pesan = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$kd_ukuran = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$kd_ukuran || $kd_ukuran < 1) {

    echo '<div class="alert alert-danger m-3">
            ID ukuran tidak valid!
          </div>';

    return;
}

try {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM ukuran WHERE kd_ukuran = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $kd_ukuran);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if (!$data) {

        echo '<div class="alert alert-warning m-3">
                Data ukuran tidak ditemukan!
                <a href="index.php?page=halaman/ukuran/tampil">
                    Kembali
                </a>
              </div>';

        return;
    }

    $kodeUkuran = $data['kode_ukuran'] ?? '-';
    $ukuran = $data['nm_ukuran'];
    $keterangan = $data['keterangan'];

    if (isset($_POST['submit'])) {

        $ukuran = trim($_POST['ukuran'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($ukuran === "" || $keterangan === "") {

            $pesan = "Semua data harus diisi!";

        } elseif (!is_numeric($ukuran) || $ukuran <= 0) {

            $pesan = "Ukuran sepatu harus berupa angka positif!";

        } else {

            // Mengecek ukuran duplikat
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_ukuran FROM ukuran
                 WHERE nm_ukuran = ?
                 AND kd_ukuran != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $ukuran,
                $kd_ukuran
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Ukuran sepatu sudah tersedia!";

            } else {

                $sql = "UPDATE ukuran SET
                        nm_ukuran = ?,
                        keterangan = ?
                        WHERE kd_ukuran = ?";

                $update = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $update,
                    "ssi",
                    $ukuran,
                    $keterangan,
                    $kd_ukuran
                );

                mysqli_stmt_execute($update);

                echo "<script>
                    alert('Data ukuran berhasil diubah!');
                    window.location.replace(
                        'index.php?page=halaman/ukuran/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    if (!isset($ukuran)) {

        echo '<div class="alert alert-danger m-3">
                Gagal mengambil data ukuran!
              </div>';

        return;
    }

    $pesan = "Data ukuran gagal diubah!";
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Edit Ukuran</h1>
            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="index.php?page=halaman/ukuran/tampil">
                            Data Ukuran
                        </a>
                    </li>

                    <li class="breadcrumb-item active">
                        Edit Ukuran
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
                            Form Edit Ukuran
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

                            <!-- Kode Ukuran -->
                            <div class="mb-3">

                                <label for="kode_ukuran"
                                       class="form-label fw-bold">
                                    Kode Ukuran
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-upc-scan"></i>
                                    </span>

                                    <input type="text"
                                           id="kode_ukuran"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeUkuran); ?>"
                                           readonly>

                                </div>

                                <small class="text-muted">
                                    Kode ukuran tidak dapat diubah.
                                </small>

                            </div>

                            <!-- Ukuran Sepatu -->
                            <div class="mb-3">

                                <label for="ukuran"
                                       class="form-label fw-bold">

                                    Ukuran Sepatu
                                    <span class="text-danger">*</span>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        EU
                                    </span>

                                    <input type="number"
                                           name="ukuran"
                                           id="ukuran"
                                           class="form-control"
                                           min="1"
                                           step="0.5"
                                           value="<?= htmlspecialchars($ukuran); ?>"
                                           required>

                                </div>

                            </div>

                            <!-- Keterangan -->
                            <div class="mb-3">

                                <label for="keterangan"
                                       class="form-label fw-bold">

                                    Keterangan
                                    <span class="text-danger">*</span>

                                </label>

                                <textarea name="keterangan"
                                          id="keterangan"
                                          class="form-control"
                                          rows="4"
                                          required><?= htmlspecialchars($keterangan); ?></textarea>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-warning">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan Perubahan

                            </button>

                            <a href="index.php?page=halaman/ukuran/tampil"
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