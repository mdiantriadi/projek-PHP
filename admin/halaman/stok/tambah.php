<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$idProduk = 0;
$qty = "";
$tanggal = date('Y-m-d');
$transaksiAktif = false;

// Token untuk mencegah pengiriman ulang
if (empty($_SESSION['token_stok'])) {

    $_SESSION['token_stok'] = bin2hex(random_bytes(32));
}

// Mengambil data produk
$dataProduk = tampilData("
    SELECT
        p.*,
        b.nm_brand,
        u.nm_ukuran,
        w.nm_warna
    FROM produk p

    LEFT JOIN brand b
        ON p.kd_brand = b.kd_brand

    LEFT JOIN ukuran u
        ON p.kd_ukuran = u.kd_ukuran

    LEFT JOIN warna w
        ON p.kd_warna = w.kd_warna

    ORDER BY p.nm_produk ASC
");

// Membuat kode stok otomatis
function kodeStokBaru($conn)
{
    $query = mysqli_query($conn, "
        SELECT COALESCE(MAX(
            CASE
                WHEN kode_stok REGEXP '^STK[0-9]+$'
                THEN CAST(
                    SUBSTRING(kode_stok, 4)
                    AS UNSIGNED
                )
            END
        ), 0) + 1 AS nomor
        FROM stok_produk
    ");

    $data = mysqli_fetch_assoc($query);

    return 'STK' . str_pad(
        $data['nomor'],
        3,
        '0',
        STR_PAD_LEFT
    );
}

$kodeStok = kodeStokBaru($conn);

// Proses penyimpanan stok
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['token_stok'] ?? '';

    $idProduk = filter_input(
        INPUT_POST,
        'kd_barang',
        FILTER_VALIDATE_INT
    );

    $qty = filter_input(
        INPUT_POST,
        'qty',
        FILTER_VALIDATE_INT
    );

    $tanggal = $_POST['tgl_masuk'] ?? '';

    $cekTanggal = DateTime::createFromFormat(
        '!Y-m-d',
        $tanggal
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['token_stok'], $token)
    ) {

        $pesan = "Form sudah diproses atau tidak valid.";

    } elseif (!$idProduk || $idProduk < 1) {

        $pesan = "Silakan pilih produk!";

    } elseif (!$qty || $qty < 1) {

        $pesan = "Jumlah stok masuk minimal 1 pasang!";

    } elseif (
        !$cekTanggal ||
        $cekTanggal->format('Y-m-d') !== $tanggal ||
        $tanggal > date('Y-m-d')
    ) {

        $pesan = "Tanggal masuk tidak valid!";

    } else {

        try {

            mysqli_begin_transaction($conn);
            $transaksiAktif = true;

            // Mengunci data produk selama proses penyimpanan
            $cek = mysqli_prepare(
                $conn,
                "SELECT kd_produk, stok, harga_beli, harga_jual
                 FROM produk
                 WHERE kd_produk = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param(
                $cek,
                "i",
                $idProduk
            );

            mysqli_stmt_execute($cek);

            $hasil = mysqli_stmt_get_result($cek);
            $produk = mysqli_fetch_assoc($hasil);

            if (!$produk) {

                throw new RuntimeException(
                    "Produk tidak ditemukan!"
                );
            }

            $hargaBeli = (float) $produk['harga_beli'];
            $hargaJual = (float) $produk['harga_jual'];

            $kodeStok = kodeStokBaru($conn);

            // Menyimpan riwayat stok masuk
            $sql = "INSERT INTO stok_produk
                    (
                        kode_stok,
                        tgl_masuk,
                        kd_barang,
                        qty,
                        harga_beli,
                        harga_jual
                    )
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssiidd",
                $kodeStok,
                $tanggal,
                $idProduk,
                $qty,
                $hargaBeli,
                $hargaJual
            );

            mysqli_stmt_execute($stmt);

            // Menambahkan stok ke tabel produk
            $update = mysqli_prepare(
                $conn,
                "UPDATE produk
                 SET stok = stok + ?
                 WHERE kd_produk = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ii",
                $qty,
                $idProduk
            );

            mysqli_stmt_execute($update);

            mysqli_commit($conn);

            $transaksiAktif = false;

            // Menghapus token setelah berhasil
            unset($_SESSION['token_stok']);

            echo "<script>
                alert('Stok produk berhasil ditambahkan!');
                window.location.replace(
                    'index.php?page=halaman/stok/tampil'
                );
            </script>";

            return;

        } catch (Throwable $e) {

            if ($transaksiAktif) {
                mysqli_rollback($conn);
            }

            error_log($e->getMessage());

            if ($e instanceof mysqli_sql_exception) {

                $pesan = "Gagal menyimpan stok. Silakan coba kembali.";

            } else {

                $pesan = $e->getMessage();
            }
        }
    }
}

?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-6">

                <h1 class="mb-0 fs-3">
                    Tambah Stok Produk
                </h1>

            </div>

            <div class="col-sm-6">

                <ol class="breadcrumb float-sm-end">

                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>

                    <li class="breadcrumb-item">
                        <a href="index.php?page=halaman/stok/tampil">
                            Stok Produk
                        </a>
                    </li>

                    <li class="breadcrumb-item active">
                        Tambah Stok
                    </li>

                </ol>

            </div>

        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">

        <form method="POST" id="formStok">

            <input type="hidden"
                   name="token_stok"
                   value="<?= htmlspecialchars($_SESSION['token_stok']); ?>">

            <?php if ($pesan !== "") { ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    <?= htmlspecialchars($pesan); ?>

                </div>

            <?php } ?>

            <div class="row">

                <!-- Form Stok Masuk -->
                <div class="col-lg-8">

                    <div class="card card-primary card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-box-arrow-in-down me-2"></i>
                                Form Stok Masuk

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="row">

                                <!-- Kode Stok -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Kode Stok
                                    </label>

                                    <input type="text"
                                           class="form-control bg-body-secondary"
                                           value="<?= htmlspecialchars($kodeStok); ?>"
                                           readonly>

                                </div>

                                <!-- Tanggal Masuk -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Tanggal Masuk
                                    </label>

                                    <input type="date"
                                           name="tgl_masuk"
                                           class="form-control"
                                           value="<?= htmlspecialchars($tanggal); ?>"
                                           max="<?= date('Y-m-d'); ?>"
                                           required>

                                </div>

                            </div>

                            <!-- Pilih Produk -->
                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Pilih Produk
                                    <span class="text-danger">*</span>
                                </label>

                                <select name="kd_barang"
                                        id="kd_barang"
                                        class="form-select"
                                        required>

                                    <option value="">
                                        -- Pilih Produk --
                                    </option>

                                    <?php foreach ($dataProduk as $row) { ?>

                                        <option
                                            value="<?= (int) $row['kd_produk']; ?>"
                                            data-stok="<?= (int) $row['stok']; ?>"
                                            data-beli="<?= (float) $row['harga_beli']; ?>"
                                            data-jual="<?= (float) $row['harga_jual']; ?>"
                                            <?= $idProduk == $row['kd_produk']
                                                ? 'selected' : ''; ?>>

                                            <?= htmlspecialchars(
                                                ($row['kode_produk'] ?? '-') .
                                                ' - ' .
                                                $row['nm_produk'] .
                                                ' | EU ' .
                                                ($row['nm_ukuran'] ?? '-') .
                                                ' | ' .
                                                ($row['nm_warna'] ?? '-')
                                            ); ?>

                                        </option>

                                    <?php } ?>

                                </select>

                            </div>

                            <div class="row">

                                <!-- Stok Awal -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Stok Saat Ini
                                    </label>

                                    <div class="input-group">

                                        <input type="text"
                                               id="stok_awal"
                                               class="form-control bg-body-secondary"
                                               value="0"
                                               readonly>

                                        <span class="input-group-text">
                                            Pasang
                                        </span>

                                    </div>

                                </div>

                                <!-- Jumlah Masuk -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Jumlah Stok Masuk
                                        <span class="text-danger">*</span>
                                    </label>

                                    <div class="input-group">

                                        <input type="number"
                                               name="qty"
                                               id="qty"
                                               class="form-control"
                                               min="1"
                                               step="1"
                                               placeholder="Masukkan jumlah"
                                               value="<?= htmlspecialchars((string) $qty); ?>"
                                               required>

                                        <span class="input-group-text">
                                            Pasang
                                        </span>

                                    </div>

                                </div>

                            </div>

                            <div class="row">

                                <!-- Harga Beli -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Harga Beli
                                    </label>

                                    <input type="text"
                                           id="harga_beli"
                                           class="form-control bg-body-secondary"
                                           readonly>

                                </div>

                                <!-- Harga Jual -->
                                <div class="col-md-6 mb-3">

                                    <label class="form-label fw-bold">
                                        Harga Jual
                                    </label>

                                    <input type="text"
                                           id="harga_jual"
                                           class="form-control bg-body-secondary"
                                           readonly>

                                </div>

                            </div>

                        </div>

                        <div class="card-footer">

                            <button type="submit"
                                    id="btnSimpan"
                                    class="btn btn-primary">

                                <i class="bi bi-floppy me-1"></i>
                                Simpan Stok

                            </button>

                            <a href="index.php?page=halaman/stok/tampil"
                               class="btn btn-secondary">

                                <i class="bi bi-arrow-left me-1"></i>
                                Batal

                            </a>

                        </div>

                    </div>

                </div>

                <!-- Ringkasan -->
                <div class="col-lg-4">

                    <div class="card card-success card-outline mb-4">

                        <div class="card-header">

                            <h3 class="card-title">

                                <i class="bi bi-calculator me-2"></i>
                                Ringkasan Stok

                            </h3>

                        </div>

                        <div class="card-body">

                            <div class="d-flex justify-content-between mb-3">

                                <span>Stok Awal</span>

                                <strong id="ringkasanAwal">
                                    0 Pasang
                                </strong>

                            </div>

                            <div class="d-flex justify-content-between mb-3">

                                <span>Stok Masuk</span>

                                <strong class="text-success"
                                        id="ringkasanMasuk">

                                    +0 Pasang

                                </strong>

                            </div>

                            <hr>

                            <div class="d-flex justify-content-between mb-3">

                                <span class="fw-bold">
                                    Stok Akhir
                                </span>

                                <strong class="text-primary fs-5"
                                        id="stok_akhir">

                                    0 Pasang

                                </strong>

                            </div>

                            <hr>

                            <div class="alert alert-success mb-0">

                                <small>
                                    Total Biaya Pembelian
                                </small>

                                <h4 class="fw-bold mt-2 mb-0"
                                    id="total_biaya">

                                    Rp 0

                                </h4>

                            </div>

                        </div>

                    </div>

                    <div class="alert alert-info">

                        <i class="bi bi-info-circle me-1"></i>

                        Stok produk akan bertambah otomatis
                        setelah data berhasil disimpan.

                    </div>

                </div>

            </div>

        </form>

    </div>
</div>

<script>

    const produk = document.getElementById('kd_barang');
    const qty = document.getElementById('qty');

    function rupiah(angka) {

        return 'Rp ' + angka.toLocaleString('id-ID');

    }

    function hitungStok() {

        const pilihan = produk.options[produk.selectedIndex];

        const stokAwal = Number(pilihan.dataset.stok) || 0;

        const hargaBeli = Number(pilihan.dataset.beli) || 0;

        const hargaJual = Number(pilihan.dataset.jual) || 0;

        const jumlah = Math.max(0, Number(qty.value) || 0);

        const stokAkhir = stokAwal + jumlah;

        const totalBiaya = hargaBeli * jumlah;

        document.getElementById('stok_awal').value =
            stokAwal;

        document.getElementById('harga_beli').value =
            rupiah(hargaBeli);

        document.getElementById('harga_jual').value =
            rupiah(hargaJual);

        document.getElementById('ringkasanAwal').textContent =
            stokAwal + ' Pasang';

        document.getElementById('ringkasanMasuk').textContent =
            '+' + jumlah + ' Pasang';

        document.getElementById('stok_akhir').textContent =
            stokAkhir + ' Pasang';

        document.getElementById('total_biaya').textContent =
            rupiah(totalBiaya);

    }

    produk.addEventListener('change', hitungStok);

    qty.addEventListener('input', hitungStok);

    hitungStok();

    document.getElementById('formStok')
        .addEventListener('submit', function () {

            const tombol =
                document.getElementById('btnSimpan');

            tombol.disabled = true;
            tombol.textContent = 'Menyimpan...';

        });

</script>