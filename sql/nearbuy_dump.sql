-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: nearbuy_secure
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
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(150) DEFAULT NULL,
  `user_id` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(500) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_event_time` (`event_type`,`created_at`),
  KEY `idx_log_time` (`created_at`),
  KEY `idx_log_ip_time` (`ip_address`,`created_at`),
  KEY `idx_log_username_time` (`username_typed`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'REGISTERED','jdelacruz','2023-0147','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"flow\":\"registration\"}','2026-10-25 14:45:54'),(2,'ACCOUNT_VERIFIED','jdelacruz','2023-0147','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"purpose\":\"register\"}','2026-10-25 14:45:54'),(3,'REGISTERED','mreyes','2023-0148','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"flow\":\"registration\"}','2026-10-26 14:45:54'),(4,'ACCOUNT_VERIFIED','mreyes','2023-0148','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"purpose\":\"register\"}','2026-10-26 14:45:54'),(5,'LOGIN_SUCCESS','jdelacruz','2023-0147','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) NearBuyDemo',NULL,'2026-12-04 11:45:54'),(6,'OTP_SENT','jdelacruz','2023-0147','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"purpose\":\"login\"}','2026-12-04 11:45:54'),(7,'LOGIN_SUCCESS','admin','2023-0001','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) NearBuyDemo',NULL,'2026-12-03 12:45:54'),(8,'ADMIN_VIEWED_DASHBOARD','admin','2023-0001','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) NearBuyDemo',NULL,'2026-12-03 13:45:54'),(9,'PASSWORD_CHANGED','mreyes','2023-0148','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) NearBuyDemo',NULL,'2026-11-24 14:45:54'),(10,'ALERT_EMAIL_SENT','mreyes','2023-0148','127.0.0.1','Mozilla/5.0 NearBuyDemo','{\"alert\":\"password_changed\"}','2026-11-24 14:45:54'),(11,'LOGIN_FAILED','admin',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:10:54'),(12,'LOGIN_FAILED','root',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:11:54'),(13,'LOGIN_FAILED','jdelacruz',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:12:54'),(14,'LOGIN_FAILED','mreyes',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:13:54'),(15,'LOGIN_FAILED','pgarcia',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:14:54'),(16,'LOGIN_FAILED','lsantos',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:15:54'),(17,'LOGIN_FAILED','admin',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:16:54'),(18,'LOGIN_FAILED','jdelacruz',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:17:54'),(19,'LOGIN_FAILED','mreyes',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:18:54'),(20,'LOGIN_FAILED','root',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:19:54'),(21,'LOGIN_FAILED','test',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:20:54'),(22,'LOGIN_FAILED','guest',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:21:54'),(23,'LOGIN_FAILED','admin',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:22:54'),(24,'LOGIN_FAILED','jdelacruz',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:23:54'),(25,'LOGIN_FAILED','mreyes',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:24:54'),(26,'LOGIN_FAILED','root',NULL,'203.0.113.45','Mozilla/5.0 (X11; Linux x86_64) sqlmap/1.8','{\"phase\":\"login\"}','2026-12-04 14:25:54'),(27,'LOGIN_FAILED','jdelacruz','2023-0147','198.51.100.11','Mozilla/5.0 AttackDemo','{\"phase\":\"login\"}','2026-12-04 14:23:54'),(28,'LOGIN_FAILED','jdelacruz','2023-0147','198.51.100.12','Mozilla/5.0 AttackDemo','{\"phase\":\"login\"}','2026-12-04 14:24:54'),(29,'LOGIN_FAILED','jdelacruz','2023-0147','198.51.100.13','Mozilla/5.0 AttackDemo','{\"phase\":\"login\"}','2026-12-04 14:25:54'),(30,'OTP_FAILED','mreyes','2023-0148','192.0.2.77','Mozilla/5.0 OTPGuesser','{\"purpose\":\"login\",\"reason\":\"wrong_code\",\"attempt\":1}','2026-12-04 14:29:54'),(31,'OTP_FAILED','mreyes','2023-0148','192.0.2.77','Mozilla/5.0 OTPGuesser','{\"purpose\":\"login\",\"reason\":\"wrong_code\",\"attempt\":2}','2026-12-04 14:30:54'),(32,'OTP_FAILED','mreyes','2023-0148','192.0.2.77','Mozilla/5.0 OTPGuesser','{\"purpose\":\"login\",\"reason\":\"wrong_code\",\"attempt\":3}','2026-12-04 14:31:54'),(33,'OTP_FAILED','mreyes','2023-0148','192.0.2.77','Mozilla/5.0 OTPGuesser','{\"purpose\":\"login\",\"reason\":\"wrong_code\",\"attempt\":4}','2026-12-04 14:32:54'),(34,'OTP_FAILED','mreyes','2023-0148','192.0.2.77','Mozilla/5.0 OTPGuesser','{\"purpose\":\"login\",\"reason\":\"wrong_code\",\"attempt\":5}','2026-12-04 14:33:54'),(35,'LOGIN_FAILED','<script>alert(1)</script>',NULL,'192.0.2.99','Mozilla/5.0 AttackDemo','{\"phase\":\"login\"}','2026-12-04 14:38:54'),(36,'LOGIN_FAILED','\' OR \'1\'=\'1',NULL,'192.0.2.99','Mozilla/5.0 AttackDemo','{\"phase\":\"login\"}','2026-12-04 14:39:54'),(37,'CAPTCHA_FAILED',NULL,NULL,'192.0.2.99','Mozilla/5.0 AttackDemo','{\"form\":\"login\",\"reason\":\"wrong\"}','2026-12-04 14:40:54'),(38,'CSRF_REJECTED',NULL,NULL,'192.0.2.99','Mozilla/5.0 AttackDemo','{\"details\":\"Missing or invalid CSRF token\"}','2026-12-04 14:41:54'),(39,'HONEYPOT_TRIGGERED',NULL,NULL,'192.0.2.98','Mozilla/5.0 BotDemo','{\"field\":\"website\"}','2026-12-04 14:41:54'),(40,'LOCKOUT_TIER_1','jdelacruz','2023-0147','198.51.100.11','Mozilla/5.0 AttackDemo','{\"failed_attempts\":3,\"lock_seconds\":20}','2026-12-04 12:45:54'),(41,'ALERT_EMAIL_SENT','jdelacruz','2023-0147','127.0.0.1','NearBuyMailer','{\"alert\":\"lockout\",\"tier\":1,\"failed_attempts\":3}','2026-12-04 12:45:54'),(42,'LOCKOUT_TIER_2','jdelacruz','2023-0147','198.51.100.12','Mozilla/5.0 AttackDemo','{\"failed_attempts\":6,\"lock_seconds\":40}','2026-12-04 13:15:54'),(43,'LOCKOUT_TIER_3','jdelacruz','2023-0147','198.51.100.13','Mozilla/5.0 AttackDemo','{\"failed_attempts\":9,\"lock_seconds\":80}','2026-12-04 13:25:54'),(44,'IP_BLOCKED',NULL,NULL,'203.0.113.45','Mozilla/5.0 AttackDemo','{\"threshold\":14,\"block_minutes\":10}','2026-12-04 13:35:54'),(45,'LOGIN_SUCCESS','jdelacruz','2023-0147','198.51.100.30','Mozilla/5.0 OffHoursDemo','{\"hour\":\"02:30\"}','2026-12-04 02:30:00'),(46,'LOGIN_FAILED','unknown1',NULL,'198.51.100.41','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 13:45:54'),(47,'LOGIN_FAILED','unknown3',NULL,'198.51.100.43','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 11:45:54'),(48,'LOGIN_FAILED','unknown5',NULL,'198.51.100.45','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 09:45:54'),(49,'LOGIN_FAILED','unknown7',NULL,'198.51.100.47','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 07:45:54'),(50,'LOGIN_FAILED','unknown9',NULL,'198.51.100.49','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 05:45:54'),(51,'LOGIN_FAILED','unknown11',NULL,'198.51.100.51','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 03:45:54'),(52,'LOGIN_FAILED','unknown13',NULL,'198.51.100.53','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-04 01:45:54'),(53,'LOGIN_FAILED','unknown15',NULL,'198.51.100.55','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-03 23:45:54'),(54,'LOGIN_FAILED','unknown17',NULL,'198.51.100.57','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-03 21:45:54'),(55,'LOGIN_FAILED','unknown19',NULL,'198.51.100.59','Mozilla/5.0 ChartDemo','{\"phase\":\"login\"}','2026-12-03 19:45:54');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER activity_log_no_update
BEFORE UPDATE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER activity_log_no_delete
BEFORE DELETE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `auth_answers`
--

DROP TABLE IF EXISTS `auth_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auth_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `question_id` tinyint(3) unsigned NOT NULL,
  `question_text` varchar(150) NOT NULL,
  `answer_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_user_question` (`id_number`,`question_id`),
  CONSTRAINT `fk_answers_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auth_answers`
--

LOCK TABLES `auth_answers` WRITE;
/*!40000 ALTER TABLE `auth_answers` DISABLE KEYS */;
INSERT INTO `auth_answers` VALUES (1,'2023-0001',7,'What was the name of your elementary school?','$2y$10$l8VOUF1jrUi59UCgka7wPuH5mkNotc/Pj1jJRg8rmyzbWTvqmjB9C','2026-10-25 14:45:54'),(2,'2023-0001',2,'Who was your best friend in elementary school?','$2y$10$yAQIZTJQtqwmkD2C3y7/JuYrePqqxlNqox53GYa2AhVUomOpK.M/6','2026-10-25 14:45:54'),(3,'2023-0001',4,'What is your mother???s maiden first name?','$2y$10$ovLKy/g6iQaq7F/.qZMjau31x3613vTsN4gCCy8iOEIFx/ZqJ6dKi','2026-10-25 14:45:54'),(4,'2023-0147',7,'What was the name of your elementary school?','$2y$10$XhN35n7Bd4sHWmEyhWgXDekKZf3L.OtTM3mDk4ubr4gjmxgzxS80S','2026-10-25 14:45:54'),(5,'2023-0147',2,'Who was your best friend in elementary school?','$2y$10$lvaLSgr9SBS57MK6eVPkiugDawF/fSMbHjUZ/eE/WYa70UViVnt6G','2026-10-25 14:45:54'),(6,'2023-0147',4,'What is your mother???s maiden first name?','$2y$10$0nVpm1g8wbeukBoLwKTsqeRd86zLfYASBRtDNVlsrk3tUGt2HBHuy','2026-10-25 14:45:54'),(7,'2023-0148',7,'What was the name of your elementary school?','$2y$10$FtTcPkaw7sAbtWCS8Iqfd.sgj/nqrFDKrcO0ubvMpFJwUoH/BGnIO','2026-10-25 14:45:54'),(8,'2023-0148',2,'Who was your best friend in elementary school?','$2y$10$dQsBrJja7rIo.ZV2kUMRTuVUpfgyuKwrglZR54AnEe8TBqSuZwj1u','2026-10-25 14:45:54'),(9,'2023-0148',4,'What is your mother???s maiden first name?','$2y$10$Z1WX6bgWGrTrQhUSNtEXC..L/yEkagBUDAbuSUef29u/CVpnzF4vm','2026-10-25 14:45:54');
/*!40000 ALTER TABLE `auth_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `ip_address` varchar(45) NOT NULL,
  `failure_count` int(10) unsigned NOT NULL DEFAULT 0,
  `first_failure_at` datetime DEFAULT NULL,
  `last_failure_at` datetime DEFAULT NULL,
  `blocked_until` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`ip_address`),
  KEY `idx_ip_blocks_until` (`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
INSERT INTO `ip_blocks` VALUES ('203.0.113.45',14,'2026-12-04 14:37:54','2026-12-04 14:43:54','2026-12-04 14:52:54','2026-12-04 14:37:54');
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_sends`
--

DROP TABLE IF EXISTS `otp_sends`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_sends` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(150) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `is_resend` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_sends_window` (`username`,`purpose`,`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_sends`
--

LOCK TABLES `otp_sends` WRITE;
/*!40000 ALTER TABLE `otp_sends` DISABLE KEYS */;
/*!40000 ALTER TABLE `otp_sends` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otps`
--

DROP TABLE IF EXISTS `otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) DEFAULT NULL,
  `username` varchar(150) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `cancelled` tinyint(1) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otps_lookup` (`username`,`purpose`,`id`),
  KEY `idx_otps_expiry` (`expires_at`),
  KEY `fk_otps_user` (`id_number`),
  CONSTRAINT `fk_otps_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otps`
--

LOCK TABLES `otps` WRITE;
/*!40000 ALTER TABLE `otps` DISABLE KEYS */;
/*!40000 ALTER TABLE `otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_number` char(9) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`id_number`,`id`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`id_number`) REFERENCES `users` (`id_number`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (1,'2023-0001','$2y$10$GA/GLW5TntfrnPXS8Cc3XOAkw0D9zWA0MvmycIvHdDXAZvv6I4oLi','2026-11-24 14:45:54'),(2,'2023-0147','$2y$10$mzVhpoF7mH2RhjkPpakfCOve0ZJCmBKDcHmfj8zQVNwyfkbRr6csS','2026-11-24 14:45:54'),(3,'2023-0148','$2y$10$vCP6.WrNYmMF.l2uWkMB.OxKUxexqMLNaXSrYgk.cSmafw3zPSbkm','2026-11-24 14:45:54');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pattern` varchar(40) NOT NULL,
  `severity` enum('LOW','MED','HIGH') NOT NULL,
  `target` varchar(150) NOT NULL,
  `details` varchar(500) NOT NULL,
  `flag_date` date NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flag_day` (`pattern`,`target`,`flag_date`),
  KEY `idx_flags_date` (`flag_date`),
  KEY `idx_flags_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (1,'IP_OVER_THRESHOLD','HIGH','203.0.113.45','16 failures, 8 username(s)','2026-12-04','2026-12-04 14:45:54'),(2,'ACCOUNT_TARGETED','MED','jdelacruz','failures from 4 IPs (6 total)','2026-12-04','2026-12-04 14:45:54'),(3,'OTP_GUESSING','MED','mreyes','5 wrong OTPs in 10 min','2026-12-04','2026-12-04 14:45:54'),(4,'OFF_HOURS_LOGIN','LOW','jdelacruz','successful log-in at 2:30 AM PHT','2026-12-04','2026-12-04 14:45:54');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_number` char(9) NOT NULL,
  `first_name` varchar(60) NOT NULL,
  `middle_name` varchar(60) DEFAULT NULL,
  `family_name` varchar(60) NOT NULL,
  `name_extension` varchar(10) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `age` tinyint(3) unsigned NOT NULL,
  `purok_street` varchar(50) NOT NULL,
  `barangay` varchar(50) NOT NULL,
  `city_municipality` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `zip_code` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `account_type` varchar(20) NOT NULL,
  `mobile_number` varchar(13) NOT NULL,
  `business_name` varchar(60) DEFAULT NULL,
  `business_category` varchar(40) DEFAULT NULL,
  `tin_encrypted` text DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `failed_logins` int(10) unsigned NOT NULL DEFAULT 0,
  `lockout_tier` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `consent_at` datetime NOT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id_number`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_locked` (`locked_until`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('2023-0001','System',NULL,'Administrator',NULL,'1990-01-01',36,'Rizal Street','Poblacion','Butuan City','Agusan del Norte','Philippines','8600','charlsowen.aradillos@csucc.edu.ph','admin','$2y$10$GA/GLW5TntfrnPXS8Cc3XOAkw0D9zWA0MvmycIvHdDXAZvv6I4oLi','both','0917-000-0001','NearBuy','tech','lwEeYl6LWXE1fi4WTMWFYQakK3KinnceQ2/NZhjNzK8=','admin',1,0,0,NULL,'2026-10-25 14:45:54','2026-11-24 14:45:54','2026-10-25 14:45:54','2026-12-03 14:45:54'),('2023-0147','Juan','Santos','Dela Cruz',NULL,'1995-06-12',30,'Mabini Street','San Jose','Butuan City','Agusan del Norte','Philippines','8600','owenaradillos30@gmail.com','jdelacruz','$2y$10$mzVhpoF7mH2RhjkPpakfCOve0ZJCmBKDcHmfj8zQVNwyfkbRr6csS','customer','0917-111-2222',NULL,NULL,'+7oImf2qeex4kVoU2nwRpRndgoXoUNwyUqLOXzzR3iI=','user',1,0,0,NULL,'2026-10-25 14:45:54','2026-11-24 14:45:54','2026-10-25 14:45:54','2026-12-03 14:45:54'),('2023-0148','Maria','Lopez','Reyes','Jr.','1992-03-05',34,'Rizal Street','San Juan','Butuan City','Agusan del Norte','Philippines','8600','owenaradillos30+nearbuy@gmail.com','mreyes','$2y$10$vCP6.WrNYmMF.l2uWkMB.OxKUxexqMLNaXSrYgk.cSmafw3zPSbkm','owner','0918-222-3333','Reyes Sari-Sari Store','retail','JIKvA7LHjdMZgVRY5Qiba6W4zPGIweiGyRtUc0hRMpQ=','user',1,0,0,NULL,'2026-10-25 14:45:54','2026-11-24 14:45:54','2026-10-25 14:45:54','2026-12-03 14:45:54');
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

-- Dump completed on 2026-12-04 14:45:55