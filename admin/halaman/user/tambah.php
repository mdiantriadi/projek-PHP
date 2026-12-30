<?php

require_once __DIR__ . "/../../auth.php";

if ($_SESSION['level'] !== 'Admin') {
    exit("Akses ditolak!");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$modeEdit = $modeEdit ?? false;

$pesan = "";
$id = 0;
$nama = "";
$username = "";
$email = "";
$telepon = "";
$alamat = "";
$level = "Kasir";
$status = "Aktif";
$akunSendiri = false;

$judul = $modeEdit ? "Edit Pengguna" : "Tambah Pengguna";
$warnaCard = $modeEdit ? "warning" : "primary";

try {

    // Mengambil data lama saat edit
    if ($modeEdit) {

        $id = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {

            echo '<div class="alert alert-danger m-3">
                    ID pengguna tidak valid!
                  </div>';

            return;
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT kd_user, nama_lengkap, username,
                    email, no_telp, alamat, level, status, password
             FROM `user`
             WHERE kd_user = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $data = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        if (!$data) {

            echo '<div class="alert alert-danger m-3">
                    Pengguna tidak ditemukan!
                  </div>';

            return;
        }

        $nama = $data['nama_lengkap'] ?? '';
        $username = $data['username'];
        $email = $data['email'];
        $telepon = $data['no_telp'];
        $alamat = $data['alamat'];
        $level = $data['level'] ?? 'Kasir';
        $status = $data['status'];

        $akunSendiri = $id == $_SESSION['kd_user'];
    }

    // Proses penyimpanan
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $token = $_POST['token'] ?? '';

        $nama = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telepon = trim($_POST['no_telp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi'] ?? '';

        $level = $_POST['level'] ?? '';
        $status = $_POST['status'] ?? '';

        // Mencegah admin menonaktifkan akun sendiri
        if ($akunSendiri) {

            $level = 'Admin';
            $status = 'Aktif';
        }

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {

            $pesan = "Permintaan tidak valid!";

        } elseif ($nama === "" || $username === "") {

            $pesan = "Nama lengkap dan username wajib diisi!";

        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {

            $pesan = "Username harus terdiri dari 3-50 karakter tanpa spasi!";

        } elseif (mb_strlen($nama) > 100) {

            $pesan = "Nama lengkap maksimal 100 karakter!";

        } elseif (
            $email !== "" &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $pesan = "Format email tidak valid!";

        } elseif (
            $telepon !== "" &&
            !preg_match('/^[0-9]{8,13}$/', $telepon)
        ) {

            $pesan = "Nomor telepon harus terdiri dari 8-13 angka!";

        } elseif (!in_array($level, ['Admin', 'Kasir'], true)) {

            $pesan = "Level pengguna tidak valid!";

        } elseif (!in_array($status, ['Aktif', 'Nonaktif'], true)) {

            $pesan = "Status pengguna tidak valid!";

        } elseif (!$modeEdit && $password === "") {

            $pesan = "Password wajib diisi!";

        } elseif (
            $password !== "" &&
            (strlen($password) < 12 || strlen($password) > 72)
        ) {

            $pesan = "Password harus sepanjang 12-72 byte!";

        } elseif ($password !== $konfirmasi) {

            $pesan = "Konfirmasi password tidak sesuai!";

        } elseif (
            $modeEdit &&
            $status === 'Aktif' &&
            $password === "" &&
            password_get_info($data['password'])['algo'] === null
        ) {

            $pesan = "Silakan buat password baru untuk mengaktifkan akun lama.";

        } else {

            // Mengecek username
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_user FROM `user`
                 WHERE username = ?
                 AND kd_user != ?"
            );

            mysqli_stmt_bind_param(
                $cek,
                "si",
                $username,
                $id
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Username sudah digunakan!";

            } else {

                if ($modeEdit) {

                    // Update pengguna
                    $hash = $password !== ""
                        ? password_hash($password, PASSWORD_DEFAULT)
                        : $data['password'];

                    $sql = "UPDATE `user` SET
                            nama_lengkap = ?,
                            username = ?,
                            email = ?,
                            no_telp = ?,
                            alamat = ?,
                            level = ?,
                            status = ?,
                            password = ?
                            WHERE kd_user = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssssi",
                        $nama,
                        $username,
                        $email,
                        $telepon,
                        $alamat,
                        $level,
                        $status,
                        $hash,
                        $id
                    );

                    mysqli_stmt_execute($stmt);

                    $sukses = "Data pengguna berhasil diubah!";

                } else {

                    // Menambahkan pengguna baru
                    $hasil = mysqli_fetch_assoc(
                        mysqli_query(
                            $conn,
                            "SELECT COALESCE(MAX(kd_user), 0) + 1
                             AS id_baru FROM `user`"
                        )
                    );

                    $idBaru = (int) $hasil['id_baru'];

                    $hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $sql = "INSERT INTO `user`
                            (
                                kd_user,
                                nama_lengkap,
                                username,
                                password,
                                email,
                                no_telp,
                                alamat,
                                level,
                                status,
                                foto_ktp,
                                nik
                            )
                            VALUES (
                                ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ''
                            )";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "issssssss",
                        $idBaru,
                        $nama,
                        $username,
                        $hash,
                        $email,
                        $telepon,
                        $alamat,
                        $level,
                        $status
                    );

                    mysqli_stmt_execute($stmt);

                    $sukses = "Pengguna berhasil ditambahkan!";
                }

                echo "<script>
                    alert(" . json_encode($sukses) . ");
                    window.location.replace(
                        'index.php?page=halaman/user/tampil'
                    );
                </script>";

                return;
            }
        }
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $pesan = "Gagal menyimpan data pengguna. Periksa database.";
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

                        <a href="index.php?page=halaman/user/tampil">
                            Data Pengguna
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

        <form method="POST">

            <input type="hidden"
                   name="token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

            <?php if ($pesan !== "") { ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    <?= htmlspecialchars($pesan); ?>

                </div>

            <?php } ?>

            <div class="row">

                <!-- Informasi Pengguna -->
                <div class="col-lg-7">

                    <div class="card card-<?= $warnaCard; ?> card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-person-badge me-2"></i>
                                Informasi Pengguna

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Nama Lengkap
                                </label>

                                <input type="text"
                                       name="nama_lengkap"
                                       class="form-control"
                                       maxlength="100"
                                       placeholder="Masukkan nama lengkap"
                                       value="<?= htmlspecialchars($nama); ?>"
                                       required>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Username
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-person"></i>
                                    </span>

                                    <input type="text"
                                           name="username"
                                           class="form-control"
                                           minlength="3"
                                           maxlength="50"
                                           placeholder="Masukkan username"
                                           value="<?= htmlspecialchars($username); ?>"
                                           required>

                                </div>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Email
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-envelope"></i>
                                    </span>

                                    <input type="email"
                                           name="email"
                                           class="form-control"
                                           maxlength="225"
                                           placeholder="Email pengguna"
                                           value="<?= htmlspecialchars($email); ?>">

                                </div>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Nomor Telepon
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        <i class="bi bi-telephone"></i>
                                    </span>

                                    <input type="tel"
                                           name="no_telp"
                                           class="form-control"
                                           maxlength="13"
                                           placeholder="08xxxxxxxxxx"
                                           value="<?= htmlspecialchars($telepon); ?>">

                                </div>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Alamat
                                </label>

                                <textarea name="alamat"
                                          class="form-control"
                                          rows="4"
                                          placeholder="Masukkan alamat"><?= htmlspecialchars($alamat); ?></textarea>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Hak Akses -->
                <div class="col-lg-5">

                    <div class="card card-success card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-shield-lock me-2"></i>
                                Keamanan dan Hak Akses

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Level Pengguna
                                </label>

                                <select name="level"
                                        class="form-select"
                                        <?= $akunSendiri ? 'disabled' : ''; ?>>

                                    <option value="Admin"
                                        <?= $level === 'Admin'
                                            ? 'selected' : ''; ?>>

                                        Admin

                                    </option>

                                    <option value="Kasir"
                                        <?= $level === 'Kasir'
                                            ? 'selected' : ''; ?>>

                                        Kasir

                                    </option>

                                </select>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Status Akun
                                </label>

                                <select name="status"
                                        class="form-select"
                                        <?= $akunSendiri ? 'disabled' : ''; ?>>

                                    <option value="Aktif"
                                        <?= $status === 'Aktif'
                                            ? 'selected' : ''; ?>>

                                        Aktif

                                    </option>

                                    <option value="Nonaktif"
                                        <?= $status === 'Nonaktif'
                                            ? 'selected' : ''; ?>>

                                        Nonaktif

                                    </option>

                                </select>

                            </div>

                            <hr>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Password
                                </label>

                                <input type="password"
                                       name="password"
                                       class="form-control"
                                       placeholder="Masukkan password"
                                       autocomplete="new-password"
                                       minlength="12"
                                       <?= !$modeEdit ? 'required' : ''; ?>>

                                <small class="text-secondary">
                                    Minimal 12 karakter.
                                </small>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Konfirmasi Password
                                </label>

                                <input type="password"
                                       name="konfirmasi"
                                       class="form-control"
                                       placeholder="Ulangi password"
                                       autocomplete="new-password"
                                       <?= !$modeEdit ? 'required' : ''; ?>>

                            </div>

                            <?php if ($modeEdit) { ?>

                                <div class="alert alert-info">

                                    Kosongkan password jika tidak ingin
                                    mengganti password yang sudah ada.

                                </div>

                            <?php } ?>

                        </div>

                    </div>

                    <div class="card mb-4">

                        <div class="card-body">

                            <button type="submit"
                                    class="btn btn-<?= $warnaCard; ?> w-100 mb-2">

                                <i class="bi bi-floppy me-2"></i>

                                <?= $modeEdit
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Pengguna'; ?>

                            </button>

                            <a href="index.php?page=halaman/user/tampil"
                               class="btn btn-secondary w-100">

                                <i class="bi bi-arrow-left me-2"></i>
                                Batal

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </form>

    </div>
</div>