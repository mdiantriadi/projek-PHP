<?php
$pesan = "";
$kategori = "";
$keterangan = "";
$kodeKategori = "";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Mengambil ID dan kode kategori berikutnya
function kodeKategoriBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_kategori), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_kategori REGEXP '^KAT[0-9]+$'
                    THEN CAST(SUBSTRING(kode_kategori, 4) AS UNSIGNED)
                END
            ), 0) + 1 AS nomor_baru
            FROM kategori";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'KAT' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

try {
    $dataBaru = kodeKategoriBaru($conn);
    $kodeKategori = $dataBaru['kode'];

    // Proses penyimpanan data
    if (isset($_POST['submit'])) {

        $kategori = trim($_POST['kategori'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($kategori === "" || $keterangan === "") {

            $pesan = "Semua data harus diisi!";

        } elseif (mb_strlen($kategori) > 225) {

            $pesan = "Nama kategori maksimal 225 karakter!";

        } else {

            // Mengecek nama kategori yang sudah tersedia
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_kategori FROM kategori
                 WHERE nm_kategori = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "s", $kategori);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama kategori sudah tersedia!";

            } else {

                // Mencoba kembali jika kode sudah dipakai
                for ($i = 0; $i < 3; $i++) {

                    $dataBaru = kodeKategoriBaru($conn);

                    $kd_kategori = $dataBaru['id'];
                    $kodeKategori = $dataBaru['kode'];

                    try {

                        $sql = "INSERT INTO kategori
                                (kd_kategori, kode_kategori,
                                 nm_kategori, keterangan)
                                VALUES (?, ?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isss",
                            $kd_kategori,
                            $kodeKategori,
                            $kategori,
                            $keterangan
                        );

                        mysqli_stmt_execute($stmt);

                        echo "<script>
                            alert('Data kategori berhasil ditambahkan!');
                            window.location.replace(
                                'index.php?page=halaman/kategori/tampil'
                            );
                        </script>";

                        return;

                    } catch (mysqli_sql_exception $e) {

                        if ($e->getCode() != 1062) {
                            throw $e;
                        }

                        $pesan = "Kode kategori sudah digunakan. Silakan coba lagi.";
                    }
                }
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    $pesan = "Terjadi kesalahan database. Silakan periksa kembali.";
    error_log($e->getMessage());
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Tambah Kategori</h1>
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
                            Tambah Kategori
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

                <div class="card card-primary card-outline mb-4">

                    <div class="card-header">

                        <h3 class="card-title">
                            <i class="bi bi-plus-circle me-2"></i>
                            Form Tambah Kategori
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

                            <!-- Kode Kategori Otomatis -->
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
                                    Kode kategori dibuat otomatis oleh sistem.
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
                                    class="btn btn-primary">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan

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