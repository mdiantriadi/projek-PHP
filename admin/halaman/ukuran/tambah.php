<?php
$pesan = "";
$ukuran = "";
$keterangan = "";
$kodeUkuran = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function kodeUkuranBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_ukuran), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_ukuran REGEXP '^UKR[0-9]+$'
                    THEN CAST(SUBSTRING(kode_ukuran, 4) AS UNSIGNED)
                END
            ), 0) + 1 AS nomor_baru
            FROM ukuran";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'UKR' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

try {

    $dataBaru = kodeUkuranBaru($conn);
    $kodeUkuran = $dataBaru['kode'];

    if (isset($_POST['submit'])) {

        $ukuran = trim($_POST['ukuran'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($ukuran === "" || $keterangan === "") {

            $pesan = "Semua data harus diisi!";

        } elseif (!is_numeric($ukuran) || $ukuran <= 0) {

            $pesan = "Ukuran sepatu harus berupa angka positif!";

        } else {

            // Mengecek ukuran yang sudah tersedia
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_ukuran FROM ukuran
                 WHERE nm_ukuran = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "s", $ukuran);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Ukuran sepatu sudah tersedia!";

            } else {

                for ($i = 0; $i < 3; $i++) {

                    $dataBaru = kodeUkuranBaru($conn);

                    $kd_ukuran = $dataBaru['id'];
                    $kodeUkuran = $dataBaru['kode'];

                    try {

                        $sql = "INSERT INTO ukuran
                                (kd_ukuran, kode_ukuran,
                                 nm_ukuran, keterangan)
                                VALUES (?, ?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isss",
                            $kd_ukuran,
                            $kodeUkuran,
                            $ukuran,
                            $keterangan
                        );

                        mysqli_stmt_execute($stmt);

                        echo "<script>
                            alert('Data ukuran berhasil ditambahkan!');
                            window.location.replace(
                                'index.php?page=halaman/ukuran/tampil'
                            );
                        </script>";

                        return;

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() != 1062) {
                            throw $e;
                        }

                        $pesan = "Kode ukuran sudah digunakan. Silakan coba lagi.";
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
                <h1 class="mb-0 fs-3">Tambah Ukuran</h1>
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
                        Tambah Ukuran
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
                            Form Tambah Ukuran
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
                                    Kode ukuran dibuat otomatis oleh sistem.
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
                                           placeholder="Contoh: 44"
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
                                          placeholder="Masukkan keterangan ukuran"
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