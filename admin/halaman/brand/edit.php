<?php
$pesan = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$kd_brand = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$kd_brand || $kd_brand < 1) {

    echo '<div class="alert alert-danger m-3">
            ID brand tidak valid!
          </div>';

    return;
}

try {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM brand WHERE kd_brand = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $kd_brand);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if (!$data) {

        echo '<div class="alert alert-warning m-3">
                Data brand tidak ditemukan!
                <a href="index.php?page=halaman/brand/tampil">
                    Kembali
                </a>
              </div>';

        return;
    }

    $kodeBrand = $data['kode_brand'] ?? '-';
    $brand = $data['nm_brand'];
    $keterangan = $data['keterangan'];

    if (isset($_POST['submit'])) {

        $brand = trim($_POST['brand'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($brand === "" || $keterangan === "") {

            $pesan = "Semua data harus diisi!";

        } elseif (mb_strlen($brand) > 225) {

            $pesan = "Nama brand maksimal 225 karakter!";

        } else {

            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_brand FROM brand
                 WHERE nm_brand = ?
                 AND kd_brand != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $brand,
                $kd_brand
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama brand sudah digunakan!";

            } else {

                $sql = "UPDATE brand SET
                        nm_brand = ?,
                        keterangan = ?
                        WHERE kd_brand = ?";

                $update = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $update,
                    "ssi",
                    $brand,
                    $keterangan,
                    $kd_brand
                );

                mysqli_stmt_execute($update);

                echo "<script>
                    alert('Data brand berhasil diubah!');
                    window.location.replace(
                        'index.php?page=halaman/brand/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    if (!isset($brand)) {

        echo '<div class="alert alert-danger m-3">
                Gagal mengambil data brand!
              </div>';

        return;
    }

    $pesan = "Data brand gagal diubah!";
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Edit Brand</h1>
            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="index.php?page=halaman/brand/tampil">
                            Data Brand
                        </a>
                    </li>

                    <li class="breadcrumb-item active">
                        Edit Brand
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
                            Form Edit Brand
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

                            <div class="mb-3">

                                <label for="kode_brand"
                                       class="form-label fw-bold">
                                    Kode Brand
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-upc-scan"></i>
                                    </span>

                                    <input type="text"
                                           id="kode_brand"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeBrand); ?>"
                                           readonly>

                                </div>

                                <small class="text-muted">
                                    Kode brand tidak dapat diubah.
                                </small>

                            </div>

                            <div class="mb-3">

                                <label for="brand"
                                       class="form-label fw-bold">
                                    Nama Brand
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-award"></i>
                                    </span>

                                    <input type="text"
                                           name="brand"
                                           id="brand"
                                           class="form-control"
                                           maxlength="225"
                                           value="<?= htmlspecialchars($brand); ?>"
                                           required>

                                </div>

                            </div>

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

                            <a href="index.php?page=halaman/brand/tampil"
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