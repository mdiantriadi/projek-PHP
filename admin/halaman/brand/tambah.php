<?php
$pesan = "";
$brand = "";
$keterangan = "";
$kodeBrand = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function kodeBrandBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_brand), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_brand REGEXP '^BRD[0-9]+$'
                    THEN CAST(SUBSTRING(kode_brand, 4) AS UNSIGNED)
                END
            ), 0) + 1 AS nomor_baru
            FROM brand";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'BRD' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

try {

    $dataBaru = kodeBrandBaru($conn);
    $kodeBrand = $dataBaru['kode'];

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
                 WHERE nm_brand = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "s", $brand);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama brand sudah tersedia!";

            } else {

                for ($i = 0; $i < 3; $i++) {

                    $dataBaru = kodeBrandBaru($conn);

                    $kd_brand = $dataBaru['id'];
                    $kodeBrand = $dataBaru['kode'];

                    try {

                        $sql = "INSERT INTO brand
                                (kd_brand, kode_brand,
                                 nm_brand, keterangan)
                                VALUES (?, ?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isss",
                            $kd_brand,
                            $kodeBrand,
                            $brand,
                            $keterangan
                        );

                        mysqli_stmt_execute($stmt);

                        echo "<script>
                            alert('Data brand berhasil ditambahkan!');
                            window.location.replace(
                                'index.php?page=halaman/brand/tampil'
                            );
                        </script>";

                        return;

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() != 1062) {
                            throw $e;
                        }

                        $pesan = "Kode brand sudah digunakan. Silakan coba lagi.";
                    }
                }
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());
    $pesan = "Terjadi kesalahan database!";
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Tambah Brand</h1>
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
                        Tambah Brand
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

                <div class="card card-primary card-outline mb-4">

                    <div class="card-header">

                        <h3 class="card-title">
                            <i class="bi bi-plus-circle me-2"></i>
                            Form Tambah Brand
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
                                    Kode brand dibuat otomatis oleh sistem.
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
                                           placeholder="Masukkan nama brand"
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
                                          placeholder="Masukkan keterangan brand"
                                          required><?= htmlspecialchars($keterangan); ?></textarea>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan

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