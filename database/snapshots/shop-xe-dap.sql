-- CNM-be / MySQL 8.4 / 27-12-2026
-- Chỉ nhập vào schema TRỐNG. Chọn schema trước khi chạy toàn bộ tệp.
-- Đã có 01-shop, 02-rag, 14 migration và danh mục ShopCatalogSeeder.
-- 36 sản phẩm, 120 SKU, 104 lần nhập kho. Không kèm tài khoản hay tệp ảnh, GLB.
-- DB đã có dữ liệu: dùng seeder theo docs/13-du-lieu-mau.md thay vì nhập tệp này.

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bao_gia_dat_hang` (
  `ma_bao_gia` char(36) NOT NULL,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `du_lieu` mediumtext NOT NULL,
  `het_han` timestamp NOT NULL,
  `da_su_dung` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ma_bao_gia`),
  KEY `bao_gia_dat_hang_ma_nguoi_dung_foreign` (`ma_nguoi_dung`),
  KEY `bao_gia_dat_hang_het_han_index` (`het_han`),
  CONSTRAINT `bao_gia_dat_hang_ma_nguoi_dung_foreign` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bien_the_san_pham` (
  `ma_bien_the` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_san_pham` bigint unsigned NOT NULL,
  `ma_sku` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `mau_sac` varchar(60) NOT NULL,
  `kich_thuoc_khung` varchar(30) NOT NULL DEFAULT 'khong_ap_dung',
  `kich_thuoc_banh` varchar(30) NOT NULL DEFAULT 'khong_ap_dung',
  `gia_ban` decimal(14,0) NOT NULL,
  `so_luong_ton` int NOT NULL DEFAULT '0',
  `trang_thai_ban` tinyint(1) NOT NULL DEFAULT '1',
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_bien_the`),
  UNIQUE KEY `uq_bien_the_san_pham_ma_sku` (`ma_sku`),
  UNIQUE KEY `uq_bien_the_san_pham_cap_2` (`ma_san_pham`,`mau_sac`,`kich_thuoc_khung`,`kich_thuoc_banh`),
  UNIQUE KEY `uq_bien_the_san_pham_cap_3` (`ma_san_pham`,`ma_bien_the`),
  KEY `idx_bien_the_san_pham_1` (`ma_san_pham`,`gia_ban`),
  KEY `idx_bien_the_san_pham_2` (`gia_ban`,`trang_thai_ban`),
  CONSTRAINT `fk_bien_the_san_pham_1` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_bien_the_san_pham_gia` CHECK ((`gia_ban` >= 0)),
  CONSTRAINT `ck_bien_the_san_pham_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_tao`)),
  CONSTRAINT `ck_bien_the_san_pham_sku` CHECK (regexp_like(`ma_sku`,_utf8mb4'^[A-Za-z0-9][A-Za-z0-9._-]*$',_utf8mb4'c')),
  CONSTRAINT `ck_bien_the_san_pham_thuoc_tinh` CHECK (((char_length(trim(`mau_sac`)) > 0) and (char_length(trim(`kich_thuoc_khung`)) > 0) and (char_length(trim(`kich_thuoc_banh`)) > 0))),
  CONSTRAINT `ck_bien_the_san_pham_ton` CHECK ((`so_luong_ton` >= 0)),
  CONSTRAINT `ck_bien_the_san_pham_trang_thai` CHECK ((`trang_thai_ban` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=223 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (103,12,'GCT3-A-S','Đen','S','700C',14990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (104,12,'GCT3-A-M','Đen','M','700C',14990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (105,12,'GCT3-A-L','Đen','L','700C',14990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (106,12,'GCT3-B-M','Xanh dương','M','700C',15490000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (107,13,'GDF2-A-S','Xanh đậm','S','700C',61990000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (108,13,'GDF2-A-M','Xanh đậm','M','700C',61990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (109,13,'GDF2-A-ML','Xanh đậm','M/L','700C',61990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (110,13,'GDF2-B-M','Xám','M','700C',61990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (111,14,'GTC2-A-S','Đen','S','700C',57900000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (112,14,'GTC2-A-M','Đen','M','700C',57900000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (113,14,'GTC2-A-ML','Đen','M/L','700C',57900000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (114,14,'GTC2-B-M','Đỏ','M','700C',57900000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (115,15,'TDA2-A-50','Xanh lam','50','700C',24990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (116,15,'TDA2-A-52','Xanh lam','52','700C',24990000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (117,15,'TDA2-A-54','Xanh lam','54','700C',24990000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (118,15,'TDA2-B-52','Đen','52','700C',24990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (119,16,'SALS-A-49','Đỏ','49','700C',32990000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (120,16,'SALS-A-52','Đỏ','52','700C',32990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (121,16,'SALS-A-54','Đỏ','54','700C',32990000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (122,16,'SALS-B-52','Trắng','52','700C',33490000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (123,17,'STS8-A-49','Trắng','49','700C',112900000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (124,17,'STS8-A-52','Trắng','52','700C',112900000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (125,17,'STS8-A-54','Trắng','54','700C',112900000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (126,17,'STS8-B-52','Đen','52','700C',112900000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (127,18,'GTL2-A-M','Xanh rêu','M','29',13990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (128,18,'GTL2-A-L','Xanh rêu','L','29',13990000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (129,18,'GTL2-A-XL','Xanh rêu','XL','29',13990000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (130,18,'GTL2-B-L','Đen','L','29',13990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (131,19,'GFT2-A-S','Xám','S','27.5',29800000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (132,19,'GFT2-A-M','Xám','M','27.5',29800000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (133,19,'GFT2-A-L','Xám','L','27.5',29800000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (134,19,'GFT2-B-M','Xanh đậm','M','27.5',29800000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (135,20,'GST1-A-M','Xanh rêu','M','29',45990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (136,20,'GST1-A-L','Xanh rêu','L','29',45990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (137,20,'GST1-A-XL','Xanh rêu','XL','29',45990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (138,20,'GST1-B-L','Xám','L','29',46490000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (139,21,'TM53-A-M','Đen','M','29',15790000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (140,21,'TM53-A-ML','Đen','M/L','29',15790000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (141,21,'TM53-A-L','Đen','L','29',15790000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (142,21,'TM53-B-ML','Đỏ','M/L','29',15790000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (143,22,'SRH9-A-M','Đỏ','M','29',18900000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (144,22,'SRH9-A-L','Đỏ','L','29',18900000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (145,22,'SRH9-A-XL','Đỏ','XL','29',18900000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (146,22,'SRH9-B-L','Đen','L','29',18900000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (147,23,'CTL5-A-M','Xanh lá','M','29',17690000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (148,23,'CTL5-A-L','Xanh lá','L','29',17690000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (149,23,'CTL5-A-XL','Xanh lá','XL','29',17690000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (150,23,'CTL5-B-L','Đen','L','29',17690000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (151,24,'GES3-A-S','Đen','S','700C',8490000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (152,24,'GES3-A-M','Đen','M','700C',8490000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (153,24,'GES3-A-L','Đen','L','700C',8490000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (154,24,'GES3-B-M','Xanh dương','M','700C',8990000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (155,25,'GRM2-A-S','Xám','S','700C',16990000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (156,25,'GRM2-A-M','Xám','M','700C',16990000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (157,25,'GRM2-A-L','Xám','L','700C',16990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (158,25,'GRM2-B-M','Xanh lá','M','700C',16990000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (159,26,'GFR2-A-S','Xanh đậm','S','700C',22990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (160,26,'GFR2-A-M','Xanh đậm','M','700C',22990000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (161,26,'GFR2-A-ML','Xanh đậm','M/L','700C',22990000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (162,26,'GFR2-B-M','Đen','M','700C',22990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (163,27,'TF24-A-S','Đỏ','S','700C',16290000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (164,27,'TF24-A-M','Đỏ','M','700C',16290000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (165,27,'TF24-A-L','Đỏ','L','700C',16290000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (166,27,'TF24-B-M','Đen','M','700C',16290000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (167,28,'SSR2-A-S','Trắng','S','700C',15990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (168,28,'SSR2-A-M','Trắng','M','700C',15990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (169,28,'SSR2-A-L','Trắng','L','700C',15990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (170,28,'SSR2-B-M','Xám','M','700C',16490000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (171,29,'CQU3-A-S','Đen','S','700C',21990000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (172,29,'CQU3-A-M','Đen','M','700C',21990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (173,29,'CQU3-A-L','Đen','L','700C',21990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (174,29,'CQU3-B-M','Xanh lá','M','700C',21990000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (175,30,'GRV2-A-S','Xanh rêu','S','700C',26990000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (176,30,'GRV2-A-M','Xanh rêu','M','700C',26990000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (177,30,'GRV2-A-ML','Xanh rêu','M/L','700C',26990000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (178,30,'GRV2-B-M','Xám','M','700C',26990000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (179,31,'GRA2-A-S','Đen','S','700C',64900000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (180,31,'GRA2-A-M','Đen','M','700C',64900000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (181,31,'GRA2-A-ML','Đen','M/L','700C',64900000,10,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (182,31,'GRA2-B-M','Xanh lam','M','700C',64900000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (183,32,'GRX2-A-S','Xám','S','700C',99900000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (184,32,'GRX2-A-M','Xám','M','700C',99900000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (185,32,'GRX2-A-ML','Xám','M/L','700C',99900000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (186,32,'GRX2-B-M','Xanh rêu','M','700C',100400000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (187,33,'TCP5-A-S','Đỏ','S','700C',49990000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (188,33,'TCP5-A-M','Đỏ','M','700C',49990000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (189,33,'TCP5-A-ML','Đỏ','ML','700C',49990000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (190,33,'TCP5-B-M','Xanh rêu','M','700C',49990000,2,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (191,34,'SDE5-A-49','Xanh đậm','49','700C',31900000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (192,34,'SDE5-A-52','Xanh đậm','52','700C',31900000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (193,34,'SDE5-A-54','Xanh đậm','54','700C',31900000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (194,34,'SDE5-B-52','Xám','52','700C',31900000,6,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (195,35,'CTS4-A-S','Xanh rêu','S','700C',29490000,1,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (196,35,'CTS4-A-M','Xanh rêu','M','700C',29490000,8,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (197,35,'CTS4-A-L','Xanh rêu','L','700C',29490000,3,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (198,35,'CTS4-B-M','Đen','M','700C',29490000,0,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (199,36,'CPC21-A','Đen','khong_ap_dung','khong_ap_dung',369000,24,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (200,36,'CPC21-B','Trắng','khong_ap_dung','khong_ap_dung',369000,4,1,'2026-12-27 10:41:10','2026-12-27 10:41:10');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (201,37,'CPD21-A','Đen','khong_ap_dung','khong_ap_dung',339000,8,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (202,37,'CPD21-B','Xanh dương','khong_ap_dung','khong_ap_dung',339000,15,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (203,38,'CP24-A','Xám','khong_ap_dung','khong_ap_dung',239000,19,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (204,38,'CP24-B','Trắng','khong_ap_dung','khong_ap_dung',239000,26,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (205,39,'GRMII-A','Trắng','khong_ap_dung','khong_ap_dung',1490000,3,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (206,39,'GRMII-B','Đen','khong_ap_dung','khong_ap_dung',1490000,10,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (207,40,'GSYN-A','Đen','khong_ap_dung','khong_ap_dung',2490000,14,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (208,40,'GSYN-B','Trắng','khong_ap_dung','khong_ap_dung',2490000,21,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (209,41,'GFMII-A','Xanh rêu','khong_ap_dung','khong_ap_dung',1690000,25,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (210,41,'GFMII-B','Xám','khong_ap_dung','khong_ap_dung',1690000,5,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (211,42,'LHD5-A','Đen','khong_ap_dung','khong_ap_dung',849000,9,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (212,42,'LHD5-B','Bạc','khong_ap_dung','khong_ap_dung',849000,16,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (213,43,'LKTV-A','Đen','khong_ap_dung','khong_ap_dung',699000,20,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (214,43,'LKTV-B','Đỏ','khong_ap_dung','khong_ap_dung',699000,0,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (215,44,'LLD12-A','Đen','khong_ap_dung','khong_ap_dung',1890000,4,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (216,44,'LLD12-B','Bạc','khong_ap_dung','khong_ap_dung',1890000,11,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (217,45,'LPD-A','Đen','khong_ap_dung','khong_ap_dung',699000,15,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (218,45,'LPD-B','Bạc','khong_ap_dung','khong_ap_dung',699000,22,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (219,46,'LMFD-A','Đen','khong_ap_dung','khong_ap_dung',1150000,26,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (220,46,'LMFD-B','Đỏ','khong_ap_dung','khong_ap_dung',1150000,6,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (221,47,'LPRS-A','Đen','khong_ap_dung','khong_ap_dung',949000,10,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
INSERT INTO `bien_the_san_pham` (`ma_bien_the`, `ma_san_pham`, `ma_sku`, `mau_sac`, `kich_thuoc_khung`, `kich_thuoc_banh`, `gia_ban`, `so_luong_ton`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`) VALUES (222,47,'LPRS-B','Xanh dương','khong_ap_dung','khong_ap_dung',949000,17,1,'2026-12-27 10:41:11','2026-12-27 10:41:11');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `canh_bao_doi_soat` (
  `ma_canh_bao` bigint unsigned NOT NULL AUTO_INCREMENT,
  `khoa_canh_bao` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `loai_canh_bao` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `ma_thanh_toan` bigint unsigned DEFAULT NULL,
  `ma_don_hang` bigint unsigned DEFAULT NULL,
  `ma_su_kien` bigint unsigned DEFAULT NULL,
  `noi_dung` varchar(500) NOT NULL,
  `du_lieu` json DEFAULT NULL,
  `da_xu_ly` tinyint(1) NOT NULL DEFAULT '0',
  `ma_nguoi_xu_ly` bigint unsigned DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_xu_ly` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ma_canh_bao`),
  UNIQUE KEY `uq_canh_bao_doi_soat_khoa` (`khoa_canh_bao`),
  KEY `idx_canh_bao_doi_soat_1` (`ma_thanh_toan`,`da_xu_ly`),
  KEY `idx_canh_bao_doi_soat_2` (`da_xu_ly`,`ngay_tao`),
  KEY `fk_canh_bao_doi_soat_2` (`ma_don_hang`),
  KEY `fk_canh_bao_doi_soat_3` (`ma_su_kien`),
  KEY `fk_canh_bao_doi_soat_4` (`ma_nguoi_xu_ly`),
  CONSTRAINT `fk_canh_bao_doi_soat_1` FOREIGN KEY (`ma_thanh_toan`) REFERENCES `thanh_toan` (`ma_thanh_toan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_canh_bao_doi_soat_2` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_canh_bao_doi_soat_3` FOREIGN KEY (`ma_su_kien`) REFERENCES `su_kien_webhook_stripe` (`ma_su_kien`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_canh_bao_doi_soat_4` FOREIGN KEY (`ma_nguoi_xu_ly`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ck_canh_bao_doi_soat_da_xu_ly` CHECK (((`da_xu_ly` in (0,1)) and ((`da_xu_ly` = 0) or (`ngay_xu_ly` is not null)))),
  CONSTRAINT `ck_canh_bao_doi_soat_loai` CHECK ((`loai_canh_bao` in (_utf8mb4'tien_den_muon',_utf8mb4'thu_trung',_utf8mb4'lech_so_tien',_utf8mb4'lech_tien_te',_utf8mb4'lech_don_hang',_utf8mb4'khong_tim_thay_thanh_toan',_utf8mb4'hoan_that_bai',_utf8mb4'hoan_ngoai_he_thong')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chi_tiet_don_hang` (
  `ma_chi_tiet_don_hang` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_don_hang` bigint unsigned NOT NULL,
  `ma_bien_the` bigint unsigned NOT NULL,
  `ma_sku_luc_mua` varchar(80) NOT NULL,
  `ten_san_pham_luc_mua` varchar(255) NOT NULL,
  `thong_tin_bien_the_luc_mua` varchar(150) NOT NULL,
  `so_luong` int NOT NULL,
  `don_gia_luc_mua` decimal(14,0) NOT NULL,
  `thanh_tien` decimal(14,0) NOT NULL,
  PRIMARY KEY (`ma_chi_tiet_don_hang`),
  UNIQUE KEY `uq_chi_tiet_don_hang_cap_1` (`ma_don_hang`,`ma_bien_the`),
  KEY `idx_chi_tiet_don_hang_1` (`ma_bien_the`,`ma_don_hang`),
  CONSTRAINT `fk_chi_tiet_don_hang_1` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_chi_tiet_don_hang_2` FOREIGN KEY (`ma_bien_the`) REFERENCES `bien_the_san_pham` (`ma_bien_the`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_chi_tiet_don_hang_don_gia` CHECK ((`don_gia_luc_mua` >= 0)),
  CONSTRAINT `ck_chi_tiet_don_hang_snapshot` CHECK (((char_length(trim(`ma_sku_luc_mua`)) > 0) and (char_length(trim(`ten_san_pham_luc_mua`)) > 0) and (char_length(trim(`thong_tin_bien_the_luc_mua`)) > 0))),
  CONSTRAINT `ck_chi_tiet_don_hang_so_luong` CHECK ((`so_luong` > 0)),
  CONSTRAINT `ck_chi_tiet_don_hang_thanh_tien` CHECK ((`thanh_tien` = (`so_luong` * `don_gia_luc_mua`)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chi_tiet_gio_hang` (
  `ma_chi_tiet_gio_hang` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_gio_hang` bigint unsigned NOT NULL,
  `ma_bien_the` bigint unsigned NOT NULL,
  `so_luong` int NOT NULL DEFAULT '1',
  `ngay_them` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `da_chon` tinyint(1) NOT NULL DEFAULT '0',
  `gia_luc_xac_nhan` decimal(14,0) DEFAULT NULL,
  PRIMARY KEY (`ma_chi_tiet_gio_hang`),
  UNIQUE KEY `uq_chi_tiet_gio_hang_cap_1` (`ma_gio_hang`,`ma_bien_the`),
  KEY `fk_chi_tiet_gio_hang_2` (`ma_bien_the`),
  CONSTRAINT `fk_chi_tiet_gio_hang_1` FOREIGN KEY (`ma_gio_hang`) REFERENCES `gio_hang` (`ma_gio_hang`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_chi_tiet_gio_hang_2` FOREIGN KEY (`ma_bien_the`) REFERENCES `bien_the_san_pham` (`ma_bien_the`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_chi_tiet_gio_hang_so_luong` CHECK ((`so_luong` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `danh_gia` (
  `ma_danh_gia` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_chi_tiet_don_hang` bigint unsigned NOT NULL,
  `so_sao` smallint NOT NULL,
  `noi_dung_danh_gia` text,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_danh_gia`),
  UNIQUE KEY `uq_danh_gia_ma_chi_tiet_don_hang` (`ma_chi_tiet_don_hang`),
  CONSTRAINT `fk_danh_gia_1` FOREIGN KEY (`ma_chi_tiet_don_hang`) REFERENCES `chi_tiet_don_hang` (`ma_chi_tiet_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_danh_gia_noi_dung` CHECK (((`noi_dung_danh_gia` is null) or (char_length(trim(`noi_dung_danh_gia`)) > 0))),
  CONSTRAINT `ck_danh_gia_so_sao` CHECK ((`so_sao` between 1 and 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `danh_muc` (
  `ma_danh_muc` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_danh_muc_cha` bigint unsigned DEFAULT NULL,
  `ten_danh_muc` varchar(150) NOT NULL,
  `duong_dan_tinh` varchar(180) NOT NULL,
  `mo_ta` text,
  `trang_thai_hien_thi` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`ma_danh_muc`),
  UNIQUE KEY `uq_danh_muc_duong_dan_tinh` (`duong_dan_tinh`),
  UNIQUE KEY `uq_danh_muc_cap_2` (`ma_danh_muc_cha`,`ten_danh_muc`),
  UNIQUE KEY `uq_danh_muc_ten_goc` (((case when (`ma_danh_muc_cha` is null) then `ten_danh_muc` end))),
  CONSTRAINT `fk_danh_muc_1` FOREIGN KEY (`ma_danh_muc_cha`) REFERENCES `danh_muc` (`ma_danh_muc`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_danh_muc_duong_dan_tinh` CHECK (regexp_like(`duong_dan_tinh`,_utf8mb4'^[a-z0-9]+(-[a-z0-9]+)*$',_utf8mb4'c')),
  CONSTRAINT `ck_danh_muc_hien_thi` CHECK ((`trang_thai_hien_thi` in (0,1))),
  CONSTRAINT `ck_danh_muc_mo_ta` CHECK (((`mo_ta` is null) or (char_length(trim(`mo_ta`)) > 0))),
  CONSTRAINT `ck_danh_muc_ten` CHECK ((char_length(trim(`ten_danh_muc`)) > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (1,NULL,'Xe đạp','xe-dap',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (2,1,'Đường trường','duong-truong',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (3,1,'Địa hình','dia-hinh',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (4,1,'Đường phố','do-thi',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (5,1,'Gravel','gravel',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (6,NULL,'Phụ kiện','phu-kien',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (7,6,'Mũ bảo hiểm','mu-bao-hiem',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (8,6,'Bình nước','binh-nuoc',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (9,6,'Đèn xe','den-xe',NULL,1);
INSERT INTO `danh_muc` (`ma_danh_muc`, `ma_danh_muc_cha`, `ten_danh_muc`, `duong_dan_tinh`, `mo_ta`, `trang_thai_hien_thi`) VALUES (10,6,'Bơm xe','bom-xe',NULL,1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dia_chi_nguoi_dung` (
  `ma_dia_chi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `ten_nguoi_nhan` varchar(150) NOT NULL,
  `so_dien_thoai_nhan` varchar(20) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `quan_huyen` varchar(100) DEFAULT NULL,
  `phuong_xa` varchar(100) NOT NULL,
  `dia_chi_chi_tiet` varchar(255) NOT NULL,
  `la_dia_chi_mac_dinh` tinyint(1) NOT NULL DEFAULT '0',
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ma_nguoi_dung_mac_dinh` bigint unsigned GENERATED ALWAYS AS ((case when (`la_dia_chi_mac_dinh` = 1) then `ma_nguoi_dung` else NULL end)) STORED,
  PRIMARY KEY (`ma_dia_chi`),
  UNIQUE KEY `uq_dia_chi_nguoi_dung_ma_nguoi_dung_mac_dinh` (`ma_nguoi_dung_mac_dinh`),
  KEY `fk_dia_chi_nguoi_dung_1` (`ma_nguoi_dung`),
  CONSTRAINT `fk_dia_chi_nguoi_dung_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_dia_chi_nguoi_dung_chi_tiet` CHECK ((char_length(trim(`dia_chi_chi_tiet`)) > 0)),
  CONSTRAINT `ck_dia_chi_nguoi_dung_dia_gioi` CHECK (((char_length(trim(`tinh_thanh`)) > 0) and (char_length(trim(`phuong_xa`)) > 0) and ((`quan_huyen` is null) or (char_length(trim(`quan_huyen`)) > 0)))),
  CONSTRAINT `ck_dia_chi_nguoi_dung_mac_dinh` CHECK ((`la_dia_chi_mac_dinh` in (0,1))),
  CONSTRAINT `ck_dia_chi_nguoi_dung_so_dien_thoai` CHECK (regexp_like(`so_dien_thoai_nhan`,_utf8mb4'^[+]?[0-9]{9,15}$')),
  CONSTRAINT `ck_dia_chi_nguoi_dung_ten_nguoi_nhan` CHECK ((char_length(trim(`ten_nguoi_nhan`)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doan_tri_thuc` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nguon_id` bigint unsigned NOT NULL,
  `thu_tu` int unsigned NOT NULL,
  `noi_dung` text NOT NULL,
  `van_ban_tim` text NOT NULL,
  `mo_hinh` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `vec` json NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doan_nguon` (`nguon_id`,`thu_tu`,`mo_hinh`),
  FULLTEXT KEY `ft_doan_tu_khoa` (`van_ban_tim`),
  CONSTRAINT `fk_doan_nguon` FOREIGN KEY (`nguon_id`) REFERENCES `nguon_tri_thuc` (`id`),
  CONSTRAINT `ck_doan_noi_dung` CHECK ((char_length(trim(`noi_dung`)) > 0)),
  CONSTRAINT `ck_doan_vector` CHECK (((json_type(`vec`) = _utf8mb4'ARRAY') and (json_length(`vec`) = 1536)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `don_hang` (
  `ma_don_hang` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_hien_thi_don_hang` varchar(40) NOT NULL,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `khoa_yeu_cau_dat_hang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `ten_nguoi_nhan` varchar(150) NOT NULL,
  `so_dien_thoai_nhan` varchar(20) NOT NULL,
  `dia_chi_giao_hang` text NOT NULL,
  `tam_tinh` decimal(14,0) NOT NULL,
  `phi_van_chuyen` decimal(14,0) NOT NULL DEFAULT '0',
  `tong_tien` decimal(14,0) NOT NULL,
  `don_vi_tien_te` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
  `trang_thai_don_hang` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_thanh_toan',
  `ghi_chu` text,
  `ngay_dat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `han_thanh_toan` timestamp NOT NULL,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ngay_xac_nhan` timestamp NULL DEFAULT NULL,
  `ngay_giao_hang` timestamp NULL DEFAULT NULL,
  `ngay_huy` timestamp NULL DEFAULT NULL,
  `ly_do_huy` varchar(255) DEFAULT NULL,
  `dau_noi_dung_dat_hang` char(64) DEFAULT NULL,
  PRIMARY KEY (`ma_don_hang`),
  UNIQUE KEY `uq_don_hang_ma_hien_thi_don_hang` (`ma_hien_thi_don_hang`),
  UNIQUE KEY `uq_don_hang_cap_2` (`ma_nguoi_dung`,`khoa_yeu_cau_dat_hang`),
  KEY `idx_don_hang_1` (`ma_nguoi_dung`,`ngay_dat`),
  KEY `idx_don_hang_2` (`trang_thai_don_hang`,`ngay_dat`),
  KEY `idx_don_hang_3` (`trang_thai_don_hang`,`han_thanh_toan`),
  CONSTRAINT `fk_don_hang_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_don_hang_dia_chi` CHECK ((char_length(trim(`dia_chi_giao_hang`)) > 0)),
  CONSTRAINT `ck_don_hang_ghi_chu` CHECK (((`ghi_chu` is null) or (char_length(trim(`ghi_chu`)) > 0))),
  CONSTRAINT `ck_don_hang_han_thanh_toan` CHECK ((`han_thanh_toan` > `ngay_dat`)),
  CONSTRAINT `ck_don_hang_huy` CHECK (((`trang_thai_don_hang` <> _utf8mb4'da_huy') or ((`ngay_huy` is not null) and (`ly_do_huy` is not null)))),
  CONSTRAINT `ck_don_hang_khoa_yeu_cau` CHECK (regexp_like(`khoa_yeu_cau_dat_hang`,_utf8mb4'^[^[:space:]]+$',_utf8mb4'c')),
  CONSTRAINT `ck_don_hang_ma_hien_thi` CHECK (regexp_like(`ma_hien_thi_don_hang`,_utf8mb4'^[A-Za-z0-9_-]+$',_utf8mb4'c')),
  CONSTRAINT `ck_don_hang_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_dat`)),
  CONSTRAINT `ck_don_hang_ngay_giao_hang` CHECK ((((`ngay_giao_hang` is null) or ((`ngay_xac_nhan` is not null) and (`ngay_giao_hang` >= `ngay_xac_nhan`))) and ((`trang_thai_don_hang` <> _utf8mb4'da_giao') or (`ngay_giao_hang` is not null)) and ((`trang_thai_don_hang` not in (_utf8mb4'cho_thanh_toan',_utf8mb4'cho_xac_nhan',_utf8mb4'da_xac_nhan')) or (`ngay_giao_hang` is null)))),
  CONSTRAINT `ck_don_hang_ngay_xac_nhan` CHECK ((((`ngay_xac_nhan` is null) or (`ngay_xac_nhan` >= `ngay_dat`)) and ((`trang_thai_don_hang` not in (_utf8mb4'da_xac_nhan',_utf8mb4'dang_giao',_utf8mb4'da_giao')) or (`ngay_xac_nhan` is not null)) and ((`trang_thai_don_hang` not in (_utf8mb4'cho_thanh_toan',_utf8mb4'cho_xac_nhan')) or (`ngay_xac_nhan` is null)))),
  CONSTRAINT `ck_don_hang_so_dien_thoai` CHECK (regexp_like(`so_dien_thoai_nhan`,_utf8mb4'^[+]?[0-9]{9,15}$')),
  CONSTRAINT `ck_don_hang_so_tien` CHECK (((`tam_tinh` >= 0) and (`phi_van_chuyen` >= 0) and (`tong_tien` > 0) and (`tong_tien` = (`tam_tinh` + `phi_van_chuyen`)))),
  CONSTRAINT `ck_don_hang_ten_nguoi_nhan` CHECK ((char_length(trim(`ten_nguoi_nhan`)) > 0)),
  CONSTRAINT `ck_don_hang_thong_tin_huy` CHECK ((((`ngay_huy` is null) or (`ngay_huy` >= `ngay_dat`)) and ((`ly_do_huy` is null) or (char_length(trim(`ly_do_huy`)) > 0)) and ((`trang_thai_don_hang` = _utf8mb4'da_huy') or ((`ngay_huy` is null) and (`ly_do_huy` is null))))),
  CONSTRAINT `ck_don_hang_tien_te` CHECK ((`don_vi_tien_te` = _utf8mb4'VND')),
  CONSTRAINT `ck_don_hang_trang_thai` CHECK ((`trang_thai_don_hang` in (_utf8mb4'cho_thanh_toan',_utf8mb4'cho_xac_nhan',_utf8mb4'da_xac_nhan',_utf8mb4'dang_giao',_utf8mb4'da_giao',_utf8mb4'da_huy')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gio_hang` (
  `ma_gio_hang` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_gio_hang`),
  UNIQUE KEY `uq_gio_hang_ma_nguoi_dung` (`ma_nguoi_dung`),
  CONSTRAINT `fk_gio_hang_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hinh_anh_san_pham` (
  `ma_hinh_anh` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_san_pham` bigint unsigned NOT NULL,
  `ma_bien_the` bigint unsigned DEFAULT NULL,
  `duong_dan_anh` varchar(500) NOT NULL,
  `la_anh_chinh` tinyint(1) NOT NULL DEFAULT '0',
  `thu_tu_hien_thi` int NOT NULL DEFAULT '0',
  `khoa_anh_chinh` varchar(64) GENERATED ALWAYS AS ((case when (`la_anh_chinh` = 1) then concat(`ma_san_pham`,_utf8mb4':',coalesce(`ma_bien_the`,0)) else NULL end)) STORED,
  PRIMARY KEY (`ma_hinh_anh`),
  UNIQUE KEY `uq_hinh_anh_san_pham_khoa_anh_chinh` (`khoa_anh_chinh`),
  KEY `idx_hinh_anh_san_pham_1` (`ma_san_pham`,`ma_bien_the`,`thu_tu_hien_thi`),
  CONSTRAINT `fk_hinh_anh_san_pham_1` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_hinh_anh_san_pham_2` FOREIGN KEY (`ma_san_pham`, `ma_bien_the`) REFERENCES `bien_the_san_pham` (`ma_san_pham`, `ma_bien_the`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_hinh_anh_san_pham_anh_chinh` CHECK ((`la_anh_chinh` in (0,1))),
  CONSTRAINT `ck_hinh_anh_san_pham_duong_dan` CHECK ((char_length(trim(`duong_dan_anh`)) > 0)),
  CONSTRAINT `ck_hinh_anh_san_pham_thu_tu` CHECK ((`thu_tu_hien_thi` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lich_su_gui_mail` (
  `ma_lich_su_mail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned DEFAULT NULL,
  `ma_don_hang` bigint unsigned DEFAULT NULL,
  `email_nguoi_nhan` varchar(255) NOT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `loai_mau_mail` varchar(50) NOT NULL,
  `trang_thai_gui` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `thong_bao_loi` text,
  `thoi_gian_gui` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ma_su_kien` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin DEFAULT NULL,
  `lan_thu` tinyint unsigned DEFAULT NULL,
  PRIMARY KEY (`ma_lich_su_mail`),
  UNIQUE KEY `lich_su_gui_mail_ma_su_kien_lan_thu_unique` (`ma_su_kien`,`lan_thu`),
  KEY `idx_lich_su_gui_mail_1` (`ma_don_hang`,`thoi_gian_gui`),
  KEY `fk_lich_su_gui_mail_1` (`ma_nguoi_dung`),
  CONSTRAINT `fk_lich_su_gui_mail_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_lich_su_gui_mail_2` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `lich_su_gui_mail_ma_su_kien_foreign` FOREIGN KEY (`ma_su_kien`) REFERENCES `su_kien_gui_mail` (`ma_su_kien`),
  CONSTRAINT `ck_lich_su_gui_mail_email` CHECK (regexp_like(`email_nguoi_nhan`,_utf8mb4'^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$')),
  CONSTRAINT `ck_lich_su_gui_mail_loai_mau` CHECK ((char_length(trim(`loai_mau_mail`)) > 0)),
  CONSTRAINT `ck_lich_su_gui_mail_loi` CHECK (((`trang_thai_gui` = _utf8mb4'that_bai') = ((`thong_bao_loi` is not null) and (char_length(trim(`thong_bao_loi`)) > 0)))),
  CONSTRAINT `ck_lich_su_gui_mail_tieu_de` CHECK ((char_length(trim(`tieu_de`)) > 0)),
  CONSTRAINT `ck_lich_su_gui_mail_trang_thai` CHECK ((`trang_thai_gui` in (_utf8mb4'thanh_cong',_utf8mb4'that_bai')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lich_su_ton_kho` (
  `ma_lich_su_ton_kho` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_bien_the` bigint unsigned NOT NULL,
  `ma_don_hang` bigint unsigned DEFAULT NULL,
  `ma_nguoi_thuc_hien` bigint unsigned DEFAULT NULL,
  `loai_bien_dong` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `so_luong_thay_doi` int NOT NULL,
  `so_luong_truoc` int NOT NULL,
  `so_luong_sau` int NOT NULL,
  `ghi_chu` text,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_lich_su_ton_kho`),
  UNIQUE KEY `uq_lich_su_ton_kho_cap_1` (`ma_don_hang`,`ma_bien_the`,`loai_bien_dong`),
  KEY `idx_lich_su_ton_kho_1` (`ma_bien_the`,`ngay_tao`,`ma_lich_su_ton_kho`),
  KEY `fk_lich_su_ton_kho_3` (`ma_nguoi_thuc_hien`),
  CONSTRAINT `fk_lich_su_ton_kho_1` FOREIGN KEY (`ma_bien_the`) REFERENCES `bien_the_san_pham` (`ma_bien_the`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_lich_su_ton_kho_2` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`),
  CONSTRAINT `fk_lich_su_ton_kho_3` FOREIGN KEY (`ma_nguoi_thuc_hien`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ck_lich_su_ton_kho_ghi_chu` CHECK ((((`ghi_chu` is null) or (char_length(trim(`ghi_chu`)) > 0)) and ((`loai_bien_dong` <> _utf8mb4'dieu_chinh') or (`ghi_chu` is not null)))),
  CONSTRAINT `ck_lich_su_ton_kho_loai` CHECK ((`loai_bien_dong` in (_utf8mb4'nhap_hang',_utf8mb4'giu_hang',_utf8mb4'tra_hang',_utf8mb4'dieu_chinh'))),
  CONSTRAINT `ck_lich_su_ton_kho_nghiep_vu` CHECK ((((`loai_bien_dong` = _utf8mb4'giu_hang') and (`ma_don_hang` is not null) and (`so_luong_thay_doi` < 0)) or ((`loai_bien_dong` = _utf8mb4'tra_hang') and (`ma_don_hang` is not null) and (`so_luong_thay_doi` > 0)) or ((`loai_bien_dong` = _utf8mb4'nhap_hang') and (`ma_don_hang` is null) and (`so_luong_thay_doi` > 0)) or ((`loai_bien_dong` = _utf8mb4'dieu_chinh') and (`ma_don_hang` is null)))),
  CONSTRAINT `ck_lich_su_ton_kho_so_luong` CHECK (((`so_luong_truoc` >= 0) and (`so_luong_sau` >= 0) and (`so_luong_thay_doi` <> 0) and (`so_luong_sau` = (`so_luong_truoc` + `so_luong_thay_doi`))))
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (1,103,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (2,104,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (3,105,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (4,106,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (5,107,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (6,108,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (7,109,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (8,110,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (9,111,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (10,112,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (11,113,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (12,114,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (13,115,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (14,116,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (15,117,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (16,118,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (17,120,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (18,121,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (19,122,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (20,123,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (21,125,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (22,126,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (23,127,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (24,128,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (25,130,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (26,131,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (27,132,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (28,133,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (29,135,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (30,136,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (31,137,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (32,138,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (33,139,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (34,140,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (35,141,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (36,142,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (37,143,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (38,144,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (39,145,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (40,146,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (41,147,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (42,148,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (43,149,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (44,150,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (45,152,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (46,153,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (47,154,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (48,155,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (49,157,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (50,158,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (51,159,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (52,160,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (53,162,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (54,163,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (55,164,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (56,165,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (57,167,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (58,168,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (59,169,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (60,170,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (61,171,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (62,172,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (63,173,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (64,174,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (65,175,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (66,176,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (67,177,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (68,178,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (69,179,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (70,180,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (71,181,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (72,182,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (73,187,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (74,189,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (75,190,NULL,NULL,'nhap_hang',2,0,2,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (76,191,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (77,192,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (78,194,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (79,195,NULL,NULL,'nhap_hang',1,0,1,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (80,196,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (81,197,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (82,199,NULL,NULL,'nhap_hang',24,0,24,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (83,200,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:10');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (84,201,NULL,NULL,'nhap_hang',8,0,8,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (85,202,NULL,NULL,'nhap_hang',15,0,15,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (86,203,NULL,NULL,'nhap_hang',19,0,19,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (87,204,NULL,NULL,'nhap_hang',26,0,26,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (88,205,NULL,NULL,'nhap_hang',3,0,3,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (89,206,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (90,207,NULL,NULL,'nhap_hang',14,0,14,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (91,208,NULL,NULL,'nhap_hang',21,0,21,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (92,209,NULL,NULL,'nhap_hang',25,0,25,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (93,210,NULL,NULL,'nhap_hang',5,0,5,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (94,211,NULL,NULL,'nhap_hang',9,0,9,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (95,212,NULL,NULL,'nhap_hang',16,0,16,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (96,213,NULL,NULL,'nhap_hang',20,0,20,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (97,215,NULL,NULL,'nhap_hang',4,0,4,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (98,216,NULL,NULL,'nhap_hang',11,0,11,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (99,217,NULL,NULL,'nhap_hang',15,0,15,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (100,218,NULL,NULL,'nhap_hang',22,0,22,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (101,219,NULL,NULL,'nhap_hang',26,0,26,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (102,220,NULL,NULL,'nhap_hang',6,0,6,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (103,221,NULL,NULL,'nhap_hang',10,0,10,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
INSERT INTO `lich_su_ton_kho` (`ma_lich_su_ton_kho`, `ma_bien_the`, `ma_don_hang`, `ma_nguoi_thuc_hien`, `loai_bien_dong`, `so_luong_thay_doi`, `so_luong_truoc`, `so_luong_sau`, `ghi_chu`, `ngay_tao`) VALUES (104,222,NULL,NULL,'nhap_hang',17,0,17,'Nhập kho ban đầu từ danh mục mẫu','2026-12-27 10:41:11');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lich_su_trang_thai_don_hang` (
  `ma_lich_su` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_don_hang` bigint unsigned NOT NULL,
  `ma_nguoi_thuc_hien` bigint unsigned DEFAULT NULL,
  `trang_thai_cu` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs DEFAULT NULL,
  `trang_thai_moi` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `ghi_chu` text,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_lich_su`),
  KEY `idx_lich_su_trang_thai_don_hang_1` (`ma_don_hang`,`ngay_tao`,`ma_lich_su`),
  KEY `fk_lich_su_trang_thai_don_hang_2` (`ma_nguoi_thuc_hien`),
  CONSTRAINT `fk_lich_su_trang_thai_don_hang_1` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_lich_su_trang_thai_don_hang_2` FOREIGN KEY (`ma_nguoi_thuc_hien`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ck_lich_su_trang_thai_don_hang_buoc_chuyen` CHECK ((((`trang_thai_cu` is null) and (`trang_thai_moi` = _utf8mb4'cho_thanh_toan')) or ((coalesce(`trang_thai_cu`,_utf8mb4'') = _utf8mb4'cho_thanh_toan') and (`trang_thai_moi` in (_utf8mb4'cho_xac_nhan',_utf8mb4'da_huy'))) or ((coalesce(`trang_thai_cu`,_utf8mb4'') = _utf8mb4'cho_xac_nhan') and (`trang_thai_moi` in (_utf8mb4'da_xac_nhan',_utf8mb4'da_huy'))) or ((coalesce(`trang_thai_cu`,_utf8mb4'') = _utf8mb4'da_xac_nhan') and (`trang_thai_moi` in (_utf8mb4'dang_giao',_utf8mb4'da_huy'))) or ((coalesce(`trang_thai_cu`,_utf8mb4'') = _utf8mb4'dang_giao') and (`trang_thai_moi` in (_utf8mb4'da_giao',_utf8mb4'da_huy'))))),
  CONSTRAINT `ck_lich_su_trang_thai_don_hang_ghi_chu` CHECK (((`ghi_chu` is null) or (char_length(trim(`ghi_chu`)) > 0))),
  CONSTRAINT `ck_lich_su_trang_thai_don_hang_thay_doi` CHECK (((`trang_thai_cu` is null) or (`trang_thai_cu` <> `trang_thai_moi`))),
  CONSTRAINT `ck_lich_su_trang_thai_don_hang_trang_thai_cu` CHECK (((`trang_thai_cu` is null) or (`trang_thai_cu` in (_utf8mb4'cho_thanh_toan',_utf8mb4'cho_xac_nhan',_utf8mb4'da_xac_nhan',_utf8mb4'dang_giao',_utf8mb4'da_giao',_utf8mb4'da_huy')))),
  CONSTRAINT `ck_lich_su_trang_thai_don_hang_trang_thai_moi` CHECK ((`trang_thai_moi` in (_utf8mb4'cho_thanh_toan',_utf8mb4'cho_xac_nhan',_utf8mb4'da_xac_nhan',_utf8mb4'dang_giao',_utf8mb4'da_giao',_utf8mb4'da_huy')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ma_xac_thuc` (
  `ma_ban_ghi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `ma_token_bam` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `loai_xac_thuc` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `thoi_gian_het_han` timestamp NOT NULL,
  `thoi_gian_su_dung` timestamp NULL DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_ban_ghi`),
  UNIQUE KEY `uq_ma_xac_thuc_ma_token_bam` (`ma_token_bam`),
  KEY `idx_ma_xac_thuc_1` (`ma_nguoi_dung`,`loai_xac_thuc`,`thoi_gian_het_han`),
  CONSTRAINT `fk_ma_xac_thuc_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `ck_ma_xac_thuc_het_han` CHECK ((`thoi_gian_het_han` > `ngay_tao`)),
  CONSTRAINT `ck_ma_xac_thuc_loai` CHECK ((`loai_xac_thuc` in (_utf8mb4'xac_thuc_email',_utf8mb4'dat_lai_mat_khau'))),
  CONSTRAINT `ck_ma_xac_thuc_su_dung` CHECK (((`thoi_gian_su_dung` is null) or ((`thoi_gian_su_dung` >= `ngay_tao`) and (`thoi_gian_su_dung` <= `thoi_gian_het_han`)))),
  CONSTRAINT `ck_ma_xac_thuc_token_bam` CHECK (regexp_like(`ma_token_bam`,_utf8mb4'^[0-9a-fA-F]{64}$',_utf8mb4'c'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2026_12_20_000000_add_ten_dang_nhap_to_nguoi_dung_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2026_12_20_200000_enforce_unique_root_category_names',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2026_12_21_000001_add_selection_and_price_to_cart_items',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2026_12_21_000002_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2026_12_21_100000_bo_sung_thanh_toan_va_webhook_stripe',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_12_21_100100_tao_bang_yeu_cau_hoan_tien',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_12_21_100200_tao_bang_canh_bao_va_thong_bao_thanh_toan',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2026_12_25_000001_add_noi_bat_to_san_pham',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2026_12_26_000001_add_order_checkout_quotes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2026_12_27_000001_create_su_kien_gui_mail_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2026_12_27_000002_create_mo_hinh_3d_san_pham_table',2);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mo_hinh_3d_san_pham` (
  `ma_mo_hinh` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_san_pham` bigint unsigned NOT NULL,
  `ma_bien_the` bigint unsigned DEFAULT NULL,
  `duong_dan_glb` varchar(500) NOT NULL,
  `trang_thai_hien_thi` tinyint(1) NOT NULL DEFAULT '0',
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_mo_hinh`),
  UNIQUE KEY `uq_3d_pham_vi` (`ma_san_pham`,(coalesce(`ma_bien_the`,0))),
  KEY `idx_3d_bien_the` (`ma_san_pham`,`ma_bien_the`),
  CONSTRAINT `fk_3d_bien_the` FOREIGN KEY (`ma_san_pham`, `ma_bien_the`) REFERENCES `bien_the_san_pham` (`ma_san_pham`, `ma_bien_the`),
  CONSTRAINT `fk_3d_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`),
  CONSTRAINT `ck_3d_glb` CHECK (regexp_like(`duong_dan_glb`,_utf8mb4'^models/([a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+[.]glb$',_utf8mb4'c')),
  CONSTRAINT `ck_3d_hien_thi` CHECK ((`trang_thai_hien_thi` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ho_ten` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mat_khau` varchar(255) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `anh_dai_dien` varchar(500) DEFAULT NULL,
  `vai_tro` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'user',
  `trang_thai_hoat_dong` tinyint(1) NOT NULL DEFAULT '1',
  `thoi_gian_xac_thuc_email` timestamp NULL DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ten_dang_nhap` varchar(50) NOT NULL,
  PRIMARY KEY (`ma_nguoi_dung`),
  UNIQUE KEY `uq_nguoi_dung_email` (`email`),
  UNIQUE KEY `uq_nguoi_dung_ten_dang_nhap` (`ten_dang_nhap`),
  CONSTRAINT `ck_nguoi_dung_anh_dai_dien` CHECK (((`anh_dai_dien` is null) or (char_length(trim(`anh_dai_dien`)) > 0))),
  CONSTRAINT `ck_nguoi_dung_email` CHECK (regexp_like(`email`,_utf8mb4'^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$')),
  CONSTRAINT `ck_nguoi_dung_ho_ten` CHECK ((char_length(trim(`ho_ten`)) > 0)),
  CONSTRAINT `ck_nguoi_dung_hoat_dong` CHECK ((`trang_thai_hoat_dong` in (0,1))),
  CONSTRAINT `ck_nguoi_dung_mat_khau` CHECK (((`mat_khau` is null) or (char_length(trim(`mat_khau`)) > 0))),
  CONSTRAINT `ck_nguoi_dung_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_tao`)),
  CONSTRAINT `ck_nguoi_dung_so_dien_thoai` CHECK (((`so_dien_thoai` is null) or regexp_like(`so_dien_thoai`,_utf8mb4'^[+]?[0-9]{9,15}$'))),
  CONSTRAINT `ck_nguoi_dung_ten_dang_nhap` CHECK (((char_length(`ten_dang_nhap`) > 0) and (not(regexp_like(`ten_dang_nhap`,_utf8mb4'[@[:space:]]'))))),
  CONSTRAINT `ck_nguoi_dung_vai_tro` CHECK ((`vai_tro` in (_utf8mb4'admin',_utf8mb4'user'))),
  CONSTRAINT `ck_nguoi_dung_xac_thuc_email` CHECK (((`thoi_gian_xac_thuc_email` is null) or (`thoi_gian_xac_thuc_email` >= `ngay_tao`)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nguon_tri_thuc` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguon` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `phien_ban` int unsigned NOT NULL,
  `loai` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `ma_san_pham` bigint unsigned DEFAULT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `duong_dan` varchar(500) NOT NULL,
  `dau_noi_dung` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `du_lieu_co` json DEFAULT NULL,
  `cong_khai` tinyint(1) NOT NULL DEFAULT '0',
  `dang_dung` tinyint(1) NOT NULL DEFAULT '0',
  `nguoi_duyet` bigint unsigned DEFAULT NULL,
  `ngay_duyet` datetime(6) DEFAULT NULL,
  `het_hieu_luc` datetime(6) DEFAULT NULL,
  `ma_hien_hanh` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin GENERATED ALWAYS AS ((case when (`dang_dung` = 1) then `ma_nguon` else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nguon_phien_ban` (`ma_nguon`,`phien_ban`),
  UNIQUE KEY `uq_nguon_hien_hanh` (`ma_hien_hanh`),
  KEY `ix_nguon_mau` (`ma_san_pham`,`loai`,`dang_dung`),
  KEY `fk_nguon_nguoi_duyet` (`nguoi_duyet`),
  CONSTRAINT `fk_nguon_nguoi_duyet` FOREIGN KEY (`nguoi_duyet`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`),
  CONSTRAINT `fk_nguon_san_pham` FOREIGN KEY (`ma_san_pham`) REFERENCES `san_pham` (`ma_san_pham`),
  CONSTRAINT `ck_nguon_co` CHECK (((`du_lieu_co` is null) or (json_type(`du_lieu_co`) = _utf8mb4'OBJECT'))),
  CONSTRAINT `ck_nguon_duyet` CHECK (((`cong_khai` in (0,1)) and (`dang_dung` in (0,1)) and ((`dang_dung` = 0) or ((`cong_khai` = 1) and (`ngay_duyet` is not null) and (`nguoi_duyet` is not null))))),
  CONSTRAINT `ck_nguon_loai` CHECK ((`loai` in (_utf8mb4'faq',_utf8mb4'huong_dan',_utf8mb4'bang_co',_utf8mb4'san_pham'))),
  CONSTRAINT `ck_nguon_mau` CHECK (((`loai` not in (_utf8mb4'bang_co',_utf8mb4'san_pham')) or (`ma_san_pham` is not null))),
  CONSTRAINT `ck_nguon_phien_ban` CHECK ((`phien_ban` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phien_chat` (
  `ma_phien_chat` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned DEFAULT NULL,
  `ma_khach_vang_lai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `tieu_de_phien` varchar(200) DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_phien_chat`),
  KEY `fk_phien_chat_1` (`ma_nguoi_dung`),
  CONSTRAINT `fk_phien_chat_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`),
  CONSTRAINT `ck_phien_chat_chu_so_huu` CHECK (((`ma_nguoi_dung` is null) <> (`ma_khach_vang_lai` is null))),
  CONSTRAINT `ck_phien_chat_khach_vang_lai` CHECK (((`ma_khach_vang_lai` is null) or (char_length(trim(`ma_khach_vang_lai`)) > 0))),
  CONSTRAINT `ck_phien_chat_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_tao`)),
  CONSTRAINT `ck_phien_chat_tieu_de` CHECK (((`tieu_de_phien` is null) or (char_length(trim(`tieu_de_phien`)) > 0)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `san_pham` (
  `ma_san_pham` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_danh_muc` bigint unsigned NOT NULL,
  `ma_thuong_hieu` bigint unsigned NOT NULL,
  `ten_san_pham` varchar(255) NOT NULL,
  `duong_dan_tinh` varchar(280) NOT NULL,
  `mo_ta_chi_tiet` text,
  `thong_so_ky_thuat` json DEFAULT NULL,
  `gia_co_ban` decimal(14,0) NOT NULL,
  `trang_thai_ban` tinyint(1) NOT NULL DEFAULT '1',
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `noi_bat` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`ma_san_pham`),
  UNIQUE KEY `uq_san_pham_duong_dan_tinh` (`duong_dan_tinh`),
  KEY `idx_san_pham_1` (`ma_danh_muc`,`trang_thai_ban`),
  KEY `idx_san_pham_2` (`ma_thuong_hieu`,`trang_thai_ban`),
  CONSTRAINT `fk_san_pham_1` FOREIGN KEY (`ma_danh_muc`) REFERENCES `danh_muc` (`ma_danh_muc`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_san_pham_2` FOREIGN KEY (`ma_thuong_hieu`) REFERENCES `thuong_hieu` (`ma_thuong_hieu`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_san_pham_duong_dan_tinh` CHECK (regexp_like(`duong_dan_tinh`,_utf8mb4'^[a-z0-9]+(-[a-z0-9]+)*$',_utf8mb4'c')),
  CONSTRAINT `ck_san_pham_gia` CHECK ((`gia_co_ban` >= 0)),
  CONSTRAINT `ck_san_pham_mo_ta` CHECK (((`mo_ta_chi_tiet` is null) or (char_length(trim(`mo_ta_chi_tiet`)) > 0))),
  CONSTRAINT `ck_san_pham_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_tao`)),
  CONSTRAINT `ck_san_pham_ten` CHECK ((char_length(trim(`ten_san_pham`)) > 0)),
  CONSTRAINT `ck_san_pham_thong_so` CHECK (((`thong_so_ky_thuat` is null) or (json_type(`thong_so_ky_thuat`) = _utf8mb4'OBJECT'))),
  CONSTRAINT `ck_san_pham_trang_thai` CHECK ((`trang_thai_ban` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (12,2,1,'Giant Contend 3','giant-contend-3','Tập chuyển tay nắm và làm quen xe đua trên những cung đường nhựa ngắn.','{\"Thiết kế\": \"Ghi đông cong\", \"Chất liệu\": \"Nhôm\"}',14990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (13,2,1,'Giant Defy Advanced 2','giant-defy-advanced-2','Dành cho buổi đạp dài cuối tuần, ưu tiên tư thế ổn định và thoải mái trên đường nhựa không bằng phẳng.','{\"Thiết kế\": \"Đường trường sức bền\", \"Chất liệu\": \"Carbon\"}',61990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (14,2,1,'Giant TCR Advanced 2 KOM','giant-tcr-advanced-2-kom','Phù hợp tập leo đèo và tăng tốc cùng nhóm trên đường nhựa.','{\"Thiết kế\": \"Xe đua leo dốc\", \"Chất liệu\": \"Carbon\"}',57900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (15,2,2,'Trek Domane AL 2 Gen 4','trek-domane-al-2-gen-4','Một lựa chọn để đạp đi làm trong tuần và đi tour ngắn với ghi đông cong vào cuối tuần.','{\"Thiết kế\": \"Đường trường sức bền\", \"Chất liệu\": \"Nhôm\"}',24990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (16,2,3,'Specialized Allez Sport','specialized-allez-sport','Cho người muốn chuyển từ xe tay lái thẳng sang tập tốc độ và giữ nhịp trên đường trường.','{\"Thiết kế\": \"Ghi đông cong\", \"Chất liệu\": \"Nhôm\"}',32990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (17,2,3,'Specialized Tarmac SL8 Comp','specialized-tarmac-sl8-comp','Dành cho người tập đua, thích tư thế thấp khi bứt tốc và leo dốc trên đường nhựa.','{\"Thiết kế\": \"Xe đua hiệu năng cao\", \"Chất liệu\": \"Carbon\"}',112900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (18,3,1,'Giant Talon 2','giant-talon-2','Xe địa hình đuôi cứng để làm quen đường đất, lối mòn nhẹ và đoạn đường xen sỏi.','{\"Thiết kế\": \"Phuộc trước\", \"Chất liệu\": \"Nhôm\"}',13990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (19,3,1,'Giant Fathom 2','giant-fathom-2','Bánh 27.5 cho những đoạn đường mòn nhiều khúc cua, thích hợp luyện kỹ năng đổi hướng.','{\"Thiết kế\": \"Đuôi cứng bánh 27.5\", \"Chất liệu\": \"Nhôm\"}',29800000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (20,3,1,'Giant Stance','giant-stance','Dành cho buổi đi rừng trên đường mòn gồ ghề, cần giảm chấn cả hai bánh.','{\"Thiết kế\": \"Giảm xóc trước và sau\", \"Chất liệu\": \"Nhôm\"}',45990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (21,3,2,'Trek Marlin 5 Gen 3','trek-marlin-5-gen-3','Lựa chọn cho người xen kẽ đi học, đi làm và đạp đường mòn nhẹ cuối tuần.','{\"Thiết kế\": \"Đuôi cứng\", \"Chất liệu\": \"Nhôm\"}',15790000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (22,3,3,'Specialized Rockhopper Sport 29','specialized-rockhopper-sport-29','Bánh 29 inch và tay lái rộng cho người tập điều khiển xe trên nền đất cứng.','{\"Thiết kế\": \"Phuộc trước\", \"Chất liệu\": \"Nhôm\"}',18900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (23,3,4,'Cannondale Trail 5','cannondale-trail-5','Cho người muốn tập đạp địa hình quanh hồ, đường công viên và lối đất ngoài đô thị.','{\"Thiết kế\": \"Đuôi cứng\", \"Chất liệu\": \"Nhôm\"}',17690000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (24,4,1,'Giant Escape 3','giant-escape-3','Đi học và đi làm hằng ngày trên đường nhựa, dễ thay đổi tư thế khi dừng đèn đỏ.','{\"Thiết kế\": \"Tay lái thẳng\", \"Chất liệu\": \"Nhôm\"}',8490000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (25,4,1,'Giant Roam 2 Disc','giant-roam-2-disc','Hợp với tuyến đi làm có cả đường lát gạch, đường nhựa và những đoạn đất nén.','{\"Thiết kế\": \"Phuộc trước, phanh đĩa\", \"Chất liệu\": \"Nhôm\"}',16990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (26,4,1,'Giant FastRoad AR 2','giant-fastroad-ar-2','Dành cho buổi đạp thể lực trước giờ làm, ưu tiên tốc độ nhưng vẫn thích tay lái thẳng.','{\"Thiết kế\": \"Xe thể thao tay lái thẳng\", \"Chất liệu\": \"Nhôm\"}',22990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (27,4,2,'Trek FX 2 Gen 4','trek-fx-2-gen-4','Phù hợp hành trình từ nhà tới văn phòng và tập sức bền nhẹ trên đường bằng.','{\"Thiết kế\": \"Xe hybrid đô thị\", \"Chất liệu\": \"Nhôm\"}',16290000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (28,4,3,'Specialized Sirrus 2.0','specialized-sirrus-2-0','Cho những chuyến đi quanh thành phố, từ quãng ngắn trong khu dân cư tới đường ven sông.','{\"Thiết kế\": \"Tay lái thẳng\", \"Chất liệu\": \"Nhôm\"}',15990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (29,4,4,'Cannondale Quick 3','cannondale-quick-3','Dành cho người kết hợp di chuyển trong phố với các bài tập tăng nhịp đạp trên đường nhựa.','{\"Thiết kế\": \"Xe hybrid thể thao\", \"Chất liệu\": \"Nhôm\"}',21990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (30,5,1,'Giant Revolt 2','giant-revolt-2','Làm quen đường sỏi và tour ngoại ô khi lộ trình chuyển từ đường nhựa sang đường đất.','{\"Thiết kế\": \"Gravel ghi đông cong\", \"Chất liệu\": \"Nhôm\"}',26990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (31,5,1,'Giant Revolt Advanced 2','giant-revolt-advanced-2','Phù hợp chuyến đạp nhiều giờ qua mặt đường hỗn hợp, ưu tiên sự linh hoạt khi đổi tuyến.','{\"Thiết kế\": \"Gravel đường dài\", \"Chất liệu\": \"Carbon\"}',64900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (32,5,1,'Giant Revolt X Advanced Pro 2','giant-revolt-x-advanced-pro-2','Cho lộ trình sỏi đá nhiều rãnh và đường rừng nhẹ, cần giảm chấn phía trước.','{\"Thiết kế\": \"Gravel có phuộc trước\", \"Chất liệu\": \"Carbon\"}',99900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (33,5,2,'Trek Checkpoint ALR 5 Gen 3','trek-checkpoint-alr-5-gen-3','Dành cho chuyến đạp mang hành lý gọn qua đường làng, sỏi nhỏ và đường liên tỉnh.','{\"Thiết kế\": \"Gravel du lịch\", \"Chất liệu\": \"Nhôm\"}',49990000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (34,5,3,'Specialized Diverge E5','specialized-diverge-e5','Phù hợp người muốn một xe ghi đông cong để vừa đi làm vừa khám phá đường đất cuối tuần.','{\"Thiết kế\": \"Gravel đa địa hình\", \"Chất liệu\": \"Nhôm\"}',31900000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (35,5,4,'Cannondale Topstone 4','cannondale-topstone-4','Cho chuyến đi trong ngày trên đường sỏi và đường đê, dễ phối hợp với túi khung nhỏ.','{\"Thiết kế\": \"Gravel đường hỗn hợp\", \"Chất liệu\": \"Nhôm\"}',29490000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (36,8,5,'CamelBak Podium Chill 21oz','camelbak-podium-chill-21oz','Bình giữ mát dùng trên đường trường và những buổi tập ngoài trời nắng.','{\"Dung tích\": \"21 oz\"}',369000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (37,8,5,'CamelBak Podium Dirt Series 21oz','camelbak-podium-dirt-series-21oz','Nắp che vòi uống giúp hạn chế bùn và bụi khi đạp địa hình.','{\"Dung tích\": \"21 oz\"}',339000,1,'2026-12-27 10:41:10','2026-12-27 10:41:10',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (38,8,5,'CamelBak Podium 24oz','camelbak-podium-24oz','Bình dung tích lớn để mang nước khi đi làm hoặc đạp quãng dài.','{\"Dung tích\": \"24 oz\"}',239000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (39,7,6,'Giro Register Mips II','giro-register-mips-ii','Mũ cho hành trình đi làm và dạo phố. Đo vòng đầu và thử độ ôm trước khi chọn.','{\"Kiểu mũ\": \"Thể thao đa dụng\"}',1490000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (40,7,6,'Giro Syntax Mips','giro-syntax-mips','Mũ dáng gọn cho buổi tập đường trường. Chọn cỡ theo vòng đầu thực tế.','{\"Kiểu mũ\": \"Đường trường\"}',2490000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (41,7,6,'Giro Fixture Mips II','giro-fixture-mips-ii','Mũ có vành che phía trước, dùng khi đạp trên đường mòn. Kiểm tra độ ôm và quai khi thử.','{\"Kiểu mũ\": \"Địa hình\"}',1690000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (42,9,7,'Lezyne Hecto Drive 500XL','lezyne-hecto-drive-500xl','Đèn gắn tay lái cho xe đi làm và các chuyến đi ngắn lúc chạng vạng.','{\"Vị trí\": \"Đèn trước\"}',849000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',1);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (43,9,7,'Lezyne KTV Drive Pro+ Rear','lezyne-ktv-drive-pro-plus-rear','Đèn báo phía sau gắn trên cọc yên, thuận tiện khi di chuyển trong phố.','{\"Vị trí\": \"Đèn sau\"}',699000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (44,9,7,'Lezyne Lite Drive 1200+','lezyne-lite-drive-1200-plus','Đèn trước cho người tập sáng sớm hoặc đạp đường dài ở nơi ít đèn đường.','{\"Vị trí\": \"Đèn trước\"}',1890000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (45,10,7,'Lezyne Pocket Drive','lezyne-pocket-drive','Bơm cầm tay nhỏ để mang trong túi dụng cụ cùng săm dự phòng.','{\"Loại bơm\": \"Bơm tay nhỏ gọn\"}',699000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (46,10,7,'Lezyne Macro Floor Drive ABS','lezyne-macro-floor-drive-abs','Bơm đứng để tại nhà hoặc xưởng giúp kiểm tra và bổ sung hơi trước chuyến đi.','{\"Loại bơm\": \"Bơm sàn\"}',1150000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
INSERT INTO `san_pham` (`ma_san_pham`, `ma_danh_muc`, `ma_thuong_hieu`, `ten_san_pham`, `duong_dan_tinh`, `mo_ta_chi_tiet`, `thong_so_ky_thuat`, `gia_co_ban`, `trang_thai_ban`, `ngay_tao`, `ngay_cap_nhat`, `noi_bat`) VALUES (47,10,7,'Lezyne Pressure Drive','lezyne-pressure-drive','Bơm mang theo xe đường trường và gravel để xử lý khi lốp thiếu hơi giữa đường.','{\"Loại bơm\": \"Bơm tay\"}',949000,1,'2026-12-27 10:41:11','2026-12-27 10:41:11',0);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `su_kien_gui_mail` (
  `ma_su_kien` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
  `loai_su_kien` varchar(50) NOT NULL,
  `ma_nguoi_nhan` bigint unsigned DEFAULT NULL,
  `du_lieu_an_toan` json NOT NULL,
  `so_lan_thu` tinyint unsigned NOT NULL DEFAULT '0',
  `trang_thai` enum('cho_xu_ly','dang_gui','thanh_cong','cho_thu_lai','can_kiem_tra','that_bai_vinh_vien') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_xu_ly',
  `loi_cuoi` varchar(255) DEFAULT NULL,
  `lan_gui_cuoi_luc` timestamp NULL DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_su_kien`),
  KEY `su_kien_gui_mail_ma_nguoi_nhan_foreign` (`ma_nguoi_nhan`),
  KEY `su_kien_gui_mail_trang_thai_ngay_tao_index` (`trang_thai`,`ngay_tao`),
  CONSTRAINT `su_kien_gui_mail_ma_nguoi_nhan_foreign` FOREIGN KEY (`ma_nguoi_nhan`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `su_kien_webhook_stripe` (
  `ma_su_kien` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_su_kien_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `ma_thanh_toan` bigint unsigned DEFAULT NULL,
  `loai_su_kien` varchar(100) NOT NULL,
  `ma_doi_tuong_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `thoi_gian_tao_stripe` timestamp NULL DEFAULT NULL,
  `du_lieu_su_kien` json DEFAULT NULL,
  `trang_thai_xu_ly` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_xu_ly',
  `so_lan_xu_ly` int NOT NULL DEFAULT '0',
  `so_lan_yeu_cau_xu_ly_lai` int NOT NULL DEFAULT '0',
  `ma_nguoi_yeu_cau_xu_ly_lai` bigint unsigned DEFAULT NULL,
  `ngay_yeu_cau_xu_ly_lai` timestamp NULL DEFAULT NULL,
  `thong_bao_loi` text,
  `ket_qua_xu_ly` varchar(60) DEFAULT NULL,
  `ngay_nhan` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_xu_ly` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ma_su_kien`),
  UNIQUE KEY `uq_su_kien_webhook_stripe_ma_su_kien_stripe` (`ma_su_kien_stripe`),
  KEY `idx_su_kien_webhook_stripe_1` (`trang_thai_xu_ly`,`ngay_nhan`),
  KEY `idx_su_kien_webhook_stripe_2` (`ma_doi_tuong_stripe`),
  KEY `idx_su_kien_webhook_stripe_3` (`ma_thanh_toan`,`ngay_nhan`),
  KEY `fk_su_kien_webhook_stripe_2` (`ma_nguoi_yeu_cau_xu_ly_lai`),
  CONSTRAINT `fk_su_kien_webhook_stripe_1` FOREIGN KEY (`ma_thanh_toan`) REFERENCES `thanh_toan` (`ma_thanh_toan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_su_kien_webhook_stripe_2` FOREIGN KEY (`ma_nguoi_yeu_cau_xu_ly_lai`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ck_su_kien_webhook_stripe_du_lieu` CHECK (((`du_lieu_su_kien` is null) or (json_type(`du_lieu_su_kien`) = _utf8mb4'OBJECT'))),
  CONSTRAINT `ck_su_kien_webhook_stripe_ket_qua` CHECK ((((`trang_thai_xu_ly` <> _utf8mb4'da_xu_ly') or (`so_lan_xu_ly` >= 1)) and ((`trang_thai_xu_ly` <> _utf8mb4'that_bai') or ((`so_lan_xu_ly` >= 1) and (`thong_bao_loi` is not null) and (char_length(trim(`thong_bao_loi`)) > 0))))),
  CONSTRAINT `ck_su_kien_webhook_stripe_loai` CHECK (regexp_like(`loai_su_kien`,_utf8mb4'^[a-z_]+([.][a-z_]+)+$',_utf8mb4'c')),
  CONSTRAINT `ck_su_kien_webhook_stripe_ma_su_kien` CHECK (regexp_like(`ma_su_kien_stripe`,_utf8mb4'^evt_[A-Za-z0-9_]+$',_utf8mb4'c')),
  CONSTRAINT `ck_su_kien_webhook_stripe_ngay_xu_ly` CHECK (((`trang_thai_xu_ly` <> _utf8mb4'da_xu_ly') or (`ngay_xu_ly` is not null))),
  CONSTRAINT `ck_su_kien_webhook_stripe_so_lan` CHECK ((`so_lan_xu_ly` >= 0)),
  CONSTRAINT `ck_su_kien_webhook_stripe_thoi_gian` CHECK (((`ngay_xu_ly` is null) or (`ngay_xu_ly` >= `ngay_nhan`))),
  CONSTRAINT `ck_su_kien_webhook_stripe_trang_thai` CHECK ((`trang_thai_xu_ly` in (_utf8mb4'cho_xu_ly',_utf8mb4'da_xu_ly',_utf8mb4'that_bai'))),
  CONSTRAINT `ck_su_kien_webhook_stripe_xu_ly_lai` CHECK ((`so_lan_yeu_cau_xu_ly_lai` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tai_khoan_mang_xa_hoi` (
  `ma_tai_khoan_mxh` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint unsigned NOT NULL,
  `nha_cung_cap` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `ma_nguoi_dung_nha_cung_cap` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `ngay_lien_ket` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_tai_khoan_mxh`),
  UNIQUE KEY `uq_tai_khoan_mang_xa_hoi_cap_1` (`nha_cung_cap`,`ma_nguoi_dung_nha_cung_cap`),
  UNIQUE KEY `uq_tai_khoan_mang_xa_hoi_cap_2` (`ma_nguoi_dung`,`nha_cung_cap`),
  CONSTRAINT `fk_tai_khoan_mang_xa_hoi_1` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `ck_tai_khoan_mang_xa_hoi_ma_ncc` CHECK ((char_length(trim(`ma_nguoi_dung_nha_cung_cap`)) > 0)),
  CONSTRAINT `ck_tai_khoan_mang_xa_hoi_nha_cung_cap` CHECK ((`nha_cung_cap` in (_utf8mb4'google',_utf8mb4'facebook')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thanh_toan` (
  `ma_thanh_toan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_don_hang` bigint unsigned NOT NULL,
  `phuong_thuc_thanh_toan` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'stripe',
  `ma_phien_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ma_payment_intent_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ma_charge_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `duong_dan_thanh_toan` varchar(2048) DEFAULT NULL,
  `het_han_phien` timestamp NULL DEFAULT NULL,
  `so_tien` decimal(14,0) NOT NULL,
  `don_vi_tien_te` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
  `trang_thai_thanh_toan` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'chua_thanh_toan',
  `khoa_yeu_cau` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `thoi_gian_thanh_toan` timestamp NULL DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `la_giao_dich_chot` tinyint(1) NOT NULL DEFAULT '0',
  `trang_thai_doi_soat` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'chua_doi_soat',
  `ngay_doi_soat` timestamp NULL DEFAULT NULL,
  `ma_don_hang_dang_mo` bigint unsigned GENERATED ALWAYS AS ((case when (`trang_thai_thanh_toan` in (_utf8mb4'chua_thanh_toan',_utf8mb4'dang_xu_ly')) then `ma_don_hang` else NULL end)) STORED,
  `ma_don_hang_chot` bigint unsigned GENERATED ALWAYS AS ((case when (`la_giao_dich_chot` = 1) then `ma_don_hang` else NULL end)) STORED,
  `thong_bao_loi` text,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_thanh_toan`),
  UNIQUE KEY `uq_thanh_toan_khoa_yeu_cau` (`khoa_yeu_cau`),
  UNIQUE KEY `uq_thanh_toan_ma_phien_stripe` (`ma_phien_stripe`),
  UNIQUE KEY `uq_thanh_toan_ma_payment_intent_stripe` (`ma_payment_intent_stripe`),
  UNIQUE KEY `uq_thanh_toan_ma_charge_stripe` (`ma_charge_stripe`),
  UNIQUE KEY `uq_thanh_toan_ma_don_hang_dang_mo` (`ma_don_hang_dang_mo`),
  UNIQUE KEY `uq_thanh_toan_ma_don_hang_chot` (`ma_don_hang_chot`),
  KEY `idx_thanh_toan_1` (`ma_don_hang`,`ngay_tao`),
  KEY `idx_thanh_toan_2` (`trang_thai_thanh_toan`,`het_han_phien`),
  KEY `idx_thanh_toan_3` (`trang_thai_doi_soat`,`ngay_tao`),
  CONSTRAINT `fk_thanh_toan_1` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_thanh_toan_da_thanh_toan` CHECK (((`trang_thai_thanh_toan` not in (_utf8mb4'da_thanh_toan',_utf8mb4'hoan_tien')) or (`ma_payment_intent_stripe` is not null))),
  CONSTRAINT `ck_thanh_toan_giao_dich_chot` CHECK (((`la_giao_dich_chot` in (0,1)) and ((`la_giao_dich_chot` = 0) or (`trang_thai_thanh_toan` in (_utf8mb4'da_thanh_toan',_utf8mb4'hoan_tien'))))),
  CONSTRAINT `ck_thanh_toan_khoa_yeu_cau` CHECK (regexp_like(`khoa_yeu_cau`,_utf8mb4'^[^[:space:]]+$',_utf8mb4'c')),
  CONSTRAINT `ck_thanh_toan_ma_stripe` CHECK ((((`ma_phien_stripe` is null) or regexp_like(`ma_phien_stripe`,_utf8mb4'^cs_[A-Za-z0-9_]+$',_utf8mb4'c')) and ((`ma_payment_intent_stripe` is null) or regexp_like(`ma_payment_intent_stripe`,_utf8mb4'^pi_[A-Za-z0-9_]+$',_utf8mb4'c')) and ((`ma_charge_stripe` is null) or regexp_like(`ma_charge_stripe`,_utf8mb4'^(ch|py)_[A-Za-z0-9_]+$',_utf8mb4'c')))),
  CONSTRAINT `ck_thanh_toan_ngay_cap_nhat` CHECK ((`ngay_cap_nhat` >= `ngay_tao`)),
  CONSTRAINT `ck_thanh_toan_phuong_thuc` CHECK ((`phuong_thuc_thanh_toan` = _utf8mb4'stripe')),
  CONSTRAINT `ck_thanh_toan_so_tien` CHECK ((`so_tien` > 0)),
  CONSTRAINT `ck_thanh_toan_thoi_gian_thanh_toan` CHECK ((((`thoi_gian_thanh_toan` is null) or (`thoi_gian_thanh_toan` >= `ngay_tao`)) and ((`trang_thai_thanh_toan` in (_utf8mb4'da_thanh_toan',_utf8mb4'hoan_tien')) = (`thoi_gian_thanh_toan` is not null)))),
  CONSTRAINT `ck_thanh_toan_thong_bao_loi` CHECK (((`thong_bao_loi` is null) or (char_length(trim(`thong_bao_loi`)) > 0))),
  CONSTRAINT `ck_thanh_toan_tien_te` CHECK ((`don_vi_tien_te` = _utf8mb4'VND')),
  CONSTRAINT `ck_thanh_toan_trang_thai` CHECK ((`trang_thai_thanh_toan` in (_utf8mb4'chua_thanh_toan',_utf8mb4'dang_xu_ly',_utf8mb4'da_thanh_toan',_utf8mb4'that_bai',_utf8mb4'het_han',_utf8mb4'hoan_tien'))),
  CONSTRAINT `ck_thanh_toan_trang_thai_doi_soat` CHECK ((`trang_thai_doi_soat` in (_utf8mb4'chua_doi_soat',_utf8mb4'khop',_utf8mb4'lech',_utf8mb4'chua_ro')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thong_bao_thanh_toan` (
  `ma_thong_bao` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loai_thong_bao` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `ma_tham_chieu` bigint unsigned NOT NULL,
  `ma_don_hang` bigint unsigned NOT NULL,
  `ma_thanh_toan` bigint unsigned NOT NULL,
  `du_lieu` json NOT NULL,
  `trang_thai_phat` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_phat',
  `so_lan_phat` int NOT NULL DEFAULT '0',
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_phat` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`ma_thong_bao`),
  UNIQUE KEY `uq_thong_bao_thanh_toan_cap_1` (`loai_thong_bao`,`ma_tham_chieu`),
  KEY `idx_thong_bao_thanh_toan_1` (`trang_thai_phat`,`ngay_tao`),
  KEY `idx_thong_bao_thanh_toan_2` (`ma_don_hang`,`ngay_tao`),
  KEY `fk_thong_bao_thanh_toan_2` (`ma_thanh_toan`),
  CONSTRAINT `fk_thong_bao_thanh_toan_1` FOREIGN KEY (`ma_don_hang`) REFERENCES `don_hang` (`ma_don_hang`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_thong_bao_thanh_toan_2` FOREIGN KEY (`ma_thanh_toan`) REFERENCES `thanh_toan` (`ma_thanh_toan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_thong_bao_thanh_toan_loai` CHECK ((`loai_thong_bao` in (_utf8mb4'da_thu',_utf8mb4'hoan_tien_thanh_cong',_utf8mb4'hoan_tien_that_bai'))),
  CONSTRAINT `ck_thong_bao_thanh_toan_so_lan` CHECK ((`so_lan_phat` >= 0)),
  CONSTRAINT `ck_thong_bao_thanh_toan_trang_thai` CHECK ((`trang_thai_phat` in (_utf8mb4'cho_phat',_utf8mb4'da_phat')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thuong_hieu` (
  `ma_thuong_hieu` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ten_thuong_hieu` varchar(100) NOT NULL,
  `duong_dan_tinh` varchar(120) NOT NULL,
  `quoc_gia` varchar(100) DEFAULT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `trang_thai_hien_thi` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`ma_thuong_hieu`),
  UNIQUE KEY `uq_thuong_hieu_ten_thuong_hieu` (`ten_thuong_hieu`),
  UNIQUE KEY `uq_thuong_hieu_duong_dan_tinh` (`duong_dan_tinh`),
  CONSTRAINT `ck_thuong_hieu_duong_dan_tinh` CHECK (regexp_like(`duong_dan_tinh`,_utf8mb4'^[a-z0-9]+(-[a-z0-9]+)*$',_utf8mb4'c')),
  CONSTRAINT `ck_thuong_hieu_hien_thi` CHECK ((`trang_thai_hien_thi` in (0,1))),
  CONSTRAINT `ck_thuong_hieu_logo` CHECK (((`logo_url` is null) or (char_length(trim(`logo_url`)) > 0))),
  CONSTRAINT `ck_thuong_hieu_quoc_gia` CHECK (((`quoc_gia` is null) or (char_length(trim(`quoc_gia`)) > 0))),
  CONSTRAINT `ck_thuong_hieu_ten` CHECK ((char_length(trim(`ten_thuong_hieu`)) > 0))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (1,'Giant','giant',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (2,'Trek','trek',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (3,'Specialized','specialized',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (4,'Cannondale','cannondale',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (5,'CamelBak','camelbak',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (6,'Giro','giro',NULL,NULL,1);
INSERT INTO `thuong_hieu` (`ma_thuong_hieu`, `ten_thuong_hieu`, `duong_dan_tinh`, `quoc_gia`, `logo_url`, `trang_thai_hien_thi`) VALUES (7,'Lezyne','lezyne',NULL,NULL,1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tin_nhan_chat` (
  `ma_tin_nhan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_phien_chat` bigint unsigned NOT NULL,
  `nguoi_gui` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL,
  `noi_dung` text NOT NULL,
  `du_lieu_goi_y` json DEFAULT NULL,
  `thoi_gian_gui` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ma_tin_nhan`),
  KEY `idx_tin_nhan_chat_1` (`ma_phien_chat`,`thoi_gian_gui`,`ma_tin_nhan`),
  CONSTRAINT `fk_tin_nhan_chat_1` FOREIGN KEY (`ma_phien_chat`) REFERENCES `phien_chat` (`ma_phien_chat`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `ck_tin_nhan_chat_goi_y` CHECK (((`du_lieu_goi_y` is null) or (json_type(`du_lieu_goi_y`) = _utf8mb4'ARRAY'))),
  CONSTRAINT `ck_tin_nhan_chat_nguoi_gui` CHECK ((`nguoi_gui` in (_utf8mb4'nguoi_dung',_utf8mb4'bot',_utf8mb4'quan_tri_vien'))),
  CONSTRAINT `ck_tin_nhan_chat_noi_dung` CHECK ((char_length(trim(`noi_dung`)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `yeu_cau_hoan_tien` (
  `ma_yeu_cau_hoan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_thanh_toan` bigint unsigned NOT NULL,
  `khoa_yeu_cau` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `so_tien` decimal(14,0) NOT NULL,
  `don_vi_tien_te` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
  `trang_thai_hoan` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_gui',
  `ma_hoan_stripe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ly_do` varchar(255) NOT NULL,
  `nguon_yeu_cau` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'quan_tri',
  `ma_nguoi_yeu_cau` bigint unsigned DEFAULT NULL,
  `so_lan_gui` int NOT NULL DEFAULT '0',
  `thong_bao_loi` text,
  `ngay_tao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ngay_hoan_tat` timestamp NULL DEFAULT NULL,
  `ma_thanh_toan_hieu_luc` bigint unsigned GENERATED ALWAYS AS ((case when (`trang_thai_hoan` in (_utf8mb4'cho_gui',_utf8mb4'dang_xu_ly',_utf8mb4'can_kiem_tra',_utf8mb4'thanh_cong')) then `ma_thanh_toan` else NULL end)) STORED,
  PRIMARY KEY (`ma_yeu_cau_hoan`),
  UNIQUE KEY `uq_yeu_cau_hoan_tien_khoa_yeu_cau` (`khoa_yeu_cau`),
  UNIQUE KEY `uq_yeu_cau_hoan_tien_ma_hoan_stripe` (`ma_hoan_stripe`),
  UNIQUE KEY `uq_yeu_cau_hoan_tien_hieu_luc` (`ma_thanh_toan_hieu_luc`),
  KEY `idx_yeu_cau_hoan_tien_1` (`ma_thanh_toan`,`ngay_tao`),
  KEY `idx_yeu_cau_hoan_tien_2` (`trang_thai_hoan`,`ngay_cap_nhat`),
  KEY `fk_yeu_cau_hoan_tien_2` (`ma_nguoi_yeu_cau`),
  CONSTRAINT `fk_yeu_cau_hoan_tien_1` FOREIGN KEY (`ma_thanh_toan`) REFERENCES `thanh_toan` (`ma_thanh_toan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_yeu_cau_hoan_tien_2` FOREIGN KEY (`ma_nguoi_yeu_cau`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `ck_yeu_cau_hoan_tien_hoan_tat` CHECK (((`trang_thai_hoan` not in (_utf8mb4'thanh_cong',_utf8mb4'that_bai')) or (`ngay_hoan_tat` is not null))),
  CONSTRAINT `ck_yeu_cau_hoan_tien_nguon` CHECK ((`nguon_yeu_cau` in (_utf8mb4'quan_tri',_utf8mb4'huy_don',_utf8mb4'stripe'))),
  CONSTRAINT `ck_yeu_cau_hoan_tien_so_lan` CHECK ((`so_lan_gui` >= 0)),
  CONSTRAINT `ck_yeu_cau_hoan_tien_so_tien` CHECK ((`so_tien` > 0)),
  CONSTRAINT `ck_yeu_cau_hoan_tien_tien_te` CHECK ((`don_vi_tien_te` = _utf8mb4'VND')),
  CONSTRAINT `ck_yeu_cau_hoan_tien_trang_thai` CHECK ((`trang_thai_hoan` in (_utf8mb4'cho_gui',_utf8mb4'dang_xu_ly',_utf8mb4'can_kiem_tra',_utf8mb4'thanh_cong',_utf8mb4'that_bai')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
