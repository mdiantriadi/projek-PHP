
<?php
include "../../koneksi.php";
global $conn;

// Mengambil kode kategori dari URL
$kd_kategori = $_GET['kd_kategori'];

// Proses hapus data
$sql = mysqli_query($conn, "DELETE FROM kategori WHERE kd_kategori='$kd_kategori'");

if ($sql) {
    echo "<script>
        alert('Data kategori berhasil dihapus!');
        window.location='index.php';
    </script>";
} else {
    echo "<script>
        alert('Data kategori gagal dihapus!');
        window.location='index.php';
    </script>";
}
?>
