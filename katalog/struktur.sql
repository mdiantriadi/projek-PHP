
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alamat_pelanggan` (
  `id_alamat` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_pelanggan` bigint(20) unsigned NOT NULL,
  `label_alamat` varchar(50) DEFAULT NULL,
  `penerima` varchar(150) NOT NULL,
  `no_hp_penerima` varchar(20) NOT NULL,
  `provinsi` varchar(100) NOT NULL,
  `kota_kabupaten` varchar(100) NOT NULL,
  `kecamatan` varchar(100) NOT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kode_pos` char(5) NOT NULL,
  `alamat_lengkap` text NOT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_alamat`),
  KEY `idx_alamat_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_alamat_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brand` (
  `kd_brand` int(6) NOT NULL AUTO_INCREMENT,
  `kode_brand` varchar(10) DEFAULT NULL,
  `nm_brand` varchar(225) NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`kd_brand`),
  UNIQUE KEY `kode_brand` (`kode_brand`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pembayaran` (
  `kd_detail_pembayaran` int(6) NOT NULL AUTO_INCREMENT,
  `kd_pembayaran` int(6) NOT NULL,
  `kd_produk` int(6) NOT NULL,
  `harga_jual` float NOT NULL,
  `harga_beli` float NOT NULL,
  `qty` int(3) NOT NULL,
  PRIMARY KEY (`kd_detail_pembayaran`),
  KEY `kd_pembayaran` (`kd_pembayaran`),
  KEY `kd_produk` (`kd_produk`),
  CONSTRAINT `detail_pembayaran_ibfk_1` FOREIGN KEY (`kd_pembayaran`) REFERENCES `pembayaran` (`kd_pembayaran`),
  CONSTRAINT `detail_pembayaran_ibfk_2` FOREIGN KEY (`kd_produk`) REFERENCES `produk` (`kd_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pesanan_online` (
  `id_detail` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` bigint(20) unsigned NOT NULL,
  `kode_produk` varchar(100) NOT NULL,
  `nama_produk` varchar(255) NOT NULL,
  `nama_brand` varchar(150) DEFAULT NULL,
  `ukuran` varchar(50) DEFAULT NULL,
  `warna` varchar(100) DEFAULT NULL,
  `foto_produk` varchar(255) DEFAULT NULL,
  `harga` decimal(15,2) unsigned NOT NULL,
  `jumlah` int(10) unsigned NOT NULL,
  `subtotal` decimal(15,2) unsigned NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_pesanan` (`id_pesanan`),
  KEY `idx_detail_produk` (`kode_produk`),
  CONSTRAINT `fk_detail_pesanan_online` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan_online` (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `distributor` (
  `kd_distributor` int(6) NOT NULL AUTO_INCREMENT,
  `kode_distributor` varchar(10) DEFAULT NULL,
  `nm_distributor` varchar(225) NOT NULL,
  `alamat` text NOT NULL,
  `no_telp` varchar(13) NOT NULL,
  `email` varchar(225) NOT NULL,
  `nm_sales` varchar(225) NOT NULL,
  `hp_sales` varchar(225) NOT NULL,
  PRIMARY KEY (`kd_distributor`),
  UNIQUE KEY `kode_distributor` (`kode_distributor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `favorit` (
  `pelanggan` bigint(20) unsigned NOT NULL,
  `kode` varchar(100) NOT NULL,
  PRIMARY KEY (`pelanggan`,`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `foto` (
  `kd_foto` int(6) NOT NULL,
  `nm_foto` varchar(225) NOT NULL,
  `path` varchar(225) NOT NULL,
  PRIMARY KEY (`kd_foto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `kd_kategori` int(6) NOT NULL,
  `kode_kategori` varchar(10) DEFAULT NULL,
  `nm_kategori` varchar(225) NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`kd_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `keranjang_belanja` (
  `kd_keranjang_belanja` int(6) NOT NULL,
  `kd_user` int(6) NOT NULL,
  `kd_produk` int(6) NOT NULL,
  `tgl_keranjang` date NOT NULL,
  `qty` int(3) NOT NULL,
  PRIMARY KEY (`kd_keranjang_belanja`),
  KEY `kd_user` (`kd_user`),
  KEY `kd_produk` (`kd_produk`),
  CONSTRAINT `keranjang_belanja_ibfk_1` FOREIGN KEY (`kd_user`) REFERENCES `user` (`kd_user`),
  CONSTRAINT `keranjang_belanja_ibfk_2` FOREIGN KEY (`kd_produk`) REFERENCES `produk` (`kd_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pelanggan` (
  `id_pelanggan` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `google_sub` varchar(255) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `no_hp` varchar(16) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `email_diverifikasi` datetime DEFAULT NULL,
  `hp_diverifikasi` datetime DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  `diperbarui` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pelanggan`),
  UNIQUE KEY `uq_pelanggan_email` (`email`),
  UNIQUE KEY `uq_pelanggan_google` (`google_sub`),
  UNIQUE KEY `uq_pelanggan_hp` (`no_hp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembayaran` (
  `kd_pembayaran` int(6) NOT NULL AUTO_INCREMENT,
  `invoice` varchar(30) NOT NULL,
  `tgl_bayar` date NOT NULL,
  `status` varchar(20) NOT NULL,
  `total_bayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `uang_bayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kembalian` decimal(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` varchar(30) NOT NULL DEFAULT 'Tunai',
  PRIMARY KEY (`kd_pembayaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembayaran_online` (
  `id_pembayaran` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` bigint(20) unsigned NOT NULL,
  `metode_pembayaran` enum('Transfer Bank','QRIS','COD') NOT NULL,
  `nama_bank` varchar(100) DEFAULT NULL,
  `jumlah_pembayaran` decimal(15,2) unsigned NOT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status_pembayaran` enum('Belum Dibayar','Menunggu Verifikasi','Lunas','Ditolak','Dibatalkan','Dikembalikan') NOT NULL DEFAULT 'Belum Dibayar',
  `tanggal_pembayaran` datetime DEFAULT NULL,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  `diperbarui` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uq_pembayaran_pesanan` (`id_pesanan`),
  CONSTRAINT `fk_pembayaran_pesanan_online` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan_online` (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pemberitahuan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pelanggan` bigint(20) unsigned NOT NULL,
  `nomor` varchar(40) NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `dibaca` tinyint(4) DEFAULT 0,
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pelanggan` (`pelanggan`,`dibaca`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pemulihan` (
  `pelanggan` bigint(20) unsigned NOT NULL,
  `kode` char(64) NOT NULL,
  `berlaku` datetime NOT NULL,
  PRIMARY KEY (`pelanggan`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pesanan_online` (
  `id_pesanan` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kode_pesanan` varchar(40) NOT NULL,
  `id_pelanggan` bigint(20) unsigned NOT NULL,
  `token_checkout` char(64) NOT NULL,
  `nama_penerima` varchar(150) NOT NULL,
  `no_hp_penerima` varchar(20) NOT NULL,
  `provinsi` varchar(100) NOT NULL,
  `kota_kabupaten` varchar(100) NOT NULL,
  `kecamatan` varchar(100) NOT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kode_pos` char(5) NOT NULL,
  `alamat_lengkap` text NOT NULL,
  `jasa_pengiriman` varchar(50) NOT NULL,
  `layanan_pengiriman` varchar(50) NOT NULL,
  `no_resi` varchar(100) DEFAULT NULL,
  `subtotal` decimal(15,2) unsigned NOT NULL,
  `ongkir` decimal(15,2) unsigned NOT NULL DEFAULT 0.00,
  `total_pembayaran` decimal(15,2) unsigned NOT NULL,
  `catatan` text DEFAULT NULL,
  `status_pesanan` enum('Menunggu Pembayaran','Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
  `tanggal_pesanan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_dikirim` datetime DEFAULT NULL,
  `tanggal_selesai` datetime DEFAULT NULL,
  `diperbarui` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `uq_kode_pesanan` (`kode_pesanan`),
  UNIQUE KEY `uq_token_checkout` (`token_checkout`),
  KEY `idx_pelanggan_pesanan` (`id_pelanggan`),
  KEY `idx_status_pesanan` (`status_pesanan`),
  CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `produk` (
  `kd_produk` int(6) NOT NULL,
  `kode_produk` varchar(10) DEFAULT NULL,
  `kd_ukuran` int(6) NOT NULL,
  `kd_brand` int(6) NOT NULL,
  `kd_kategori` int(6) NOT NULL,
  `kd_warna` int(6) NOT NULL,
  `kd_foto` int(6) NOT NULL,
  `kd_distributor` int(6) NOT NULL,
  `nm_produk` varchar(225) NOT NULL,
  `harga_jual` float NOT NULL,
  `harga_beli` float NOT NULL,
  `deskripsi` text NOT NULL,
  `stok` int(4) NOT NULL,
  PRIMARY KEY (`kd_produk`),
  UNIQUE KEY `kode_produk` (`kode_produk`),
  KEY `kd_ukuran` (`kd_ukuran`),
  KEY `kd_brand` (`kd_brand`),
  KEY `kd_kategori` (`kd_kategori`),
  KEY `kd_warna` (`kd_warna`),
  KEY `kd_foto` (`kd_foto`),
  KEY `kd_distributor` (`kd_distributor`),
  CONSTRAINT `produk_ibfk_1` FOREIGN KEY (`kd_ukuran`) REFERENCES `ukuran` (`kd_ukuran`),
  CONSTRAINT `produk_ibfk_2` FOREIGN KEY (`kd_brand`) REFERENCES `brand` (`kd_brand`),
  CONSTRAINT `produk_ibfk_3` FOREIGN KEY (`kd_kategori`) REFERENCES `kategori` (`kd_kategori`),
  CONSTRAINT `produk_ibfk_4` FOREIGN KEY (`kd_warna`) REFERENCES `warna` (`kd_warna`),
  CONSTRAINT `produk_ibfk_5` FOREIGN KEY (`kd_foto`) REFERENCES `foto` (`kd_foto`),
  CONSTRAINT `produk_ibfk_6` FOREIGN KEY (`kd_distributor`) REFERENCES `distributor` (`kd_distributor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `retur_online` (
  `pesanan` bigint(20) unsigned NOT NULL,
  `alasan` varchar(500) NOT NULL,
  `keputusan` varchar(30) NOT NULL DEFAULT 'Diajukan',
  `catatan` varchar(500) DEFAULT NULL,
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stok_produk` (
  `kd_stok` int(6) NOT NULL AUTO_INCREMENT,
  `kode_stok` varchar(15) DEFAULT NULL,
  `tgl_masuk` date NOT NULL,
  `kd_barang` int(6) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `harga_beli` float NOT NULL,
  `harga_jual` float NOT NULL,
  PRIMARY KEY (`kd_stok`),
  UNIQUE KEY `kode_stok` (`kode_stok`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ukuran` (
  `kd_ukuran` int(6) NOT NULL,
  `kode_ukuran` varchar(10) DEFAULT NULL,
  `nm_ukuran` varchar(225) NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`kd_ukuran`),
  UNIQUE KEY `kode_ukuran` (`kode_ukuran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ulasan` (
  `pesanan` bigint(20) unsigned NOT NULL,
  `kode` varchar(100) NOT NULL,
  `bintang` tinyint(4) NOT NULL,
  `komentar` varchar(500) NOT NULL,
  PRIMARY KEY (`pesanan`,`kode`),
  KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `kd_user` int(6) NOT NULL,
  `username` varchar(225) NOT NULL,
  `password` varchar(225) NOT NULL,
  `email` varchar(225) NOT NULL,
  `no_telp` varchar(13) NOT NULL,
  `alamat` text NOT NULL,
  `foto_ktp` varchar(225) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `level` enum('Admin','Kasir') DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Nonaktif',
  PRIMARY KEY (`kd_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warna` (
  `kd_warna` int(6) NOT NULL,
  `kode_warna` varchar(10) DEFAULT NULL,
  `nm_warna` varchar(225) NOT NULL,
  PRIMARY KEY (`kd_warna`),
  UNIQUE KEY `kode_warna` (`kode_warna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

