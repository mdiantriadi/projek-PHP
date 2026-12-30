# 807 Garage • 220 produk simulasi

Buka lihat.html langsung dari File Explorer untuk mencari model dan melihat foto. Buka produk.csv di Excel dengan pemisah titik koma. Harga dalam rupiah, stok, ukuran dan distributor 10 adalah contoh. Nama warna mengikuti varian toko sumber.

## Memasang ke website yang sudah berjalan

1. Ekstrak ZIP di luar htdocs. Cadangkan database db807garage dan folder website.
2. Nyalakan MySQL XAMPP. Tutup aktivitas input produk selama pemasangan.
3. Jalankan PASANG-KATALOG.cmd di folder utama. Pemasang menggunakan PHP 8.2 dan koneksi C:/xampp/htdocs/2TI02/admin/koneksi.php. Foto disalin ke admin/uploads/produk. Produk dengan nama atau file foto yang sudah terdaftar dilewati.
4. Buka http://localhost/2TI02/ dan segarkan halaman. Jika impor dibatalkan, perubahan database dibatalkan. Foto yang sudah tersalin bisa dipakai saat mencoba lagi.

struktur.sql dan referensi.sql hanya untuk referensi instalasi kosong. Jangan impor ke database aktif. Akun admin, distributor dan data privat tidak disertakan. Pemasang memerlukan distributor dengan ID 10 seperti pada instalasi asli.

## Sumber

Nama dan foto berasal dari Sneaker Politics, Thursday Boot Company dan FEATURE. Tautan produk dan gambar per baris ada di produk.csv dan produk.json. Hak foto milik pemilik masing-masing. Gunakan untuk demonstrasi tugas. Pastikan izin penggunaan sebelum publikasi komersial.
