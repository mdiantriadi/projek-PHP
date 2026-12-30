
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `brand` DISABLE KEYS */;
INSERT INTO `brand` VALUES (2,'BRD001','Nike','Brand pakaian dan sepatu sport global asal Amerika Serikat'),(200,'BRD002','Vans','Brand populer asal California yang terkenal dengan sepatu skatenya'),(2000,'BRD003','New Balance','Brand asal Amerika yang berfokus pada sepatu lari dan gaya hidup yang nyaman'),(20000,'BRD004','Puma','Brand olahraga asal Jerman yang terkenal dengan produk sepatu lari, sepak bola, dan gaya hidup kasual berkarakter sporty'),(200000,'BRD005','Adidas','Brand perlengkapan olahraga ikonik asal Jerman dengan logo tiga garis');
/*!40000 ALTER TABLE `brand` ENABLE KEYS */;

/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (1,'KAT001','Sneakers','Sepatu kasual untuk penggunaan sehari-hari, santai, dan gaya hidup'),(100,'KAT002','Sandal & Slips','Sandal, selop, dan sepatu kasual tanpa tali (slip-on)'),(1000,'KAT003','Boots & Safety','Sepatu boot kulit atau keselamatan kerja untuk medan berat'),(10000,'KAT004','Formal & Pantofel','Sepatu resmi/formal untuk acara formal, kantor, dan pesta'),(100000,'KAT005','Running & Olahraga','Sepatu khusus untuk lari, gym, basket, dan aktivitas olahraga');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;

/*!40000 ALTER TABLE `ukuran` DISABLE KEYS */;
INSERT INTO `ukuran` VALUES (39,'UKR001','39','Ukuran standar Indonesia / EU (Panjang kaki 24.5 cm)'),(40,'UKR002','40','Ukuran standar Indonesia / EU (Panjang kaki 25.0 cm)'),(41,'UKR003','41','Ukuran standar Indonesia / EU (Panjang kaki 25.5 cm)'),(42,'UKR004','42','Ukuran standar Indonesia / EU (Panjang kaki 26.0 cm)'),(43,'UKR005','43','Ukuran standar Indonesia / EU (Panjang kaki 26.5 cm)');
/*!40000 ALTER TABLE `ukuran` ENABLE KEYS */;

/*!40000 ALTER TABLE `warna` DISABLE KEYS */;
INSERT INTO `warna` VALUES (50,'WRN001','Hitam'),(51,'WRN002','Putih'),(52,'WRN003','Biru'),(53,'WRN004','Merah'),(54,'WRN005','Abu-Abu');
/*!40000 ALTER TABLE `warna` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

