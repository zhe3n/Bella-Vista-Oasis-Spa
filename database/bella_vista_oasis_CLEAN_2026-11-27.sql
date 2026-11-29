-- ============================================================
-- BELLA VISTA OASIS - CLEAN DATABASE SCHEMA
-- Version: 2026-11-27 (Clean rebuild with all fixes applied)
-- Compatible: MariaDB 10.11+, MySQL 8.0+
-- Import into EMPTY database: bella_vista_oasis (utf8mb4_unicode_ci)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bella_vista_oasis`
-- CREATE DATABASE IF NOT EXISTS `bella_vista_oasis` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `bella_vista_oasis`;

-- ============================================================
-- CORE ADMIN TABLES
-- ============================================================

CREATE TABLE `administrators` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'Administrator',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `administrators` (`id`, `full_name`, `email`, `password`, `role`, `status`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Wellness Director', 'director.wellness@bellavista-oasis.com', '$2y$12$nM2pr3FGXIsZq4Xbfx9HQOMb9C9nsYBdyftlzTSAsUIadZ30vo2G2', 'Director', 'active', NULL, '2026-11-06 13:50:56', '2026-11-06 13:50:56');

CREATE TABLE `admin_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_admin_created` (`admin_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_preferences` (
  `admin_id` int(11) NOT NULL,
  `pref_key` varchar(60) NOT NULL,
  `pref_value` varchar(255) NOT NULL,
  PRIMARY KEY (`admin_id`,`pref_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_preferences` (`admin_id`, `pref_key`, `pref_value`) VALUES
(1, 'alert_dispatch', '1'),
(1, 'alert_reconciliation', '1'),
(1, 'alert_sanitation', '1'),
(1, 'alert_vip', '1'),
(1, 'density', 'comfortable'),
(1, 'idle_minutes', '0'),
(1, 'two_factor', '0');

CREATE TABLE `admin_profiles` (
  `admin_id` int(11) NOT NULL,
  `designation` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `extension` varchar(10) DEFAULT NULL,
  `languages` varchar(255) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_profiles` (`admin_id`, `designation`, `phone`, `extension`, `languages`, `avatar_path`, `updated_at`) VALUES
(1, NULL, NULL, NULL, 'Spanish,Korean', NULL, '2026-11-19 16:12:25');

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_token` (`token_hash`),
  KEY `fk_reset_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_reset_admin` FOREIGN KEY (`admin_id`) REFERENCES `administrators` (`id`) ON DELETE CASCADE;

-- ============================================================
-- CUSTOMER & AUTHENTICATION TABLES
-- ============================================================

CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `customer_status` varchar(20) NOT NULL DEFAULT 'active',
  `registered_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `preferences` text DEFAULT NULL,
  `special_requests` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `membership_code` varchar(20) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_membership_code` (`membership_code`),
  KEY `idx_customers_email` (`email`),
  KEY `idx_customers_status` (`customer_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `full_name`, `first_name`, `middle_name`, `last_name`, `email`, `phone`, `date_of_birth`, `gender`, `address`, `profile_photo`, `customer_status`, `registered_at`, `notes`, `preferences`, `special_requests`, `updated_at`, `password_hash`, `membership_code`, `last_login_at`) VALUES
(1, 'Sophia Laurent', NULL, NULL, NULL, 'sophia.laurent@example.com', '0917 555 0101', NULL, NULL, NULL, NULL, 'active', '2026-10-26 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000001', NULL),
(2, 'Marcus Vance', NULL, NULL, NULL, 'marcus.vance@example.com', '0917 555 0102', NULL, NULL, NULL, NULL, 'active', '2026-10-29 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000002', NULL),
(3, 'Elena & Rodrigo Sen', NULL, NULL, NULL, 'sen.couple@example.com', '0917 555 0103', NULL, NULL, NULL, NULL, 'active', '2026-10-23 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000003', NULL),
(4, 'Camille Dupont', NULL, NULL, NULL, 'camille.dupont@example.com', '0917 555 0104', NULL, NULL, NULL, NULL, 'active', '2026-10-31 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000004', NULL),
(5, 'Isabelle Cruz', NULL, NULL, NULL, 'isabelle.cruz@example.com', '0917 555 0105', NULL, NULL, NULL, NULL, 'active', '2026-11-02 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000005', NULL),
(6, 'Thomas Reid', NULL, NULL, NULL, 'thomas.reid@example.com', '0917 555 0106', NULL, NULL, NULL, NULL, 'active', '2026-11-03 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000006', NULL),
(7, 'Hana Kobayashi', NULL, NULL, NULL, 'hana.k@example.com', '0917 555 0107', NULL, NULL, NULL, NULL, 'active', '2026-10-18 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000007', NULL),
(8, 'Diego Alvarez', NULL, NULL, NULL, 'diego.alvarez@example.com', '0917 555 0108', NULL, NULL, NULL, NULL, 'active', '2026-11-06 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000008', NULL),
(9, 'Priya Nair', NULL, NULL, NULL, 'priya.nair@example.com', '0917 555 0109', NULL, NULL, NULL, NULL, 'active', '2026-11-05 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000009', NULL),
(10, 'Olivia Bennett', NULL, NULL, NULL, 'olivia.bennett@example.com', '0917 555 0110', NULL, NULL, NULL, NULL, 'active', '2026-11-04 00:00:00', NULL, NULL, NULL, NULL, NULL, 'BV-000010', NULL),
(11, 'TRIGGER_ H4PPY', NULL, NULL, NULL, 'jokertv1225@gmail.com', '0917 555 0108', '2005-05-25', 'Male', 'san pedro', '6539e6e2ded3d600628e1ad562db.png', 'active', '2026-11-14 14:59:44', NULL, NULL, NULL, '2026-11-18 20:52:48', '$2y$12$LpO4sxX13wX7NRZQIJMNDuE2jkr57McEG80BR1XQZhqy1k7MWWoii', 'BV-000011', '2026-11-23 09:51:07');

CREATE TABLE `customer_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `purpose` varchar(12) NOT NULL,
  `selector` varchar(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_tokens_selector` (`selector`),
  KEY `idx_customer_tokens_customer` (`customer_id`,`purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `action` varchar(20) NOT NULL,
  `bucket` char(64) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_customer_rate_limits` (`action`,`bucket`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `last_attempt` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email_ip` (`email`,`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gift_certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `gift_certificates` (`id`, `code`, `recipient_name`, `amount`, `expiry_date`) VALUES
(1, 'BVO-GIFT0001', 'Olivia Bennett', 5000.00, '2027-05-06'),
(2, 'BVO-GIFT0002', 'Priya Nair', 2500.00, '2027-02-05');

-- ============================================================
-- SERVICES & ROOMS TABLES
-- ============================================================

CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `service_name` varchar(150) NOT NULL,
  `room_code` varchar(4) NOT NULL,
  `description` text DEFAULT NULL,
  `duration` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `base_capacity` smallint(6) NOT NULL DEFAULT 1,
  `max_capacity` smallint(6) NOT NULL DEFAULT 1,
  `therapist_per_guest` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_room_code` (`room_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `services` (`id`, `service_name`, `room_code`, `description`, `duration`, `price`, `base_capacity`, `max_capacity`, `therapist_per_guest`, `created_at`, `is_featured`) VALUES
(6, 'Swedish Full Body Massage', 'SR', 'Description: A relaxing full-body massage using gentle to moderate pressure to relieve muscle tension, improve circulation, and promote overall relaxation.', 60, 699.00, 1, 1, 0, '2026-11-18 13:53:09', 1),
(7, 'Aromatherapy Massage', 'AR', 'A soothing massage that combines relaxing massage techniques with aromatic essential oils to help reduce stress, calm the mind, and refresh the body.', 60, 899.00, 1, 1, 0, '2026-11-18 13:53:39', 0),
(8, 'Hot Stone Massage', 'HS', 'A deeply relaxing massage using warm stones placed on selected areas of the body to help ease muscle stiffness, release tension, and encourage relaxation.', 90, 999.00, 1, 1, 0, '2026-11-18 13:54:16', 0),
(9, 'Couples Relaxation Massage', 'CR', 'A relaxing spa experience designed for couples, allowing two guests to enjoy a soothing massage together in a comfortable and private room.', 60, 1398.00, 2, 2, 1, '2026-11-18 13:54:43', 1),
(10, 'Family Spa Relaxation Package', 'FR', 'A group relaxation package perfect for families and friends. Enjoy a comfortable spa experience together, with additional charges for guests beyond the included base capacity.', 90, 2499.00, 4, 6, 1, '2026-11-18 13:55:39', 1),
(11, 'Foot Reflexology', 'FRX', 'A relaxing foot treatment that applies focused pressure to specific areas of the feet to help relieve tiredness, reduce tension, and provide a refreshing experience.', 45, 499.00, 1, 2, 1, '2026-11-18 13:56:09', 0);

CREATE TABLE `service_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `addon_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `commissionable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `service_addons` (`id`, `addon_name`, `description`, `price`, `sort_order`, `commissionable`, `is_active`, `created_at`) VALUES
(1, 'Aromatherapy Essential Oil', 'Relaxing essential oils to enhance the massage experience.', 150.00, 10, 1, 1, '2026-11-18 23:38:20'),
(2, 'Hot Herbal Compress', 'Warm herbal compress to soothe tired muscles.', 180.00, 10, 1, 1, '2026-11-18 23:39:03'),
(3, 'Foot Scrub Treatment', 'Exfoliating foot scrub for smoother, refreshed feet.', 120.00, 10, 1, 1, '2026-11-18 23:39:25'),
(4, 'Cooling Eye Mask', 'Refreshing eye mask to ease eye fatigue.', 80.00, 10, 1, 1, '2026-11-18 23:40:25'),
(5, 'Head and Scalp Massage', 'Extra scalp massage to relieve tension.', 150.00, 10, 1, 1, '2026-11-18 23:40:42'),
(6, 'Back Scrub', 'Exfoliating treatment focused on the back.', 180.00, 10, 1, 1, '2026-11-18 23:41:20'),
(7, 'Milk and Honey Treatment', 'Nourishing skin treatment with a soothing milk-and-honey blend.', 220.00, 10, 1, 1, '2026-11-18 23:41:37'),
(8, 'Premium Massage Oil', 'Upgrade to premium massage oil.', 100.00, 10, 1, 1, '2026-11-18 23:41:56');

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(150) NOT NULL,
  `room_type` varchar(100) DEFAULT NULL,
  `room_status` varchar(30) DEFAULT 'available',
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_name` (`room_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rooms` (`id`, `room_name`, `room_type`, `room_status`, `description`) VALUES
(11, 'SR-1', 'Single Treatment Room', 'available', 'A peaceful private treatment room designed for individual guests seeking a relaxing and comfortable spa experience.'),
(12, 'SR-2', 'Single Treatment Room', 'available', 'A peaceful private treatment room designed for individual guests seeking a relaxing and comfortable spa experience.'),
(13, 'SR-3', 'Single Treatment Room', 'available', 'A peaceful private treatment room designed for individual guests seeking a relaxing and comfortable spa experience.'),
(14, 'CR-1', 'Couples Suite', 'available', 'A spacious and intimate spa suite designed for two guests to enjoy a relaxing massage experience together.'),
(15, 'CR-2', 'Couples Suite', 'available', 'A spacious and intimate spa suite designed for two guests to enjoy a relaxing massage experience together.'),
(16, 'FL-1', 'Barkada / Family Spa Lounge', 'available', 'A spacious family spa room ideal for groups who want to enjoy a shared relaxation experience in one comfortable space.'),
(17, 'FL-2', 'Barkada / Family Spa Lounge', 'available', 'A spacious family spa room ideal for groups who want to enjoy a shared relaxation experience in one comfortable space.');

CREATE TABLE `room_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `amenities` varchar(500) DEFAULT NULL,
  `maximum_capacity` smallint(6) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room_details_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `room_details` (`id`, `room_id`, `amenities`, `maximum_capacity`, `image_path`) VALUES
(11, 11, 'Massage bed, Air conditioning, Soft ambient lighting, Towel set, Essential oil diffuser', 1, 'room_sr1.jpg'),
(12, 12, 'Massage bed, Air conditioning, Soft ambient lighting, Towel set, Essential oil diffuser', 1, 'room_sr2.jpg'),
(13, 13, 'Massage bed, Air conditioning, Soft ambient lighting, Towel set, Essential oil diffuser', 1, 'room_sr3.jpg'),
(14, 14, 'Two massage beds, Private bathroom, Air conditioning, Mood lighting, Towels and robes', 2, 'room_cr1.jpg'),
(15, 15, 'Two massage beds, Private bathroom, Air conditioning, Mood lighting, Towels and robes', 2, 'room_cr2.jpg'),
(16, 16, 'Four Massage Beds, Spacious Lounge Area, Private Bathroom, Air Conditioning, Soft Ambient Lighting, Towels and Robes, Entertainment System, Essential Oil Diffuser.', 6, 'room_fl1.jpg'),
(17, 17, 'Four Massage Beds, Spacious Lounge Area, Private Bathroom, Air Conditioning, Soft Ambient Lighting, Towels and Robes, Entertainment System, Essential Oil Diffuser.', 6, 'room_fl2.jpg');

CREATE TABLE `room_climate_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `temperature` decimal(4,1) NOT NULL,
  `humidity` decimal(4,1) NOT NULL,
  `condition_notes` varchar(500) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `recorded_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_climate_room_time` (`room_id`,`recorded_at`),
  KEY `fk_climate_admin` (`recorded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `room_climate_logs`
  ADD CONSTRAINT `fk_climate_admin` FOREIGN KEY (`recorded_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_climate_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

CREATE TABLE `room_maintenance_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `maintenance_title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `maintenance_status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `scheduled_date` date NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_maint_room` (`room_id`,`scheduled_date`),
  KEY `fk_maint_admin` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `room_maintenance_logs`
  ADD CONSTRAINT `fk_maint_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_maint_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

CREATE TABLE `room_pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `rate_type` varchar(30) NOT NULL DEFAULT 'per_session',
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `room_pricing`
  ADD CONSTRAINT `fk_room_pricing_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

-- ============================================================
-- APPOINTMENTS & BOOKING TABLES
-- ============================================================

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `therapist_id` int(11) DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `appointment_status` varchar(30) DEFAULT 'pending',
  `payment_status` varchar(30) DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL,
  `guest_count` int(11) NOT NULL DEFAULT 1,
  `extra_person_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `downpayment_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `health_conditions` text DEFAULT NULL,
  `health_injuries` text DEFAULT NULL,
  `is_pregnant` tinyint(1) NOT NULL DEFAULT 0,
  `cancelled_at` datetime DEFAULT NULL,
  `cancellation_forfeited` tinyint(1) NOT NULL DEFAULT 0,
  `membership_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_choice` enum('downpayment','full_payment','pay_at_spa') DEFAULT NULL,
  `payment_choice_at` datetime DEFAULT NULL,
  `therapists_required` tinyint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appt_date_room` (`appointment_date`,`room_id`),
  KEY `idx_appt_therapist` (`therapist_id`,`appointment_date`),
  KEY `idx_appt_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Core appointment data (completed/paid appointments for loyalty points)
-- Service IDs: 6=Swedish, 7=Aromatherapy, 8=Hot Stone, 9=Couples, 10=Family, 11=Foot Reflexology
-- Room IDs: 11=SR-1, 12=SR-2, 13=SR-3, 14=CR-1, 15=CR-2, 16=FL-1, 17=FL-2
INSERT INTO `appointments` (`id`, `customer_id`, `service_id`, `room_id`, `therapist_id`, `appointment_date`, `start_time`, `end_time`, `appointment_status`, `payment_status`, `total_amount`, `guest_count`, `extra_person_fee`, `downpayment_amount`, `health_conditions`, `health_injuries`, `is_pregnant`, `cancelled_at`, `cancellation_forfeited`, `membership_discount`, `payment_choice`, `payment_choice_at`, `therapists_required`) VALUES
(1, 1, 6, 11, 1, '2026-11-06', '13:00:00', '14:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(2, 2, 9, 14, 2, '2026-11-07', '14:30:00', '15:30:00', 'completed', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(3, 3, 10, 16, 3, '2026-11-08', '15:00:00', '16:30:00', 'completed', 'paid', 4000.00, 4, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 4),
(4, 4, 6, 12, 4, '2026-11-09', '16:00:00', '17:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'Tight neck and shoulders', 0, NULL, 0, 0.00, NULL, NULL, 1),
(5, 5, 10, 17, 5, '2026-11-09', '17:00:00', '18:30:00', 'completed', 'paid', 5500.00, 6, 1500.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 6),
(6, 6, 6, 11, 6, '2026-11-10', '19:00:00', '20:00:00', 'no_show', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(7, 2, 9, 15, 2, '2026-11-10', '13:00:00', '14:00:00', 'completed', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(8, 8, 6, 13, 1, '2026-11-11', '14:30:00', '15:30:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(9, 9, 9, 14, 3, '2026-11-11', '17:30:00', '18:30:00', 'cancelled', 'refunded', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, '2026-11-10 10:00:00', 0, 0.00, NULL, NULL, 2),
(10, 10, 6, 12, NULL, '2026-11-11', '19:00:00', '20:00:00', 'cancelled', 'deposit', 800.00, 1, 0.00, 300.00, 'None', 'None', 0, '2026-11-11 15:00:00', 1, 0.00, NULL, NULL, 1),
(11, 2, 6, 11, 1, '2026-11-12', '13:00:00', '14:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(12, 3, 10, 16, 2, '2026-11-19', '13:00:00', '14:30:00', 'cancelled', 'pending', 4000.00, 4, 0.00, 1000.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 4),
(13, 4, 9, 14, 3, '2026-11-12', '14:30:00', '15:30:00', 'no_show', 'deposit', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(14, 5, 6, 12, 4, '2026-11-12', '16:00:00', '17:00:00', 'no_show', 'paid', 800.00, 1, 0.00, 0.00, 'Pregnant, second trimester', 'None', 1, NULL, 0, 0.00, NULL, NULL, 1),
(15, 6, 10, 17, NULL, '2026-11-12', '17:00:00', '18:30:00', 'cancelled', 'pending', 4750.00, 5, 750.00, 0.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 5),
(16, 7, 6, 13, NULL, '2026-11-12', '19:00:00', '20:00:00', 'cancelled', 'pending', 800.00, 1, 0.00, 0.00, 'High blood pressure', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 1),
(17, 8, 9, 15, 5, '2026-11-12', '17:30:00', '18:30:00', 'no_show', 'deposit', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(18, 9, 6, 11, 1, '2026-11-13', '13:00:00', '14:00:00', 'no_show', 'deposit', 800.00, 1, 0.00, 200.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(19, 10, 9, 14, 2, '2026-11-13', '14:30:00', '15:30:00', 'no_show', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(20, 1, 10, 16, 3, '2026-11-13', '17:00:00', '18:30:00', 'cancelled', 'pending', 4000.00, 4, 0.00, 0.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 4),
(21, 3, 6, 12, NULL, '2026-11-13', '16:00:00', '17:00:00', 'cancelled', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'Right shoulder strain', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 1),
(22, 4, 10, 17, 4, '2026-11-14', '15:00:00', '16:30:00', 'completed', 'deposit', 5500.00, 6, 1500.00, 1500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 6),
(23, 2, 6, 13, 6, '2026-11-14', '19:00:00', '20:00:00', 'completed', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1);

CREATE TABLE `appointment_charges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `charge_type` varchar(10) NOT NULL DEFAULT 'addon',
  `addon_id` int(11) DEFAULT NULL,
  `label` varchar(120) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `therapist_id` int(11) DEFAULT NULL,
  `commission_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `added_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_charges_appt` (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_checkins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `checkin_token_hash` char(64) DEFAULT NULL,
  `token_expires_at` datetime DEFAULT NULL,
  `verification_status` enum('pending','verified','invalid','expired','not_used') NOT NULL DEFAULT 'pending',
  `verified_at` datetime DEFAULT NULL,
  `checkin_method` enum('qr','manual') NOT NULL DEFAULT 'qr',
  `checkin_status` enum('pending','checked_in') NOT NULL DEFAULT 'pending',
  `checked_in_at` datetime DEFAULT NULL,
  `checked_in_by` int(11) DEFAULT NULL,
  `checked_in_flag` tinyint(1) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_checkin_token` (`checkin_token_hash`),
  UNIQUE KEY `uq_checkin_once` (`appointment_id`,`checked_in_flag`),
  KEY `idx_checkin_when` (`checked_in_at`),
  KEY `fk_checkin_by` (`checked_in_by`),
  KEY `fk_checkin_creator` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `appointment_checkins`
  ADD CONSTRAINT `fk_checkin_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_checkin_by` FOREIGN KEY (`checked_in_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_checkin_creator` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

CREATE TABLE `appointment_waivers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `waiver_version` varchar(20) NOT NULL,
  `consent_status` varchar(20) NOT NULL DEFAULT 'accepted',
  `accepted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_waiver_appt` (`appointment_id`),
  KEY `idx_waiver_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `appointment_waivers`
  ADD CONSTRAINT `fk_waiver_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

-- ============================================================
-- THERAPIST TABLES
-- ============================================================

CREATE TABLE `therapists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `availability_status` varchar(30) DEFAULT 'available',
  `first_name` varchar(80) DEFAULT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(300) DEFAULT NULL,
  `profile_photo` varchar(120) DEFAULT NULL,
  `years_experience` smallint(6) DEFAULT NULL,
  `certifications` varchar(500) DEFAULT NULL,
  `employment_date` date DEFAULT NULL,
  `employment_type` varchar(20) DEFAULT NULL,
  `employment_status` varchar(20) NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_therapists_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `therapists` (`id`, `full_name`, `specialization`, `availability_status`, `first_name`, `middle_name`, `last_name`, `email`, `phone`, `address`, `profile_photo`, `years_experience`, `certifications`, `employment_date`, `employment_type`, `employment_status`) VALUES
(1, 'Maria Santos', 'Aromatherapy & Swedish', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(2, 'Jerome Reyes', 'Deep Tissue & Sports', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(3, 'Liza Mercado', 'Hot Stone & Reflexology', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(4, 'Carlo Dizon', 'Swedish & Thai Massage', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(5, 'Aya Tanaka', 'Prenatal & Shiatsu', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(6, 'Nico Villanueva', 'Deep Tissue', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active');

CREATE TABLE `therapist_shifts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `therapist_id` int(11) NOT NULL,
  `day_of_week` tinyint(4) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shift_day` (`therapist_id`,`day_of_week`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `therapist_shifts`
  ADD CONSTRAINT `fk_shift_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

CREATE TABLE `therapist_leaves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `therapist_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `reason` varchar(300) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_leave_therapist` (`therapist_id`,`start_date`),
  KEY `fk_leave_admin` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `therapist_leaves`
  ADD CONSTRAINT `fk_leave_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_leave_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

CREATE TABLE `therapist_capacity` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `therapist_id` int(11) NOT NULL,
  `maximum_sessions` smallint(6) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_capacity_therapist` (`therapist_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `therapist_capacity`
  ADD CONSTRAINT `fk_capacity_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

CREATE TABLE `therapist_assignment_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `previous_therapist_id` int(11) DEFAULT NULL,
  `new_therapist_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `notes` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_log_appointment` (`appointment_id`),
  KEY `fk_log_admin` (`assigned_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `therapist_assignment_logs`
  ADD CONSTRAINT `fk_log_admin` FOREIGN KEY (`assigned_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_log_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

-- ============================================================
-- MULTI-THERAPIST SUPPORT (appointment_therapists)
-- ============================================================

CREATE TABLE `appointment_therapists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `guest_no` tinyint unsigned NOT NULL,
  `therapist_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_apt_guest` (`appointment_id`,`guest_no`),
  UNIQUE KEY `uq_apt_therapist` (`appointment_id`,`therapist_id`),
  KEY `idx_apt_therapist` (`therapist_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `appointment_therapists`
  ADD CONSTRAINT `fk_apt_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_apt_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

-- ============================================================
-- CHECK-IN & OPERATIONAL TABLES
-- ============================================================

CREATE TABLE `blocked_dates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `blocked_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blocked_date` (`blocked_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `blocked_dates` (`id`, `blocked_date`, `reason`, `created_at`) VALUES
(1, '2026-12-25', 'Christmas Day', '2026-11-12 04:11:23');

CREATE TABLE `checkin_activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) DEFAULT NULL,
  `activity_type` varchar(40) NOT NULL,
  `activity_details` varchar(500) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checkin_log_created` (`created_at`),
  KEY `idx_checkin_log_appt` (`appointment_id`),
  KEY `idx_checkin_log_type` (`activity_type`,`created_at`),
  KEY `fk_checkin_log_admin` (`processed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `checkin_activity_logs`
  ADD CONSTRAINT `fk_checkin_log_admin` FOREIGN KEY (`processed_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_checkin_log_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;

CREATE TABLE `checkin_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `early_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `late_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `allow_pending` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_checkin_settings_admin` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `checkin_settings`
  ADD CONSTRAINT `fk_checkin_settings_admin` FOREIGN KEY (`updated_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

INSERT INTO `checkin_settings` (`id`, `early_minutes`, `late_minutes`, `allow_pending`, `updated_by`, `updated_at`) VALUES
(1, 60, 30, 0, 1, '2026-11-09 09:19:28');

CREATE TABLE `configuration_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `setting_name` varchar(120) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_changed` (`changed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `operational_announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` varchar(30) DEFAULT 'normal',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `operational_announcements` (`id`, `title`, `description`, `priority`) VALUES
(1, 'Mandatory 30-min Cleaning Gap', 'A 30-minute cleaning gap is blocked after every session before the same room can be booked again.', 'high'),
(2, 'Arrive 15 Minutes Early', 'Guests must arrive 15 minutes before their schedule. Late arrivals get a shortened session so later bookings stay on time.', 'normal'),
(3, 'Cancellation Policy', 'Cancel or reschedule at least 6 hours before the appointment. Late cancellation forfeits any downpayment.', 'high'),
(4, 'Therapist Hygiene Standard', 'Fresh uniform, sanitized hands and prepared oils before every session.', 'normal');

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `climate_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `minimum_temperature` decimal(4,1) NOT NULL DEFAULT 22.0,
  `maximum_temperature` decimal(4,1) NOT NULL DEFAULT 26.0,
  `minimum_humidity` decimal(4,1) NOT NULL DEFAULT 40.0,
  `maximum_humidity` decimal(4,1) NOT NULL DEFAULT 60.0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `climate_settings` (`id`, `minimum_temperature`, `maximum_temperature`, `minimum_humidity`, `maximum_humidity`, `updated_at`) VALUES
(1, 22.0, 26.0, 40.0, 60.0, '2026-11-18 13:49:39');

-- ============================================================
-- SPA CONFIGURATION & HOURS
-- ============================================================

CREATE TABLE `spa_configuration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `spa_configuration` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'cleaning_gap_enabled', '1', '2026-11-12 08:00:00'),
(2, 'cleaning_gap_minutes', '30', '2026-11-12 08:00:00'),
(3, 'cancellation_notice_hours', '6', '2026-11-12 08:00:00'),
(4, 'hvac_automation', '1', '2026-11-12 08:00:00'),
(5, 'housekeeping_standard', '1', '2026-11-12 08:00:00'),
(6, 'housekeeping_note', 'Surfaces sanitized, linens replaced and oils restocked before the next guest.', '2026-11-12 08:00:00'),
(7, 'cleaning_verification', '1', '2026-11-12 08:00:00'),
(8, 'equipment_readiness', '1', '2026-11-12 08:00:00'),
(9, 'block_maintenance_rooms', '1', '2026-11-12 08:00:00'),
(10, 'arrival_minutes_before', '15', '2026-11-12 08:00:00'),
(11, 'extra_person_fee', '750', '2026-11-12 08:00:00'),
(12, 'family_base_pax', '4', '2026-11-12 08:00:00'),
(13, 'family_max_pax', '6', '2026-11-12 08:00:00'),
(14, 'contact_phone', '+63 917 583 6248', '2026-11-20 19:10:58'),
(15, 'contact_email', 'concierge@bellavista-oasis.com', '2026-11-14 09:01:22'),
(16, 'address_line1', 'Oasis Promenade, Level 4', '2026-11-14 09:01:22'),
(17, 'address_line2', 'Grand Atrium Gardens, Sanctuary Wing', '2026-11-14 09:01:22'),
(18, 'address_line3', 'Metro Manila, Philippines', '2026-11-14 09:01:22'),
(19, 'parking_note', 'Complimentary underground valet parking at Garden Portico Entrance B.', '2026-11-14 09:01:22'),
(20, 'addon_commission_percent', '15', '2026-11-15 21:10:35'),
(21, 'advance_deposit_percent', '20', '2026-11-15 21:10:35'),
(22, 'payment_gcash_name', 'RE***E C.', '2026-11-21 23:49:18'),
(23, 'payment_gcash_number', '09750630957', '2026-11-21 23:47:24'),
(24, 'payment_maya_name', 'R****E C.', '2026-11-22 00:00:52'),
(25, 'payment_maya_number', '09641733901', '2026-11-21 23:47:24'),
(26, 'payment_bank_name', 'Mari Bank', '2026-11-22 00:00:52'),
(27, 'payment_bank_account_name', 'Regine C.', '2026-11-22 00:00:52'),
(28, 'payment_bank_account_number', '12106077410', '2026-11-22 00:00:52');

CREATE TABLE `spa_operating_hours` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `day_of_week` tinyint(4) NOT NULL COMMENT '1 = Monday ... 7 = Sunday',
  `opening_time` time NOT NULL DEFAULT '13:00:00',
  `closing_time` time NOT NULL DEFAULT '21:00:00',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_day` (`day_of_week`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `spa_operating_hours` (`id`, `day_of_week`, `opening_time`, `closing_time`, `is_open`, `updated_at`) VALUES
(1, 1, '13:00:00', '21:00:00', 1, '2026-11-19 21:16:17'),
(2, 2, '13:00:00', '21:00:00', 1, '2026-11-19 21:16:17'),
(3, 3, '13:00:00', '21:00:00', 1, '2026-11-19 21:16:17'),
(4, 4, '13:00:00', '21:00:00', 1, '2026-11-25 00:00:00'),
(5, 5, '13:00:00', '21:00:00', 1, '2026-11-19 21:16:17'),
(6, 6, '13:00:00', '21:00:00', 1, '2026-11-25 00:00:00'),
(7, 7, '13:00:00', '21:00:00', 1, '2026-11-19 21:16:17');

-- ============================================================
-- LOYALTY & MEMBERSHIP TABLES
-- ============================================================

CREATE TABLE `loyalty_settings` (
  `setting_key` varchar(40) NOT NULL,
  `setting_value` varchar(120) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `loyalty_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('auto_award', '1', '2026-11-09 00:10:22'),
('membership_term_months', '12', '2026-11-09 00:10:22'),
('peso_per_point', '100', '2026-11-09 00:10:22');

CREATE TABLE `loyalty_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_code` varchar(30) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `transaction_type` varchar(20) NOT NULL,
  `points` int(11) NOT NULL,
  `reference_type` varchar(30) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'completed',
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loyalty_code` (`transaction_code`),
  KEY `idx_loyalty_customer` (`customer_id`),
  KEY `idx_loyalty_created` (`created_at`),
  KEY `idx_loyalty_type` (`transaction_type`),
  KEY `idx_loyalty_ref` (`reference_type`,`reference_id`,`transaction_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pre-populated loyalty transactions (completed & paid appointments)
INSERT INTO `loyalty_transactions` (`id`, `transaction_code`, `customer_id`, `transaction_type`, `points`, `reference_type`, `reference_id`, `description`, `notes`, `status`, `processed_by`, `created_at`) VALUES
(1, 'LT-261106-001', 1, 'earned', 12, 'appointment', 1, 'Completed appointment BVO-0001 · Gold 1.5x', NULL, 'completed', NULL, '2026-11-06 14:00:00'),
(2, 'LT-261107-002', 2, 'earned', 22, 'appointment', 2, 'Completed appointment BVO-0002 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-07 15:30:00'),
(3, 'LT-261108-003', 3, 'earned', 80, 'appointment', 3, 'Completed appointment BVO-0003 · Platinum 2x', NULL, 'completed', NULL, '2026-11-08 16:30:00'),
(4, 'LT-261109-004', 4, 'earned', 10, 'appointment', 4, 'Completed appointment BVO-0004 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-09 17:00:00'),
(5, 'LT-261109-005', 5, 'earned', 82, 'appointment', 5, 'Completed appointment BVO-0005 · Gold 1.5x', NULL, 'completed', NULL, '2026-11-09 18:30:00'),
(6, 'LT-261112-011', 2, 'earned', 10, 'appointment', 11, 'Completed appointment BVO-0011 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-12 08:00:00'),
(7, 'LT-261114-011', 11, 'bonus', 500, 'welcome', 11, 'Welcome bonus for new guest profile', NULL, 'completed', NULL, '2026-11-14 06:59:44');

CREATE TABLE `membership_tiers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tier_name` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `minimum_spending` decimal(12,2) NOT NULL DEFAULT 0.00,
  `minimum_points` int(11) NOT NULL DEFAULT 0,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `points_multiplier` decimal(4,2) NOT NULL DEFAULT 1.00,
  `tier_color` varchar(9) NOT NULL DEFAULT '#C4B58D',
  `benefits` text DEFAULT NULL,
  `privileges` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tier_name` (`tier_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `membership_tiers` (`id`, `tier_name`, `description`, `minimum_spending`, `minimum_points`, `discount_percentage`, `points_multiplier`, `tier_color`, `benefits`, `privileges`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Bronze', 'Entry membership for returning guests.', 0.00, 0, 3.00, 1.00, '#B08968', 'Member-only promotions\nBirthday greeting', 'Standard booking', 1, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(2, 'Silver', 'For guests who visit regularly.', 5000.00, 0, 5.00, 1.25, '#A3AA91', 'Treatment discount\n1.25x loyalty points\nBirthday add-on', 'Priority booking', 2, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(3, 'Gold', 'For loyal guests with frequent treatments.', 15000.00, 0, 10.00, 1.50, '#C4B58D', 'Treatment discount\n1.5x loyalty points\nBirthday treatment upgrade\nExclusive promotions', 'Priority booking\nComplimentary welcome drink', 3, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(4, 'Platinum', 'Top tier for our most valued guests.', 30000.00, 0, 15.00, 2.00, '#173D30', 'Treatment discount\n2x loyalty points\nBirthday treatment\nExclusive promotions\nWellness upgrade', 'Priority booking\nPrivate suite preference\nDedicated concierge', 4, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22');

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `membership_type` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `membership_status` varchar(30) DEFAULT 'active',
  `tier_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_memberships_customer` (`customer_id`),
  KEY `idx_memberships_tier` (`tier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `memberships` (`id`, `customer_id`, `membership_type`, `start_date`, `expiry_date`, `membership_status`, `tier_id`) VALUES
(1, 1, 'Gold', '2026-07-10', '2027-07-10', 'active', 3),
(2, 2, 'Silver', '2026-09-08', '2027-09-08', 'active', 2),
(3, 3, 'Platinum', '2026-04-21', '2027-04-21', 'active', 4),
(4, 4, 'Silver', '2026-08-09', '2027-08-09', 'active', 2),
(5, 5, 'Gold', '2026-10-08', '2027-10-08', 'active', 3);

CREATE TABLE `membership_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `previous_tier_id` int(11) DEFAULT NULL,
  `new_tier_id` int(11) DEFAULT NULL,
  `change_type` varchar(20) NOT NULL DEFAULT 'change',
  `changed_by` int(11) DEFAULT NULL,
  `change_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mhist_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rewards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reward_name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `reward_image` varchar(80) DEFAULT NULL,
  `reward_category` varchar(40) NOT NULL DEFAULT 'Add-on',
  `required_points` int(11) NOT NULL,
  `available_quantity` int(11) DEFAULT NULL,
  `redeemed_count` int(11) NOT NULL DEFAULT 0,
  `maximum_per_member` int(11) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `minimum_tier_id` int(11) DEFAULT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reward_name` (`reward_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rewards` (`id`, `reward_name`, `description`, `reward_image`, `reward_category`, `required_points`, `available_quantity`, `redeemed_count`, `maximum_per_member`, `valid_from`, `valid_until`, `minimum_tier_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Spa Treatment Discount', 'Enjoy ₱200 off your next eligible spa treatment.', NULL, 'Discount', 200, 12, 0, 1, '2026-11-09', '2026-12-09', NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:32:31'),
(2, 'Signature Treatment Discount', 'Discount on a signature treatment.', NULL, 'Discount', 250, NULL, 0, 2, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(3, 'Complimentary Wellness Upgrade', 'Upgrade your session to the next wellness tier.', NULL, 'Upgrade', 400, NULL, 0, 1, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(4, 'Exclusive Spa Experience', 'A private curated spa experience.', NULL, 'Experience', 800, 20, 0, 1, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22');

-- reward_tiers: NO RESTRICTIONS by default (empty = all tiers can redeem)
CREATE TABLE `reward_tiers` (
  `reward_id` int(11) NOT NULL,
  `tier_id` int(11) NOT NULL,
  PRIMARY KEY (`reward_id`,`tier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reward_redemptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `points_used` int(11) NOT NULL,
  `redemption_reference` varchar(30) NOT NULL,
  `request_token` varchar(64) DEFAULT NULL,
  `redemption_status` varchar(12) NOT NULL DEFAULT 'completed',
  `transaction_id` int(11) DEFAULT NULL,
  `redeemed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_redemption_ref` (`redemption_reference`),
  UNIQUE KEY `uq_redemption_token` (`request_token`),
  KEY `idx_redemption_customer` (`customer_id`),
  KEY `idx_redemption_reward` (`reward_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PAYMENTS & BILLING TABLES
-- ============================================================

CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(40) DEFAULT NULL,
  `payment_status` varchar(20) NOT NULL DEFAULT 'paid',
  `payment_date` datetime DEFAULT NULL,
  `invoice_number` varchar(30) DEFAULT NULL,
  `transaction_reference` varchar(40) DEFAULT NULL,
  `external_reference` varchar(60) DEFAULT NULL,
  `reference_key` varchar(60) DEFAULT NULL COMMENT 'normalised customer reference, unique',
  `transaction_type` varchar(20) NOT NULL DEFAULT 'payment',
  `payment_type` enum('downpayment','full_payment','balance') DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL COMMENT 'appointment total at submission',
  `expected_amount` decimal(10,2) DEFAULT NULL COMMENT 'amount the system required',
  `remaining_balance` decimal(10,2) DEFAULT NULL COMMENT 'balance left after approval',
  `screenshot_path` varchar(255) DEFAULT NULL,
  `verification_status` enum('pending_verification','approved','rejected') DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `resubmit_count` int(11) NOT NULL DEFAULT 0,
  `resubmission_of` int(11) DEFAULT NULL COMMENT 'earlier rejected payment this one replaces',
  `balance_before` decimal(10,2) DEFAULT NULL COMMENT 'outstanding balance before this payment was applied',
  `balance_after` decimal(10,2) DEFAULT NULL COMMENT 'outstanding balance after this payment was applied',
  `idempotency_key` varchar(64) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_invoice` (`invoice_number`),
  UNIQUE KEY `uq_payments_idem` (`idempotency_key`),
  UNIQUE KEY `uq_payments_refkey` (`reference_key`),
  KEY `idx_payments_appt` (`appointment_id`),
  KEY `ix_payments_date` (`payment_date`),
  KEY `ix_payments_verif` (`verification_status`,`submitted_at`),
  KEY `ix_payments_customer` (`customer_id`),
  KEY `ix_payments_verified_by` (`verified_by`),
  KEY `ix_payments_resub` (`resubmission_of`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Core payments for completed appointments
INSERT INTO `payments` (`id`, `appointment_id`, `customer_id`, `amount`, `payment_method`, `payment_status`, `payment_date`, `invoice_number`, `transaction_reference`, `external_reference`, `reference_key`, `transaction_type`, `payment_type`, `total_amount`, `expected_amount`, `remaining_balance`, `screenshot_path`, `verification_status`, `rejection_reason`, `verified_by`, `verified_at`, `submitted_at`, `resubmit_count`, `resubmission_of`, `balance_before`, `balance_after`, `idempotency_key`, `processed_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 800.00, 'GCash', 'paid', '2026-11-06 13:00:00', 'BVO-INV-0001', 'TXN-LEGACY-000001', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(2, 2, 2, 1800.00, 'GCash', 'paid', '2026-11-07 14:30:00', 'BVO-INV-0002', 'TXN-LEGACY-000002', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(3, 3, 3, 4000.00, 'Cash', 'paid', '2026-11-08 15:00:00', 'BVO-INV-0003', 'TXN-LEGACY-000003', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(4, 4, 4, 800.00, 'GCash', 'paid', '2026-11-09 16:00:00', 'BVO-INV-0004', 'TXN-LEGACY-000004', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(5, 5, 5, 5500.00, 'GCash', 'paid', '2026-11-09 17:00:00', 'BVO-INV-0005', 'TXN-LEGACY-000005', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(6, 7, 2, 1800.00, 'Cash', 'paid', '2026-11-10 13:00:00', 'BVO-INV-0006', 'TXN-LEGACY-000006', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(7, 8, 8, 800.00, 'GCash', 'paid', '2026-11-11 14:30:00', 'BVO-INV-0007', 'TXN-LEGACY-000007', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(8, 11, 2, 800.00, 'Cash', 'paid', '2026-11-12 13:00:00', 'BVO-INV-0010', 'TXN-LEGACY-000010', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49');

CREATE TABLE `payment_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `action` varchar(10) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), 
  KEY `ix_audit_payment` (`payment_id`),
  KEY `ix_audit_appt` (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- INDEXES FOR ALL TABLES
-- ============================================================

-- Already defined inline above, but ensuring all FK indexes exist:

ALTER TABLE `appointment_checkins` ADD CONSTRAINT `fk_checkin_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;
ALTER TABLE `appointment_checkins` ADD CONSTRAINT `fk_checkin_by` FOREIGN KEY (`checked_in_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `appointment_checkins` ADD CONSTRAINT `fk_checkin_creator` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

ALTER TABLE `appointment_waivers` ADD CONSTRAINT `fk_waiver_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

ALTER TABLE `checkin_activity_logs` ADD CONSTRAINT `fk_checkin_log_admin` FOREIGN KEY (`processed_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `checkin_activity_logs` ADD CONSTRAINT `fk_checkin_log_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;

ALTER TABLE `checkin_settings` ADD CONSTRAINT `fk_checkin_settings_admin` FOREIGN KEY (`updated_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

ALTER TABLE `room_climate_logs` ADD CONSTRAINT `fk_climate_admin` FOREIGN KEY (`recorded_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `room_climate_logs` ADD CONSTRAINT `fk_climate_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_details` ADD CONSTRAINT `fk_room_details_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_maintenance_logs` ADD CONSTRAINT `fk_maint_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `room_maintenance_logs` ADD CONSTRAINT `fk_maint_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

ALTER TABLE `room_pricing` ADD CONSTRAINT `fk_room_pricing_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

ALTER TABLE `therapist_capacity` ADD CONSTRAINT `fk_capacity_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;
ALTER TABLE `therapist_leaves` ADD CONSTRAINT `fk_leave_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `therapist_leaves` ADD CONSTRAINT `fk_leave_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;
ALTER TABLE `therapist_shifts` ADD CONSTRAINT `fk_shift_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

ALTER TABLE `therapist_assignment_logs` ADD CONSTRAINT `fk_log_admin` FOREIGN KEY (`assigned_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;
ALTER TABLE `therapist_assignment_logs` ADD CONSTRAINT `fk_log_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;