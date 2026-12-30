<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$modeEdit = $modeEdit ?? false;
$pesan = "";

$kodeDistributor = "";
$nama = "";
$alamat = "";
$telepon = "";
$email = "";
$sales = "";
$hpSales = "";

$judul = $modeEdit ? "Edit Distributor" : "Tambah Distributor";

$warnaCard = $modeEdit ? "warning" : "primary";

$ikon = $modeEdit ? "pencil-square" : "plus-circle";

// Membuat kode distributor otomatis
function kodeDistributorBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_distributor), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_distributor REGEXP '^DST[0-9]+$'
                    THEN CAST(
                        SUBSTRING(kode_distributor, 4)
                        AS UNSIGNED
                    )
                END
            ), 0) + 1 AS nomor_baru
            FROM distributor";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'DST' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

try {

    // Jika halaman edit
    if ($modeEdit) {

        $id = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {

            echo '<div class="alert alert-danger m-3">
                    ID distributor tidak valid!
                  </div>';

            return;
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM distributor
             WHERE kd_distributor = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($hasil);

        if (!$data) {

            echo '<div class="alert alert-warning m-3">
                    Data distributor tidak ditemukan!
                  </div>';

            return;
        }

        $kodeDistributor = $data['kode_distributor'] ?? '-';
        $nama = $data['nm_distributor'];
        $alamat = $data['alamat'];
        $telepon = $data['no_telp'];
        $email = $data['email'];
        $sales = $data['nm_sales'];
        $hpSales = $data['hp_sales'];

    } else {

        // Jika halaman tambah
        $dataBaru = kodeDistributorBaru($conn);

        $kodeDistributor = $dataBaru['kode'];
        $id = 0;
    }

    // Proses simpan data
    if (isset($_POST['submit'])) {

        $nama = trim($_POST['nm_distributor'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $telepon = trim($_POST['no_telp'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $sales = trim($_POST['nm_sales'] ?? '');
        $hpSales = trim($_POST['hp_sales'] ?? '');

        // Validasi data
        if (
            $nama === "" ||
            $alamat === "" ||
            $telepon === "" ||
            $email === "" ||
            $sales === "" ||
            $hpSales === ""
        ) {

            $pesan = "Semua data harus diisi!";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $pesan = "Format email tidak valid!";

        } elseif (!preg_match('/^[0-9]{8,13}$/', $telepon)) {

            $pesan = "Nomor telepon harus terdiri dari 8 sampai 13 angka!";

        } elseif (!preg_match('/^[0-9]{8,15}$/', $hpSales)) {

            $pesan = "Nomor HP sales harus terdiri dari 8 sampai 15 angka!";

        } elseif (
            mb_strlen($nama) > 225 ||
            mb_strlen($sales) > 225 ||
            mb_strlen($email) > 225
        ) {

            $pesan = "Nama atau email terlalu panjang!";

        } else {

            // Mengecek distributor duplikat
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_distributor
                 FROM distributor
                 WHERE nm_distributor = ?
                 AND kd_distributor != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $nama,
                $id
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Nama distributor sudah tersedia!";

            } else {

                if ($modeEdit) {

                    // Update distributor
                    $sql = "UPDATE distributor SET
                            nm_distributor = ?,
                            alamat = ?,
                            no_telp = ?,
                            email = ?,
                            nm_sales = ?,
                            hp_sales = ?
                            WHERE kd_distributor = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssi",
                        $nama,
                        $alamat,
                        $telepon,
                        $email,
                        $sales,
                        $hpSales,
                        $id
                    );

                    mysqli_stmt_execute($stmt);

                    $sukses = "Data distributor berhasil diubah!";

                } else {

                    // Tambah distributor
                    $dataBaru = kodeDistributorBaru($conn);

                    $idBaru = $dataBaru['id'];
                    $kodeDistributor = $dataBaru['kode'];

                    $sql = "INSERT INTO distributor
                            (
                                kd_distributor,
                                kode_distributor,
                                nm_distributor,
                                alamat,
                                no_telp,
                                email,
                                nm_sales,
                                hp_sales
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "isssssss",
                        $idBaru,
                        $kodeDistributor,
                        $nama,
                        $alamat,
                        $telepon,
                        $email,
                        $sales,
                        $hpSales
                    );

                    mysqli_stmt_execute($stmt);

                    $sukses = "Data distributor berhasil ditambahkan!";
                }

                echo "<script>
                    alert(" . json_encode($sukses) . ");
                    window.location.replace(
                        'index.php?page=halaman/distributor/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    if ($e->getCode() == 1062) {

        $pesan = "Kode distributor sudah digunakan. Silakan coba lagi.";

    } else {

        $pesan = "Terjadi kesalahan database. Periksa struktur tabel distributor.";
    }
}
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">

                <h1 class="mb-0 fs-3">
                    <?= $judul; ?>
                </h1>

            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">

                        <a href="index.php?page=halaman/distributor/tampil">
                            Data Distributor
                        </a>

                    </li>

                    <li class="breadcrumb-item active">
                        <?= $judul; ?>
                    </li>

                </ol>

            </div>

        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">

            <div class="col-lg-10">

                <div class="card card-<?= $warnaCard; ?> card-outline mb-4">

                    <div class="card-header">

                        <h3 class="card-title">

                            <i class="bi bi-<?= $ikon; ?> me-2"></i>

                            Form <?= $judul; ?>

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

                            <h5 class="fw-bold text-primary mb-3">

                                <i class="bi bi-building me-2"></i>
                                Informasi Distributor

                            </h5>

                            <div class="row">

                                <!-- Kode Distributor -->
                                <div class="col-md-4 mb-3">

                                    <label for="kode_distributor"
                                           class="form-label fw-bold">

                                        Kode Distributor

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-upc-scan"></i>
                                        </span>

                                        <input type="text"
                                               id="kode_distributor"
                                               class="form-control bg-body-secondary"
                                               value="<?= htmlspecialchars($kodeDistributor); ?>"
                                               readonly>

                                    </div>

                                    <small class="text-muted">
                                        Kode otomatis dari sistem.
                                    </small>

                                </div>

                                <!-- Nama Distributor -->
                                <div class="col-md-8 mb-3">

                                    <label for="nm_distributor"
                                           class="form-label fw-bold">

                                        Nama Distributor
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-truck"></i>
                                        </span>

                                        <input type="text"
                                               name="nm_distributor"
                                               id="nm_distributor"
                                               class="form-control"
                                               placeholder="Masukkan nama distributor"
                                               maxlength="225"
                                               value="<?= htmlspecialchars($nama); ?>"
                                               required>

                                    </div>

                                </div>

                            </div>

                            <!-- Alamat -->
                            <div class="mb-3">

                                <label for="alamat"
                                       class="form-label fw-bold">

                                    Alamat Distributor
                                    <span class="text-danger">*</span>

                                </label>

                                <textarea name="alamat"
                                          id="alamat"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Masukkan alamat lengkap distributor"
                                          required><?= htmlspecialchars($alamat); ?></textarea>

                            </div>

                            <div class="row">

                                <!-- Nomor Telepon -->
                                <div class="col-md-6 mb-3">

                                    <label for="no_telp"
                                           class="form-label fw-bold">

                                        Nomor Telepon
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-telephone"></i>
                                        </span>

                                        <input type="tel"
                                               name="no_telp"
                                               id="no_telp"
                                               class="form-control"
                                               placeholder="08xxxxxxxxxx"
                                               maxlength="13"
                                               pattern="[0-9]{8,13}"
                                               value="<?= htmlspecialchars($telepon); ?>"
                                               required>

                                    </div>

                                </div>

                                <!-- Email -->
                                <div class="col-md-6 mb-3">

                                    <label for="email"
                                           class="form-label fw-bold">

                                        Email Distributor
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-envelope"></i>
                                        </span>

                                        <input type="email"
                                               name="email"
                                               id="email"
                                               class="form-control"
                                               placeholder="distributor@example.com"
                                               maxlength="225"
                                               value="<?= htmlspecialchars($email); ?>"
                                               required>

                                    </div>

                                </div>

                            </div>

                            <hr>

                            <h5 class="fw-bold text-primary mb-3">

                                <i class="bi bi-person-badge me-2"></i>
                                Informasi Sales

                            </h5>

                            <div class="row">

                                <!-- Nama Sales -->
                                <div class="col-md-6 mb-3">

                                    <label for="nm_sales"
                                           class="form-label fw-bold">

                                        Nama Sales
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-person"></i>
                                        </span>

                                        <input type="text"
                                               name="nm_sales"
                                               id="nm_sales"
                                               class="form-control"
                                               placeholder="Masukkan nama sales"
                                               maxlength="225"
                                               value="<?= htmlspecialchars($sales); ?>"
                                               required>

                                    </div>

                                </div>

                                <!-- HP Sales -->
                                <div class="col-md-6 mb-3">

                                    <label for="hp_sales"
                                           class="form-label fw-bold">

                                        Nomor HP Sales
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            <i class="bi bi-whatsapp"></i>
                                        </span>

                                        <input type="tel"
                                               name="hp_sales"
                                               id="hp_sales"
                                               class="form-control"
                                               placeholder="08xxxxxxxxxx"
                                               maxlength="15"
                                               pattern="[0-9]{8,15}"
                                               value="<?= htmlspecialchars($hpSales); ?>"
                                               required>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-<?= $warnaCard; ?>">

                                <i class="bi bi-floppy me-1"></i>

                                <?= $modeEdit ? 'Simpan Perubahan' : 'Simpan'; ?>

                            </button>

                            <a href="index.php?page=halaman/distributor/tampil"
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