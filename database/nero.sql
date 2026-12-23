-- =========================================================
-- NERO - Koperasi ULBI (Purchasing Management System)
-- Skema ERD dosen + data stok koperasi
-- Tabel: users, kategori, supplier, barang, pembelian,
--        detail_pembelian, stok_opname  (tanpa modul penjualan)
-- Dump otomatis dari database db_nero
-- =========================================================
-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_nero
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Current Database: `db_nero`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `db_nero` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `db_nero`;

--
-- Table structure for table `barang`
--

DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(20) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nama_barang` varchar(120) NOT NULL,
  `satuan` varchar(20) NOT NULL DEFAULT 'pcs',
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_barang`),
  UNIQUE KEY `kode_barang` (`kode_barang`),
  KEY `fk_barang_kategori` (`id_kategori`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=253 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barang`
--

LOCK TABLES `barang` WRITE;
/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` VALUES (1,'BRG-001',1,'Isoplus','pcs',3000.00,3600.00,12,1),(2,'BRG-002',1,'Coca Cola 250 ml','pcs',4500.00,5400.00,4,1),(3,'BRG-003',1,'Fanta 250 ml','pcs',4500.00,5400.00,7,1),(4,'BRG-004',1,'Sprite 250 ml','pcs',4500.00,5400.00,7,1),(5,'BRG-005',1,'Pucly 250 ml','pcs',4250.00,5100.00,8,1),(6,'BRG-006',1,'Teh Botol Kotak 250 ml','botol',3000.00,3600.00,10,1),(7,'BRG-007',1,'Fruit Tea 500 ml','pcs',4000.00,4800.00,18,1),(8,'BRG-008',1,'Tebs 500 ml','pcs',5500.00,6600.00,8,1),(9,'BRG-009',1,'Teh Botol 500 ml','botol',4000.00,4800.00,12,1),(10,'BRG-010',1,'VIT 550 ml','pcs',2000.00,2400.00,36,3),(11,'BRG-011',1,'Vit 1500 ml','pcs',4000.00,4800.00,9,1),(12,'BRG-012',1,'Vit 330 ml','pcs',1600.00,1900.00,34,3),(13,'BRG-013',1,'Aqua 1500 ml','pcs',4750.00,5700.00,21,2),(14,'BRG-014',1,'Aqua 600 ml','pcs',2000.00,2400.00,62,6),(15,'BRG-015',1,'Le Mineral 1500 ml','pcs',4750.00,5700.00,14,1),(16,'BRG-016',1,'Le Mineral 330 ml','pcs',1900.00,2300.00,60,6),(17,'BRG-017',1,'Ades 1500 ml','pcs',5000.00,6000.00,7,1),(18,'BRG-018',1,'Prima 600 ml','pcs',2000.00,2400.00,15,1),(19,'BRG-019',1,'Pocari Sweat 350 ml','pcs',6000.00,7200.00,6,1),(20,'BRG-020',1,'Pocari Sweat 500 ml','pcs',7000.00,8400.00,12,1),(21,'BRG-021',1,'Larutan Cap Kaki Tiga 200 ml','pcs',2500.00,3000.00,5,1),(22,'BRG-022',1,'Larutan Cap Panda','pcs',5500.00,6600.00,3,1),(23,'BRG-023',1,'Larutan Kaki Tiga Kaleng','kaleng',5000.00,6000.00,12,1),(24,'BRG-024',1,'Kratingdaeng 150 ml','pcs',5000.00,6000.00,5,1),(25,'BRG-025',1,'Milo Kaleng 240 ml','kaleng',7000.00,8400.00,4,1),(26,'BRG-026',1,'Nescafe Kaleng','kaleng',7000.00,8400.00,3,1),(27,'BRG-027',1,'You C1000 Botol 140 ml','botol',7000.00,8400.00,16,1),(28,'BRG-028',1,'Cool Time','pcs',3000.00,3600.00,2,1),(29,'BRG-029',1,'Milku Stroberi','pcs',2500.00,3000.00,50,5),(30,'BRG-030',1,'Milku Coklat','pcs',2500.00,3000.00,24,2),(31,'BRG-031',1,'Lucky Day','pcs',4500.00,5400.00,16,1),(32,'BRG-032',1,'Fresta Melati','pcs',3500.00,4200.00,41,4),(33,'BRG-033',1,'Bintang Jero','pcs',7500.00,9000.00,6,1),(34,'BRG-034',1,'Adem Sari Chingku Botol','botol',6750.00,8100.00,11,1),(35,'BRG-035',1,'Adem Sari Chingku Kaleng','kaleng',6750.00,8100.00,8,1),(36,'BRG-036',1,'Pucuk Harum','pcs',3250.00,3900.00,61,6),(37,'BRG-037',1,'Cimory','pcs',7750.00,9300.00,13,1),(38,'BRG-038',1,'Javana','pcs',2750.00,3300.00,19,1),(39,'BRG-039',1,'Floridina','pcs',2750.00,3300.00,13,1),(40,'BRG-040',1,'Mizone','pcs',4500.00,5400.00,11,1),(41,'BRG-041',1,'Fruit Tea 350 ml','pcs',4000.00,4800.00,10,1),(42,'BRG-042',1,'Hydro Coco 250 ml','pcs',5500.00,6600.00,16,1),(43,'BRG-043',1,'Hydro Coco 330 ml','pcs',6500.00,7800.00,24,2),(44,'BRG-044',1,'Ultra Low Fat Coklat 200 ml','pcs',5000.00,6000.00,15,1),(45,'BRG-045',1,'Ultra Full Cream 250 ml','pcs',5000.00,6000.00,11,1),(46,'BRG-046',1,'Ultra Strobery 250 ml','pcs',5000.00,6000.00,6,1),(47,'BRG-047',1,'Ultra Coklat 250 ml','pcs',5000.00,6000.00,9,1),(48,'BRG-048',1,'Teh Kotak 300 ml','kotak',3000.00,3600.00,44,4),(49,'BRG-049',1,'Susu Kurma Kaleng','kaleng',9000.00,10800.00,7,1),(50,'BRG-050',1,'Kopi Kenangan','pcs',5500.00,6600.00,22,2),(51,'BRG-051',1,'Nutriboost','pcs',6000.00,7200.00,15,1),(52,'BRG-052',1,'Milo Kotak','kotak',5500.00,6600.00,10,1),(53,'BRG-053',1,'Bear Brand','pcs',10000.00,11500.00,6,1),(54,'BRG-054',1,'Golda','pcs',2500.00,3000.00,56,5),(55,'BRG-055',1,'Kopiko 78C','pcs',5750.00,6900.00,19,1),(56,'BRG-056',1,'Tora Cafe Botol','botol',3750.00,4500.00,33,3),(57,'BRG-057',1,'Good Day Botol','botol',6000.00,7200.00,15,1),(58,'BRG-058',1,'Fresta Madu','pcs',3800.00,4600.00,12,1),(59,'BRG-059',1,'Galon Aqua','pcs',19000.00,21900.00,3,1),(60,'BRG-060',1,'Galon Isi Ulang','pcs',4000.00,4800.00,8,1),(61,'BRG-061',1,'Nu Green Tea','pcs',3800.00,4600.00,60,6),(62,'BRG-062',1,'Nipis Madu','pcs',3750.00,4500.00,48,4),(63,'BRG-063',1,'Youghurt','pcs',8500.00,10200.00,12,1),(64,'BRG-064',1,'Cincau Panda','pcs',6250.00,7500.00,11,1),(65,'BRG-065',1,'Gelas Teh','gelas',17500.00,20100.00,22,2),(66,'BRG-066',1,'Mineral Gelas','gelas',19000.00,21900.00,2,1),(67,'BRG-067',1,'Ice Cream','pcs',4500.00,5400.00,186,18),(68,'BRG-068',1,'ABC Botol','botol',4650.00,5600.00,26,2),(69,'BRG-069',1,'Lemon Madu','pcs',2750.00,3300.00,18,1),(70,'BRG-070',1,'Kopiko Lucy Day','pcs',4500.00,5400.00,23,2),(71,'BRG-071',1,'Cap Panda','pcs',6250.00,7500.00,4,1),(72,'BRG-072',1,'Tujuh Kurma','pcs',10100.00,11600.00,7,1),(73,'BRG-073',1,'Sprite 390 ml','pcs',4700.00,5600.00,18,1),(74,'BRG-074',1,'Coca Cola 390 ml','pcs',4700.00,5600.00,4,1),(75,'BRG-075',1,'Fanta 390 ml','pcs',4700.00,5600.00,10,1),(76,'BRG-076',1,'Aqua Galon','pcs',20000.00,23000.00,6,1),(77,'BRG-077',1,'Isi Ulang','pcs',4500.00,5400.00,5,1),(78,'BRG-078',1,'Susu Greensfel 105 ml','pcs',3750.00,4500.00,5,1),(79,'BRG-079',1,'Milo Kotak 110 ml','kotak',4000.00,4800.00,6,1),(80,'BRG-080',1,'Sunkist Isotonik','pcs',4500.00,5400.00,12,1),(81,'BRG-081',1,'Hydro Plus','pcs',3000.00,3600.00,8,1),(82,'BRG-082',1,'Kiranti','pcs',6500.00,7800.00,4,1),(83,'BRG-083',1,'Power Ride','pcs',5000.00,6000.00,27,2),(84,'BRG-084',1,'T Gelas','gelas',1550.00,1900.00,30,3),(85,'BRG-085',1,'Yoghurt Jambu','pcs',1950.00,2300.00,20,2),(86,'BRG-086',1,'Aquviva 700 ml','pcs',2000.00,2400.00,13,1),(87,'BRG-087',1,'Kapal Api Signature Botol','botol',4750.00,5700.00,10,1),(88,'BRG-088',2,'Decolsin','pcs',1000.00,1200.00,9,1),(89,'BRG-089',2,'Poldamix','pcs',1000.00,1200.00,10,1),(90,'BRG-090',2,'Sanmol','pcs',1000.00,1200.00,4,1),(91,'BRG-091',2,'OBH Kombi','pcs',1250.00,1500.00,20,2),(92,'BRG-092',2,'Remacil','pcs',1000.00,1200.00,13,1),(93,'BRG-093',2,'Antimo','pcs',750.00,1000.00,10,1),(94,'BRG-094',2,'Stopcool','pcs',1000.00,1200.00,7,1),(95,'BRG-095',2,'Mixagrib','pcs',1000.00,1200.00,17,1),(96,'BRG-096',2,'Paracetamol','pcs',1000.00,1200.00,38,3),(97,'BRG-097',2,'CTM','pcs',1000.00,1200.00,6,1),(98,'BRG-098',2,'JMK Strongmart','pcs',1000.00,1200.00,4,1),(99,'BRG-099',2,'Paramex','pcs',1000.00,1200.00,19,1),(100,'BRG-100',2,'Mextril','pcs',1000.00,1200.00,4,1),(101,'BRG-101',2,'Decolgen','pcs',1000.00,1200.00,12,1),(102,'BRG-102',2,'Bodrex','pcs',1000.00,1200.00,54,5),(103,'BRG-103',2,'Oskadon','pcs',1000.00,1200.00,26,2),(104,'BRG-104',2,'Ultra Flu','pcs',1000.00,1200.00,6,1),(105,'BRG-105',2,'Diapet','pcs',1000.00,1200.00,7,1),(106,'BRG-106',2,'Entrostop','pcs',1000.00,1200.00,19,1),(107,'BRG-107',2,'Promag','pcs',1000.00,1200.00,43,4),(108,'BRG-108',2,'Tolak Angin','pcs',3250.00,3900.00,17,1),(109,'BRG-109',2,'Komik','pcs',1250.00,1500.00,19,1),(110,'BRG-110',2,'Panadol','pcs',1000.00,1200.00,40,4),(111,'BRG-111',2,'Extra Joss','pcs',1000.00,1200.00,10,1),(112,'BRG-112',2,'Soptek','pcs',1500.00,1800.00,73,7),(113,'BRG-113',2,'Pepsodent','pcs',5000.00,6000.00,6,1),(114,'BRG-114',2,'Sabun','pcs',2500.00,3000.00,9,1),(115,'BRG-115',2,'Hand Body','pcs',5000.00,6000.00,2,1),(116,'BRG-116',2,'Rexona','pcs',1750.00,2100.00,10,1),(117,'BRG-117',2,'Sunlight','pcs',1800.00,2200.00,12,1),(118,'BRG-118',2,'Rinso','pcs',800.00,1000.00,15,1),(119,'BRG-119',2,'Tissu Kecil','pcs',1500.00,1800.00,30,3),(120,'BRG-120',2,'Tissu Besar','pcs',10000.00,11500.00,8,1),(121,'BRG-121',3,'Piatos Besar','pcs',8500.00,10200.00,4,1),(122,'BRG-122',3,'Roti Medina','pcs',7000.00,8400.00,19,1),(123,'BRG-123',3,'Roti 3000','pcs',2500.00,3000.00,50,5),(124,'BRG-124',3,'Roti 2000','pcs',1500.00,1800.00,39,3),(125,'BRG-125',3,'Hatari','pcs',7000.00,8400.00,2,1),(126,'BRG-126',3,'Biskuit Roma Kelapa','pcs',10000.00,11500.00,2,1),(127,'BRG-127',3,'Roma Sari Gandum','pcs',8000.00,9600.00,6,1),(128,'BRG-128',3,'Wafelo Besar','pcs',6000.00,7200.00,6,1),(129,'BRG-129',3,'Snack 2000','pcs',1750.00,2100.00,440,44),(130,'BRG-130',3,'Beng Beng','pcs',2000.00,2400.00,12,1),(131,'BRG-131',3,'Black Thunder','pcs',3000.00,3600.00,13,1),(132,'BRG-132',3,'Indomie','pcs',2750.00,3300.00,49,4),(133,'BRG-133',4,'Sampoerna Mild 16','bungkus',33500.00,38500.00,3,1),(134,'BRG-134',4,'Sampoerna Mild 12','bungkus',25500.00,29300.00,2,1),(135,'BRG-135',4,'Sampoerna Evolution','bungkus',44500.00,51200.00,1,1),(136,'BRG-136',4,'Twiz','bungkus',27500.00,31600.00,3,1),(137,'BRG-137',4,'Dji Sam Soe','bungkus',19750.00,22700.00,4,1),(138,'BRG-138',4,'Magnum Filter','bungkus',24500.00,28200.00,5,1),(139,'BRG-139',4,'Marlboro','bungkus',51250.00,58900.00,2,1),(140,'BRG-140',4,'Marlboro FB','bungkus',24950.00,28700.00,3,1),(141,'BRG-141',4,'Magnum Kretek','bungkus',18500.00,21300.00,3,1),(142,'BRG-142',4,'Sampoerna Prima','bungkus',1500.00,1800.00,2,1),(143,'BRG-143',4,'Jarum Kretek','bungkus',15750.00,18100.00,15,1),(144,'BRG-144',4,'Bhumi','bungkus',9500.00,11400.00,2,1),(145,'BRG-145',4,'Brown Copy','bungkus',15500.00,17800.00,3,1),(146,'BRG-146',4,'Camel Kretek','bungkus',14500.00,16700.00,2,1),(147,'BRG-147',4,'Surya 12','bungkus',25650.00,29500.00,3,1),(148,'BRG-148',4,'Signatur','bungkus',25950.00,29800.00,6,1),(149,'BRG-149',4,'Mld Plus Cola','bungkus',29750.00,34200.00,3,1),(150,'BRG-150',4,'Esse Bery Pop','bungkus',33250.00,38200.00,2,1),(151,'BRG-151',4,'Jazy Bold','bungkus',32000.00,36800.00,3,1),(152,'BRG-152',4,'Gudang Garam','bungkus',26150.00,30100.00,5,1),(153,'BRG-153',4,'LA','bungkus',34500.00,39700.00,6,1),(154,'BRG-154',4,'Sampoerna Kretek','bungkus',15250.00,17500.00,2,1),(155,'BRG-155',4,'303','bungkus',12950.00,14900.00,2,1),(156,'BRG-156',4,'Cello','bungkus',9500.00,11400.00,2,1),(157,'BRG-157',4,'Jarum Expreso Gold','bungkus',17850.00,20500.00,3,1),(158,'BRG-158',4,'Jarum D','bungkus',15250.00,17500.00,4,1),(159,'BRG-159',4,'Dji Sam Soe Revil','bungkus',19000.00,21900.00,2,1),(160,'BRG-160',4,'Class Mild','bungkus',26500.00,30500.00,4,1),(161,'BRG-161',4,'Djarum Super 12','bungkus',22500.00,25900.00,4,1),(162,'BRG-162',4,'Camel 16','bungkus',27250.00,31300.00,5,1),(163,'BRG-163',4,'Camel 12','bungkus',19500.00,22400.00,2,1),(164,'BRG-164',4,'Djarum Expresso','bungkus',16000.00,18400.00,2,1),(165,'BRG-165',4,'Jazi Bold','bungkus',20000.00,23000.00,1,1),(166,'BRG-166',4,'Jazi Max','bungkus',17000.00,19600.00,1,1),(167,'BRG-167',4,'Jazi Kretek','bungkus',8000.00,9600.00,1,1),(168,'BRG-168',4,'Gudang Garam Filter','bungkus',22500.00,25900.00,6,1),(169,'BRG-169',4,'Surya','bungkus',28500.00,32800.00,3,1),(170,'BRG-170',4,'LA Filter','bungkus',24500.00,28200.00,4,1),(171,'BRG-171',4,'Cremy Latte','pcs',1700.00,2000.00,13,1),(172,'BRG-172',4,'Susu Kaleng Bendera','kaleng',12250.00,14100.00,1,1),(173,'BRG-173',4,'Bumbu Desaku','pcs',2000.00,2400.00,10,1),(174,'BRG-174',4,'Masako','pcs',750.00,1000.00,12,1),(175,'BRG-175',4,'Kecap ABC','pcs',1500.00,1800.00,9,1),(176,'BRG-176',4,'Susu Sachet','sachet',1750.00,2100.00,19,1),(177,'BRG-177',4,'Angel Sari','pcs',1500.00,1800.00,16,1),(178,'BRG-178',5,'Uhu Stick','pcs',4000.00,4800.00,6,1),(179,'BRG-179',5,'Pocket Pensil','pcs',2000.00,2400.00,12,1),(180,'BRG-180',5,'Joyko Mechanical Pensil Leds','pcs',3000.00,3600.00,30,3),(181,'BRG-181',5,'Snowman White Board Marker','pcs',5000.00,6000.00,34,3),(182,'BRG-182',5,'Penghapus Faber Castell','pcs',1500.00,1800.00,85,8),(183,'BRG-183',5,'Paper Clips No. 5','pcs',2700.00,3200.00,3,1),(184,'BRG-184',5,'Binder Clips No. 105','pcs',2000.00,2400.00,24,2),(185,'BRG-185',5,'Binder Clips No. 200','pcs',7000.00,8400.00,6,1),(186,'BRG-186',5,'Binder Clips No. 155','pcs',4000.00,4800.00,3,1),(187,'BRG-187',5,'Binder Clips No. 260','pcs',10000.00,11500.00,3,1),(188,'BRG-188',5,'Staples Etona No. 10','pcs',2000.00,2400.00,11,1),(189,'BRG-189',5,'Ballpoint Kantor','pcs',10000.00,11500.00,4,1),(190,'BRG-190',5,'Kwitansi Besar','pcs',5000.00,6000.00,6,1),(191,'BRG-191',5,'Kwitansi Kecil','pcs',2000.00,2400.00,4,1),(192,'BRG-192',5,'Staples Etona No. 3','pcs',3000.00,3600.00,15,1),(193,'BRG-193',5,'CD Label Toker','pcs',1500.00,1800.00,25,2),(194,'BRG-194',5,'Mouse Komputer','pcs',25000.00,28800.00,1,1),(195,'BRG-195',5,'Buku Campus','pcs',3000.00,3600.00,10,1),(196,'BRG-196',5,'Buku Sidu 58','pcs',2500.00,3000.00,14,1),(197,'BRG-197',5,'Penggaris 30 cm','pcs',2500.00,3000.00,19,1),(198,'BRG-198',5,'Batre ABC Besar','pcs',6500.00,7800.00,6,1),(199,'BRG-199',5,'Batre ABC Sedang','pcs',3500.00,4200.00,20,2),(200,'BRG-200',5,'Batre ABC Kecil','pcs',1500.00,1800.00,4,1),(201,'BRG-201',5,'Alkaline AA','pcs',13500.00,15500.00,5,1),(202,'BRG-202',5,'Champ Pembalut','pcs',3500.00,4200.00,18,1),(203,'BRG-203',5,'Molto','pcs',400.00,500.00,10,1),(204,'BRG-204',5,'Tissu Kecil','pcs',1000.00,1200.00,20,2),(205,'BRG-205',5,'Tissu Besar','pcs',10000.00,11500.00,15,1),(206,'BRG-206',5,'Teh Sosro Celup Dus','dus',4750.00,5700.00,3,1),(207,'BRG-207',5,'Shampo Sachet','sachet',500.00,700.00,85,8),(208,'BRG-208',5,'HB Marina','pcs',4500.00,5400.00,5,1),(209,'BRG-209',5,'Sikat Gigi','pcs',2500.00,3000.00,5,1),(210,'BRG-210',5,'Sendal Jepit','pcs',12500.00,14400.00,9,1),(211,'BRG-211',5,'Gula Putih','pcs',4000.00,4800.00,4,1),(212,'BRG-212',5,'Kopi Kapal Api Sedang','pcs',3500.00,4200.00,1,1),(213,'BRG-213',5,'Bodrex','pcs',3500.00,4200.00,10,1),(214,'BRG-214',5,'Oskadon','pcs',1700.00,2000.00,10,1),(215,'BRG-215',5,'Ultra Flu','pcs',1800.00,2200.00,8,1),(216,'BRG-216',5,'Diapet','pcs',1750.00,2100.00,8,1),(217,'BRG-217',5,'Entrostop','pcs',1700.00,2000.00,2,1),(218,'BRG-218',5,'Promag','pcs',7500.00,9000.00,4,1),(219,'BRG-219',5,'Tolak Angin','pcs',3250.00,3900.00,9,1),(220,'BRG-220',5,'Komix','pcs',1250.00,1500.00,25,2),(221,'BRG-221',5,'Panadol','pcs',750.00,1000.00,20,2),(222,'BRG-222',5,'Hexos','pcs',1800.00,2200.00,4,1),(223,'BRG-223',5,'Permen','pcs',7500.00,9000.00,9,1),(224,'BRG-224',5,'Hansaplas','pcs',450.00,600.00,25,2),(225,'BRG-225',5,'Indomie Pop Mie','pcs',4500.00,5400.00,28,2),(226,'BRG-226',5,'Cemilan','pcs',10000.00,11500.00,17,1),(227,'BRG-227',5,'Oreo','pcs',1750.00,2100.00,110,11),(228,'BRG-228',5,'Permen Mint','pcs',8000.00,9600.00,7,1),(229,'BRG-229',5,'Big Babol','pcs',1900.00,2300.00,4,1),(230,'BRG-230',5,'Sosis','pcs',800.00,1000.00,12,1),(231,'BRG-231',5,'Chocky','pcs',750.00,1000.00,10,1),(232,'BRG-232',5,'Gery Roll','pcs',800.00,1000.00,20,2),(233,'BRG-233',5,'Nabati Wafer Besar','pcs',5000.00,6000.00,1,1),(234,'BRG-234',5,'Kaos Kaki','pcs',8000.00,9600.00,4,1),(235,'BRG-235',5,'Rexona Roll','pcs',3000.00,3600.00,1,1),(236,'BRG-236',5,'OBH Combi','pcs',1000.00,1200.00,5,1),(237,'BRG-237',5,'Vitacimin','pcs',1500.00,1800.00,2,1),(238,'BRG-238',5,'Tasgin','pcs',1500.00,1800.00,2,1),(239,'BRG-239',5,'Sanmol Tablet','pcs',1000.00,1200.00,16,1),(240,'BRG-240',5,'Decolgen Tablet','pcs',1000.00,1200.00,4,1),(241,'BRG-241',5,'Sanafiu','pcs',1000.00,1200.00,4,1),(242,'BRG-242',5,'CTM Tablet','pcs',1000.00,1200.00,4,1),(243,'BRG-243',5,'Garuda Atom','pcs',1750.00,2100.00,11,1),(244,'BRG-244',5,'Garuda Kulit','pcs',750.00,1000.00,25,2),(245,'BRG-245',5,'Kacang Koro','pcs',750.00,1000.00,13,1),(246,'BRG-246',5,'Amplop Kecil','pcs',300.00,400.00,150,15),(247,'BRG-247',5,'Korek Besin','pcs',1750.00,2100.00,21,2),(248,'BRG-248',5,'ABC Power Kecil','pcs',2750.00,3300.00,20,2),(249,'BRG-249',5,'ABC Power Besar','pcs',3250.00,3900.00,1,1),(250,'BRG-250',5,'Alkaline Kecil','pcs',6000.00,7200.00,6,1),(251,'BRG-251',5,'ABC Biru Kecil','pcs',2000.00,2400.00,26,2),(252,'BRG-252',5,'Everyday Batrei','pcs',2750.00,3300.00,2,1);
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pembelian`
--

DROP TABLE IF EXISTS `detail_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pembelian` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_pembelian` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detail`),
  KEY `fk_dp_pembelian` (`id_pembelian`),
  KEY `fk_dp_barang` (`id_barang`),
  CONSTRAINT `fk_dp_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dp_pembelian` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=253 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pembelian`
--

LOCK TABLES `detail_pembelian` WRITE;
/*!40000 ALTER TABLE `detail_pembelian` DISABLE KEYS */;
INSERT INTO `detail_pembelian` VALUES (1,5,1,10,3000.00,30000.00),(2,8,2,4,4500.00,18000.00),(3,1,3,7,4500.00,31500.00),(4,5,4,7,4500.00,31500.00),(5,8,5,8,4250.00,34000.00),(6,1,6,10,3000.00,30000.00),(7,5,7,18,4000.00,72000.00),(8,8,8,8,5500.00,44000.00),(9,1,9,12,4000.00,48000.00),(10,5,10,36,2000.00,72000.00),(11,8,11,9,4000.00,36000.00),(12,1,12,34,1600.00,54400.00),(13,5,13,21,4750.00,99750.00),(14,8,14,62,2000.00,124000.00),(15,1,15,14,4750.00,66500.00),(16,5,16,60,1900.00,114000.00),(17,8,17,7,5000.00,35000.00),(18,1,18,15,2000.00,30000.00),(19,5,19,6,6000.00,36000.00),(20,8,20,12,7000.00,84000.00),(21,1,21,5,2500.00,12500.00),(22,5,22,3,5500.00,16500.00),(23,8,23,12,5000.00,60000.00),(24,1,24,5,5000.00,25000.00),(25,5,25,4,7000.00,28000.00),(26,8,26,3,7000.00,21000.00),(27,1,27,16,7000.00,112000.00),(28,5,28,2,3000.00,6000.00),(29,8,29,50,2500.00,125000.00),(30,1,30,24,2500.00,60000.00),(31,5,31,16,4500.00,72000.00),(32,8,32,41,3500.00,143500.00),(33,1,33,6,7500.00,45000.00),(34,5,34,11,6750.00,74250.00),(35,8,35,8,6750.00,54000.00),(36,1,36,62,3250.00,201500.00),(37,5,37,13,7750.00,100750.00),(38,8,38,19,2750.00,52250.00),(39,1,39,13,2750.00,35750.00),(40,5,40,11,4500.00,49500.00),(41,8,41,10,4000.00,40000.00),(42,1,42,16,5500.00,88000.00),(43,5,43,24,6500.00,156000.00),(44,8,44,15,5000.00,75000.00),(45,1,45,11,5000.00,55000.00),(46,5,46,6,5000.00,30000.00),(47,8,47,9,5000.00,45000.00),(48,1,48,44,3000.00,132000.00),(49,5,49,7,9000.00,63000.00),(50,8,50,22,5500.00,121000.00),(51,1,51,15,6000.00,90000.00),(52,5,52,10,5500.00,55000.00),(53,8,53,6,10000.00,60000.00),(54,1,54,56,2500.00,140000.00),(55,5,55,19,5750.00,109250.00),(56,8,56,33,3750.00,123750.00),(57,1,57,15,6000.00,90000.00),(58,5,58,12,3800.00,45600.00),(59,8,59,3,19000.00,57000.00),(60,1,60,8,4000.00,32000.00),(61,5,61,60,3800.00,228000.00),(62,8,62,48,3750.00,180000.00),(63,1,63,12,8500.00,102000.00),(64,5,64,10,6250.00,62500.00),(65,8,65,22,17500.00,385000.00),(66,1,66,2,19000.00,38000.00),(67,5,67,186,4500.00,837000.00),(68,8,68,26,4650.00,120900.00),(69,1,69,18,2750.00,49500.00),(70,5,70,23,4500.00,103500.00),(71,8,71,4,6250.00,25000.00),(72,1,72,7,10100.00,70700.00),(73,5,73,18,4700.00,84600.00),(74,8,74,4,4700.00,18800.00),(75,1,75,10,4700.00,47000.00),(76,5,76,6,20000.00,120000.00),(77,8,77,5,4500.00,22500.00),(78,1,78,5,3750.00,18750.00),(79,5,79,6,4000.00,24000.00),(80,8,80,12,4500.00,54000.00),(81,1,81,8,3000.00,24000.00),(82,5,82,4,6500.00,26000.00),(83,8,83,27,5000.00,135000.00),(84,1,84,30,1550.00,46500.00),(85,5,85,20,1950.00,39000.00),(86,8,86,13,2000.00,26000.00),(87,1,87,10,4750.00,47500.00),(88,2,88,9,1000.00,9000.00),(89,7,89,10,1000.00,10000.00),(90,2,90,4,1000.00,4000.00),(91,7,91,20,1250.00,25000.00),(92,2,92,13,1000.00,13000.00),(93,7,93,10,750.00,7500.00),(94,2,94,7,1000.00,7000.00),(95,7,95,17,1000.00,17000.00),(96,2,96,38,1000.00,38000.00),(97,7,97,6,1000.00,6000.00),(98,2,98,4,1000.00,4000.00),(99,7,99,19,1000.00,19000.00),(100,2,100,4,1000.00,4000.00),(101,7,101,11,1000.00,11000.00),(102,2,102,54,1000.00,54000.00),(103,7,103,26,1000.00,26000.00),(104,2,104,6,1000.00,6000.00),(105,7,105,7,1000.00,7000.00),(106,2,106,19,1000.00,19000.00),(107,7,107,43,1000.00,43000.00),(108,2,108,17,3250.00,55250.00),(109,7,109,19,1250.00,23750.00),(110,2,110,40,1000.00,40000.00),(111,7,111,10,1000.00,10000.00),(112,2,112,73,1500.00,109500.00),(113,7,113,6,5000.00,30000.00),(114,2,114,9,2500.00,22500.00),(115,7,115,2,5000.00,10000.00),(116,2,116,10,1750.00,17500.00),(117,7,117,12,1800.00,21600.00),(118,2,118,15,800.00,12000.00),(119,7,119,30,1500.00,45000.00),(120,2,120,8,10000.00,80000.00),(121,6,121,4,8500.00,34000.00),(122,3,122,19,7000.00,133000.00),(123,6,123,50,2500.00,125000.00),(124,3,124,39,1500.00,58500.00),(125,6,125,2,7000.00,14000.00),(126,3,126,2,10000.00,20000.00),(127,6,127,6,8000.00,48000.00),(128,3,128,6,6000.00,36000.00),(129,6,129,440,1750.00,770000.00),(130,3,130,12,2000.00,24000.00),(131,6,131,13,3000.00,39000.00),(132,3,132,49,2750.00,134750.00),(133,6,133,3,33500.00,100500.00),(134,3,134,2,25500.00,51000.00),(135,6,135,1,44500.00,44500.00),(136,3,136,3,27500.00,82500.00),(137,6,137,4,19750.00,79000.00),(138,3,138,5,24500.00,122500.00),(139,6,139,2,51250.00,102500.00),(140,3,140,3,24950.00,74850.00),(141,6,141,3,18500.00,55500.00),(142,3,142,2,1500.00,3000.00),(143,6,143,15,15750.00,236250.00),(144,3,144,2,9500.00,19000.00),(145,6,145,3,15500.00,46500.00),(146,3,146,2,14500.00,29000.00),(147,6,147,3,25650.00,76950.00),(148,3,148,6,25950.00,155700.00),(149,6,149,3,29750.00,89250.00),(150,3,150,2,33250.00,66500.00),(151,6,151,3,32000.00,96000.00),(152,3,152,5,26150.00,130750.00),(153,6,153,6,34500.00,207000.00),(154,3,154,2,15250.00,30500.00),(155,6,155,2,12950.00,25900.00),(156,3,156,2,9500.00,19000.00),(157,6,157,3,17850.00,53550.00),(158,3,158,4,15250.00,61000.00),(159,6,159,2,19000.00,38000.00),(160,3,160,4,26500.00,106000.00),(161,6,161,4,22500.00,90000.00),(162,3,162,5,27250.00,136250.00),(163,6,163,2,19500.00,39000.00),(164,3,164,2,16000.00,32000.00),(165,6,165,1,20000.00,20000.00),(166,3,166,1,17000.00,17000.00),(167,6,167,1,8000.00,8000.00),(168,3,168,6,22500.00,135000.00),(169,6,169,3,28500.00,85500.00),(170,3,170,4,24500.00,98000.00),(171,6,171,11,1700.00,18700.00),(172,3,172,1,12250.00,12250.00),(173,6,173,10,2000.00,20000.00),(174,3,174,12,750.00,9000.00),(175,6,175,9,1500.00,13500.00),(176,3,176,19,1750.00,33250.00),(177,6,177,16,1500.00,24000.00),(178,4,178,6,4000.00,24000.00),(179,4,179,12,2000.00,24000.00),(180,4,180,30,3000.00,90000.00),(181,4,181,34,5000.00,170000.00),(182,4,182,85,1500.00,127500.00),(183,4,183,3,2700.00,8100.00),(184,4,184,24,2000.00,48000.00),(185,4,185,6,7000.00,42000.00),(186,4,186,3,4000.00,12000.00),(187,4,187,3,10000.00,30000.00),(188,4,188,11,2000.00,22000.00),(189,4,189,4,10000.00,40000.00),(190,4,190,6,5000.00,30000.00),(191,4,191,4,2000.00,8000.00),(192,4,192,15,3000.00,45000.00),(193,4,193,25,1500.00,37500.00),(194,4,194,1,25000.00,25000.00),(195,4,195,10,3000.00,30000.00),(196,4,196,14,2500.00,35000.00),(197,4,197,19,2500.00,47500.00),(198,4,198,6,6500.00,39000.00),(199,4,199,20,3500.00,70000.00),(200,4,200,4,1500.00,6000.00),(201,4,201,5,13500.00,67500.00),(202,4,202,18,3500.00,63000.00),(203,4,203,10,400.00,4000.00),(204,4,204,20,1000.00,20000.00),(205,4,205,15,10000.00,150000.00),(206,4,206,3,4750.00,14250.00),(207,4,207,85,500.00,42500.00),(208,4,208,5,4500.00,22500.00),(209,4,209,5,2500.00,12500.00),(210,4,210,8,12500.00,100000.00),(211,4,211,4,4000.00,16000.00),(212,4,212,1,3500.00,3500.00),(213,4,213,10,3500.00,35000.00),(214,4,214,10,1700.00,17000.00),(215,4,215,8,1800.00,14400.00),(216,4,216,8,1750.00,14000.00),(217,4,217,2,1700.00,3400.00),(218,4,218,4,7500.00,30000.00),(219,4,219,9,3250.00,29250.00),(220,4,220,25,1250.00,31250.00),(221,4,221,20,750.00,15000.00),(222,4,222,4,1800.00,7200.00),(223,4,223,9,7500.00,67500.00),(224,4,224,25,450.00,11250.00),(225,4,225,28,4500.00,126000.00),(226,4,226,17,10000.00,170000.00),(227,4,227,110,1750.00,192500.00),(228,4,228,7,8000.00,56000.00),(229,4,229,4,1900.00,7600.00),(230,4,230,12,800.00,9600.00),(231,4,231,10,750.00,7500.00),(232,4,232,20,800.00,16000.00),(233,4,233,1,5000.00,5000.00),(234,4,234,4,8000.00,32000.00),(235,4,235,1,3000.00,3000.00),(236,4,236,5,1000.00,5000.00),(237,4,237,2,1500.00,3000.00),(238,4,238,2,1500.00,3000.00),(239,4,239,16,1000.00,16000.00),(240,4,240,4,1000.00,4000.00),(241,4,241,4,1000.00,4000.00),(242,4,242,4,1000.00,4000.00),(243,4,243,11,1750.00,19250.00),(244,4,244,25,750.00,18750.00),(245,4,245,13,750.00,9750.00),(246,4,246,150,300.00,45000.00),(247,4,247,21,1750.00,36750.00),(248,4,248,20,2750.00,55000.00),(249,4,249,1,3250.00,3250.00),(250,4,250,6,6000.00,36000.00),(251,4,251,26,2000.00,52000.00),(252,4,252,2,2750.00,5500.00);
/*!40000 ALTER TABLE `detail_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (1,'Minuman'),(2,'Obat-obatan'),(3,'Makanan Ringan'),(4,'Rokok & Sembako'),(5,'ATK & Kebutuhan Rumah');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembelian`
--

DROP TABLE IF EXISTS `pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pembelian` (
  `id_pembelian` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(30) NOT NULL,
  `tanggal_pembelian` date NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `total_pembelian` decimal(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_pembelian`),
  UNIQUE KEY `no_transaksi` (`no_transaksi`),
  KEY `fk_pembelian_supplier` (`id_supplier`),
  KEY `fk_pembelian_user` (`id_user`),
  CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembelian_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembelian`
--

LOCK TABLES `pembelian` WRITE;
/*!40000 ALTER TABLE `pembelian` DISABLE KEYS */;
INSERT INTO `pembelian` VALUES (1,'PO-260715-001','2026-07-15',1,1,'Restock rutin koperasi',1823100.00),(2,'PO-260805-002','2026-08-05',2,1,'Restock rutin koperasi',494750.00),(3,'PO-260720-003','2026-07-20',3,1,'Restock rutin koperasi',1830300.00),(4,'PO-260925-004','2026-09-25',4,1,'Restock rutin koperasi',2747050.00),(5,'PO-260910-005','2026-09-10',1,1,'Restock rutin koperasi',2785700.00),(6,'PO-261015-006','2026-10-15',3,1,'Restock rutin koperasi',2600100.00),(7,'PO-261112-007','2026-11-12',2,1,'Restock rutin koperasi',311850.00),(8,'PO-261120-008','2026-11-20',1,1,'Restock rutin koperasi',2319700.00);
/*!40000 ALTER TABLE `pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stok_opname`
--

DROP TABLE IF EXISTS `stok_opname`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stok_opname` (
  `id_opname` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `id_barang` int(11) NOT NULL,
  `stok_sistem` int(11) NOT NULL,
  `stok_fisik` int(11) NOT NULL,
  `selisih` int(11) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_opname`),
  KEY `fk_opname_barang` (`id_barang`),
  KEY `fk_opname_user` (`id_user`),
  CONSTRAINT `fk_opname_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_opname_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stok_opname`
--

LOCK TABLES `stok_opname` WRITE;
/*!40000 ALTER TABLE `stok_opname` DISABLE KEYS */;
INSERT INTO `stok_opname` VALUES (1,'2026-11-25',1,10,12,2,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26'),(2,'2026-11-25',36,62,61,-1,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26'),(3,'2026-11-25',64,10,11,1,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26'),(4,'2026-11-25',101,11,12,1,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26'),(5,'2026-11-25',171,11,13,2,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26'),(6,'2026-11-25',210,8,9,1,'Hasil stok opname bulanan',1,'2026-11-30 08:51:26');
/*!40000 ALTER TABLE `stok_opname` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier`
--

DROP TABLE IF EXISTS `supplier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL AUTO_INCREMENT,
  `nama_supplier` varchar(120) NOT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_supplier`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier`
--

LOCK TABLES `supplier` WRITE;
/*!40000 ALTER TABLE `supplier` DISABLE KEYS */;
INSERT INTO `supplier` VALUES (1,'PT Minuman Nusantara','Jl. Soekarno-Hatta No. 210, Bandung','022-7301122'),(2,'PT Sehat Farma Medika','Jl. Raya Bekasi Km. 18, Jakarta Timur','021-8899001'),(3,'CV Pangan Sejahtera','Jl. Rungkut Industri No. 7, Surabaya','031-8712003'),(4,'PT Sumber Rejeki Kantor','Jl. Ahmad Yani No. 45, Yogyakarta','0274-556677');
/*!40000 ALTER TABLE `supplier` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner','kasir') NOT NULL DEFAULT 'kasir',
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Owner Koperasi','owner','$2y$10$2SVw2VtIwAeUUISdNDFy1e1O9OyQu6UH02bJSbkoEPCsPW3B1uMxO','owner'),(2,'Kasir Koperasi','kasir','$2y$10$CJNzyMpNI1tTn9V3Obp4JuXynMO9JpUXMj/Hw4eEim/8Tn3pK3Uv2','kasir');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-30 16:10:01
