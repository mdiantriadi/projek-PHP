<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$modeEdit = $modeEdit ?? false;
$pesan = "";

$judul = $modeEdit ? "Edit Produk" : "Tambah Produk";
$warnaCard = $modeEdit ? "warning" : "primary";

$id = 0;
$kodeProduk = "";
$nama = "";
$brand = "";
$kategori = "";
$ukuran = "";
$warna = "";
$distributor = "";
$hargaBeli = "";
$hargaJual = "";
$stok = "";
$deskripsi = "";
$fotoLama = "";
$idFoto = 0;

// Mengambil data master
$dataBrand = tampilData(
    "SELECT * FROM brand ORDER BY nm_brand ASC"
);

$dataKategori = tampilData(
    "SELECT * FROM kategori ORDER BY nm_kategori ASC"
);

$dataUkuran = tampilData(
    "SELECT * FROM ukuran ORDER BY nm_ukuran ASC"
);

$dataWarna = tampilData(
    "SELECT * FROM warna ORDER BY nm_warna ASC"
);

$dataDistributor = tampilData(
    "SELECT * FROM distributor ORDER BY nm_distributor ASC"
);

// Membuat kode produk otomatis
function kodeProdukBaru($conn)
{
    $sql = "SELECT
            COALESCE(MAX(kd_produk), 0) + 1 AS id_baru,
            COALESCE(MAX(
                CASE
                    WHEN kode_produk REGEXP '^PRD[0-9]+$'
                    THEN CAST(
                        SUBSTRING(kode_produk, 4)
                        AS UNSIGNED
                    )
                END
            ), 0) + 1 AS nomor_baru
            FROM produk";

    $hasil = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($hasil);

    return [
        'id' => (int) $data['id_baru'],
        'kode' => 'PRD' . str_pad(
            $data['nomor_baru'],
            3,
            '0',
            STR_PAD_LEFT
        )
    ];
}

// Lokasi folder upload
$folderUpload = __DIR__ . "/../../uploads/produk/";

$fileBaru = null;
$transaksiAktif = false;

try {

    // Mengambil data lama ketika edit
    if ($modeEdit) {

        $id = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {

            echo '<div class="alert alert-danger m-3">
                    ID produk tidak valid!
                  </div>';

            return;
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.*, f.path AS foto_produk
             FROM produk p
             LEFT JOIN foto f
             ON p.kd_foto = f.kd_foto
             WHERE p.kd_produk = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($hasil);

        if (!$data) {

            echo '<div class="alert alert-danger m-3">
                    Produk tidak ditemukan!
                  </div>';

            return;
        }

        $kodeProduk = $data['kode_produk'] ?? '-';
        $nama = $data['nm_produk'];
        $brand = $data['kd_brand'];
        $kategori = $data['kd_kategori'];
        $ukuran = $data['kd_ukuran'];
        $warna = $data['kd_warna'];
        $distributor = $data['kd_distributor'];
        $hargaBeli = $data['harga_beli'];
        $hargaJual = $data['harga_jual'];
        $stok = $data['stok'];
        $deskripsi = $data['deskripsi'];
        $idFoto = $data['kd_foto'];
        $fotoLama = basename($data['foto_produk'] ?? '');

    } else {

        $dataBaru = kodeProdukBaru($conn);
        $kodeProduk = $dataBaru['kode'];
    }

    // Proses penyimpanan
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $nama = trim($_POST['nm_produk'] ?? '');

        $brand = (int) ($_POST['kd_brand'] ?? 0);
        $kategori = (int) ($_POST['kd_kategori'] ?? 0);
        $ukuran = (int) ($_POST['kd_ukuran'] ?? 0);
        $warna = (int) ($_POST['kd_warna'] ?? 0);
        $distributor = (int) ($_POST['kd_distributor'] ?? 0);

        $hargaBeli = $_POST['harga_beli'] ?? '';
        $hargaJual = $_POST['harga_jual'] ?? '';
        $stok = $_POST['stok'] ?? '';

        $deskripsi = trim($_POST['deskripsi'] ?? '');

        $upload = $_FILES['foto'] ?? null;

        $adaFotoBaru = $upload
            && $upload['error'] !== UPLOAD_ERR_NO_FILE;

        // Validasi form
        if (
            $nama === "" ||
            $brand <= 0 ||
            $kategori <= 0 ||
            $ukuran <= 0 ||
            $warna <= 0 ||
            $distributor <= 0 ||
            $deskripsi === ""
        ) {

            $pesan = "Semua data produk harus diisi!";

        } elseif (mb_strlen($nama) > 225) {

            $pesan = "Nama produk maksimal 225 karakter!";

        } elseif (
            !is_numeric($hargaBeli) ||
            !is_numeric($hargaJual) ||
            $hargaBeli < 0 ||
            $hargaJual < 0
        ) {

            $pesan = "Harga produk tidak valid!";

        } elseif (
            filter_var($stok, FILTER_VALIDATE_INT) === false ||
            $stok < 0
        ) {

            $pesan = "Stok harus berupa bilangan bulat positif atau nol!";

        } elseif (!$modeEdit && !$adaFotoBaru) {

            $pesan = "Silakan upload foto produk!";

        } else {

            $hargaBeli = (float) $hargaBeli;
            $hargaJual = (float) $hargaJual;
            $stok = (int) $stok;

            // Validasi foto
            if ($adaFotoBaru) {

                if ($upload['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        "Upload foto gagal. Periksa ukuran file!"
                    );
                }

                if ($upload['size'] > 2 * 1024 * 1024) {
                    throw new RuntimeException(
                        "Ukuran foto maksimal 2 MB!"
                    );
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mime = $finfo->file($upload['tmp_name']);

                $format = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    !isset($format[$mime]) ||
                    !@getimagesize($upload['tmp_name'])
                ) {
                    throw new RuntimeException(
                        "Format foto harus JPG, PNG, atau WEBP!"
                    );
                }

                if (!is_dir($folderUpload)) {

                    if (!mkdir($folderUpload, 0755, true)
                        && !is_dir($folderUpload)) {

                        throw new RuntimeException(
                            "Folder upload gagal dibuat!"
                        );
                    }
                }

                $namaFile = bin2hex(random_bytes(16))
                    . "." . $format[$mime];

                $tujuan = $folderUpload . $namaFile;

                if (!move_uploaded_file(
                    $upload['tmp_name'],
                    $tujuan
                )) {

                    throw new RuntimeException(
                        "Foto gagal disimpan!"
                    );
                }

                $fileBaru = $tujuan;
            }

            // Memulai transaksi database
            mysqli_begin_transaction($conn);
            $transaksiAktif = true;

            // Simpan informasi foto baru
            if ($adaFotoBaru) {

                $hasilFoto = mysqli_query(
                    $conn,
                    "SELECT COALESCE(MAX(kd_foto), 0) + 1
                     AS id_baru FROM foto"
                );

                $dataFoto = mysqli_fetch_assoc($hasilFoto);

                $idFoto = (int) $dataFoto['id_baru'];

                $pathFoto = "uploads/produk/" . $namaFile;

                $stmtFoto = mysqli_prepare(
                    $conn,
                    "INSERT INTO foto
                    (kd_foto, nm_foto, path)
                    VALUES (?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtFoto,
                    "iss",
                    $idFoto,
                    $namaFile,
                    $pathFoto
                );

                mysqli_stmt_execute($stmtFoto);
            }

            // Proses edit produk
            if ($modeEdit) {

                $sql = "UPDATE produk SET
                        kd_ukuran = ?,
                        kd_brand = ?,
                        kd_kategori = ?,
                        kd_warna = ?,
                        kd_foto = ?,
                        kd_distributor = ?,
                        nm_produk = ?,
                        harga_jual = ?,
                        harga_beli = ?,
                        deskripsi = ?,
                        stok = ?
                        WHERE kd_produk = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "iiiiiisddsii",
                    $ukuran,
                    $brand,
                    $kategori,
                    $warna,
                    $idFoto,
                    $distributor,
                    $nama,
                    $hargaJual,
                    $hargaBeli,
                    $deskripsi,
                    $stok,
                    $id
                );

                mysqli_stmt_execute($stmt);

                $sukses = "Data produk berhasil diubah!";

            } else {

                // Proses tambah produk
                $dataBaru = kodeProdukBaru($conn);

                $idBaru = $dataBaru['id'];
                $kodeProduk = $dataBaru['kode'];

                $sql = "INSERT INTO produk
                        (
                            kd_produk,
                            kode_produk,
                            kd_ukuran,
                            kd_brand,
                            kd_kategori,
                            kd_warna,
                            kd_foto,
                            kd_distributor,
                            nm_produk,
                            harga_jual,
                            harga_beli,
                            deskripsi,
                            stok
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "isiiiiiisddsi",
                    $idBaru,
                    $kodeProduk,
                    $ukuran,
                    $brand,
                    $kategori,
                    $warna,
                    $idFoto,
                    $distributor,
                    $nama,
                    $hargaJual,
                    $hargaBeli,
                    $deskripsi,
                    $stok
                );

                mysqli_stmt_execute($stmt);

                $sukses = "Data produk berhasil ditambahkan!";
            }

            mysqli_commit($conn);

            $transaksiAktif = false;

            echo "<script>
                alert(" . json_encode($sukses) . ");
                window.location.replace(
                    'index.php?page=halaman/produk/tampil'
                );
            </script>";

            return;
        }
    }

} catch (Throwable $e) {

    if ($transaksiAktif) {
        mysqli_rollback($conn);
    }

    // Membersihkan foto baru jika penyimpanan gagal
    if ($fileBaru !== null && is_file($fileBaru)) {
        unlink($fileBaru);
    }

    error_log($e->getMessage());

    if ($e instanceof mysqli_sql_exception) {

        $pesan = "Gagal menyimpan data produk. Periksa database dan coba kembali.";

    } elseif ($e instanceof RuntimeException) {

        $pesan = $e->getMessage();

    } else {

        $pesan = "Terjadi kesalahan saat memproses produk.";
    }
}

// Fungsi membuat pilihan dropdown
function pilihanProduk($data, $kolomId, $kolomNama, $terpilih)
{
    foreach ($data as $row) {

        $selected = ((string) $row[$kolomId] === (string) $terpilih)
            ? 'selected'
            : '';

        echo '<option value="' .
            (int) $row[$kolomId] .
            '" ' . $selected . '>' .
            htmlspecialchars($row[$kolomNama]) .
            '</option>';
    }
}

?>

<!-- Header Halaman -->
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
                        <a href="index.php?page=halaman/produk/tampil">
                            Data Produk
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

        <form method="POST" enctype="multipart/form-data">

            <?php if ($pesan !== "") { ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    <?= htmlspecialchars($pesan); ?>

                </div>

            <?php } ?>

            <div class="row">

                <!-- Informasi Produk -->
                <div class="col-lg-8">

                    <div class="card card-<?= $warnaCard; ?> card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-box-seam me-2"></i>
                                Informasi Produk

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="row">

                                <!-- Kode Produk -->
                                <div class="col-md-4 mb-3">

                                    <label class="form-label fw-bold">
                                        Kode Produk
                                    </label>

                                    <input type="text"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeProduk); ?>"
                                           readonly>

                                </div>

                                <!-- Nama Produk -->
                                <div class="col-md-8 mb-3">

                                    <label class="form-label fw-bold">
                                        Nama Produk
                                    </label>

                                    <input type="text"
                                           name="nm_produk"
                                           class="form-control"
                                           placeholder="Masukkan nama produk"
                                           maxlength="225"
                                           value="<?= htmlspecialchars($nama); ?>"
                                           required>

                                </div>

                            </div>

                            <div class="row">

                                <!-- Brand -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Brand
                                    </label>

                                    <select name="kd_brand"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            Pilih Brand
                                        </option>

                                        <?php
                                        pilihanProduk(
                                            $dataBrand,
                                            'kd_brand',
                                            'nm_brand',
                                            $brand
                                        );
                                        ?>

                                    </select>

                                </div>

                                <!-- Kategori -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Kategori
                                    </label>

                                    <select name="kd_kategori"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            Pilih Kategori
                                        </option>

                                        <?php
                                        pilihanProduk(
                                            $dataKategori,
                                            'kd_kategori',
                                            'nm_kategori',
                                            $kategori
                                        );
                                        ?>

                                    </select>

                                </div>

                            </div>

                            <div class="row">

                                <!-- Ukuran -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Ukuran Sepatu
                                    </label>

                                    <select name="kd_ukuran"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            Pilih Ukuran
                                        </option>

                                        <?php
                                        pilihanProduk(
                                            $dataUkuran,
                                            'kd_ukuran',
                                            'nm_ukuran',
                                            $ukuran
                                        );
                                        ?>

                                    </select>

                                </div>

                                <!-- Warna -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Warna
                                    </label>

                                    <select name="kd_warna"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            Pilih Warna
                                        </option>

                                        <?php
                                        pilihanProduk(
                                            $dataWarna,
                                            'kd_warna',
                                            'nm_warna',
                                            $warna
                                        );
                                        ?>

                                    </select>

                                </div>

                            </div>

                            <!-- Distributor -->
                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Distributor
                                </label>

                                <select name="kd_distributor"
                                        class="form-select"
                                        required>

                                    <option value="">
                                        Pilih Distributor
                                    </option>

                                    <?php
                                    pilihanProduk(
                                        $dataDistributor,
                                        'kd_distributor',
                                        'nm_distributor',
                                        $distributor
                                    );
                                    ?>

                                </select>

                            </div>

                            <!-- Deskripsi -->
                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Deskripsi Produk
                                </label>

                                <textarea name="deskripsi"
                                          class="form-control"
                                          rows="5"
                                          placeholder="Masukkan deskripsi produk"
                                          required><?= htmlspecialchars($deskripsi); ?></textarea>

                            </div>

                        </div>

                    </div>

                    <!-- Harga dan Stok -->
                    <div class="card card-success card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-cash-stack me-2"></i>
                                Harga dan Stok

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Harga Beli
                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            Rp
                                        </span>

                                        <input type="number"
                                               name="harga_beli"
                                               id="harga_beli"
                                               class="form-control"
                                               min="0"
                                               step="1"
                                               placeholder="0"
                                               value="<?= htmlspecialchars((string) $hargaBeli); ?>"
                                               required>

                                    </div>

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Harga Jual
                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text">
                                            Rp
                                        </span>

                                        <input type="number"
                                               name="harga_jual"
                                               id="harga_jual"
                                               class="form-control"
                                               min="0"
                                               step="1"
                                               placeholder="0"
                                               value="<?= htmlspecialchars((string) $hargaJual); ?>"
                                               required>

                                    </div>

                                </div>

                            </div>

                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Stok Produk
                                    </label>

                                    <div class="input-group">

                                        <input type="number"
                                               name="stok"
                                               class="form-control"
                                               min="0"
                                               placeholder="0"
                                               value="<?= htmlspecialchars((string) $stok); ?>"
                                               required>

                                        <span class="input-group-text">
                                            Pasang
                                        </span>

                                    </div>

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Margin per Pasang
                                    </label>

                                    <input type="text"
                                           id="keuntungan"
                                           class="form-control fw-bold bg-body-secondary"
                                           readonly>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Upload Foto -->
                <div class="col-lg-4">

                    <div class="card card-primary card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-image me-2"></i>
                                Foto Produk

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="border rounded text-center
                                        bg-body-secondary mb-3 p-3">

                                <?php
                                $adaFotoLama = $fotoLama !== ''
                                    && is_file($folderUpload . $fotoLama);
                                ?>

                                <img id="previewFoto"
                                     class="img-fluid rounded"
                                     alt="Preview Foto Produk"
                                     <?php if ($adaFotoLama) { ?>
                                         src="uploads/produk/<?= htmlspecialchars($fotoLama); ?>"
                                     <?php } ?>
                                     style="
                                        width:100%;
                                        height:240px;
                                        object-fit:contain;
                                        display:<?= $adaFotoLama ? 'block' : 'none'; ?>;
                                     ">

                                <div id="placeholderFoto"
                                     style="display:<?= $adaFotoLama ? 'none' : 'block'; ?>;">

                                    <i class="bi bi-cloud-arrow-up
                                              display-1 text-secondary"></i>

                                    <p class="text-secondary mt-3">
                                        Preview Foto Produk
                                    </p>

                                </div>

                            </div>

                            <label class="form-label fw-bold">
                                Pilih Foto Produk
                            </label>

                            <input type="file"
                                   name="foto"
                                   id="foto"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   <?= $modeEdit ? '' : 'required'; ?>>

                            <small class="text-muted d-block mt-2">
                                Format JPG, PNG, WEBP.
                                Maksimal 2 MB.
                            </small>

                            <?php if ($modeEdit) { ?>

                                <small class="text-primary d-block mt-2">
                                    Kosongkan jika tidak ingin mengganti foto.
                                </small>

                            <?php } ?>

                        </div>

                    </div>

                    <!-- Tombol Simpan -->
                    <div class="card mb-4">

                        <div class="card-body">

                            <button type="submit"
                                    name="submit"
                                    class="btn btn-<?= $warnaCard; ?> w-100 mb-2">

                                <i class="bi bi-floppy me-2"></i>

                                <?= $modeEdit
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Produk'; ?>

                            </button>

                            <a href="index.php?page=halaman/produk/tampil"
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

<!-- JavaScript Preview Foto -->
<script>

const inputFoto = document.getElementById('foto');
const previewFoto = document.getElementById('previewFoto');
const placeholderFoto = document.getElementById('placeholderFoto');

const fotoAwal = previewFoto.getAttribute('src');

function resetPreview() {

    if (fotoAwal) {

        previewFoto.src = fotoAwal;
        previewFoto.style.display = 'block';
        placeholderFoto.style.display = 'none';

    } else {

        previewFoto.removeAttribute('src');
        previewFoto.style.display = 'none';
        placeholderFoto.style.display = 'block';

    }
}

inputFoto.addEventListener('change', function () {

    const file = this.files[0];

    if (!file) {
        resetPreview();
        return;
    }

    if (file.size > 2 * 1024 * 1024) {

        alert('Ukuran foto maksimal 2 MB!');

        this.value = '';
        resetPreview();
        return;

    }

    const reader = new FileReader();

    reader.onload = function (event) {

        previewFoto.src = event.target.result;

        previewFoto.style.display = 'block';

        placeholderFoto.style.display = 'none';

    };

    reader.readAsDataURL(file);

});

</script>

<!-- JavaScript Menghitung Margin -->
<script>

const inputBeli = document.getElementById('harga_beli');
const inputJual = document.getElementById('harga_jual');
const hasilMargin = document.getElementById('keuntungan');

function hitungKeuntungan() {

    const beli = Number(inputBeli.value) || 0;

    const jual = Number(inputJual.value) || 0;

    const margin = jual - beli;

    hasilMargin.value = 'Rp ' + margin.toLocaleString('id-ID');

    hasilMargin.classList.remove(
        'text-success',
        'text-danger'
    );

    if (margin >= 0) {

        hasilMargin.classList.add('text-success');

    } else {

        hasilMargin.classList.add('text-danger');

    }

}

inputBeli.addEventListener('input', hitungKeuntungan);

inputJual.addEventListener('input', hitungKeuntungan);

hitungKeuntungan();

</script>
<style>

/* =====================================
   807 GARAGE - PRODUCT FORM
===================================== */

.garage-product-form {
    --pf-text: var(--garage-text, #191e2d);
    --pf-muted: var(--garage-muted, #778197);
    --pf-card: var(--garage-card, #ffffff);
    --pf-border: var(--garage-border, #e7ebf3);
    --pf-bg: var(--garage-bg, #f4f6fa);
}

/* HEADER */

.pf-heading h1 {
    font-size: 28px !important;
    font-weight: 800 !important;
    letter-spacing: -1px;
}

.pf-subtitle {
    color: var(--garage-muted, #778197);
    font-size: 13px;
    margin-top: 7px;
    margin-bottom: 0;
}

/* CARD */

.garage-product-form .card {
    background: var(--pf-card) !important;
    border: 1px solid var(--pf-border) !important;
    border-radius: 23px !important;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(27,39,65,.05) !important;
}

.garage-product-form .card-header {
    display: flex;
    align-items: center;
    background: transparent !important;
    padding: 22px 25px !important;
    border-bottom: 1px solid var(--pf-border) !important;
}

.garage-product-form .card-title {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--pf-text);
    font-size: 17px !important;
    font-weight: 800 !important;
    letter-spacing: -.4px;
    margin: 0;
}

.garage-product-form .card-title i {
    width: 44px;
    height: 44px;
    display: inline-grid;
    place-items: center;
    flex-shrink: 0;
    border-radius: 14px;
    background: #dfeaff;
    color: #2454d8;
    font-size: 21px;
    margin: 0 !important;
}

.garage-product-form .card-success .card-title i {
    background: #d8f7eb;
    color: #00835d;
}

.garage-product-form .col-lg-4 .card-title i {
    background: #eee2ff;
    color: #7839ca;
}

.garage-product-form .card-body {
    padding: 25px !important;
}

/* LABEL */

.garage-product-form .form-label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
    font-weight: 700 !important;
    color: var(--pf-text);
    margin-bottom: 9px;
}

.pf-required {
    color: #e63252;
    font-size: 14px;
}

/* INPUT */

.garage-product-form .form-control,
.garage-product-form .form-select {
    min-height: 49px;
    padding: 13px 16px;
    background-color: var(--pf-bg) !important;
    color: var(--pf-text) !important;
    border: 1.5px solid var(--pf-border) !important;
    border-radius: 14px !important;
    font-size: 13px;
    font-weight: 500;
    box-shadow: none !important;
    transition: all .2s ease;
}

.garage-product-form .form-select {
    padding-right: 40px;
    cursor: pointer;
}

.garage-product-form .form-control::placeholder {
    color: #929db2;
    font-weight: 400;
}

.garage-product-form .form-control:hover,
.garage-product-form .form-select:hover {
    border-color: #c6cedd !important;
}

.garage-product-form .form-control:focus,
.garage-product-form .form-select:focus {
    background-color: var(--pf-card) !important;
    border-color: #ffd43b !important;
    box-shadow: 0 0 0 4px rgba(255,212,59,.18) !important;
}

.garage-product-form textarea.form-control {
    min-height: 135px;
    resize: vertical;
    line-height: 1.8;
}

.garage-product-form .form-control[readonly] {
    background: #e8efff !important;
    color: #2454d8 !important;
    font-weight: 700;
}

/* INPUT GROUP */

.garage-product-form .input-group {
    flex-wrap: nowrap;
}

.garage-product-form .input-group-text {
    background: var(--pf-bg) !important;
    border: 1.5px solid var(--pf-border) !important;
    color: var(--pf-muted) !important;
    font-size: 13px;
    font-weight: 700;
    padding: 12px 16px;
}

.garage-product-form .input-group > .input-group-text:first-child {
    border-radius: 14px 0 0 14px !important;
    border-right: none !important;
}

.garage-product-form .input-group > .input-group-text:last-child {
    border-radius: 0 14px 14px 0 !important;
    border-left: none !important;
}

.garage-product-form .input-group > .form-control:last-child {
    border-radius: 0 14px 14px 0 !important;
}

.garage-product-form .input-group > .form-control:first-child {
    border-radius: 14px 0 0 14px !important;
}

.garage-product-form #keuntungan.text-success {
    background: #d8f7eb !important;
    color: #00835d !important;
    border-color: #d8f7eb !important;
}

.garage-product-form #keuntungan.text-danger {
    background: #ffe2e8 !important;
    color: #cc2446 !important;
    border-color: #ffe2e8 !important;
}

/* UPLOAD FOTO */

.pf-upload {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 250px;
    padding: 20px !important;
    border: 2px dashed #cbd5e1 !important;
    border-radius: 20px !important;
    background: var(--pf-bg) !important;
    cursor: pointer;
    overflow: hidden;
    transition: all .25s ease;
}

.pf-upload:hover,
.pf-upload.dragging {
    border-color: #ffd43b !important;
    background: rgba(255,212,59,.08) !important;
}

.pf-upload:focus-visible {
    outline: 3px solid #ffd43b;
    outline-offset: 3px;
}

.pf-upload #previewFoto {
    width: 100% !important;
    height: 240px !important;
    object-fit: contain !important;
    border-radius: 15px !important;
    transition: transform .25s ease;
}

.pf-upload:hover #previewFoto {
    transform: scale(1.04);
}

.pf-upload-icon {
    width: 72px;
    height: 72px;
    display: grid;
    place-items: center;
    border-radius: 22px;
    margin: 0 auto 18px;
    background: #fff2bf;
    color: #996000;
    font-size: 34px;
}

.pf-upload-title {
    color: var(--pf-text);
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 7px;
}

.pf-upload-description {
    color: var(--pf-muted);
    font-size: 12px;
    line-height: 1.7;
}

.pf-upload-format {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 7px;
    margin-top: 15px;
}

.pf-upload-format span {
    background: var(--pf-card);
    color: var(--pf-muted);
    padding: 6px 10px;
    border: 1px solid var(--pf-border);
    border-radius: 8px;
    font-size: 10px;
    font-weight: 700;
}

.garage-product-form input[type="file"] {
    padding: 0 !important;
    overflow: hidden;
    line-height: 47px;
    cursor: pointer;
}

.garage-product-form input[type="file"]::file-selector-button {
    height: 47px;
    margin: 0 12px 0 0 !important;
    padding: 0 16px !important;
    background: #ffd43b !important;
    color: #111318 !important;
    border: none !important;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.pf-file-info {
    display: none;
    align-items: center;
    gap: 9px;
    padding: 12px 14px;
    margin-top: 14px;
    border-radius: 12px;
    background: #d8f7eb;
    color: #007d57;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.pf-file-info.show {
    display: flex;
}

.pf-file-info.error {
    background: #ffe2e8;
    color: #cc2446;
}

/* LIVE PREVIEW PRODUK */

.pf-preview {
    position: relative;
    overflow: hidden;
    margin-bottom: 24px;
    padding: 24px;
    border-radius: 23px;
    background:
        radial-gradient(
            circle at 85% 20%,
            rgba(255,212,59,.12),
            transparent 45%
        ),
        linear-gradient(
            135deg,
            #111318,
            #1b202a,
            #303746
        );
    box-shadow: 0 10px 30px rgba(20,25,35,.12);
}

.pf-preview::before {
    content: "807";
    position: absolute;
    right: 5px;
    bottom: -25px;
    transform: skew(-10deg);
    color: rgba(255,255,255,.04);
    font-size: 125px;
    font-weight: 900;
    letter-spacing: -9px;
    pointer-events: none;
}

.pf-preview-content {
    position: relative;
    z-index: 1;
}

.pf-preview-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 22px;
}

.pf-preview-brand {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -.5px;
    color: #ffffff;
}

.pf-preview-brand span,
.pf-preview-brand i {
    color: #ffd43b;
}

.pf-preview-live {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 30px;
    background: rgba(255,212,59,.12);
    color: #ffd43b;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .7px;
}

.pf-live-dot {
    width: 6px;
    height: 6px;
    background: #ffd43b;
    border-radius: 50%;
}

.pf-preview-category {
    color: #b7c0d0;
    font-size: 12px;
    margin-bottom: 8px;
}

.pf-preview-name {
    color: #ffffff;
    font-size: 21px;
    font-weight: 800;
    letter-spacing: -.6px;
    line-height: 1.5;
    margin-bottom: 15px;
    overflow-wrap: anywhere;
}

.pf-preview-spec {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
}

.pf-spec {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 10px;
    padding: 8px 11px;
    color: #d3d9e4;
    font-size: 11px;
    font-weight: 600;
}

.pf-preview-price-label {
    font-size: 12px;
    color: #b7c0d0;
    margin-bottom: 5px;
}

.pf-preview-price {
    font-size: 27px;
    color: #ffd43b;
    font-weight: 800;
    letter-spacing: -.8px;
    overflow-wrap: anywhere;
}

.pf-preview-stock {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 17px;
    margin-top: 18px;
    border-top: 1px solid rgba(255,255,255,.15);
    color: #c4ccda;
    font-size: 12px;
}

.pf-preview-stock strong {
    color: #ffffff;
    font-size: 14px;
}

/* KALKULATOR KEUNTUNGAN */

.pf-finance {
    margin-top: 22px;
    border-top: 1px dashed var(--pf-border);
    padding-top: 22px;
}

.pf-finance-title {
    display: flex;
    align-items: center;
    gap: 9px;
    color: var(--pf-text);
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 17px;
}

.pf-finance-title i {
    color: #00835d;
    font-size: 19px;
}

.pf-finance-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.pf-finance-item {
    padding: 18px;
    border-radius: 17px;
    min-width: 0;
    transition: all .25s ease;
}

.pf-finance-item:hover {
    transform: translateY(-3px);
}

.pf-finance-item.blue {
    background: #dfeaff;
    color: #2454d8;
}

.pf-finance-item.green {
    background: #d8f7eb;
    color: #00835d;
}

.pf-finance-item.purple {
    background: #eee2ff;
    color: #7839ca;
}

.pf-finance-item.red {
    background: #ffe2e8;
    color: #cc2446;
}

.pf-finance-label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 10px;
}

.pf-finance-value {
    font-size: clamp(16px, 1.4vw, 22px);
    font-weight: 800;
    letter-spacing: -.6px;
    overflow-wrap: anywhere;
}

.pf-finance-help {
    color: var(--pf-muted);
    font-size: 11px;
    line-height: 1.7;
    margin-top: 13px;
}

.pf-price-message {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    margin-top: 17px;
    padding: 15px 17px;
    font-size: 12px;
    line-height: 1.7;
    border-radius: 14px;
}

.pf-price-message i {
    flex-shrink: 0;
    font-size: 18px;
}

.pf-price-message.neutral {
    background: #e8efff;
    color: #2454d8;
}

.pf-price-message.success {
    background: #d8f7eb;
    color: #007951;
}

.pf-price-message.danger {
    background: #ffe2e8;
    color: #bd2441;
}

.pf-price-message.warning {
    background: #fff2bf;
    color: #895700;
}

/* TOMBOL SIMPAN */

.garage-product-form button[name="submit"] {
    min-height: 51px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    background: #ffd43b !important;
    color: #111318 !important;
    border: 1px solid #ffd43b !important;
    border-radius: 15px !important;
    font-size: 14px;
    font-weight: 800;
    transition: all .25s ease;
}

.garage-product-form button[name="submit"]:hover {
    background: #ffca0a !important;
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(255,196,0,.22);
}

.garage-product-form .btn-secondary {
    min-height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: var(--pf-bg) !important;
    color: var(--pf-text) !important;
    border: 1px solid var(--pf-border) !important;
    border-radius: 15px !important;
    font-size: 13px;
    font-weight: 700;
    transition: all .2s ease;
}

.garage-product-form .btn-secondary:hover {
    transform: translateY(-2px);
    border-color: #ffd43b !important;
}

/* INFORMASI */

.pf-save-note {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    color: var(--pf-muted);
    font-size: 11px;
    line-height: 1.7;
    margin-top: 16px;
}

.pf-save-note i {
    color: #00835d;
    font-size: 16px;
}

/* DARK MODE */

[data-bs-theme="dark"] .garage-product-form {
    --pf-card: #1c2029;
    --pf-bg: #252b36;
    --pf-border: #343b49;
    --pf-text: #f4f6fb;
    --pf-muted: #adb6c7;
}

[data-bs-theme="dark"] .pf-upload {
    border-color: #465066 !important;
}

[data-bs-theme="dark"] .garage-product-form
.form-control[readonly] {
    background: #273653 !important;
    color: #a9c6ff !important;
}

/* RESPONSIVE */

@media (max-width: 1100px) {

    .pf-finance-grid {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 767px) {

    .pf-heading h1 {
        font-size: 24px !important;
    }

    .garage-product-form .card-header {
        padding: 18px !important;
    }

    .garage-product-form .card-body {
        padding: 18px !important;
    }

    .garage-product-form .card-title {
        font-size: 16px !important;
    }

    .pf-upload {
        min-height: 210px;
    }

    .pf-upload #previewFoto {
        height: 200px !important;
    }

    .pf-preview {
        padding: 20px;
    }

    .pf-preview-name {
        font-size: 19px;
    }

    .pf-preview-price {
        font-size: 24px;
    }

    .pf-finance-grid {
        grid-template-columns: 1fr;
    }

}

@media (prefers-reduced-motion: reduce) {

    .garage-product-form * {
        transition: none !important;
        transform: none !important;
    }

}

</style>

<script>

(function () {

    const foto = document.getElementById('foto');

    if (!foto) {
        return;
    }

    const form = foto.closest('form');

    if (!form || form.dataset.garageEnhanced) {
        return;
    }

    form.dataset.garageEnhanced = 'true';

    form.classList.add('garage-product-form');

    const modeEdit = <?= $modeEdit ? 'true' : 'false'; ?>;

    // ELEMEN FORM

    const nama = form.querySelector('[name="nm_produk"]');

    const brand = form.querySelector('[name="kd_brand"]');

    const kategori = form.querySelector('[name="kd_kategori"]');

    const ukuran = form.querySelector('[name="kd_ukuran"]');

    const warna = form.querySelector('[name="kd_warna"]');

    const beli = form.querySelector('[name="harga_beli"]');

    const jual = form.querySelector('[name="harga_jual"]');

    const stok = form.querySelector('[name="stok"]');

    const preview = document.getElementById('previewFoto');

    const placeholder = document.getElementById('placeholderFoto');

    const keuntungan = document.getElementById('keuntungan');

    const simpan = form.querySelector('button[name="submit"]');

    // FORMAT RUPIAH

    function rupiah(nilai) {

        return 'Rp ' + Math.round(nilai).toLocaleString('id-ID');

    }

    function angka(input) {

        const nilai = Number(input?.value);

        return Number.isFinite(nilai) ? nilai : 0;

    }

    function pilihan(select, defaultText) {

        if (!select || !select.value) {
            return defaultText;
        }

        return select.options[
            select.selectedIndex
        ]?.text.trim() || defaultText;

    }

    // HEADER

    const heading = document.querySelector(
        '.app-content-header h1'
    );

    if (heading) {

        heading.parentElement.classList.add('pf-heading');

        const subtitle = document.createElement('p');

        subtitle.className = 'pf-subtitle';

        subtitle.textContent = modeEdit
            ? 'Perbarui informasi, harga, dan koleksi produk.'
            : 'Tambahkan koleksi sepatu baru ke katalog 807 Garage.';

        heading.insertAdjacentElement('afterend', subtitle);

    }

    // PENANDA INPUT WAJIB

    form.querySelectorAll('input[required], select[required], textarea[required]')
        .forEach(function (input, index) {

            const container = input.closest(
                '.col-md-4, .col-md-6, .col-md-8, .col-12, .mb-3'
            ) || input.parentElement;

            const label = container.querySelector('label')
                || input.closest('.card-body')?.querySelector(
                    'label[for="' + input.id + '"]'
                );

            if (label && !label.querySelector('.pf-required')) {

                const star = document.createElement('span');

                star.className = 'pf-required';

                star.textContent = '*';

                star.setAttribute('aria-hidden', 'true');

                label.appendChild(star);

            }

        });

    // AREA UPLOAD FOTO

    if (preview && placeholder) {

        const uploadArea = preview.parentElement;

        uploadArea.classList.add('pf-upload');

        uploadArea.classList.remove(
            'border',
            'rounded',
            'bg-body-secondary'
        );

        uploadArea.setAttribute('role', 'button');

        uploadArea.setAttribute('tabindex', '0');

        uploadArea.setAttribute(
            'aria-label',
            'Pilih foto produk'
        );

        placeholder.innerHTML = `

            <div class="pf-upload-icon">

                <i class="bi bi-cloud-arrow-up"></i>

            </div>

            <div class="pf-upload-title">

                Upload Foto Produk

            </div>

            <div class="pf-upload-description">

                Klik untuk memilih foto
                <br>
                atau tarik dan lepaskan gambar di sini

            </div>

            <div class="pf-upload-format">

                <span>JPG</span>
                <span>PNG</span>
                <span>WEBP</span>
                <span>Max 2 MB</span>

            </div>

        `;

        uploadArea.addEventListener('click', function () {

            foto.click();

        });

        uploadArea.addEventListener('keydown', function (event) {

            if (event.key === 'Enter' || event.key === ' ') {

                event.preventDefault();

                foto.click();

            }

        });

        // DRAG AND DROP

        ['dragenter', 'dragover'].forEach(function (eventName) {

            uploadArea.addEventListener(
                eventName,
                function (event) {

                    event.preventDefault();

                    uploadArea.classList.add('dragging');

                }
            );

        });

        ['dragleave', 'drop'].forEach(function (eventName) {

            uploadArea.addEventListener(
                eventName,
                function (event) {

                    event.preventDefault();

                    uploadArea.classList.remove('dragging');

                }
            );

        });

        // INFORMASI FILE

        const fileInfo = document.createElement('div');

        fileInfo.className = 'pf-file-info';

        fileInfo.setAttribute('role', 'status');

        foto.insertAdjacentElement('afterend', fileInfo);

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        function tampilInfoFile(message, error = false) {

            fileInfo.className = error
                ? 'pf-file-info show error'
                : 'pf-file-info show';

            fileInfo.textContent = message;

        }

        function validasiFile(file) {

            if (!allowedTypes.includes(file.type)) {

                tampilInfoFile(
                    'Gunakan gambar JPG, PNG, atau WEBP.',
                    true
                );

                return false;

            }

            if (file.size > 2 * 1024 * 1024) {

                tampilInfoFile(
                    'Ukuran foto maksimal 2 MB.',
                    true
                );

                return false;

            }

            return true;

        }

        uploadArea.addEventListener('drop', function (event) {

            const files = event.dataTransfer.files;

            if (files.length !== 1) {

                tampilInfoFile(
                    'Pilih satu foto produk saja.',
                    true
                );

                return;

            }

            const file = files[0];

            if (!validasiFile(file)) {
                return;
            }

            try {

                const transfer = new DataTransfer();

                transfer.items.add(file);

                foto.files = transfer.files;

                foto.dispatchEvent(
                    new Event('change', {
                        bubbles: true
                    })
                );

            } catch (error) {

                tampilInfoFile(
                    'Silakan pilih foto melalui tombol pilih file.',
                    true
                );

            }

        });

        foto.addEventListener('change', function () {

            const file = foto.files[0];

            if (!file) {

                fileInfo.className = 'pf-file-info';

                return;

            }

            if (!validasiFile(file)) {

                foto.value = '';

                if (typeof resetPreview === 'function') {
                    resetPreview();
                }

                return;

            }

            const ukuranFile = (
                file.size / 1024
            ).toFixed(1);

            tampilInfoFile(
                '✓ ' + file.name + ' • ' + ukuranFile + ' KB'
            );

        }, true);

    }

    // LIVE PREVIEW PRODUK

    const cardFoto = foto.closest('.card');

    if (cardFoto) {

        const livePreview = document.createElement('div');

        livePreview.className = 'pf-preview';

        livePreview.innerHTML = `

            <div class="pf-preview-content">

                <div class="pf-preview-header">

                    <div class="pf-preview-brand">

                        <i class="bi bi-shop-window"></i>

                        <div>

                            <span>807</span> GARAGE

                        </div>

                    </div>

                    <div class="pf-preview-live">

                        <span class="pf-live-dot"></span>

                        LIVE PREVIEW

                    </div>

                </div>

                <div class="pf-preview-category"
                     id="pfPreviewCategory">

                    Brand • Kategori

                </div>

                <div class="pf-preview-name"
                     id="pfPreviewName">

                    Nama Produk

                </div>

                <div class="pf-preview-spec">

                    <span class="pf-spec">

                        <i class="bi bi-rulers"></i>

                        <span id="pfPreviewSize">
                            EU -
                        </span>

                    </span>

                    <span class="pf-spec">

                        <i class="bi bi-palette"></i>

                        <span id="pfPreviewColor">
                            Warna
                        </span>

                    </span>

                </div>

                <div class="pf-preview-price-label">

                    Harga Jual

                </div>

                <div class="pf-preview-price"
                     id="pfPreviewPrice">

                    Rp 0

                </div>

                <div class="pf-preview-stock">

                    <span>

                        <i class="bi bi-box-seam me-1"></i>

                        Stok Tersedia

                    </span>

                    <strong id="pfPreviewStock">

                        0 Pasang

                    </strong>

                </div>

            </div>

        `;

        cardFoto.insertAdjacentElement(
            'afterend',
            livePreview
        );

    }

    // KALKULATOR KEUNTUNGAN

    const hargaBody = beli?.closest('.card-body');

    if (hargaBody) {

        const finance = document.createElement('div');

        finance.className = 'pf-finance';

        finance.innerHTML = `

            <div class="pf-finance-title">

                <i class="bi bi-graph-up-arrow"></i>

                Estimasi Keuntungan

            </div>

            <div class="pf-finance-grid">

                <div class="pf-finance-item blue">

                    <div class="pf-finance-label">

                        <i class="bi bi-wallet2"></i>

                        Total Modal

                    </div>

                    <div class="pf-finance-value"
                         id="pfModal">

                        Rp 0

                    </div>

                </div>

                <div class="pf-finance-item green"
                     id="pfProfitCard">

                    <div class="pf-finance-label">

                        <i class="bi bi-cash-stack"></i>

                        Estimasi Laba Kotor

                    </div>

                    <div class="pf-finance-value"
                         id="pfProfit">

                        Rp 0

                    </div>

                </div>

                <div class="pf-finance-item purple"
                     id="pfMarginCard">

                    <div class="pf-finance-label">

                        <i class="bi bi-percent"></i>

                        Margin Laba Kotor

                    </div>

                    <div class="pf-finance-value"
                         id="pfMargin">

                        —

                    </div>

                </div>

            </div>

            <div class="pf-finance-help">

                Estimasi apabila seluruh stok terjual
                dengan harga yang dimasukkan.

            </div>

            <div class="pf-price-message neutral"
                 id="pfPriceMessage"
                 role="status">

                <i class="bi bi-info-circle"></i>

                <span id="pfPriceText">

                    Masukkan harga beli dan harga jual.

                </span>

            </div>

        `;

        hargaBody.appendChild(finance);

    }

    // INFORMASI SIMPAN

    if (simpan) {

        const saveNote = document.createElement('div');

        saveNote.className = 'pf-save-note';

        saveNote.innerHTML = `

            <i class="bi bi-shield-check"></i>

            <span>

                Pastikan informasi produk, harga,
                dan stok sudah benar sebelum disimpan.

            </span>

        `;

        simpan.closest('.card-body')?.appendChild(saveNote);

    }

    // UPDATE LIVE PREVIEW

    function updatePreview() {

        const namaProduk =
            nama?.value.trim() || 'Nama Produk';

        const namaBrand = pilihan(
            brand,
            'Brand'
        );

        const namaKategori = pilihan(
            kategori,
            'Kategori'
        );

        let namaUkuran = pilihan(
            ukuran,
            '-'
        );

        const namaWarna = pilihan(
            warna,
            'Warna'
        );

        if (!/^EU\s*/i.test(namaUkuran)) {

            namaUkuran = 'EU ' + namaUkuran;

        }

        const hargaJual = angka(jual);

        const jumlahStok = angka(stok);

        const setText = function (id, text) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = text;
            }

        };

        setText(
            'pfPreviewName',
            namaProduk
        );

        setText(
            'pfPreviewCategory',
            namaBrand + ' • ' + namaKategori
        );

        setText(
            'pfPreviewSize',
            namaUkuran
        );

        setText(
            'pfPreviewColor',
            namaWarna
        );

        setText(
            'pfPreviewPrice',
            rupiah(hargaJual)
        );

        setText(
            'pfPreviewStock',
            jumlahStok.toLocaleString('id-ID') + ' Pasang'
        );

    }

    // UPDATE ESTIMASI KEUNTUNGAN

    function updateFinance() {

        const hargaBeli = angka(beli);

        const hargaJual = angka(jual);

        const jumlahStok = angka(stok);

        const labaPerPasang = hargaJual - hargaBeli;

        const modal = hargaBeli * jumlahStok;

        const totalLaba = labaPerPasang * jumlahStok;

        const margin = hargaJual > 0
            ? (labaPerPasang / hargaJual) * 100
            : null;

        const modalEl = document.getElementById('pfModal');

        const profitEl = document.getElementById('pfProfit');

        const marginEl = document.getElementById('pfMargin');

        const profitCard = document.getElementById('pfProfitCard');

        const marginCard = document.getElementById('pfMarginCard');

        const message = document.getElementById('pfPriceMessage');

        const messageText = document.getElementById('pfPriceText');

        if (!modalEl || !profitEl || !marginEl) {
            return;
        }

        const hargaLengkap =
            beli.value !== '' && jual.value !== '';

        modalEl.textContent = rupiah(modal);

        profitEl.textContent = hargaLengkap
            ? rupiah(totalLaba)
            : '—';

        marginEl.textContent =
            hargaLengkap && margin !== null
                ? margin.toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + '%'
                : '—';

        const rugi = hargaLengkap && labaPerPasang < 0;

        profitCard.className = rugi
            ? 'pf-finance-item red'
            : 'pf-finance-item green';

        marginCard.className = rugi
            ? 'pf-finance-item red'
            : 'pf-finance-item purple';

        const icon = message.querySelector('i');

        if (
            !hargaLengkap ||
            (hargaBeli === 0 && hargaJual === 0)
        ) {

            message.className = 'pf-price-message neutral';

            icon.className = 'bi bi-info-circle';

            messageText.textContent =
                'Masukkan harga beli dan harga jual untuk menghitung keuntungan.';

        } else if (
            hargaBeli < 0 ||
            hargaJual < 0 ||
            jumlahStok < 0
        ) {

            message.className = 'pf-price-message danger';

            icon.className = 'bi bi-exclamation-triangle';

            messageText.textContent =
                'Harga dan stok tidak boleh bernilai negatif.';

        } else if (hargaJual < hargaBeli) {

            message.className = 'pf-price-message danger';

            icon.className = 'bi bi-exclamation-triangle-fill';

            messageText.textContent =
                'Perhatian! Harga jual lebih rendah dari harga beli. ' +
                'Potensi kerugian sebesar ' +
                rupiah(Math.abs(labaPerPasang)) +
                ' per pasang.';

        } else if (hargaJual === hargaBeli) {

            message.className = 'pf-price-message warning';

            icon.className = 'bi bi-info-circle';

            messageText.textContent =
                'Harga jual sama dengan harga beli. ' +
                'Produk belum menghasilkan laba kotor.';

        } else {

            message.className = 'pf-price-message success';

            icon.className = 'bi bi-check-circle-fill';

            messageText.textContent =
                'Estimasi laba kotor sebesar ' +
                rupiah(labaPerPasang) +
                ' untuk setiap pasang yang terjual.';

        }

    }

    // EVENT INPUT

    [
        nama,
        brand,
        kategori,
        ukuran,
        warna,
        beli,
        jual,
        stok
    ].forEach(function (input) {

        if (!input) {
            return;
        }

        input.addEventListener('input', function () {

            updatePreview();

            updateFinance();

        });

        input.addEventListener('change', function () {

            updatePreview();

            updateFinance();

        });

    });

    // KONFIRMASI JIKA HARGA JUAL RUGI

    form.addEventListener('submit', function (event) {

        const hargaBeli = angka(beli);

        const hargaJual = angka(jual);

        if (hargaJual < hargaBeli) {

            const kerugian = hargaBeli - hargaJual;

            const lanjut = confirm(
                'Harga jual lebih rendah daripada harga beli.\n\n' +
                'Potensi kerugian per pasang ' +
                rupiah(kerugian) +
                '.\n\nTetap simpan produk?'
            );

            if (!lanjut) {

                event.preventDefault();

                jual.focus();

            }

        }

    });

    form.addEventListener('reset', function () {

        setTimeout(function () {

            updatePreview();

            updateFinance();

        }, 0);

    });

    // MENAMPILKAN DATA AWAL

    updatePreview();

    updateFinance();

})();

</script>