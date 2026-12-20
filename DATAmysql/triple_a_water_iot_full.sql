/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: triple_a_water_iot
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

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
-- Current Database: `triple_a_water_iot`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `triple_a_water_iot` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `triple_a_water_iot`;

--
-- Table structure for table `customer_accounts`
--

DROP TABLE IF EXISTS `customer_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_accounts` (
  `customer_id` int(10) unsigned NOT NULL,
  `username` varchar(40) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `username` (`username`),
  CONSTRAINT `fk_customer_accounts_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_accounts`
--

LOCK TABLES `customer_accounts` WRITE;
/*!40000 ALTER TABLE `customer_accounts` DISABLE KEYS */;
INSERT INTO `customer_accounts` VALUES
(5,'renzo','$2y$12$mRiMhZREkQW.bjgqThZHaOsvQ7iUphTOF0M7z8fzN8qy70luQnSQC','2026-12-08 21:01:26'),
(6,'monss','$2y$12$j9YsHxVEAi.pYNHSJ71tMu8L8rcKtlgOVE/DEDI9J1zHavrXecpMy','2026-12-09 00:07:55'),
(8,'simon','$2y$12$CKwKDL7doEJBjEeu0mr1.e5O9CXrBsqIl2JI/Vtf1KZWo8CG85.j.','2026-12-15 11:56:40');
/*!40000 ALTER TABLE `customer_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_gallon_requests`
--

DROP TABLE IF EXISTS `customer_gallon_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_gallon_requests` (
  `request_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `request_type` enum('Refill','Repair','Buy New') NOT NULL,
  `gallon_type` varchar(100) NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `notes` varchar(255) DEFAULT NULL,
  `request_status` enum('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  `stock_applied` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `reviewed_by_staff_id` int(10) unsigned DEFAULT NULL,
  `scheduled_date` date DEFAULT NULL,
  `scheduled_time` time DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  KEY `fk_gallon_request_customer` (`customer_id`),
  CONSTRAINT `fk_gallon_request_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_gallon_requests`
--

LOCK TABLES `customer_gallon_requests` WRITE;
/*!40000 ALTER TABLE `customer_gallon_requests` DISABLE KEYS */;
INSERT INTO `customer_gallon_requests` VALUES
(4,8,'Refill','Round Gallon',1,NULL,'Rejected',0,'2026-12-18 15:55:45',NULL,NULL,NULL,NULL,NULL,NULL),
(6,8,'Refill','Round Gallon',1,NULL,'Rejected',0,'2026-12-18 15:57:34',NULL,NULL,NULL,NULL,NULL,NULL),
(7,5,'Refill','Round Gallon',1,NULL,'Rejected',0,'2026-12-18 15:58:02',NULL,NULL,NULL,NULL,NULL,NULL),
(8,5,'Buy New','Round Gallon',1,NULL,'Rejected',0,'2026-12-18 15:58:12',NULL,NULL,NULL,NULL,NULL,NULL),
(9,8,'Refill','Round Gallon',1,NULL,'Rejected',0,'2026-12-18 17:40:44',NULL,NULL,NULL,NULL,NULL,NULL),
(10,8,'Refill','Round Gallon',1,NULL,'Approved',0,'2026-12-18 18:16:55','2026-12-19 02:22:31',NULL,NULL,5,NULL,NULL),
(11,8,'Refill','Round Gallon',1,NULL,'Approved',0,'2026-12-18 18:32:45','2026-12-19 02:35:23',NULL,NULL,5,'2026-12-21','16:38:00'),
(12,8,'Refill','Round Gallon',1,NULL,'Approved',0,'2026-12-18 22:02:08','2026-12-19 06:09:05',NULL,NULL,5,'2026-12-20','09:09:00');
/*!40000 ALTER TABLE `customer_gallon_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `customer_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `phone` varchar(25) NOT NULL,
  `barangay` varchar(100) NOT NULL DEFAULT 'Brgy. Wawa',
  `address_line` varchar(255) NOT NULL,
  `landmark` varchar(150) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT 14.0725000,
  `longitude` decimal(10,7) DEFAULT 120.6318000,
  `location_updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(1,'Maria Clara Reyes','09175551111','Brgy. Wawa','Purok 2, Wawa Port Road','Malapit sa Wawa Elementary School',14.0732000,120.6305000,NULL,'2026-11-29 02:51:21'),
(2,'Jose Rizalino','09175552222','Brgy. Wawa','Sitio Baybayin, Wawa','Tapat ng Barangay Hall',14.0718000,120.6329000,NULL,'2026-11-29 02:51:21'),
(3,'Elena Adarna','09175553333','Brgy. Bucana','Purok 1, Bucana Nasugbu','Katabi ng Sari-Sari Store ni Aling Nena',14.0685000,120.6350000,NULL,'2026-11-29 02:51:21'),
(5,'renzo','09705628736','Barangay 1 (Poblacion)','294 F. Castro St., Barangay 1\r\n294 F. Castro St., Barangay 1','',14.0678443,120.6292605,'2026-12-20 01:04:42','2026-12-08 21:01:26'),
(6,'mons bucal','09534215522','Barangay 2 (Poblacion)','rosal st roxaco subd','',NULL,NULL,NULL,'2026-12-09 00:07:55'),
(8,'simon bucal','09705628736','Barangay 2 (Poblacion)','sa roxaco pag ponta sa gate kakaliwa','rexaco subdivision',14.0839703,120.6288528,'2026-12-18 19:58:51','2026-12-15 11:56:39');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `delivery_riders`
--

DROP TABLE IF EXISTS `delivery_riders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `delivery_riders` (
  `staff_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`staff_id`),
  CONSTRAINT `fk_delivery_riders_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_members` (`staff_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `delivery_riders`
--

LOCK TABLES `delivery_riders` WRITE;
/*!40000 ALTER TABLE `delivery_riders` DISABLE KEYS */;
INSERT INTO `delivery_riders` VALUES
(1,'2026-11-29 02:53:30'),
(3,'2026-12-07 23:46:38'),
(4,'2026-12-12 12:04:31');
/*!40000 ALTER TABLE `delivery_riders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `drivers`
--

DROP TABLE IF EXISTS `drivers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `drivers` (
  `driver_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rfid_uid` varchar(32) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `contact_no` varchar(25) DEFAULT NULL,
  `vehicle_plate` varchar(25) DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL DEFAULT 500.00,
  `per_delivery_rate` decimal(10,2) NOT NULL DEFAULT 15.00,
  `status` enum('Available','On Delivery','Inactive') NOT NULL DEFAULT 'Available',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `staff_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`driver_id`),
  UNIQUE KEY `rfid_uid` (`rfid_uid`),
  UNIQUE KEY `staff_id` (`staff_id`),
  CONSTRAINT `fk_drivers_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_members` (`staff_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `drivers`
--

LOCK TABLES `drivers` WRITE;
/*!40000 ALTER TABLE `drivers` DISABLE KEYS */;
INSERT INTO `drivers` VALUES
(1,'A1B2C3D4','Juan Dela Cruz','09171234567','NAA-1234',500.00,15.00,'On Delivery','2026-11-29 02:51:21',1),
(2,'E5F6G7H8','Pedro Santos','09187654321','NBB-5678',500.00,15.00,'Available','2026-11-29 02:51:21',3),
(3,'DRIVER001','Test Driver','','',500.00,15.00,'Available','2026-12-08 01:51:14',4);
/*!40000 ALTER TABLE `drivers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gps_telemetry`
--

DROP TABLE IF EXISTS `gps_telemetry`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `gps_telemetry` (
  `telemetry_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `driver_id` int(10) unsigned NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `speed_kmh` decimal(6,2) DEFAULT 0.00,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`telemetry_id`),
  KEY `fk_telemetry_driver` (`driver_id`),
  CONSTRAINT `fk_telemetry_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gps_telemetry`
--

LOCK TABLES `gps_telemetry` WRITE;
/*!40000 ALTER TABLE `gps_telemetry` DISABLE KEYS */;
INSERT INTO `gps_telemetry` VALUES
(1,1,14.0728000,120.6312000,22.50,'2026-11-29 10:51:21'),
(3,1,14.0684165,120.6267575,0.00,'2026-12-09 08:51:41'),
(4,1,14.0684165,120.6267575,0.00,'2026-12-09 08:51:54'),
(5,1,14.0684165,120.6267575,0.00,'2026-12-09 08:52:02'),
(6,1,14.0675909,120.6267028,0.00,'2026-12-09 08:52:10'),
(7,1,14.0675909,120.6267028,0.00,'2026-12-09 08:52:18'),
(8,1,14.0671364,120.6266233,0.00,'2026-12-09 16:42:20'),
(9,1,14.0671364,120.6266233,0.00,'2026-12-09 16:42:33'),
(10,1,14.0671143,120.6266417,0.00,'2026-12-09 16:42:49'),
(11,1,14.0671143,120.6266417,0.00,'2026-12-09 16:42:57'),
(12,1,14.0671305,120.6266286,0.00,'2026-12-09 16:43:13'),
(13,1,14.0671305,120.6266286,0.00,'2026-12-09 16:43:21'),
(14,1,14.0671228,120.6266582,0.00,'2026-12-09 17:05:18'),
(15,3,14.0671550,120.6267570,0.00,'2026-12-09 17:16:14'),
(16,1,14.5995000,120.9842000,20.00,'2026-12-12 00:35:47'),
(17,1,14.5995000,120.9842000,20.00,'2026-12-12 13:53:37'),
(18,1,14.5995000,120.9842000,20.00,'2026-12-12 13:53:47'),
(19,1,14.5995000,120.9842000,20.00,'2026-12-12 13:54:02'),
(20,1,14.5995000,120.9842000,20.00,'2026-12-12 13:55:48'),
(21,1,14.1900000,121.2400000,0.00,'2026-12-12 19:13:39'),
(22,1,14.1900000,121.2400000,0.00,'2026-12-12 19:13:52'),
(23,1,14.1900000,121.2400000,0.00,'2026-12-12 19:14:00'),
(24,1,14.2300000,121.0500000,0.00,'2026-12-15 20:01:41'),
(25,1,14.2300000,121.0500000,0.00,'2026-12-15 20:01:56'),
(26,1,14.2300000,121.0500000,0.00,'2026-12-15 20:02:04'),
(27,1,14.0672850,120.6266790,0.00,'2026-12-18 14:51:09'),
(28,1,14.0672850,120.6266790,0.00,'2026-12-18 14:51:23'),
(29,1,14.0675000,120.6410000,12.00,'2026-12-20 01:03:53');
/*!40000 ALTER TABLE `gps_telemetry` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `fk_items_order` (`order_id`),
  KEY `fk_items_product` (`product_id`),
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES
(1,1,1,3,105.00),
(2,2,2,2,70.00),
(3,3,3,3,150.00),
(5,5,1,1,35.00),
(6,5,2,1,35.00),
(7,5,3,1,50.00),
(8,6,1,1,35.00),
(9,6,2,1,35.00),
(10,6,3,1,50.00),
(11,7,1,1,35.00),
(12,7,2,1,35.00),
(13,7,3,1,50.00),
(14,8,1,1,35.00),
(15,9,1,1,35.00),
(16,9,2,1,35.00),
(17,9,3,1,50.00),
(18,11,1,1,35.00),
(19,11,2,1,35.00),
(20,11,3,1,50.00),
(21,12,1,1,35.00),
(22,12,2,1,35.00),
(23,12,3,1,50.00),
(24,13,3,1,50.00),
(25,13,4,2,60.00);
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `driver_id` int(10) unsigned DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Paid','Unpaid') NOT NULL DEFAULT 'Unpaid',
  `delivery_status` enum('Pending','Out for delivery','Delivered') NOT NULL DEFAULT 'Pending',
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `delivered_at` datetime DEFAULT NULL,
  `received_by` varchar(100) DEFAULT NULL,
  `delivery_notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `fk_orders_customer` (`customer_id`),
  KEY `fk_orders_driver` (`driver_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  CONSTRAINT `fk_orders_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES
(1,1,1,105.00,'Unpaid','Out for delivery','2026-11-29 10:51:21',NULL,NULL,NULL),
(2,2,NULL,70.00,'Paid','Pending','2026-11-29 10:51:21',NULL,NULL,NULL),
(3,3,1,150.00,'Paid','Delivered','2026-11-29 10:51:21',NULL,NULL,NULL),
(5,5,1,120.00,'Unpaid','Delivered','2026-12-09 07:14:57','2026-12-09 00:16:03',NULL,NULL),
(6,5,1,120.00,'Unpaid','Out for delivery','2026-12-09 07:16:34',NULL,NULL,NULL),
(7,5,NULL,120.00,'Unpaid','Pending','2026-12-09 07:57:40',NULL,NULL,NULL),
(8,6,NULL,35.00,'Unpaid','Pending','2026-12-09 08:08:18',NULL,NULL,NULL),
(9,5,NULL,120.00,'Unpaid','Pending','2026-12-09 16:40:10',NULL,NULL,NULL),
(11,8,1,120.00,'Unpaid','Out for delivery','2026-12-15 19:57:05',NULL,NULL,NULL),
(12,8,NULL,120.00,'Unpaid','Pending','2026-12-18 14:56:09',NULL,NULL,NULL),
(13,8,NULL,110.00,'Unpaid','Pending','2026-12-19 06:01:06',NULL,NULL,NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `partner_riders`
--

DROP TABLE IF EXISTS `partner_riders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `partner_riders` (
  `staff_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`staff_id`),
  CONSTRAINT `fk_partner_riders_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_members` (`staff_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `partner_riders`
--

LOCK TABLES `partner_riders` WRITE;
/*!40000 ALTER TABLE `partner_riders` DISABLE KEYS */;
/*!40000 ALTER TABLE `partner_riders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `product_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_name` varchar(100) NOT NULL,
  `unit_label` varchar(50) NOT NULL DEFAULT 'Gallon',
  `price` decimal(10,2) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'Purified Water - Slim Gallon (5 Gal)','Slim Gallon',35.00,113,'2026-11-29 02:51:21'),
(2,'Purified Water - Round Gallon (5 Gal)','Round Gallon',35.00,89,'2026-11-29 02:51:21'),
(3,'Alkaline Water - Slim Gallon (5 Gal)','Slim Gallon',50.00,53,'2026-11-29 02:51:21'),
(4,'purified water','small slim Gallon (10 Gal)',30.00,48,'2026-12-18 13:57:09'),
(5,'purified water','small slim Gallon (10 Gal)',30.00,10,'2026-12-18 22:20:48');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refilling_staff`
--

DROP TABLE IF EXISTS `refilling_staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `refilling_staff` (
  `staff_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`staff_id`),
  CONSTRAINT `fk_refilling_staff_member` FOREIGN KEY (`staff_id`) REFERENCES `staff_members` (`staff_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refilling_staff`
--

LOCK TABLES `refilling_staff` WRITE;
/*!40000 ALTER TABLE `refilling_staff` DISABLE KEYS */;
INSERT INTO `refilling_staff` VALUES
(2,'2026-12-05 02:43:38'),
(5,'2026-12-18 16:04:54');
/*!40000 ALTER TABLE `refilling_staff` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_attendance`
--

DROP TABLE IF EXISTS `staff_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_attendance` (
  `attendance_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `time_in` datetime NOT NULL DEFAULT current_timestamp(),
  `time_out` datetime DEFAULT NULL,
  PRIMARY KEY (`attendance_id`),
  KEY `idx_staff_attendance_history` (`staff_id`,`attendance_id`),
  CONSTRAINT `fk_staff_attendance_member` FOREIGN KEY (`staff_id`) REFERENCES `staff_members` (`staff_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_attendance`
--

LOCK TABLES `staff_attendance` WRITE;
/*!40000 ALTER TABLE `staff_attendance` DISABLE KEYS */;
INSERT INTO `staff_attendance` VALUES
(1,1,'2026-11-29 10:54:16',NULL),
(2,2,'2026-12-05 10:44:11','2026-12-05 11:01:49'),
(3,3,'2026-12-08 07:47:07','2026-12-08 14:59:20'),
(4,3,'2026-12-08 14:59:20','2026-12-09 04:51:16'),
(5,3,'2026-12-09 04:51:16','2026-12-09 05:00:03'),
(6,3,'2026-12-09 05:11:07','2026-12-09 06:36:27'),
(7,3,'2026-12-09 06:36:27','2026-12-09 07:57:54'),
(8,3,'2026-12-09 07:58:35','2026-12-09 08:12:33'),
(9,3,'2026-12-09 08:12:50','2026-12-09 16:41:02'),
(10,3,'2026-12-09 16:41:02','2026-12-09 17:05:24'),
(11,4,'2026-12-12 20:05:00','2026-12-12 20:05:30'),
(12,4,'2026-12-12 20:23:06','2026-12-12 20:23:38'),
(13,4,'2026-12-12 20:25:28','2026-12-12 20:26:04'),
(14,4,'2026-12-15 20:00:20','2026-12-18 14:35:17'),
(15,4,'2026-12-18 14:35:17','2026-12-18 14:35:22'),
(16,4,'2026-12-18 14:35:55','2026-12-18 14:36:16'),
(17,4,'2026-12-18 14:43:36','2026-12-18 14:53:01'),
(18,4,'2026-12-18 15:00:06','2026-12-18 23:58:38'),
(19,4,'2026-12-18 23:58:38','2026-12-19 00:02:24'),
(20,5,'2026-12-19 00:05:17','2026-12-19 01:40:07'),
(21,4,'2026-12-19 01:44:05','2026-12-19 01:47:32'),
(22,4,'2026-12-19 01:47:50','2026-12-19 01:57:37'),
(23,5,'2026-12-19 01:57:54','2026-12-19 02:16:25'),
(24,5,'2026-12-19 02:22:24','2026-12-19 02:27:48'),
(25,5,'2026-12-19 02:33:23','2026-12-19 02:35:33'),
(26,4,'2026-12-19 02:35:58','2026-12-19 04:12:24'),
(27,5,'2026-12-19 04:45:54','2026-12-19 05:55:10'),
(28,5,'2026-12-19 06:07:39','2026-12-19 06:10:45'),
(29,4,'2026-12-19 06:11:17','2026-12-19 06:17:28'),
(30,4,'2026-12-20 01:17:20',NULL);
/*!40000 ALTER TABLE `staff_attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_members`
--

DROP TABLE IF EXISTS `staff_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_members` (
  `staff_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `username` varchar(40) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `assigned_to` varchar(120) NOT NULL,
  `contact_no` varchar(25) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`staff_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_members`
--

LOCK TABLES `staff_members` WRITE;
/*!40000 ALTER TABLE `staff_members` DISABLE KEYS */;
INSERT INTO `staff_members` VALUES
(1,'jake maltor','jake','$2y$12$zaBbNU/GNBQQQ//oQYsA1.EZLKqY742shCfMGXO.92eN9icDrF8VS','Delivery Rider','09112238578',1,'2026-11-29 02:53:30','2026-11-29 10:54:16'),
(2,'clara bell','bell','$2y$12$8V39Kls8QFFc5eHojldqr.MO25tXQKj/5wn6ceduDY5hi1SjVdVta','Refilling','09112238578',1,'2026-12-05 02:43:38','2026-12-05 10:44:11'),
(3,'make lorenze','make','$2y$12$E8yhSWY34aCrSGd7TpX1HOqla8AgW2wWNvEQ1mu64zgtIReAT7ZBi','Delivery Rider','09112238578',1,'2026-12-07 23:46:38','2026-12-09 16:41:02'),
(4,'will bucal','will','$2y$12$EDejCqBPmkynSEe10kVqVODgs/L2OsWeTQNuiLnT1h2c2xtdG7vbC','Delivery Rider','09112238578',1,'2026-12-12 12:04:31','2026-12-20 01:17:20'),
(5,'mari ortega','mari','$2y$12$f0oza.ta3OaAcofweyBB3eLxKcx1aK6M3angF2L.7AVqWr7q2X6tK','Refilling','09112238578',1,'2026-12-18 16:04:54','2026-12-19 06:07:39');
/*!40000 ALTER TABLE `staff_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'triple_a_water_iot'
--

--
-- Dumping routines for database 'triple_a_water_iot'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20  1:24:55
