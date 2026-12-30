<?php
$pesan = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Mengambil ID kategori dari URL
$kd_kategori = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Validasi ID kategori
if (!$kd_kategori || $kd_kategori < 1) {
    echo '<div class="alert alert-danger m-3">
            ID kategori tidak valid!
          </div>';
    return;
}

try {

    // Mengambil data kategori berdasarkan ID
    $query = "SELECT * FROM kategori WHERE kd_kategori = ?";

    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "i", $kd_kategori);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $data = mysqli_fetch_assoc($result);

    // Mengecek apakah data tersedia
    if (!$data) {
        echo '<div class="alert alert-warning m-3">
                Data kategori tidak ditemukan!
                <a href="index.php?page=halaman/kategori/tampil">
                    Kembali
                </a>
              </div>';
        return;
    }

    // Mengambil data lama
    $kodeKategori = $data['kode_kategori'] ?? '-';
    $kategori = $data['nm_kategori'];
    $keterangan = $data['keterangan'];

    // Proses update kategori
    if (isset($_POST['submit'])) {

        $kategori = trim($_POST['kategori'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($kategori === "" || $keterangan === "") {

            $pesan = "Semua data harus diisi!";

        } elseif (mb_strlen($kategori) > 225) {

            $pesan = "Nama kategori maksimal 225 karakter!";

        } else {

            // Mengecek nama kategori yang sama
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_kategori FROM kategori
                 WHERE nm_kategori = ?
                 AND kd_kategori != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $kategori,
                $kd_kategori
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama kategori sudah digunakan!";

            } else {

                // Update data kategori
                $sql = "UPDATE kategori SET
                        nm_kategori = ?,
                        keterangan = ?
                        WHERE kd_kategori = ?";

                $update = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $update,
                    "ssi",
                    $kategori,
                    $keterangan,
                    $kd_kategori
                );

                mysqli_stmt_execute($update);

                echo "<script>
                    alert('Data kategori berhasil diubah!');
                    window.location.replace(
                        'index.php?page=halaman/kategori/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    if (!isset($kategori)) {
        echo '<div class="alert alert-danger m-3">
                Gagal mengambil data kategori!
              </div>';
        return;
    }

    $pesan = "Data kategori gagal diubah!";
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Edit Kategori</h1>
            </div>

            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">

                        <li class="breadcrumb-item">
                            <a href="index.php">Home</a>
                        </li>

                        <li class="breadcrumb-item">
                            <a href="index.php?page=halaman/kategori/tampil">
                                Data Kategori
                            </a>
                        </li>

                        <li class="breadcrumb-item active">
                            Edit Kategori
                        </li>

                    </ol>
                </nav>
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
                            Form Edit Kategori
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

                            <!-- Kode Kategori -->
                            <div class="mb-3">

                                <label for="kode_kategori"
                                       class="form-label fw-bold">
                                    Kode Kategori
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-upc-scan"></i>
                                    </span>

                                    <input type="text"
                                           id="kode_kategori"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeKategori); ?>"
                                           readonly>

                                </div>

                                <small class="text-muted">
                                    Kode kategori tidak dapat diubah.
                                </small>

                            </div>

                            <!-- Nama Kategori -->
                            <div class="mb-3">

                                <label for="kategori"
                                       class="form-label fw-bold">
                                    Nama Kategori
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-tags"></i>
                                    </span>

                                    <input type="text"
                                           name="kategori"
                                           id="kategori"
                                           class="form-control"
                                           placeholder="Masukkan nama kategori"
                                           maxlength="225"
                                           value="<?= htmlspecialchars($kategori); ?>"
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
                                          placeholder="Masukkan keterangan kategori"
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

                            <a href="index.php?page=halaman/kategori/tampil"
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