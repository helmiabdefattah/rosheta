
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
DROP TABLE IF EXISTS `appointment_insurances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_insurances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `insurance_company_id` bigint unsigned NOT NULL,
  `patient_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `insurance_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_insurances_appointment_id_unique` (`appointment_id`),
  KEY `appointment_insurances_created_by_foreign` (`created_by`),
  KEY `appointment_insurances_insurance_company_id_index` (`insurance_company_id`),
  CONSTRAINT `appointment_insurances_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_insurances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointment_insurances_insurance_company_id_foreign` FOREIGN KEY (`insurance_company_id`) REFERENCES `insurance_companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `appointment_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `billable_item_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_items_billable_item_id_foreign` (`billable_item_id`),
  KEY `appointment_items_appointment_id_index` (`appointment_id`),
  CONSTRAINT `appointment_items_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_items_billable_item_id_foreign` FOREIGN KEY (`billable_item_id`) REFERENCES `billable_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `clinic_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `appointment_date` date DEFAULT NULL,
  `appointment_time` time DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `queue_number` int unsigned DEFAULT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `type` enum('medical_examination','follow_up','examination','consultation') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medical_examination',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','confirmed','completed','missed','cancelled','scheduled','under_examination','escaped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointments_doctor_id_foreign` (`doctor_id`),
  KEY `appointments_user_id_foreign` (`user_id`),
  KEY `appointments_client_id_foreign` (`client_id`),
  KEY `appointments_clinic_date_time_index` (`clinic_id`,`appointment_date`,`appointment_time`),
  CONSTRAINT `appointments_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `areas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `city_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `areas_city_id_index` (`city_id`),
  KEY `areas_is_active_index` (`is_active`),
  CONSTRAINT `areas_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attachable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachable_id` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attachments_attachable_type_attachable_id_index` (`attachable_type`,`attachable_id`),
  KEY `attachments_uploaded_by_foreign` (`uploaded_by`),
  KEY `attachments_appointment_id_foreign` (`appointment_id`),
  CONSTRAINT `attachments_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `billable_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `billable_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `billable_items_doctor_id_name_unique` (`doctor_id`,`name`),
  CONSTRAINT `billable_items_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bonus_points`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonus_points` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `source_type` enum('order','nurse_visit','welcome','appointment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint unsigned NOT NULL DEFAULT '0',
  `points` int unsigned NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bonus_points_unique_source` (`client_id`,`source_type`,`source_id`),
  KEY `bonus_points_client_id_index` (`client_id`),
  KEY `bonus_points_source_type_index` (`source_type`),
  KEY `bonus_points_used_status_index` (`used`,`status`),
  CONSTRAINT `bonus_points_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `charitable_organizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `charitable_organizations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `governorate_id` bigint unsigned DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  `phone_numbers` json DEFAULT NULL,
  `services` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `charitable_organizations_name_index` (`name`),
  KEY `charitable_organizations_city_id_index` (`city_id`),
  KEY `charitable_organizations_area_id_index` (`area_id`),
  KEY `charitable_organizations_governorate_id_index` (`governorate_id`),
  KEY `charitable_organizations_user_id_foreign` (`user_id`),
  CONSTRAINT `charitable_organizations_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `charitable_organizations_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `charitable_organizations_governorate_id_foreign` FOREIGN KEY (`governorate_id`) REFERENCES `governorates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `charitable_organizations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chat_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `sender` enum('doctor','client') COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `chat_messages_conversation_id_id_index` (`conversation_id`,`id`),
  KEY `chat_messages_unread_index` (`conversation_id`,`sender`,`read_at`),
  CONSTRAINT `chat_messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `governorate_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cities_governorate_id_index` (`governorate_id`),
  KEY `cities_is_active_index` (`is_active`),
  CONSTRAINT `cities_governorate_id_foreign` FOREIGN KEY (`governorate_id`) REFERENCES `governorates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `client_addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `client_addresses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_addresses_client_id_foreign` (`client_id`),
  KEY `client_addresses_city_id_foreign` (`city_id`),
  KEY `client_addresses_area_id_foreign` (`area_id`),
  CONSTRAINT `client_addresses_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `client_addresses_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `client_addresses_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `client_request_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `client_request_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medicine',
  `client_request_id` bigint unsigned NOT NULL,
  `medicine_id` bigint unsigned DEFAULT NULL,
  `medical_test_id` bigint unsigned DEFAULT NULL,
  `quantity` int unsigned DEFAULT NULL,
  `unit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_request_lines_client_request_id_foreign` (`client_request_id`),
  KEY `client_request_lines_medicine_id_foreign` (`medicine_id`),
  KEY `client_request_lines_item_type_index` (`item_type`),
  KEY `client_request_lines_medical_test_id_index` (`medical_test_id`),
  CONSTRAINT `client_request_lines_client_request_id_foreign` FOREIGN KEY (`client_request_id`) REFERENCES `client_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `client_request_lines_medical_test_id_foreign` FOREIGN KEY (`medical_test_id`) REFERENCES `medical_tests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `client_request_lines_medicine_id_foreign` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `client_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `client_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `client_address_id` bigint unsigned DEFAULT NULL,
  `insurance_company_id` bigint unsigned DEFAULT NULL,
  `pregnant` tinyint(1) NOT NULL DEFAULT '0',
  `diabetic` tinyint(1) NOT NULL DEFAULT '0',
  `heart_patient` tinyint(1) NOT NULL DEFAULT '0',
  `high_blood_pressure` tinyint(1) NOT NULL DEFAULT '0',
  `note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_id` bigint unsigned DEFAULT NULL,
  `images` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `client_requests_client_id_foreign` (`client_id`),
  KEY `client_requests_client_address_id_foreign` (`client_address_id`),
  KEY `client_requests_type_index` (`type`),
  KEY `client_requests_insurance_company_id_foreign` (`insurance_company_id`),
  KEY `client_requests_model_type_model_id_index` (`model_type`,`model_id`),
  CONSTRAINT `client_requests_client_address_id_foreign` FOREIGN KEY (`client_address_id`) REFERENCES `client_addresses` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `client_requests_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `client_requests_insurance_company_id_foreign` FOREIGN KEY (`insurance_company_id`) REFERENCES `insurance_companies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` enum('male','female') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `national_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blood_type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `allergies` json DEFAULT NULL,
  `chronic_diseases` json DEFAULT NULL,
  `medical_history` text COLLATE utf8mb4_unicode_ci,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notification_sound` tinyint(1) NOT NULL DEFAULT '1',
  `avatar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `governorate_id` bigint unsigned DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `insurance_company_id` bigint unsigned DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fcm_token_web` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fcm_token_mobile` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clients_email_unique` (`email`),
  KEY `clients_governorate_id_foreign` (`governorate_id`),
  KEY `clients_city_id_foreign` (`city_id`),
  KEY `clients_insurance_company_id_foreign` (`insurance_company_id`),
  CONSTRAINT `clients_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clients_governorate_id_foreign` FOREIGN KEY (`governorate_id`) REFERENCES `governorates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clients_insurance_company_id_foreign` FOREIGN KEY (`insurance_company_id`) REFERENCES `insurance_companies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clinic_doctor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinic_doctor` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `medical_examination_price` decimal(10,2) DEFAULT NULL,
  `follow_up_price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinic_doctor_clinic_id_doctor_id_unique` (`clinic_id`,`doctor_id`),
  KEY `clinic_doctor_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `clinic_doctor_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clinic_doctor_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clinic_doctor_working_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinic_doctor_working_hours` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `day` enum('saturday','sunday','monday','tuesday','wednesday','thursday','friday') COLLATE utf8mb4_unicode_ci NOT NULL,
  `from` time DEFAULT NULL,
  `to` time DEFAULT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinic_doctor_working_hours_clinic_id_doctor_id_day_unique` (`clinic_id`,`doctor_id`,`day`),
  KEY `clinic_doctor_working_hours_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `clinic_doctor_working_hours_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clinic_doctor_working_hours_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clinic_working_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinic_working_hours` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `day` enum('saturday','sunday','monday','tuesday','wednesday','thursday','friday') COLLATE utf8mb4_unicode_ci NOT NULL,
  `from` time DEFAULT NULL,
  `to` time DEFAULT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clinic_working_hours_clinic_id_day_unique` (`clinic_id`,`day`),
  CONSTRAINT `clinic_working_hours_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clinical_chart_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinical_chart_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `chart` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `region` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `condition` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `treatment` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `point_x` decimal(6,5) DEFAULT NULL,
  `point_y` decimal(6,5) DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clinical_chart_notes_appointment_id_foreign` (`appointment_id`),
  KEY `clinical_chart_notes_doctor_id_foreign` (`doctor_id`),
  KEY `clinical_chart_notes_client_id_chart_region_index` (`client_id`,`chart`,`region`),
  CONSTRAINT `clinical_chart_notes_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinical_chart_notes_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clinical_chart_notes_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clinics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clinics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `medical_center_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `phone_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_hours` json DEFAULT NULL,
  `appointment_duration` smallint unsigned NOT NULL DEFAULT '30',
  `display_show_next_button` tinyint(1) NOT NULL DEFAULT '1',
  `printer_connected_at` timestamp NULL DEFAULT NULL,
  `printer_language` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `print_qr` tinyint(1) NOT NULL DEFAULT '1',
  `notify_queue_max` smallint unsigned NOT NULL DEFAULT '10',
  `expenses_autocapture` tinyint(1) NOT NULL DEFAULT '0',
  `display_show_kiosk_button` tinyint(1) NOT NULL DEFAULT '1',
  `governorate_id` bigint unsigned DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `medical_examination_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `follow_up_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `slots_per_interval` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'Max reservations per 30-min slot',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clinics_governorate_id_foreign` (`governorate_id`),
  KEY `clinics_city_id_foreign` (`city_id`),
  KEY `clinics_area_id_foreign` (`area_id`),
  KEY `clinics_user_id_foreign` (`user_id`),
  KEY `clinics_medical_center_id_foreign` (`medical_center_id`),
  KEY `clinics_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `clinics_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinics_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinics_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinics_governorate_id_foreign` FOREIGN KEY (`governorate_id`) REFERENCES `governorates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinics_medical_center_id_foreign` FOREIGN KEY (`medical_center_id`) REFERENCES `medical_centers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clinics_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `collections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `collected_by` bigint unsigned DEFAULT NULL,
  `collected_at` timestamp NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `collections_collected_by_foreign` (`collected_by`),
  KEY `collections_appointment_id_collected_at_index` (`appointment_id`,`collected_at`),
  CONSTRAINT `collections_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `collections_collected_by_foreign` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `conversations_doctor_id_client_id_unique` (`doctor_id`,`client_id`),
  KEY `conversations_client_id_last_message_at_index` (`client_id`,`last_message_at`),
  CONSTRAINT `conversations_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversations_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `demo_activity_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `demo_activity_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `demo_session_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `occurred_at` timestamp NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kind` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'page',
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `label_en` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` smallint unsigned DEFAULT NULL,
  `meta` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `demo_activity_events_demo_session_id_occurred_at_index` (`demo_session_id`,`occurred_at`),
  KEY `demo_activity_events_action_index` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `demo_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `demo_sessions` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `doctor_user_id` bigint unsigned DEFAULT NULL,
  `assistant_user_id` bigint unsigned DEFAULT NULL,
  `started_role` enum('doctor','assistant') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'doctor',
  `template_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `specialty` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `end_reason` enum('expired','idle','user_ended','converted','purged') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purged_at` timestamp NULL DEFAULT NULL,
  `analyzed_at` timestamp NULL DEFAULT NULL,
  `steps_completed` json DEFAULT NULL,
  `activity_summary` json DEFAULT NULL,
  `baseline_counts` json DEFAULT NULL,
  `actions_count` int unsigned NOT NULL DEFAULT '0',
  `pages_count` int unsigned NOT NULL DEFAULT '0',
  `active_seconds` int unsigned DEFAULT NULL,
  `converted_doctor_id` bigint unsigned DEFAULT NULL,
  `utm_source` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `utm_medium` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `utm_campaign` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `utm_content` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `utm_term` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fbclid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gclid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttclid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `contact` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `demo_sessions_doctor_id_index` (`doctor_id`),
  KEY `demo_sessions_last_activity_at_index` (`last_activity_at`),
  KEY `demo_sessions_expires_at_index` (`expires_at`),
  KEY `demo_sessions_ip_hash_index` (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `demo_surveys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `demo_surveys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `demo_session_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `was_useful` tinyint(1) NOT NULL,
  `wants_added` text COLLATE utf8mb4_unicode_ci,
  `wants_removed` text COLLATE utf8mb4_unicode_ci,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `specialty` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `demo_surveys_demo_session_id_unique` (`demo_session_id`),
  KEY `demo_surveys_ip_hash_index` (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned DEFAULT NULL,
  `level` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_items_clinic_id_level_is_active_index` (`clinic_id`,`level`,`is_active`),
  CONSTRAINT `dental_items_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_lab_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_lab_order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dental_lab_order_id` bigint unsigned NOT NULL,
  `dental_item_id` bigint unsigned DEFAULT NULL,
  `level` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `operating_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `teeth` json DEFAULT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_lab_order_items_dental_item_id_foreign` (`dental_item_id`),
  KEY `dental_lab_order_items_dental_lab_order_id_index` (`dental_lab_order_id`),
  CONSTRAINT `dental_lab_order_items_dental_item_id_foreign` FOREIGN KEY (`dental_item_id`) REFERENCES `dental_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_lab_order_items_dental_lab_order_id_foreign` FOREIGN KEY (`dental_lab_order_id`) REFERENCES `dental_lab_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_lab_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_lab_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `dental_lab_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `teeth_mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'order',
  `teeth` json DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `patient_price` decimal(10,2) DEFAULT NULL,
  `operating_fee` decimal(10,2) DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_lab_orders_client_id_foreign` (`client_id`),
  KEY `dental_lab_orders_created_by_foreign` (`created_by`),
  KEY `dental_lab_orders_clinic_id_status_index` (`clinic_id`,`status`),
  KEY `dental_lab_orders_dental_lab_id_status_index` (`dental_lab_id`,`status`),
  CONSTRAINT `dental_lab_orders_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_lab_orders_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dental_lab_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_lab_orders_dental_lab_id_foreign` FOREIGN KEY (`dental_lab_id`) REFERENCES `dental_labs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_lab_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_lab_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dental_lab_order_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_at` timestamp NOT NULL,
  `method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_lab_payments_created_by_foreign` (`created_by`),
  KEY `dental_lab_payments_dental_lab_order_id_paid_at_index` (`dental_lab_order_id`,`paid_at`),
  CONSTRAINT `dental_lab_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_lab_payments_dental_lab_order_id_foreign` FOREIGN KEY (`dental_lab_order_id`) REFERENCES `dental_lab_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_labs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_labs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_labs_created_by_foreign` (`created_by`),
  KEY `dental_labs_clinic_id_is_active_index` (`clinic_id`,`is_active`),
  CONSTRAINT `dental_labs_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dental_labs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_patient_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_patient_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dental_lab_order_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_at` timestamp NOT NULL,
  `method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_patient_payments_created_by_foreign` (`created_by`),
  KEY `dental_patient_payments_dental_lab_order_id_paid_at_index` (`dental_lab_order_id`,`paid_at`),
  CONSTRAINT `dental_patient_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_patient_payments_dental_lab_order_id_foreign` FOREIGN KEY (`dental_lab_order_id`) REFERENCES `dental_lab_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_stock_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_stock_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `dental_item_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity_on_hand` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reorder_level` decimal(12,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_stock_items_dental_item_id_foreign` (`dental_item_id`),
  KEY `dental_stock_items_clinic_id_is_active_index` (`clinic_id`,`is_active`),
  CONSTRAINT `dental_stock_items_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dental_stock_items_dental_item_id_foreign` FOREIGN KEY (`dental_item_id`) REFERENCES `dental_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dental_stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dental_stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dental_stock_item_id` bigint unsigned NOT NULL,
  `clinic_id` bigint unsigned NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `happened_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dental_stock_movements_clinic_id_foreign` (`clinic_id`),
  KEY `dental_stock_movements_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `dental_stock_movements_created_by_foreign` (`created_by`),
  KEY `dental_stock_movements_dental_stock_item_id_happened_at_index` (`dental_stock_item_id`,`happened_at`),
  CONSTRAINT `dental_stock_movements_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dental_stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dental_stock_movements_dental_stock_item_id_foreign` FOREIGN KEY (`dental_stock_item_id`) REFERENCES `dental_stock_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `diagnoses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnoses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `diagnosis` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `treatment_plan` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diagnoses_appointment_id_foreign` (`appointment_id`),
  KEY `diagnoses_client_id_foreign` (`client_id`),
  KEY `diagnoses_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `diagnoses_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `diagnoses_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `diagnoses_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `diagnostic_radiology`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnostic_radiology` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name_ar` varchar(255) NOT NULL,
  `name_en` varchar(255) NOT NULL,
  `description` text,
  `conditions` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `doctor_off_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctor_off_dates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `clinic_id` bigint unsigned DEFAULT NULL,
  `off_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctor_off_dates_doctor_id_clinic_id_off_date_unique` (`doctor_id`,`clinic_id`,`off_date`),
  KEY `doctor_off_dates_clinic_id_foreign` (`clinic_id`),
  CONSTRAINT `doctor_off_dates_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `doctor_off_dates_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `doctors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `doctors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `is_demo` tinyint(1) NOT NULL DEFAULT '0',
  `demo_session_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `demo_expires_at` timestamp NULL DEFAULT NULL,
  `demo_last_activity_at` timestamp NULL DEFAULT NULL,
  `demo_template_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `specialization_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brief` text COLLATE utf8mb4_unicode_ci,
  `assistant_limit` smallint unsigned NOT NULL DEFAULT '2',
  `chat_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `chat_window_days` smallint unsigned NOT NULL DEFAULT '30',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctors_slug_unique` (`slug`),
  KEY `doctors_user_id_foreign` (`user_id`),
  KEY `doctors_specialization_id_foreign` (`specialization_id`),
  KEY `doctors_is_demo_index` (`is_demo`),
  KEY `doctors_demo_session_id_index` (`demo_session_id`),
  KEY `doctors_demo_expires_at_index` (`demo_expires_at`),
  CONSTRAINT `doctors_specialization_id_foreign` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `doctors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `examination_field_values`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `examination_field_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `examination_field_id` bigint unsigned NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `attachment_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_value_appt_field_uq` (`appointment_id`,`examination_field_id`),
  KEY `examination_field_values_examination_field_id_foreign` (`examination_field_id`),
  KEY `examination_field_values_attachment_id_foreign` (`attachment_id`),
  CONSTRAINT `examination_field_values_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `examination_field_values_attachment_id_foreign` FOREIGN KEY (`attachment_id`) REFERENCES `attachments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `examination_field_values_examination_field_id_foreign` FOREIGN KEY (`examination_field_id`) REFERENCES `examination_fields` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `examination_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `examination_fields` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('text','select','number','percentage','file') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `options` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `examination_fields_doctor_id_is_active_index` (`doctor_id`,`is_active`),
  CONSTRAINT `examination_fields_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expense_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_budgets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `expense_category_id` bigint unsigned DEFAULT NULL,
  `period_month` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_budgets_unique` (`clinic_id`,`expense_category_id`,`period_month`),
  KEY `expense_budgets_expense_category_id_foreign` (`expense_category_id`),
  CONSTRAINT `expense_budgets_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expense_budgets_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_categories_parent_id_foreign` (`parent_id`),
  KEY `expense_categories_clinic_id_is_active_index` (`clinic_id`,`is_active`),
  CONSTRAINT `expense_categories_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expense_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expense_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_at` timestamp NOT NULL,
  `method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_by` bigint unsigned DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_payments_paid_by_foreign` (`paid_by`),
  KEY `expense_payments_expense_id_paid_at_index` (`expense_id`,`paid_at`),
  CONSTRAINT `expense_payments_expense_id_foreign` FOREIGN KEY (`expense_id`) REFERENCES `expenses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expense_payments_paid_by_foreign` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `expense_category_id` bigint unsigned DEFAULT NULL,
  `vendor_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) DEFAULT NULL,
  `expense_date` date NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_expense_category_id_foreign` (`expense_category_id`),
  KEY `expenses_created_by_foreign` (`created_by`),
  KEY `expenses_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `expenses_clinic_id_expense_date_index` (`clinic_id`,`expense_date`),
  KEY `expenses_clinic_id_status_index` (`clinic_id`,`status`),
  KEY `expenses_vendor_id_foreign` (`vendor_id`),
  CONSTRAINT `expenses_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `feedbacks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feedbacks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('bug','suggestion','complaint','compliment','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `status` enum('pending','reviewed','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `admin_response` text COLLATE utf8mb4_unicode_ci,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `feedbacks_client_id_index` (`client_id`),
  KEY `feedbacks_status_index` (`status`),
  KEY `feedbacks_type_index` (`type`),
  CONSTRAINT `feedbacks_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `governorates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `governorates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `governorates_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `home_nurse_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `home_nurse_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `address_id` bigint unsigned DEFAULT NULL,
  `nurse_id` bigint unsigned DEFAULT NULL,
  `service_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `preferred_gender` enum('male','female') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `medical_notes` text COLLATE utf8mb4_unicode_ci,
  `patient_age` tinyint unsigned DEFAULT NULL,
  `medical_condition` text COLLATE utf8mb4_unicode_ci,
  `visits_count` int unsigned NOT NULL DEFAULT '1',
  `visit_frequency` enum('daily','every_two_days','weekly','custom') COLLATE utf8mb4_unicode_ci DEFAULT 'daily',
  `custom_visit_days` json DEFAULT NULL,
  `visit_start_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `needs_overnight` tinyint(1) NOT NULL DEFAULT '0',
  `overnight_days` tinyint unsigned DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','scheduled','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_status` enum('pending','paid','refunded','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `home_nurse_requests_address_id_foreign` (`address_id`),
  KEY `home_nurse_requests_client_id_index` (`client_id`),
  KEY `home_nurse_requests_nurse_id_index` (`nurse_id`),
  KEY `home_nurse_requests_status_index` (`status`),
  KEY `home_nurse_requests_visit_start_date_index` (`visit_start_date`),
  CONSTRAINT `home_nurse_requests_address_id_foreign` FOREIGN KEY (`address_id`) REFERENCES `client_addresses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `home_nurse_requests_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `home_nurse_requests_nurse_id_foreign` FOREIGN KEY (`nurse_id`) REFERENCES `nurses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `insurance_collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `insurance_collections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `insurance_company_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `collected_on` date NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `insurance_collections_insurance_company_id_foreign` (`insurance_company_id`),
  KEY `insurance_collections_created_by_foreign` (`created_by`),
  KEY `ins_coll_doctor_company_date_idx` (`doctor_id`,`insurance_company_id`,`collected_on`),
  CONSTRAINT `insurance_collections_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `insurance_collections_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `insurance_collections_insurance_company_id_foreign` FOREIGN KEY (`insurance_company_id`) REFERENCES `insurance_companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `insurance_companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `insurance_companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_ar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `insurance_companies_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `laboratories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `laboratories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lat` decimal(11,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `license_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manager_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manager_license` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `type` enum('radiology','test') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'test',
  PRIMARY KEY (`id`),
  KEY `laboratories_user_id_foreign` (`user_id`),
  KEY `laboratories_area_id_foreign` (`area_id`),
  KEY `laboratories_type_index` (`type`),
  CONSTRAINT `laboratories_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `laboratories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `laboratory_test_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `laboratory_test_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `laboratory_id` bigint unsigned NOT NULL,
  `medical_test_id` bigint unsigned NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `laboratory_test_prices_laboratory_id_medical_test_id_unique` (`laboratory_id`,`medical_test_id`),
  KEY `laboratory_test_prices_medical_test_id_foreign` (`medical_test_id`),
  CONSTRAINT `laboratory_test_prices_laboratory_id_foreign` FOREIGN KEY (`laboratory_id`) REFERENCES `laboratories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `laboratory_test_prices_medical_test_id_foreign` FOREIGN KEY (`medical_test_id`) REFERENCES `medical_tests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disk` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `conversions_disk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint unsigned NOT NULL,
  `manipulations` json NOT NULL,
  `custom_properties` json NOT NULL,
  `generated_conversions` json NOT NULL,
  `responsive_images` json NOT NULL,
  `order_column` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_uuid_unique` (`uuid`),
  KEY `media_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `media_order_column_index` (`order_column`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_centers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_centers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `phone_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `governorate_id` bigint unsigned DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `open_time` time DEFAULT NULL,
  `close_time` time DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medical_centers_governorate_id_foreign` (`governorate_id`),
  KEY `medical_centers_city_id_foreign` (`city_id`),
  KEY `medical_centers_area_id_foreign` (`area_id`),
  KEY `medical_centers_is_active_index` (`is_active`),
  CONSTRAINT `medical_centers_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medical_centers_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medical_centers_governorate_id_foreign` FOREIGN KEY (`governorate_id`) REFERENCES `governorates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_plan_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_plan_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `medical_plan_id` bigint unsigned NOT NULL,
  `medicine_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `substitute_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_dose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_frequency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_instructions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frequency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instructions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medical_plan_items_medical_plan_id_index` (`medical_plan_id`),
  CONSTRAINT `medical_plan_items_medical_plan_id_foreign` FOREIGN KEY (`medical_plan_id`) REFERENCES `medical_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `doctor_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medical_plans_doctor_id_index` (`doctor_id`),
  CONSTRAINT `medical_plans_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `type` enum('examination','lab_test','radiology') COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('requested','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medical_requests_appointment_id_foreign` (`appointment_id`),
  KEY `medical_requests_client_id_foreign` (`client_id`),
  KEY `medical_requests_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `medical_requests_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `medical_requests_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `medical_requests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_test_offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_test_offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `medical_test_id` bigint unsigned NOT NULL,
  `laboratory_id` bigint unsigned NOT NULL,
  `client_request_id` bigint unsigned DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `offer_price` decimal(10,2) DEFAULT NULL,
  `discount` decimal(5,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_test_lab_offer` (`medical_test_id`,`laboratory_id`),
  KEY `medical_test_offers_laboratory_id_foreign` (`laboratory_id`),
  KEY `medical_test_offers_client_request_id_foreign` (`client_request_id`),
  CONSTRAINT `medical_test_offers_client_request_id_foreign` FOREIGN KEY (`client_request_id`) REFERENCES `client_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medical_test_offers_laboratory_id_foreign` FOREIGN KEY (`laboratory_id`) REFERENCES `laboratories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `medical_test_offers_medical_test_id_foreign` FOREIGN KEY (`medical_test_id`) REFERENCES `medical_tests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medical_tests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medical_tests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `test_name_en` text NOT NULL,
  `test_name_ar` text NOT NULL,
  `test_description` text,
  `created_at` date DEFAULT NULL,
  `updated_at` date DEFAULT NULL,
  `conditions` varchar(255) DEFAULT NULL,
  `type` enum('test','radiology') NOT NULL DEFAULT 'test',
  PRIMARY KEY (`id`),
  KEY `medical_tests_type_index` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medicines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `medicines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `api_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `arabic` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shortage` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_updated` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imported` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `percentage` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pharmacology` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `route` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `in_eye` tinyint(1) NOT NULL DEFAULT '0',
  `units` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `small_unit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sold_times` int NOT NULL DEFAULT '0',
  `dosage_form` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barcode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barcode2` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qrcode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `anyupdatedate` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_added_date` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updtime` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fame` tinyint(1) NOT NULL DEFAULT '0',
  `cosmo` tinyint(1) NOT NULL DEFAULT '0',
  `dose` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `repeated` tinyint(1) NOT NULL DEFAULT '0',
  `price` decimal(10,2) DEFAULT NULL,
  `oldprice` decimal(10,2) DEFAULT NULL,
  `newprice` decimal(10,2) DEFAULT NULL,
  `active_ingredient` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `similars_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `img` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `uses` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `company` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reported` tinyint(1) NOT NULL DEFAULT '0',
  `reporter_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visits` int NOT NULL DEFAULT '0',
  `sim_visits` int NOT NULL DEFAULT '0',
  `ind_visits` int NOT NULL DEFAULT '0',
  `composition_visits` int NOT NULL DEFAULT '0',
  `order_visits` int NOT NULL DEFAULT '0',
  `app_visits` int NOT NULL DEFAULT '0',
  `shares` int NOT NULL DEFAULT '0',
  `last_visited` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lastupdatingadmin` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `awhat_visits` int NOT NULL DEFAULT '0',
  `report_msg` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `found_pharmacies_ids` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `availability` int NOT NULL DEFAULT '0',
  `noimgid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_data` json DEFAULT NULL,
  `search_term` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `batch_number` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medicines_api_id_index` (`api_id`),
  KEY `name_index` (`name`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nurse_offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nurse_offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `home_nurse_request_id` bigint unsigned NOT NULL,
  `nurse_id` bigint unsigned NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `visit_period` enum('daily','every_two_days','weekly','custom') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `custom_visit_days` json DEFAULT NULL,
  `visit_start_time` time DEFAULT NULL,
  `visit_duration` smallint unsigned DEFAULT NULL,
  `visits_count` int unsigned DEFAULT NULL,
  `visit_price` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','accepted','rejected','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nurse_offers_home_nurse_request_id_nurse_id_unique` (`home_nurse_request_id`,`nurse_id`),
  KEY `nurse_offers_nurse_id_foreign` (`nurse_id`),
  KEY `nurse_offers_status_index` (`status`),
  CONSTRAINT `nurse_offers_home_nurse_request_id_foreign` FOREIGN KEY (`home_nurse_request_id`) REFERENCES `home_nurse_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nurse_offers_nurse_id_foreign` FOREIGN KEY (`nurse_id`) REFERENCES `nurses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nurse_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nurse_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `home_nurse_request_id` bigint unsigned NOT NULL,
  `nurse_id` bigint unsigned DEFAULT NULL,
  `nurse_offer_id` bigint unsigned DEFAULT NULL,
  `visit_datetime` datetime NOT NULL,
  `status` enum('scheduled','completed','missed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `paid` tinyint(1) NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nurse_visits_home_nurse_request_id_index` (`home_nurse_request_id`),
  KEY `nurse_visits_nurse_id_index` (`nurse_id`),
  KEY `nurse_visits_visit_datetime_index` (`visit_datetime`),
  KEY `nurse_visits_status_index` (`status`),
  KEY `nurse_visits_nurse_offer_id_index` (`nurse_offer_id`),
  KEY `nurse_visits_paid_index` (`paid`),
  CONSTRAINT `nurse_visits_home_nurse_request_id_foreign` FOREIGN KEY (`home_nurse_request_id`) REFERENCES `home_nurse_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nurse_visits_nurse_id_foreign` FOREIGN KEY (`nurse_id`) REFERENCES `nurses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `nurse_visits_nurse_offer_id_foreign` FOREIGN KEY (`nurse_offer_id`) REFERENCES `nurse_offers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nurses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nurses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `gender` enum('male','female') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `area_ids` json DEFAULT NULL,
  `qualification` enum('bachelor','diploma','technical_institute') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `education_place` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `graduation_year` smallint unsigned DEFAULT NULL,
  `years_of_experience` tinyint unsigned DEFAULT NULL,
  `current_workplace` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `certifications` json DEFAULT NULL,
  `skills` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nurses_gender_index` (`gender`),
  KEY `nurses_graduation_year_index` (`graduation_year`),
  KEY `nurses_years_of_experience_index` (`years_of_experience`),
  KEY `nurses_user_id_foreign` (`user_id`),
  CONSTRAINT `nurses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `offer_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medicine',
  `offer_id` bigint unsigned NOT NULL,
  `medicine_id` bigint unsigned DEFAULT NULL,
  `medical_test_id` bigint unsigned DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offer_lines_offer_id_foreign` (`offer_id`),
  KEY `offer_lines_medicine_id_foreign` (`medicine_id`),
  KEY `offer_lines_item_type_index` (`item_type`),
  KEY `offer_lines_medical_test_id_index` (`medical_test_id`),
  CONSTRAINT `offer_lines_medical_test_id_foreign` FOREIGN KEY (`medical_test_id`) REFERENCES `medical_tests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `offer_lines_medicine_id_foreign` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `offer_lines_offer_id_foreign` FOREIGN KEY (`offer_id`) REFERENCES `offers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_request_id` bigint unsigned NOT NULL,
  `request_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medicine',
  `pharmacy_id` bigint unsigned DEFAULT NULL,
  `laboratory_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `vendor_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `visit_price` decimal(10,2) DEFAULT '0.00',
  `insurance_supported` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offers_client_request_id_foreign` (`client_request_id`),
  KEY `offers_pharmacy_id_foreign` (`pharmacy_id`),
  KEY `offers_user_id_foreign` (`user_id`),
  KEY `offers_request_type_index` (`request_type`),
  KEY `offers_laboratory_id_index` (`laboratory_id`),
  CONSTRAINT `offers_client_request_id_foreign` FOREIGN KEY (`client_request_id`) REFERENCES `client_requests` (`id`),
  CONSTRAINT `offers_laboratory_id_foreign` FOREIGN KEY (`laboratory_id`) REFERENCES `laboratories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `offers_pharmacy_id_foreign` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`),
  CONSTRAINT `offers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `order_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `medicine_id` bigint unsigned DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `unit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `medical_test_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_lines_order_id_foreign` (`order_id`),
  KEY `order_lines_medicine_id_foreign` (`medicine_id`),
  KEY `order_lines_medical_test_id_foreign` (`medical_test_id`),
  CONSTRAINT `order_lines_medical_test_id_foreign` FOREIGN KEY (`medical_test_id`) REFERENCES `medical_tests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_lines_medicine_id_foreign` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  CONSTRAINT `order_lines_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_request_id` bigint unsigned NOT NULL,
  `pharmacy_id` bigint unsigned DEFAULT NULL,
  `laboratory_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `offer_id` bigint unsigned DEFAULT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'preparing',
  `payment_method` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payed` tinyint(1) NOT NULL DEFAULT '0',
  `total_price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orders_client_request_id_foreign` (`client_request_id`),
  KEY `orders_pharmacy_id_foreign` (`pharmacy_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_offer_id_foreign` (`offer_id`),
  KEY `orders_laboratory_id_foreign` (`laboratory_id`),
  CONSTRAINT `orders_client_request_id_foreign` FOREIGN KEY (`client_request_id`) REFERENCES `client_requests` (`id`),
  CONSTRAINT `orders_laboratory_id_foreign` FOREIGN KEY (`laboratory_id`) REFERENCES `laboratories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_offer_id_foreign` FOREIGN KEY (`offer_id`) REFERENCES `offers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_pharmacy_id_foreign` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patient_reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_reminders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `clinic_id` bigint unsigned DEFAULT NULL,
  `category` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'custom',
  `message_ar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_en` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `send_at` datetime NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patient_reminders_doctor_id_foreign` (`doctor_id`),
  KEY `patient_reminders_clinic_id_foreign` (`clinic_id`),
  KEY `patient_reminders_sent_at_cancelled_at_send_at_index` (`sent_at`,`cancelled_at`,`send_at`),
  KEY `patient_reminders_client_id_index` (`client_id`),
  CONSTRAINT `patient_reminders_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_reminders_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_reminders_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patient_tests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patient_tests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patient_tests_client_id_foreign` (`client_id`),
  KEY `patient_tests_appointment_id_foreign` (`appointment_id`),
  KEY `patient_tests_doctor_id_foreign` (`doctor_id`),
  KEY `patient_tests_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `patient_tests_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_tests_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `patient_tests_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `patient_tests_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pediatric_vaccinations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pediatric_vaccinations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `clinic_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `vaccine` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `given_at` date DEFAULT NULL,
  `due_at` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pediatric_vaccinations_clinic_id_foreign` (`clinic_id`),
  KEY `pediatric_vaccinations_doctor_id_foreign` (`doctor_id`),
  KEY `pediatric_vaccinations_appointment_id_foreign` (`appointment_id`),
  KEY `pediatric_vaccinations_client_id_given_at_index` (`client_id`,`given_at`),
  CONSTRAINT `pediatric_vaccinations_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pediatric_vaccinations_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pediatric_vaccinations_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pediatric_vaccinations_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pediatric_visit_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pediatric_visit_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `weight_kg` decimal(6,3) DEFAULT NULL,
  `height_cm` decimal(6,2) DEFAULT NULL,
  `head_circumference_cm` decimal(6,2) DEFAULT NULL,
  `temperature_c` decimal(4,1) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `recorded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pediatric_visit_records_appointment_id_unique` (`appointment_id`),
  KEY `pediatric_visit_records_doctor_id_foreign` (`doctor_id`),
  KEY `pediatric_visit_records_client_id_recorded_at_index` (`client_id`,`recorded_at`),
  CONSTRAINT `pediatric_visit_records_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pediatric_visit_records_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pediatric_visit_records_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pharmacies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `area_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `license_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pharmacist_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pharmacist_license` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacies_area_id_foreign` (`area_id`),
  KEY `pharmacies_user_id_index` (`user_id`),
  KEY `pharmacies_name_index` (`name`),
  KEY `pharmacies_lat_lng_index` (`lat`,`lng`),
  CONSTRAINT `pharmacies_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pharmacies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pharmacy_agents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pharmacy_agents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pharmacy_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pharmacy_agents_pharmacy_id_foreign` (`pharmacy_id`),
  CONSTRAINT `pharmacy_agents_pharmacy_id_foreign` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `phone_login_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_login_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `expires_at` datetime NOT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `phone_login_codes_phone_created_at_index` (`phone`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pregnancy_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pregnancy_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `dating_method` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lmp',
  `lmp_date` date DEFAULT NULL,
  `cycle_length_days` tinyint unsigned DEFAULT NULL,
  `ga_assessed_on` date DEFAULT NULL,
  `ga_weeks` smallint unsigned DEFAULT NULL,
  `ga_days` tinyint unsigned DEFAULT NULL,
  `conception` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gravida` smallint unsigned DEFAULT NULL,
  `para` smallint unsigned DEFAULT NULL,
  `abortions` smallint unsigned DEFAULT NULL,
  `living_children` smallint unsigned DEFAULT NULL,
  `previous_cesareans` smallint unsigned DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `pre_pregnancy_weight_kg` decimal(5,2) DEFAULT NULL,
  `blood_group` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `risk_factors` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `notify_monthly` tinyint(1) NOT NULL DEFAULT '1',
  `last_month_notified` tinyint unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `outcome` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ended_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pregnancy_records_client_id_unique` (`client_id`),
  KEY `pregnancy_records_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `pregnancy_records_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pregnancy_records_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pregnancy_ultrasounds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pregnancy_ultrasounds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `scan_date` date NOT NULL,
  `scan_type` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ga_days` smallint unsigned DEFAULT NULL,
  `ga_by_scan_days` smallint unsigned DEFAULT NULL,
  `fetus_count` tinyint unsigned DEFAULT NULL,
  `fetal_heart_rate` smallint unsigned DEFAULT NULL,
  `crl_mm` decimal(5,1) DEFAULT NULL,
  `bpd_mm` decimal(5,1) DEFAULT NULL,
  `hc_mm` decimal(5,1) DEFAULT NULL,
  `ac_mm` decimal(5,1) DEFAULT NULL,
  `fl_mm` decimal(5,1) DEFAULT NULL,
  `nt_mm` decimal(4,2) DEFAULT NULL,
  `efw_g` int unsigned DEFAULT NULL,
  `afi_cm` decimal(4,1) DEFAULT NULL,
  `placenta_location` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `placenta_grade` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `presentation` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fetal_sex` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cervical_length_mm` decimal(4,1) DEFAULT NULL,
  `findings` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pregnancy_ultrasounds_appointment_id_foreign` (`appointment_id`),
  KEY `pregnancy_ultrasounds_doctor_id_foreign` (`doctor_id`),
  KEY `pregnancy_ultrasounds_client_id_scan_date_index` (`client_id`,`scan_date`),
  CONSTRAINT `pregnancy_ultrasounds_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pregnancy_ultrasounds_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pregnancy_ultrasounds_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pregnancy_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pregnancy_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `client_id` bigint unsigned NOT NULL,
  `appointment_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `ga_days` smallint unsigned DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `blood_pressure` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `urine_protein` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `urine_glucose` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hemoglobin` decimal(4,1) DEFAULT NULL,
  `edema` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fundal_height_cm` decimal(5,1) DEFAULT NULL,
  `fetal_heart_rate` smallint unsigned DEFAULT NULL,
  `presentation` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fetal_weight_g` int unsigned DEFAULT NULL,
  `fetus_count` tinyint unsigned DEFAULT NULL,
  `fetal_movements` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complaints` text COLLATE utf8mb4_unicode_ci,
  `ultrasound` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `recorded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pregnancy_visits_appointment_id_unique` (`appointment_id`),
  KEY `pregnancy_visits_doctor_id_foreign` (`doctor_id`),
  KEY `pregnancy_visits_client_id_recorded_at_index` (`client_id`,`recorded_at`),
  CONSTRAINT `pregnancy_visits_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pregnancy_visits_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pregnancy_visits_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `prescription_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescription_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` bigint unsigned NOT NULL,
  `medicine_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `substitute_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_dose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_frequency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `substitute_instructions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frequency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instructions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prescription_items_prescription_id_foreign` (`prescription_id`),
  CONSTRAINT `prescription_items_prescription_id_foreign` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `prescriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prescriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `appointment_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `diagnosis_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sick_leave_days` smallint unsigned DEFAULT NULL,
  `self_printed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prescriptions_code_unique` (`code`),
  KEY `prescriptions_appointment_id_foreign` (`appointment_id`),
  KEY `prescriptions_client_id_foreign` (`client_id`),
  KEY `prescriptions_doctor_id_foreign` (`doctor_id`),
  KEY `prescriptions_diagnosis_id_foreign` (`diagnosis_id`),
  CONSTRAINT `prescriptions_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prescriptions_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prescriptions_diagnosis_id_foreign` FOREIGN KEY (`diagnosis_id`) REFERENCES `diagnoses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prescriptions_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reply` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quotes_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `quotes_client_id_index` (`client_id`),
  CONSTRAINT `quotes_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `recurring_expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurring_expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `expense_category_id` bigint unsigned DEFAULT NULL,
  `vendor_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) DEFAULT NULL,
  `interval` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `next_run_on` date NOT NULL,
  `last_generated_on` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `recurring_expenses_expense_category_id_foreign` (`expense_category_id`),
  KEY `recurring_expenses_vendor_id_foreign` (`vendor_id`),
  KEY `recurring_expenses_clinic_id_is_active_index` (`clinic_id`,`is_active`),
  KEY `recurring_expenses_is_active_next_run_on_index` (`is_active`,`next_run_on`),
  CONSTRAINT `recurring_expenses_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recurring_expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `recurring_expenses_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reviewable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewable_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned DEFAULT NULL,
  `offer_id` bigint unsigned DEFAULT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_reviewable_type_reviewable_id_index` (`reviewable_type`,`reviewable_id`),
  KEY `reviews_client_id_index` (`client_id`),
  KEY `reviews_offer_id_index` (`offer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `specializations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `specializations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brief` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `specializations_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subscription_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `with_profile_site` tinyint(1) NOT NULL DEFAULT '0',
  `profile_subdomain` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_specialty` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_password` text COLLATE utf8mb4_unicode_ci,
  `clinic_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `clinic_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `clinic_city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `clinic_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assistants` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `source` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `external_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `locale` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_requests_status_index` (`status`),
  KEY `subscription_requests_plan_index` (`plan`),
  KEY `subscription_requests_source_index` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ticketable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ticketable_id` bigint unsigned NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('technical','billing','feature_request','complaint','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `priority` enum('low','medium','high','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','in_progress','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `admin_response` text COLLATE utf8mb4_unicode_ci,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_tickets_ticketable_type_ticketable_id_index` (`ticketable_type`,`ticketable_id`),
  KEY `support_tickets_status_index` (`status`),
  KEY `support_tickets_priority_index` (`priority`),
  KEY `support_tickets_assigned_to_index` (`assigned_to`),
  CONSTRAINT `support_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries` (
  `sequence` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `family_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `should_display_on_index` tinyint(1) NOT NULL DEFAULT '1',
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`sequence`),
  UNIQUE KEY `telescope_entries_uuid_unique` (`uuid`),
  KEY `telescope_entries_batch_id_index` (`batch_id`),
  KEY `telescope_entries_family_hash_index` (`family_hash`),
  KEY `telescope_entries_created_at_index` (`created_at`),
  KEY `telescope_entries_type_should_display_on_index_index` (`type`,`should_display_on_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries_tags` (
  `entry_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tag` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`entry_uuid`,`tag`),
  KEY `telescope_entries_tags_tag_index` (`tag`),
  CONSTRAINT `telescope_entries_tags_entry_uuid_foreign` FOREIGN KEY (`entry_uuid`) REFERENCES `telescope_entries` (`uuid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_monitoring`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_monitoring` (
  `tag` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notification_sound` tinyint(1) NOT NULL DEFAULT '1',
  `phone_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_license_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `nav_style` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menu',
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fcm_token_web` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fcm_token_mobile` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pharmacy_id` bigint unsigned DEFAULT NULL,
  `laboratory_id` bigint unsigned DEFAULT NULL,
  `nurse_id` bigint unsigned DEFAULT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `clinic_id` bigint unsigned DEFAULT NULL,
  `charitable_organization_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_number_unique` (`phone_number`),
  KEY `users_pharmacy_id_foreign` (`pharmacy_id`),
  KEY `users_laboratory_id_foreign` (`laboratory_id`),
  KEY `users_nurse_id_foreign` (`nurse_id`),
  KEY `users_charitable_organization_id_foreign` (`charitable_organization_id`),
  KEY `users_doctor_id_foreign` (`doctor_id`),
  KEY `users_clinic_id_foreign` (`clinic_id`),
  CONSTRAINT `users_charitable_organization_id_foreign` FOREIGN KEY (`charitable_organization_id`) REFERENCES `charitable_organizations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_laboratory_id_foreign` FOREIGN KEY (`laboratory_id`) REFERENCES `laboratories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_nurse_id_foreign` FOREIGN KEY (`nurse_id`) REFERENCES `nurses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_pharmacy_id_foreign` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `vendors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vendors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `clinic_id` bigint unsigned NOT NULL,
  `dental_lab_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'supplier',
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendors_dental_lab_id_foreign` (`dental_lab_id`),
  KEY `vendors_clinic_id_is_active_index` (`clinic_id`,`is_active`),
  CONSTRAINT `vendors_clinic_id_foreign` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vendors_dental_lab_id_foreign` FOREIGN KEY (`dental_lab_id`) REFERENCES `dental_labs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `working_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `working_hours` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `workable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `workable_id` bigint unsigned NOT NULL,
  `default_opening_time` time DEFAULT NULL,
  `default_closing_time` time DEFAULT NULL,
  `sunday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `sunday_opening_time` time DEFAULT NULL,
  `sunday_closing_time` time DEFAULT NULL,
  `monday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `monday_opening_time` time DEFAULT NULL,
  `monday_closing_time` time DEFAULT NULL,
  `tuesday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `tuesday_opening_time` time DEFAULT NULL,
  `tuesday_closing_time` time DEFAULT NULL,
  `wednesday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `wednesday_opening_time` time DEFAULT NULL,
  `wednesday_closing_time` time DEFAULT NULL,
  `thursday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `thursday_opening_time` time DEFAULT NULL,
  `thursday_closing_time` time DEFAULT NULL,
  `friday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `friday_opening_time` time DEFAULT NULL,
  `friday_closing_time` time DEFAULT NULL,
  `saturday_status` enum('off','default','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `saturday_opening_time` time DEFAULT NULL,
  `saturday_closing_time` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `working_hours_workable_id_workable_type_unique` (`workable_id`,`workable_type`),
  KEY `working_hours_workable_type_workable_id_index` (`workable_type`,`workable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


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

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'0001_01_01_000003_create_medicines_table',1),(5,'2025_10_27_232246_create_medicine_table',2),(6,'2025_11_01_003600_create_governorates_table',3),(7,'2025_11_01_003631_create_cities_table',4),(8,'2025_11_01_003634_create_areas_table',4),(9,'2025_11_01_003635_create_pharmacies_table',5),(10,'2025_11_01_125342_create_clients_table',5),(12,'2025_11_01_125355_create_client_addresses_table',6),(13,'2025_11_01_140616_add_city_id_and_area_id_to_client_addresses_table',7),(14,'2025_11_01_150000_create_client_requests_table',8),(15,'2025_11_01_150100_create_client_request_lines_table',8),(16,'2025_11_05_162040_add_images_to_client_requests_table',9),(17,'2025_11_09_100000_create_pharmacy_agents_table',10),(19,'2025_11_09_100200_create_offer_lines_table',10),(20,'2025_11_09_100100_create_offers_table',11),(21,'2025_11_17_000001_add_pharmacy_id_to_users_table',12),(22,'2025_11_21_150827_create_personal_access_tokens_table',13),(23,'2025_11_21_150903_add_password_to_clients_table',13),(24,'2025_11_21_210451_create_password_reset_codes_table',14),(25,'2025_11_17_010000_create_orders_table',15),(26,'2025_11_17_010100_create_order_lines_table',15),(27,'2025_11_24_000100_create_laboratories_table',16),(28,'2025_11_25_000100_create_medical_test_offers_table',17),(29,'2025_11_25_000200_add_logo_to_laboratories_table',17),(30,'2025_11_25_000300_add_avatar_to_clients_table',18),(31,'2025_11_25_000400_create_medical_test_requests_table',19),(32,'2025_11_25_000401_create_medical_test_request_lines_table',19),(33,'2025_11_25_000402_add_images_to_medical_test_requests_table',20),(34,'2025_11_25_000500_create_medical_test_offer_lines_table',21),(35,'2025_11_25_010000_create_client_request_test_lines',22),(36,'2025_11_25_010100_add_client_request_id_to_medical_test_offers',22),(37,'2025_11_25_010200_add_type_to_client_requests_table',23),(38,'2025_11_25_020000_add_laboratory_id_to_users_table',24),(39,'2025_12_03_221857_add_request_type_and_laboratory_id_to_offers_table',25),(40,'2025_12_03_223005_add_request_type_and_laboratory_id_to_offers_table',26),(41,'2025_12_03_224018_add_medical_test_id_to_client_request_lines_table',27),(42,'2025_12_12_191715_add_laboratory_id_to_orders_table',28),(43,'2025_12_12_191910_add_laboratory_id_to_orderlines_table',28),(44,'2025_12_20_022922_create_media_table',28),(45,'2025_12_20_023600_create_laboratory_test_prices_table',28),(46,'2025_12_20_031943_add_vendor_status_to_offers_table',28),(47,'2025_12_20_031952_create_attachments_table',28),(48,'2025_12_27_120229_add_remember_token_to_clients_table',29),(49,'2025_12_28_120000_add_visit_price_to_offers_table',30),(50,'2025_12_29_000000_add_type_to_laboratories_table',30),(51,'2025_12_29_000100_add_type_to_medical_tests_and_import_radiology',30),(52,'2025_12_30_000000_create_reviews_table',30),(53,'2025_12_30_010000_add_avatar_to_clients_table',30),(54,'2025_12_30_010100_create_nurses_table',30),(55,'2025_12_31_000100_create_home_nurse_requests_table',30),(56,'2025_12_31_000110_create_nurse_visits_table',30),(57,'2025_12_31_000120_create_nurse_offers_table',30),(58,'2025_12_31_011000_add_status_and_area_ids_to_nurses_table',30),(59,'2025_12_31_011100_add_nurse_id_to_clients_table',30),(60,'2026_01_03_023215_add_governorate_and_city_to_clients_table',31),(61,'2026_01_03_023223_remove_nurse_id_from_clients_table',31),(62,'2026_01_03_023232_add_nurse_id_to_users_table',31),(63,'2026_01_03_030110_create_working_hours_table',31),(64,'2026_01_03_032515_create_insurance_companies_table',31),(65,'2026_01_03_032519_add_insurance_company_id_to_clients_table',31),(66,'2026_01_03_034335_add_insurance_company_id_to_client_requests_table',31),(67,'2026_01_03_034537_add_insurance_supported_to_offers_table',31),(68,'2026_01_03_000130_replace_client_id_with_user_id_in_nurses_table',32),(69,'2026_01_03_001000_add_phone_number_to_users_table',32),(70,'2026_01_03_001100_make_email_nullable_in_users_table',32),(71,'2026_01_04_000200_add_preferred_gender_to_home_nurse_requests_table',32),(72,'2026_01_05_000300_add_visit_fields_to_nurse_offers_table',32),(73,'2026_01_06_000310_add_visit_start_time_to_nurse_offers_table',32),(74,'2026_01_06_000320_add_visit_duration_to_nurse_offers_table',32),(75,'2026_01_06_000330_add_nurse_offer_id_to_nurse_visits_table',32),(76,'2026_01_06_000340_add_paid_to_nurse_visits_table',32),(77,'2026_01_06_000360_create_bonus_points_table',32),(78,'2026_01_06_000370_add_used_and_status_to_bonus_points_table',32),(79,'2026_01_06_150625_create_telescope_entries_table',32),(80,'2026_01_07_004040_create_feedbacks_table',32),(81,'2026_01_07_014241_create_support_tickets_table',33),(82,'2026_01_07_142800_add_fcm_tokens_to_users_table',34),(83,'2026_01_07_142837_add_fcm_tokens_to_clients_table',34),(84,'2026_01_07_153434_create_notifications_table',34),(85,'2026_01_10_003730_add_notification_sound_to_users_and_clients',35),(86,'2026_01_10_174818_add_patient_age_and_medical_condition_to_home_nurse_requests_table',36),(87,'2026_01_12_205731_add_custom_visit_days_to_home_nurse_requests_table',36),(88,'2026_01_12_213633_add_custom_visit_days_to_nurse_offers_table_and_update_enum',36),(89,'2026_01_13_181012_create_quotes_table',36),(90,'2026_01_16_010707_make_unit_nullable_in_offer_lines_table',36),(91,'2026_01_16_125910_drop_client_request_test_lines_table',36),(92,'2026_01_16_134133_add_model_type_and_model_id_to_client_requests_table',36),(93,'2026_01_24_131813_create_charitable_organizations_table',37),(94,'2026_01_24_133515_add_city_id_and_area_id_to_charitable_organizations_table',37),(95,'2026_01_24_133913_add_governorate_id_to_charitable_organizations_table',37),(96,'2026_01_26_100000_create_specializations_table',37),(97,'2026_01_26_100001_create_doctors_table',37),(98,'2026_01_26_100002_create_clinics_table',37),(99,'2026_01_26_100003_create_clinic_working_hours_table',37),(100,'2026_01_26_100004_create_appointments_table',37),(101,'2026_01_26_120000_add_brief_and_slug_to_doctors_table',37),(102,'2026_01_26_120000_create_clinic_doctor_table',37),(103,'2026_01_26_130000_add_prices_to_clinic_doctor_table',37),(104,'2026_01_26_130001_create_clinic_doctor_working_hours_table',37),(105,'2026_01_26_150000_add_client_id_to_appointments_table',37),(106,'2026_01_26_160000_add_phone_number_to_clinics_table',37),(107,'2026_01_26_170000_create_doctor_off_dates_table',37),(108,'2026_01_26_180000_add_slots_per_interval_to_clinics_table',37),(109,'2026_01_26_190000_add_missed_to_appointments_status_enum',37),(110,'2026_01_26_200000_add_appointment_to_bonus_points_source_type_enum',37),(111,'2026_04_26_140000_add_user_id_to_clinics_table',38),(112,'2026_05_14_120000_add_is_active_to_users_table',39),(113,'2026_05_15_100000_add_registration_license_number_to_users_table',39),(114,'2026_05_15_140000_charitable_organization_user_and_activation',39),(115,'2026_07_01_000001_add_medical_fields_to_clients_table',40),(116,'2026_07_01_000002_add_clinic_workflow_fields_to_clinics_table',40),(117,'2026_07_01_000003_extend_appointments_for_clinic_workflow',40),(118,'2026_07_01_000004_add_doctor_id_to_users_table',40),(119,'2026_07_01_000005_add_clinic_fields_to_attachments_table',40),(120,'2026_07_01_000006_create_diagnoses_table',40),(121,'2026_07_01_000007_create_prescriptions_table',40),(122,'2026_07_01_000008_create_prescription_items_table',40),(123,'2026_07_01_000009_create_medical_requests_table',40),(124,'2026_07_08_000001_add_display_show_kiosk_button_to_clinics_table',41),(125,'2026_07_11_000001_add_printer_connected_at_to_clinics',42),(126,'2026_07_16_000001_add_printer_language_to_clinics',43),(127,'2026_07_16_000002_create_collections_table',44),(128,'2026_07_16_000003_create_billable_items_table',45),(129,'2026_07_16_000004_create_appointment_items_table',45),(130,'2026_07_11_000002_create_appointment_insurances_table',46),(131,'2026_07_11_000003_create_insurance_collections_table',46),(132,'2026_07_11_000004_create_medical_plans_tables',46),(133,'2026_07_11_000005_create_examination_fields_tables',46),(134,'2026_07_18_000000_create_patient_tests_table',47),(135,'2026_07_26_000001_add_print_qr_to_clinics',48),(136,'2026_08_07_000001_add_assistant_limit_to_doctors_table',49),(137,'2026_08_07_000002_add_clinic_id_to_users_table',49),(138,'2026_07_27_000002_add_substitute_to_prescription_items',50),(139,'2026_07_27_000003_add_notify_queue_max_to_clinics',51),(140,'2026_08_19_000001_add_chat_settings_to_doctors_table',52),(141,'2026_08_19_000002_create_conversations_table',52),(142,'2026_08_19_000003_create_chat_messages_table',52),(143,'2026_08_29_000001_add_substitute_details_to_prescription_and_plan_items',53),(144,'2026_08_30_000001_create_clinical_chart_notes_table',54),(145,'2026_08_30_000002_add_sick_leave_and_self_print_to_prescriptions',55),(146,'2026_09_04_100001_create_demo_sessions_table',56),(147,'2026_09_04_100002_add_demo_columns_to_doctors_table',56),(148,'2026_09_11_000001_create_demo_surveys_table',56),(149,'2026_09_11_000002_create_demo_activity_events_table',56),(150,'2026_09_11_000002_create_settings_table',56),(151,'2026_09_11_000003_add_analysis_columns_to_demo_sessions_table',56),(152,'2026_09_22_165231_create_subscription_requests_table',57),(153,'2026_09_22_182713_add_source_to_subscription_requests_table',58),(154,'2026_09_22_190000_create_medical_centers_table',58),(155,'2026_09_22_190100_add_medical_center_to_clinics_table',58),(156,'2026_10_03_194934_add_contact_to_demo_sessions_table',59),(157,'2026_10_13_000001_create_dental_labs_table',60),(158,'2026_10_13_000002_create_dental_items_table',60),(159,'2026_10_13_000003_create_dental_lab_orders_table',60),(160,'2026_10_13_000004_create_dental_lab_order_items_table',60),(161,'2026_10_13_000005_create_dental_lab_payments_table',60),(162,'2026_10_13_000006_create_dental_stock_items_table',60),(163,'2026_10_13_000007_create_dental_stock_movements_table',60),(164,'2026_10_13_000010_add_patient_price_to_dental_lab_orders',60),(165,'2026_10_13_000011_create_dental_patient_payments_table',60),(166,'2026_10_13_000012_add_nav_style_to_users_table',60),(167,'2026_10_14_000001_add_operating_fee_to_dental_lab_orders',60),(168,'2026_10_14_000002_add_operating_fee_to_dental_lab_order_items',60),(169,'2026_10_15_000001_add_dental_marks_to_clinical_chart_notes',60),(170,'2026_10_15_000002_add_used_at_to_dental_lab_order_items',60),(171,'2026_10_16_000001_default_nav_style_to_menu',60),(172,'2026_10_16_000002_create_pediatric_visit_records_table',60),(173,'2026_10_16_000003_create_pediatric_vaccinations_table',60),(174,'2026_10_16_000004_create_pregnancy_records_table',60),(175,'2026_10_16_000005_create_pregnancy_visits_table',60),(176,'2026_10_17_000001_create_expense_categories_table',61),(177,'2026_10_17_000002_create_expenses_table',61),(178,'2026_10_17_000003_create_expense_payments_table',61),(179,'2026_10_17_000004_create_vendors_table',61),(180,'2026_10_17_000005_add_vendor_id_to_expenses_table',61),(181,'2026_10_17_000006_create_recurring_expenses_table',61),(182,'2026_10_17_000007_create_expense_budgets_table',61),(183,'2026_10_17_000008_add_expenses_autocapture_to_clinics',61),(184,'2026_11_27_000001_extend_pregnancy_monitoring',62),(185,'2026_11_27_000002_create_pregnancy_ultrasounds_table',62),(186,'2026_11_27_000003_create_patient_reminders_table',62),(187,'2026_12_11_000001_create_phone_login_codes_table',62);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `governorates` WRITE;
/*!40000 ALTER TABLE `governorates` DISABLE KEYS */;
INSERT INTO `governorates` VALUES (1,'Alexandria','الإسكندرية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(2,'Cairo','القاهرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(3,'Giza','الجيزة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(4,'Port Said','بورسعيد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(5,'Suez','السويس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(6,'Ismailia','الإسماعيلية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(7,'Dakahlia','الدقهلية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(8,'Sharqia','الشرقية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(9,'Gharbia','الغربية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(10,'Kafr El-Sheikh','كفر الشيخ',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(11,'Monufia','المنوفية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(12,'Beheira','البحيرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(13,'Damietta','دمياط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(14,'Qalyubia','القليوبية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(15,'Faiyum','الفيوم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(16,'Beni Suef','بني سويف',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(17,'Minya','المنيا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(18,'Asyut','أسيوط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(19,'Sohag','سوهاج',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(20,'Qena','قنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(21,'Luxor','الأقصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(22,'Aswan','أسوان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(23,'Red Sea','البحر الأحمر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(24,'South Sinai','جنوب سيناء',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(25,'North Sinai','شمال سيناء',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(26,'Matrouh','مطروح',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(27,'New Valley','الوادي الجديد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56');
/*!40000 ALTER TABLE `governorates` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cities` WRITE;
/*!40000 ALTER TABLE `cities` DISABLE KEYS */;
INSERT INTO `cities` VALUES (1,1,'Alexandria','الإسكندرية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(2,1,'Borg El Arab','برج العرب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(3,1,'Abu Qir','أبو قير',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(4,1,'Agami','العجمي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(5,1,'Sidi Bishr','سيدي بشر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(6,2,'Cairo','القاهرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(7,2,'New Cairo','القاهرة الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(8,2,'Heliopolis','مصر الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(9,2,'Nasr City','مدينة نصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(10,2,'Maadi','المعادي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(11,2,'Helwan','حلوان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(12,2,'Shubra','شبرا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(13,2,'Badr City','مدينة بدر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(14,2,'Shorouk City','مدينة الشروق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(15,2,'Madinaty','مدينتي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(16,3,'Giza','الجيزة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(17,3,'6th of October City','مدينة 6 أكتوبر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(18,3,'Sheikh Zayed City','مدينة الشيخ زايد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(19,3,'Haram','الهرم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(20,3,'Faisal','فيصل',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(21,3,'Dokki','الدقي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(22,3,'Mohandessin','المهندسين',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(23,3,'Imbaba','إمبابة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(24,4,'Port Said','بورسعيد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(25,4,'Port Fouad','بور فؤاد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(26,5,'Suez','السويس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(27,5,'Ain Sukhna','العين السخنة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(28,6,'Ismailia','الإسماعيلية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(29,6,'Fayid','فايد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(30,6,'El Qantara','القنطرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(31,7,'Mansoura','المنصورة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(32,7,'Talkha','طلخا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(33,7,'Mit Ghamr','ميت غمر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(34,7,'Dekernes','دكرنس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(35,7,'Gamasa','جمصة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(36,8,'Zagazig','الزقازيق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(37,8,'10th of Ramadan','العاشر من رمضان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(38,8,'Bilbeis','بلبيس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(39,8,'Minya El Qamh','منيا القمح',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(40,8,'Faqous','فاقوس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(41,9,'Tanta','طنطا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(42,9,'Mahalla al-Kubra','المحلة الكبرى',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(43,9,'Zefta','زفتى',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(44,9,'Kafr El-Zayat','كفر الزيات',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(45,10,'Kafr El-Sheikh','كفر الشيخ',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(46,10,'Desouk','دسوق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(47,10,'Baltim','بلطيم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(48,11,'Shibin El Kom','شبين الكوم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(49,11,'Menouf','منوف',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(50,11,'Ashmoun','أشمون',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(51,11,'Quwaysna','قويسنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(52,12,'Damanhur','دمنهور',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(53,12,'Kafr El-Dawwar','كفر الدوار',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(54,12,'Edko','إدكو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(55,12,'Rashid','رشيد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(56,13,'Damietta','دمياط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(57,13,'Ras El Bar','رأس البر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(58,13,'New Damietta','دمياط الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(59,14,'Banha','بنها',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(60,14,'Shubra El-Kheima','شبرا الخيمة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(61,14,'Obour City','مدينة العبور',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(62,14,'Qalyub','قليوب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(63,15,'Faiyum','الفيوم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(64,15,'Tamiya','طامية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(65,15,'Itsa','إطسا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(66,16,'Beni Suef','بني سويف',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(67,16,'Biba','ببا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(68,16,'Nasser','ناصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(69,17,'Minya','المنيا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(70,17,'Mallawi','ملوي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(71,17,'Maghagha','مغاغة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(72,17,'Beni Mazar','بني مزار',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(73,18,'Asyut','أسيوط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(74,18,'Dairut','ديروط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(75,18,'Manfalut','منفلوط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(76,19,'Sohag','سوهاج',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(77,19,'Akhmim','أخميم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(78,19,'Tahta','طهطا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(79,19,'Girga','جرجا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(80,20,'Qena','قنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(81,20,'Nag Hammadi','نجع حمادي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(82,20,'Qus','قوص',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(83,21,'Luxor','الأقصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(84,21,'Esna','إسنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(85,22,'Aswan','أسوان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(86,22,'Kom Ombo','كوم أمبو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(87,22,'Edfu','إدفو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(88,23,'Hurghada','الغردقة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(89,23,'Safaga','سفاجا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(90,23,'Marsa Alam','مرسى علم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(91,23,'El Gouna','الجونة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(92,24,'Sharm El-Sheikh','شرم الشيخ',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(93,24,'Dahab','دهب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(94,24,'Nuweiba','نويبع',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(95,24,'Taba','طابا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(96,25,'Arish','العريش',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(97,25,'Sheikh Zuweid','الشيخ زويد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(98,26,'Marsa Matrouh','مرسى مطروح',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(99,26,'Siwa','سيوة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(100,26,'El Alamein','العلمين',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(101,27,'Kharga','الخارجة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(102,27,'Dakhla','الداخلة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(103,14,'شبين القناطر','شبين القناطر',1,0,'2026-08-24 01:55:27','2026-08-24 01:55:27'),(104,14,'الخصوص','الخصوص',1,0,'2026-08-24 01:55:27','2026-08-24 01:55:27'),(105,14,'القناطر الخيرية','القناطر الخيرية',1,0,'2026-08-24 01:55:27','2026-08-24 01:55:27'),(106,14,'بهتيم','بهتيم',1,0,'2026-08-24 01:55:27','2026-08-24 01:55:27'),(107,14,'طوخ','طوخ',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(108,14,'كفر شكر','كفر شكر',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(109,14,'مسطرد','مسطرد',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(110,14,'الخانكة','الخانكة',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(111,14,'قها','قها',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(112,14,'ابو زعبل','ابو زعبل',1,0,'2026-08-24 01:55:28','2026-08-24 01:55:28'),(113,14,'باسوس','باسوس',1,0,'2026-08-24 01:55:30','2026-08-24 01:55:30'),(114,2,'وسط البلد','وسط البلد',1,0,'2026-09-22 20:07:23','2026-09-22 20:07:23'),(115,2,'الزيتون','الزيتون',1,0,'2026-09-22 20:07:23','2026-09-22 20:07:23'),(116,2,'حدائق القبة','حدائق القبة',1,0,'2026-09-22 20:07:23','2026-09-22 20:07:23'),(117,2,'الزمالك','الزمالك',1,0,'2026-09-22 20:07:24','2026-09-22 20:07:24'),(118,2,'المعصرة','المعصرة',1,0,'2026-09-22 20:07:24','2026-09-22 20:07:24'),(119,2,'باب اللوق','باب اللوق',1,0,'2026-09-22 20:07:24','2026-09-22 20:07:24'),(120,2,'غمرة','غمرة',1,0,'2026-09-22 20:07:24','2026-09-22 20:07:24'),(121,2,'مدينة العبور','مدينة العبور',1,0,'2026-09-22 20:07:24','2026-09-22 20:07:24'),(122,2,'المنيل','المنيل',1,0,'2026-09-22 20:07:25','2026-09-22 20:07:25'),(123,2,'المطرية','المطرية',1,0,'2026-09-22 20:07:35','2026-09-22 20:07:35'),(124,2,'زهراء المعادي','زهراء المعادي',1,0,'2026-09-22 20:07:35','2026-09-22 20:07:35'),(125,2,'سوهاج','سوهاج',1,0,'2026-09-22 20:07:35','2026-09-22 20:07:35'),(126,2,'دار السلام','دار السلام',1,0,'2026-09-22 20:07:35','2026-09-22 20:07:35'),(127,2,'المعادي الجديدة','المعادي الجديدة',1,0,'2026-09-22 20:07:35','2026-09-22 20:07:35'),(128,2,'عزبة النخل','عزبة النخل',1,0,'2026-09-22 20:07:36','2026-09-22 20:07:36'),(129,2,'المقطم','المقطم',1,0,'2026-09-22 20:07:36','2026-09-22 20:07:36'),(130,2,'جسر السويس','جسر السويس',1,0,'2026-09-22 20:07:36','2026-09-22 20:07:36');
/*!40000 ALTER TABLE `cities` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `areas` WRITE;
/*!40000 ALTER TABLE `areas` DISABLE KEYS */;
INSERT INTO `areas` VALUES (1,1,'Alexandria Center','الإسكندرية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(2,2,'Borg El Arab Center','برج العرب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(3,3,'Abu Qir Center','أبو قير',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(4,4,'Agami Center','العجمي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(5,5,'Sidi Bishr Center','سيدي بشر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(6,6,'Cairo Center','القاهرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(7,7,'New Cairo Center','القاهرة الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(8,8,'Heliopolis Center','مصر الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(9,9,'Nasr City Center','مدينة نصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(10,10,'Maadi Center','المعادي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(11,11,'Helwan Center','حلوان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(12,12,'Shubra Center','شبرا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(13,13,'Badr City Center','مدينة بدر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(14,14,'Shorouk City Center','مدينة الشروق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(15,15,'Madinaty Center','مدينتي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(16,16,'Giza Center','الجيزة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(17,17,'6th of October City Center','مدينة 6 أكتوبر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(18,18,'Sheikh Zayed City Center','مدينة الشيخ زايد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(19,19,'Haram Center','الهرم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(20,20,'Faisal Center','فيصل',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(21,21,'Dokki Center','الدقي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(22,22,'Mohandessin Center','المهندسين',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(23,23,'Imbaba Center','إمبابة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(24,24,'Port Said Center','بورسعيد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(25,25,'Port Fouad Center','بور فؤاد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(26,26,'Suez Center','السويس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(27,27,'Ain Sukhna Center','العين السخنة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(28,28,'Ismailia Center','الإسماعيلية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(29,29,'Fayid Center','فايد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(30,30,'El Qantara Center','القنطرة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(31,31,'Mansoura Center','المنصورة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(32,32,'Talkha Center','طلخا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(33,33,'Mit Ghamr Center','ميت غمر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(34,34,'Dekernes Center','دكرنس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(35,35,'Gamasa Center','جمصة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(36,36,'Zagazig Center','الزقازيق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(37,37,'10th of Ramadan Center','العاشر من رمضان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(38,38,'Bilbeis Center','بلبيس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(39,39,'Minya El Qamh Center','منيا القمح',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(40,40,'Faqous Center','فاقوس',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(41,41,'Tanta Center','طنطا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(42,42,'Mahalla al-Kubra Center','المحلة الكبرى',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(43,43,'Zefta Center','زفتى',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(44,44,'Kafr El-Zayat Center','كفر الزيات',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(45,45,'Kafr El-Sheikh Center','كفر الشيخ',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(46,46,'Desouk Center','دسوق',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(47,47,'Baltim Center','بلطيم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(48,48,'Shibin El Kom Center','شبين الكوم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(49,49,'Menouf Center','منوف',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(50,50,'Ashmoun Center','أشمون',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(51,51,'Quwaysna Center','قويسنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(52,52,'Damanhur Center','دمنهور',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(53,53,'Kafr El-Dawwar Center','كفر الدوار',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(54,54,'Edko Center','إدكو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(55,55,'Rashid Center','رشيد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(56,56,'Damietta Center','دمياط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(57,57,'Ras El Bar Center','رأس البر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(58,58,'New Damietta Center','دمياط الجديدة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(59,59,'Banha Center','بنها',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(60,60,'Shubra El-Kheima Center','شبرا الخيمة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(61,61,'Obour City Center','مدينة العبور',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(62,62,'Qalyub Center','قليوب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(63,63,'Faiyum Center','الفيوم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(64,64,'Tamiya Center','طامية',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(65,65,'Itsa Center','إطسا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(66,66,'Beni Suef Center','بني سويف',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(67,67,'Biba Center','ببا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(68,68,'Nasser Center','ناصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(69,69,'Minya Center','المنيا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(70,70,'Mallawi Center','ملوي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(71,71,'Maghagha Center','مغاغة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(72,72,'Beni Mazar Center','بني مزار',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(73,73,'Asyut Center','أسيوط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(74,74,'Dairut Center','ديروط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(75,75,'Manfalut Center','منفلوط',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(76,76,'Sohag Center','سوهاج',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(77,77,'Akhmim Center','أخميم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(78,78,'Tahta Center','طهطا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(79,79,'Girga Center','جرجا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(80,80,'Qena Center','قنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(81,81,'Nag Hammadi Center','نجع حمادي',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(82,82,'Qus Center','قوص',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(83,83,'Luxor Center','الأقصر',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(84,84,'Esna Center','إسنا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(85,85,'Aswan Center','أسوان',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(86,86,'Kom Ombo Center','كوم أمبو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(87,87,'Edfu Center','إدفو',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(88,88,'Hurghada Center','الغردقة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(89,89,'Safaga Center','سفاجا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(90,90,'Marsa Alam Center','مرسى علم',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(91,91,'El Gouna Center','الجونة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(92,92,'Sharm El-Sheikh Center','شرم الشيخ',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(93,93,'Dahab Center','دهب',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(94,94,'Nuweiba Center','نويبع',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(95,95,'Taba Center','طابا',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(96,96,'Arish Center','العريش',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(97,97,'Sheikh Zuweid Center','الشيخ زويد',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(98,98,'Marsa Matrouh Center','مرسى مطروح',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(99,99,'Siwa Center','سيوة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(100,100,'El Alamein Center','العلمين',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(101,101,'Kharga Center','الخارجة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(102,102,'Dakhla Center','الداخلة',1,0,'2026-01-17 00:07:56','2026-01-17 00:07:56'),(103,110,'الخانكة','الخانكة',1,0,'2026-08-24 06:56:01','2026-08-24 06:56:01'),(104,105,'القناطر الخيرية','القناطر الخيرية',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(105,107,'طوخ','طوخ',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(106,111,'قها','قها',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(107,104,'الخصوص','الخصوص',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(108,112,'ابو زعبل','ابو زعبل',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(109,103,'شبين القناطر','شبين القناطر',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(110,108,'كفر شكر','كفر شكر',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02'),(111,109,'مسطرد','مسطرد',1,0,'2026-08-24 06:56:02','2026-08-24 06:56:02');
/*!40000 ALTER TABLE `areas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

