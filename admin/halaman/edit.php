
<?php
include "../../koneksi.php";
global $conn;

// Mengambil kode kategori dari URL
$kd_kategori = $_GET['kd_kategori'];

// Mengambil data kategori berdasarkan kode
$query = mysqli_query($conn, "SELECT * FROM kategori WHERE kd_kategori='$kd_kategori'");
$data = mysqli_fetch_assoc($query);

// Proses update data
if (isset($_POST['submit'])) {
    $kd_kategori = $_POST['kd_kategori'];
    $kategori = $_POST['kategori'];
    $keterangan = $_POST['keterangan'];

    $sql = mysqli_query($conn, "UPDATE kategori SET
        nm_kategori='$kategori',
        keterangan='$keterangan'
        WHERE kd_kategori='$kd_kategori'
    ");

    if ($sql) {
        echo "<script>
            alert('Data kategori berhasil diubah!');
            window.location='index.php';
        </script>";
    } else {
        echo "<script>
            alert('Data kategori gagal diubah!');
        </script>";
    }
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
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item"><a href="#">Tables</a></li>
                        <li class="breadcrumb-item active">Edit Kategori</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="col-md-6">
        <div class="card card-warning card-outline mb-4">

            <div class="card-header">
                <div class="card-title">Edit</div>
            </div>

            <form name="edit" method="post">
                <div class="card-body">

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">
                            Kode Kategori
                        </label>
                        <div class="col-sm-10">
                            <input type="text"
                                name="kd_kategori"
                                class="form-control"
                                value="<?php echo $data['kd_kategori']; ?>"
                                readonly />
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">
                            Kategori
                        </label>
                        <div class="col-sm-10">
                            <input type="text"
                                name="kategori"
                                class="form-control"
                                value="<?php echo $data['nm_kategori']; ?>"
                                required />
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">
                            Keterangan
                        </label>
                        <div class="col-sm-10">
                            <textarea name="keterangan"
                                class="form-control"
                                required><?php echo $data['keterangan']; ?></textarea>
                        </div>
                    </div>

                </div>

                <div class="card-footer">
                    <button type="submit" name="submit"
                        class="btn btn-warning">
                        Simpan Perubahan
                    </button>

                    <a href="index.php" class="btn float-end">
                        Batal
                    </a>
                </div>
            </form>

        </div>
    </div>
</div>
