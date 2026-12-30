<?php
$pesan = "";
$warna = "";
$kodeWarna = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Membuat kode warna otomatis
function kodeWarnaBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_warna), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_warna REGEXP '^WRN[0-9]+$'
                    THEN CAST(SUBSTRING(kode_warna, 4) AS UNSIGNED)
                END
            ), 0) + 1 AS nomor_baru
            FROM warna";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'WRN' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

try {

    $dataBaru = kodeWarnaBaru($conn);
    $kodeWarna = $dataBaru['kode'];

    if (isset($_POST['submit'])) {

        $warna = trim($_POST['warna'] ?? '');

        if ($warna === "") {

            $pesan = "Nama warna harus diisi!";

        } elseif (mb_strlen($warna) > 225) {

            $pesan = "Nama warna maksimal 225 karakter!";

        } else {

            // Mengecek nama warna yang sama
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_warna FROM warna
                 WHERE nm_warna = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "s", $warna);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama warna sudah tersedia!";

            } else {

                for ($i = 0; $i < 3; $i++) {

                    $dataBaru = kodeWarnaBaru($conn);

                    $kd_warna = $dataBaru['id'];
                    $kodeWarna = $dataBaru['kode'];

                    try {

                        $sql = "INSERT INTO warna
                                (kd_warna, kode_warna, nm_warna)
                                VALUES (?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        mysqli_stmt_bind_param(
                            $stmt,
                            "iss",
                            $kd_warna,
                            $kodeWarna,
                            $warna
                        );

                        mysqli_stmt_execute($stmt);

                        echo "<script>
                            alert('Data warna berhasil ditambahkan!');
                            window.location.replace(
                                'index.php?page=halaman/warna/tampil'
                            );
                        </script>";

                        return;

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() != 1062) {
                            throw $e;
                        }

                        $pesan = "Kode warna sudah digunakan. Silakan coba lagi.";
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
                <h1 class="mb-0 fs-3">Tambah Warna</h1>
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
                        Tambah Warna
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
                            Form Tambah Warna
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
                                    Kode warna dibuat otomatis oleh sistem.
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
                                           placeholder="Contoh: Merah, Biru, Hitam"
                                           maxlength="225"
                                           value="<?= htmlspecialchars($warna); ?>"
                                           required>

                                </div>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan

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