/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.20-13.1.2-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: TechGo
-- ------------------------------------------------------
-- Server version	13.1.2-MariaDB

SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `Admin`
--

DROP TABLE IF EXISTS `Admin`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Admin` (
  `id` varchar(32) NOT NULL,
  `name` varchar(32) NOT NULL,
  `email` varchar(64) NOT NULL,
  `phone` char(10) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Admin`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Admin` WRITE;
ALTER TABLE `Admin` DISABLE KEYS;
INSERT INTO `Admin` VALUES
('A001','Admin','admin@techgo.com','0790000000','$2y$12$YUsLheH0M.0bttFi2VHEfu1N03u912cZQUcQrI4yLIpMcBWwZLOEK'),
('A002','Admin','admin1@techgo.com','0790000001','$2y$12$27KHahxzOQhWHnXuolYO.eAKnyJ4/Z0aKVF.9hFrHV8qT0JiDUAXe');
ALTER TABLE `Admin` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `App_Settings`
--

DROP TABLE IF EXISTS `App_Settings`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `App_Settings` (
  `id` int(11) NOT NULL,
  `delivery_fee` decimal(6,2) NOT NULL,
  `tax_percent` decimal(5,2) NOT NULL,
  `delivery_days` int(11) NOT NULL DEFAULT 2,
  `max_driver_jobs` int(11) NOT NULL DEFAULT 4,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `App_Settings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `App_Settings` WRITE;
ALTER TABLE `App_Settings` DISABLE KEYS;
INSERT INTO `App_Settings` VALUES
(1,2.00,16.00,2,1);
ALTER TABLE `App_Settings` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Customer`
--

DROP TABLE IF EXISTS `Customer`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Customer` (
  `id` varchar(32) NOT NULL,
  `address` varchar(256) NOT NULL,
  `phone` char(10) NOT NULL,
  `email` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `name` varchar(32) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Customer`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Customer` WRITE;
ALTER TABLE `Customer` DISABLE KEYS;
INSERT INTO `Customer` VALUES
('C001','Abdali, Amman','0791234567','customer@techgo.com','$2y$10$qaC975Su/Ugreobx8TabyOVBAmaJGucbPqTI9ZoH4UCAekAQv9q/K',1,'Test Customer'),
('C101','Jabal Amman, Amman','0795550191','lina@techgo.com','$2y$12$lWhmLRfUip6V0760V8OQb.bXgoI5X/L4M8znVdBLr05HFfed6xx/K',1,'Lina Haddad'),
('C102','Khalda, Amman','0795550192','yazan@techgo.com','$2y$12$XXyRPKNHpdtrdeuOU/2CKe3C4SjTojyC1Jq/4TcNNg8JDed3KGfKO',1,'Yazan Matar'),
('C6b2d77fb4ac12','mars','0790001234','abood@gmail.com','$2y$12$HM0YQcotKGuhfzYCkA4D2u7bfglPly9okjFfPntOJbpv5iqYwyJCS',1,'Abood'),
('C6b2e186590df0','jupitor\'s moon','0791234568','guy@gmail.com','$2y$12$oiO.z7U9kJghhfqu/Bqmq.JJby8id..wOjqRTEJuo.zWfJfKKy5wi',1,'the guy'),
('C6b2e580c66a65','street, building, city','0794444444','theguy@gmail.com','$2y$12$tsrewvVHd6uaWQU4UIarte6gbSxkHg1XHyY9b6rrTRci/nXS6wxAW',1,'theguy');
ALTER TABLE `Customer` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Delivery_Driver`
--

DROP TABLE IF EXISTS `Delivery_Driver`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Delivery_Driver` (
  `id` varchar(32) NOT NULL,
  `name` varchar(32) NOT NULL,
  `email` varchar(64) NOT NULL,
  `phone` char(10) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `active_jobs` int(11) NOT NULL DEFAULT 0 CHECK (`active_jobs` >= 0),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Delivery_Driver`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Delivery_Driver` WRITE;
ALTER TABLE `Delivery_Driver` DISABLE KEYS;
INSERT INTO `Delivery_Driver` VALUES
('D001','Fadi Nasser','fadi@techgo.com','0785550121',1,1),
('D002','Majd Hasan','majd@techgo.com','0785550122',1,1),
('D6b2e5f8dd5dea','Muhammad Ali','MuhammadAli@gmail.com','0790012344',1,0);
ALTER TABLE `Delivery_Driver` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Electronic`
--

DROP TABLE IF EXISTS `Electronic`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Electronic` (
  `id` varchar(32) NOT NULL,
  `name` varchar(32) NOT NULL,
  `specifications` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Electronic`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Electronic` WRITE;
ALTER TABLE `Electronic` DISABLE KEYS;
INSERT INTO `Electronic` VALUES
('ARD-UNO-R3','Arduino Uno R3','ATmega328P, 5V, 14 digital pins, 6 analog pins'),
('LED-5R-10','5mm Red LED (10 pcs)','5mm, red, 2V, 20mA'),
('RES-10K-20','10kΩ Resistor (20 pcs)','10kΩ, 1/4W, 5%'),
('RPI-4B-4G','Raspberry Pi 4 (4GB)','Quad-core 1.5GHz, 4GB RAM, WiFi, Bluetooth'),
('SEN-HCSR04','HC-SR04 Distance Sensor','Ultrasonic, 5V, 2cm to 400cm'),
('SRV-SG90','SG90 Servo Motor','4.8V, 180 degrees, 9g');
ALTER TABLE `Electronic` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Electronic_Order`
--

DROP TABLE IF EXISTS `Electronic_Order`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Electronic_Order` (
  `electronic_id` varchar(32) NOT NULL,
  `order_id` varchar(32) NOT NULL,
  `quantity` int(11) NOT NULL CHECK (`quantity` > 0),
  `unit_price` decimal(8,2) NOT NULL,
  PRIMARY KEY (`electronic_id`,`order_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `1` FOREIGN KEY (`electronic_id`) REFERENCES `Electronic` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`order_id`) REFERENCES `Orders` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Electronic_Order`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Electronic_Order` WRITE;
ALTER TABLE `Electronic_Order` DISABLE KEYS;
INSERT INTO `Electronic_Order` VALUES
('ARD-UNO-R3','TG-25113146',1,17.75),
('ARD-UNO-R3','TG-49699778',1,18.50),
('ARD-UNO-R3','TG-51348666',1,17.75),
('LED-5R-10','TG-49699778',2,1.20),
('LED-5R-10','TG-85287263',1,1.20),
('LED-5R-10','TG-92428651',1,1.20),
('RES-10K-20','TG-49699778',1,0.80),
('RES-10K-20','TG-92428651',1,0.80),
('RPI-4B-4G','TG-85287263',1,65.00),
('RPI-4B-4G','TG-92428651',1,65.00),
('SEN-HCSR04','TG-25113146',1,2.90),
('SEN-HCSR04','TG-51348666',3,2.90),
('SRV-SG90','TG-25113146',1,3.50),
('SRV-SG90','TG-51348666',1,3.50);
ALTER TABLE `Electronic_Order` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Orders`
--

DROP TABLE IF EXISTS `Orders`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Orders` (
  `id` varchar(32) NOT NULL,
  `store_id` varchar(32) NOT NULL,
  `customer_id` varchar(32) NOT NULL,
  `driver_id` varchar(32) DEFAULT NULL,
  `status` varchar(16) NOT NULL CHECK (`status` in ('Pending','Confirmed','Prepared','Shipping','Delivered','Delayed','Cancelled')),
  `delivery_address` varchar(256) NOT NULL,
  `delivery_fee` decimal(8,2) NOT NULL,
  `tax_amount` decimal(8,2) NOT NULL,
  `created_at` datetime NOT NULL,
  `estimated_arrival` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `store_id` (`store_id`),
  KEY `customer_id` (`customer_id`),
  KEY `driver_id` (`driver_id`),
  CONSTRAINT `1` FOREIGN KEY (`store_id`) REFERENCES `Store` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`customer_id`) REFERENCES `Customer` (`id`),
  CONSTRAINT `3` FOREIGN KEY (`driver_id`) REFERENCES `Delivery_Driver` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Orders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Orders` WRITE;
ALTER TABLE `Orders` DISABLE KEYS;
INSERT INTO `Orders` VALUES
('TG-25113146','S002','C6b2e186590df0','D002','Shipping','jupitor',2.00,3.86,'2026-12-25 14:37:20','2026-12-27'),
('TG-49699778','S001','C6b2e186590df0',NULL,'Cancelled','jupitor',2.00,3.47,'2026-12-25 10:33:58',NULL),
('TG-51348666','S002','C6b2e186590df0',NULL,'Cancelled','jupitor',2.00,4.79,'2026-12-25 14:36:01',NULL),
('TG-85287263','S001','C6b2e580c66a65',NULL,'Pending','street, building, city',2.00,10.59,'2026-12-25 14:49:48',NULL),
('TG-92428651','S001','C6b2e186590df0','D001','Delayed','jupitor',2.00,10.72,'2026-12-25 10:32:55','2026-12-25');
ALTER TABLE `Orders` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Store`
--

DROP TABLE IF EXISTS `Store`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Store` (
  `id` varchar(32) NOT NULL,
  `name` varchar(64) NOT NULL,
  `physical_location` varchar(256) NOT NULL,
  `phone` char(10) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Store`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Store` WRITE;
ALTER TABLE `Store` DISABLE KEYS;
INSERT INTO `Store` VALUES
('S001','Circuit Hub','Abdali, Amman','0785550100',1),
('S002','VoltMart','Sweifieh, Amman','0785550102',1),
('S003','Pi Corner','Jubeiha, Amman','0785550103',1),
('S004','RoboParts','Khalda, Amman','0785550104',1),
('S005','LED World','Marka, Amman','0785550105',1),
('S006','Wire & Co.','Shmeisani, Amman','0785550106',1),
('S007','Closed Store','Tabarbour, Amman','0785550107',0);
ALTER TABLE `Store` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Store_Item`
--

DROP TABLE IF EXISTS `Store_Item`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Store_Item` (
  `store_id` varchar(32) NOT NULL,
  `electronic_id` varchar(32) NOT NULL,
  `price` decimal(8,2) NOT NULL,
  PRIMARY KEY (`store_id`,`electronic_id`),
  KEY `electronic_id` (`electronic_id`),
  CONSTRAINT `1` FOREIGN KEY (`store_id`) REFERENCES `Store` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`electronic_id`) REFERENCES `Electronic` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Store_Item`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Store_Item` WRITE;
ALTER TABLE `Store_Item` DISABLE KEYS;
INSERT INTO `Store_Item` VALUES
('S001','ARD-UNO-R3',18.50),
('S001','LED-5R-10',1.20),
('S001','RES-10K-20',0.80),
('S001','RPI-4B-4G',65.00),
('S002','ARD-UNO-R3',17.75),
('S002','SEN-HCSR04',2.90),
('S002','SRV-SG90',3.50),
('S003','RPI-4B-4G',62.00),
('S003','SEN-HCSR04',3.25),
('S004','ARD-UNO-R3',19.00),
('S004','SEN-HCSR04',2.75),
('S004','SRV-SG90',3.25),
('S005','LED-5R-10',1.00),
('S005','RES-10K-20',0.75);
ALTER TABLE `Store_Item` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Store_Item_Review`
--

DROP TABLE IF EXISTS `Store_Item_Review`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Store_Item_Review` (
  `customer_id` varchar(32) NOT NULL,
  `store_id` varchar(32) NOT NULL,
  `electronic_id` varchar(32) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`customer_id`,`store_id`,`electronic_id`),
  KEY `store_id` (`store_id`),
  KEY `electronic_id` (`electronic_id`),
  CONSTRAINT `1` FOREIGN KEY (`customer_id`) REFERENCES `Customer` (`id`),
  CONSTRAINT `2` FOREIGN KEY (`store_id`) REFERENCES `Store` (`id`),
  CONSTRAINT `3` FOREIGN KEY (`electronic_id`) REFERENCES `Electronic` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Store_Item_Review`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Store_Item_Review` WRITE;
ALTER TABLE `Store_Item_Review` DISABLE KEYS;
INSERT INTO `Store_Item_Review` VALUES
('C101','S001','ARD-UNO-R3',5,'Exactly as described, great for beginners.'),
('C101','S001','LED-5R-10',5,''),
('C102','S001','ARD-UNO-R3',3,'Good board, but no USB cable in the box.'),
('C6b2e580c66a65','S001','RES-10K-20',3,'this sucks'),
('C6b2e580c66a65','S001','RPI-4B-4G',5,'');
ALTER TABLE `Store_Item_Review` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `Store_Worker`
--

DROP TABLE IF EXISTS `Store_Worker`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `Store_Worker` (
  `id` varchar(32) NOT NULL,
  `store_id` varchar(32) NOT NULL,
  `name` varchar(32) NOT NULL,
  `phone` char(10) NOT NULL,
  `email` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone` (`phone`),
  UNIQUE KEY `email` (`email`),
  KEY `store_id` (`store_id`),
  CONSTRAINT `1` FOREIGN KEY (`store_id`) REFERENCES `Store` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `Store_Worker`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `Store_Worker` WRITE;
ALTER TABLE `Store_Worker` DISABLE KEYS;
INSERT INTO `Store_Worker` VALUES
('W001','S001','Test Worker','0785550101','worker@techgo.com','$2y$12$xjyq3wEiqqNTUL.lx3HOde0sMfTT2lRhjrUazAKXt8wRDHcM8kf5O',1),
('W002','S002','VoltMart Worker','0785550111','voltmart@techgo.com','$2y$12$v8qvJcIBGfUm5lfJ7JNLZ.slkILEFAphT.igaRoBdvkWxYNLYYkwq',1),
('W6b2e5f3fb9727','S005','led world worker','0791000000','ledworld@techgo.com','$2y$12$oOZZ/iZ6W8l/W6PbBagFEOm81qI4zTZlBHDjx3hMHTDszKOBanII.',1);
ALTER TABLE `Store_Worker` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
SET TIME_ZONE=@OLD_TIME_ZONE;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-12-25 18:44:22
