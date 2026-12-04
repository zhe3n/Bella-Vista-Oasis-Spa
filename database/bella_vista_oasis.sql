-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 09:33 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bella_vista_oasis`
--

-- --------------------------------------------------------

--
-- Table structure for table `administrators`
--

CREATE TABLE `administrators` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'Administrator',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `remember_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `administrators`
--

INSERT INTO `administrators` (`id`, `full_name`, `email`, `password`, `role`, `status`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Wellness Director', 'director.wellness@bellavista-oasis.com', '$2y$12$WjIc7wqkczh2Bi5X46RxrOutGeg2AtcwdTt1pSA2wFzJZSMCHBxbG', 'Director', 'active', NULL, '2026-11-06 13:50:56', '2026-11-30 14:04:09');

-- --------------------------------------------------------

--
-- Table structure for table `admin_audit_log`
--

CREATE TABLE `admin_audit_log` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(80) NOT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_preferences`
--

CREATE TABLE `admin_preferences` (
  `admin_id` int(11) NOT NULL,
  `pref_key` varchar(60) NOT NULL,
  `pref_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_preferences`
--

INSERT INTO `admin_preferences` (`admin_id`, `pref_key`, `pref_value`) VALUES
(1, 'alert_dispatch', '1'),
(1, 'alert_reconciliation', '1'),
(1, 'alert_sanitation', '1'),
(1, 'alert_vip', '1'),
(1, 'density', 'comfortable'),
(1, 'idle_minutes', '0'),
(1, 'two_factor', '0');

-- --------------------------------------------------------

--
-- Table structure for table `admin_profiles`
--

CREATE TABLE `admin_profiles` (
  `admin_id` int(11) NOT NULL,
  `designation` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `extension` varchar(10) DEFAULT NULL,
  `languages` varchar(255) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_profiles`
--

INSERT INTO `admin_profiles` (`admin_id`, `designation`, `phone`, `extension`, `languages`, `avatar_path`, `updated_at`) VALUES
(1, NULL, NULL, NULL, 'Spanish,Korean', NULL, '2026-11-19 16:12:25');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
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
  `therapists_required` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `customer_id`, `service_id`, `room_id`, `therapist_id`, `appointment_date`, `start_time`, `end_time`, `appointment_status`, `payment_status`, `total_amount`, `guest_count`, `extra_person_fee`, `downpayment_amount`, `health_conditions`, `health_injuries`, `is_pregnant`, `cancelled_at`, `cancellation_forfeited`, `membership_discount`, `payment_choice`, `payment_choice_at`, `therapists_required`) VALUES
(1, 1, 12, 18, 1, '2026-11-06', '13:00:00', '14:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(2, 2, 15, 19, 2, '2026-11-07', '14:30:00', '15:30:00', 'completed', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(3, 3, 16, 23, 3, '2026-11-08', '15:00:00', '16:30:00', 'completed', 'paid', 4000.00, 4, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 4),
(4, 4, 12, 18, 4, '2026-11-09', '16:00:00', '17:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'Tight neck and shoulders', 0, NULL, 0, 0.00, NULL, NULL, 1),
(5, 5, 16, 23, 5, '2026-11-09', '17:00:00', '18:30:00', 'completed', 'paid', 5500.00, 6, 1500.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 6),
(6, 6, 12, 18, 6, '2026-11-10', '19:00:00', '20:00:00', 'no_show', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(7, 2, 15, 19, 2, '2026-11-10', '13:00:00', '14:00:00', 'completed', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(8, 8, 12, 18, 1, '2026-11-11', '14:30:00', '15:30:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(9, 9, 15, 19, 3, '2026-11-11', '17:30:00', '18:30:00', 'cancelled', 'refunded', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, '2026-11-10 10:00:00', 0, 0.00, NULL, NULL, 2),
(10, 10, 12, 18, NULL, '2026-11-11', '19:00:00', '20:00:00', 'cancelled', 'deposit', 800.00, 1, 0.00, 300.00, 'None', 'None', 0, '2026-11-11 15:00:00', 1, 0.00, NULL, NULL, 1),
(11, 2, 12, 18, 1, '2026-11-12', '13:00:00', '14:00:00', 'completed', 'paid', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(12, 3, 16, 23, 2, '2026-11-19', '13:00:00', '14:30:00', 'cancelled', 'pending', 4000.00, 4, 0.00, 1000.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 4),
(13, 4, 15, 19, 3, '2026-11-12', '14:30:00', '15:30:00', 'no_show', 'deposit', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(14, 5, 12, 18, 4, '2026-11-12', '16:00:00', '17:00:00', 'no_show', 'paid', 800.00, 1, 0.00, 0.00, 'Pregnant, second trimester', 'None', 1, NULL, 0, 0.00, NULL, NULL, 1),
(15, 6, 16, 23, NULL, '2026-11-12', '17:00:00', '18:30:00', 'cancelled', 'pending', 4750.00, 5, 750.00, 0.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 5),
(16, 7, 12, 18, NULL, '2026-11-12', '19:00:00', '20:00:00', 'cancelled', 'pending', 800.00, 1, 0.00, 0.00, 'High blood pressure', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 1),
(17, 8, 15, 19, 5, '2026-11-12', '17:30:00', '18:30:00', 'no_show', 'deposit', 1800.00, 2, 0.00, 500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(18, 9, 12, 18, 1, '2026-11-13', '13:00:00', '14:00:00', 'no_show', 'deposit', 800.00, 1, 0.00, 200.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(19, 10, 15, 19, 2, '2026-11-13', '14:30:00', '15:30:00', 'no_show', 'paid', 1800.00, 2, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 2),
(20, 1, 16, 23, 3, '2026-11-13', '17:00:00', '18:30:00', 'cancelled', 'pending', 4000.00, 4, 0.00, 0.00, 'None', 'None', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 4),
(21, 3, 12, 18, NULL, '2026-11-13', '16:00:00', '17:00:00', 'cancelled', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'Right shoulder strain', 0, '2026-11-20 13:39:18', 0, 0.00, NULL, NULL, 1),
(22, 4, 16, 23, 4, '2026-11-14', '15:00:00', '16:30:00', 'completed', 'deposit', 5500.00, 6, 1500.00, 1500.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 6),
(23, 2, 12, 18, 6, '2026-11-14', '19:00:00', '20:00:00', 'completed', 'pending', 800.00, 1, 0.00, 0.00, 'None', 'None', 0, NULL, 0, 0.00, NULL, NULL, 1),
(24, 11, 12, 18, 1, '2026-12-01', '13:00:00', '14:00:00', 'no_show', 'pending', 678.03, 1, 0.00, 0.00, 'nq', 'nw', 0, NULL, 0, 20.97, 'pay_at_spa', '2026-11-30 22:08:39', 1),
(25, 11, 12, 18, 1, '2026-12-02', '10:00:00', '11:00:00', 'completed', 'paid', 678.03, 1, 0.00, 0.00, 'NA', 'NA', 0, NULL, 0, 20.97, 'pay_at_spa', '2026-12-02 09:29:52', 1),
(26, 11, 14, 21, 3, '2026-12-04', '17:00:00', '18:30:00', 'completed', 'pending', 1164.00, 1, 0.00, 0.00, 'NA', 'NA', 0, NULL, 0, 36.00, 'pay_at_spa', '2026-12-04 16:30:22', 1);

-- --------------------------------------------------------

--
-- Table structure for table `appointment_charges`
--

CREATE TABLE `appointment_charges` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `charge_type` varchar(10) NOT NULL DEFAULT 'addon',
  `addon_id` int(11) DEFAULT NULL,
  `label` varchar(120) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `therapist_id` int(11) DEFAULT NULL,
  `commission_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `added_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointment_checkins`
--

CREATE TABLE `appointment_checkins` (
  `id` int(11) NOT NULL,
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
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointment_checkins`
--

INSERT INTO `appointment_checkins` (`id`, `appointment_id`, `checkin_token_hash`, `token_expires_at`, `verification_status`, `verified_at`, `checkin_method`, `checkin_status`, `checked_in_at`, `checked_in_by`, `checked_in_flag`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 24, 'dd4de4aee7d97d21a4ee83bf27cb0857668f34f95b22f79fcb3ada64f2add606', '2026-12-01 14:00:00', 'invalid', NULL, 'qr', 'pending', NULL, NULL, NULL, NULL, '2026-11-30 22:11:58', '2026-12-01 20:51:58'),
(2, 25, '2063b12092e76e4d9ab9041d8a38ea7d6e38fb47225cc6d3e0e3ed1104aa07d8', '2026-12-02 11:00:00', 'pending', NULL, 'qr', 'pending', NULL, NULL, NULL, NULL, '2026-12-02 09:30:30', '2026-12-02 09:30:30'),
(3, 25, NULL, NULL, 'not_used', NULL, 'manual', 'checked_in', '2026-12-02 09:30:41', 1, 1, 1, '2026-12-02 09:30:41', '2026-12-02 09:30:41'),
(4, 26, '09d887b10626bb5dc299125477e1c58a40924e89b9954e20395b3fcff91957a4', '2026-12-04 18:30:00', 'pending', NULL, 'qr', 'pending', NULL, NULL, NULL, NULL, '2026-12-04 16:31:03', '2026-12-04 16:31:03'),
(5, 26, NULL, NULL, 'not_used', NULL, 'manual', 'checked_in', '2026-12-04 16:31:29', 1, 1, 1, '2026-12-04 16:31:29', '2026-12-04 16:31:29');

-- --------------------------------------------------------

--
-- Table structure for table `appointment_therapists`
--

CREATE TABLE `appointment_therapists` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `guest_no` tinyint(3) UNSIGNED NOT NULL,
  `therapist_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointment_therapists`
--

INSERT INTO `appointment_therapists` (`id`, `appointment_id`, `guest_no`, `therapist_id`, `assigned_by`, `created_at`, `updated_at`) VALUES
(1, 24, 1, 1, 1, '2026-11-30 14:11:31', '2026-11-30 14:11:31'),
(2, 25, 1, 1, 1, '2026-12-02 01:30:24', '2026-12-02 01:30:24'),
(3, 26, 1, 3, 1, '2026-12-04 08:30:54', '2026-12-04 08:30:54');

-- --------------------------------------------------------

--
-- Table structure for table `appointment_waivers`
--

CREATE TABLE `appointment_waivers` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `waiver_version` varchar(20) NOT NULL,
  `consent_status` varchar(20) NOT NULL DEFAULT 'accepted',
  `accepted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointment_waivers`
--

INSERT INTO `appointment_waivers` (`id`, `appointment_id`, `customer_id`, `waiver_version`, `consent_status`, `accepted_at`) VALUES
(1, 24, 11, '2026.1', 'accepted', '2026-11-30 22:08:35'),
(2, 25, 11, '2026.1', 'accepted', '2026-12-02 09:29:49'),
(3, 26, 11, '2026.1', 'accepted', '2026-12-04 16:30:20');

-- --------------------------------------------------------

--
-- Table structure for table `blocked_dates`
--

CREATE TABLE `blocked_dates` (
  `id` int(11) NOT NULL,
  `blocked_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blocked_dates`
--

INSERT INTO `blocked_dates` (`id`, `blocked_date`, `reason`, `created_at`) VALUES
(1, '2026-12-25', 'Christmas Day', '2026-11-12 04:11:23');

-- --------------------------------------------------------

--
-- Table structure for table `checkin_activity_logs`
--

CREATE TABLE `checkin_activity_logs` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `activity_type` varchar(40) NOT NULL,
  `activity_details` varchar(500) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checkin_activity_logs`
--

INSERT INTO `checkin_activity_logs` (`id`, `appointment_id`, `activity_type`, `activity_details`, `processed_by`, `ip_address`, `created_at`) VALUES
(1, 24, 'qr_generated', 'QR code issued, valid until Dec 1, 2:00 PM.', NULL, '::1', '2026-11-30 22:11:58'),
(2, 25, 'qr_generated', 'QR code issued, valid until Dec 2, 11:00 AM.', NULL, '::1', '2026-12-02 09:30:31'),
(3, 25, 'manual_checkin', 'BVO-0025: guest checked in manually after identity check.', 1, '::1', '2026-12-02 09:30:41'),
(4, 26, 'qr_generated', 'QR code issued, valid until Dec 4, 6:30 PM.', NULL, '::1', '2026-12-04 16:31:03'),
(5, 26, 'manual_checkin', 'BVO-0026: guest checked in manually after identity check.', 1, '::1', '2026-12-04 16:31:30');

-- --------------------------------------------------------

--
-- Table structure for table `checkin_settings`
--

CREATE TABLE `checkin_settings` (
  `id` int(11) NOT NULL,
  `early_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `late_minutes` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `allow_pending` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checkin_settings`
--

INSERT INTO `checkin_settings` (`id`, `early_minutes`, `late_minutes`, `allow_pending`, `updated_by`, `updated_at`) VALUES
(1, 60, 30, 0, 1, '2026-11-09 09:19:28');

-- --------------------------------------------------------

--
-- Table structure for table `climate_settings`
--

CREATE TABLE `climate_settings` (
  `id` int(11) NOT NULL,
  `minimum_temperature` decimal(4,1) NOT NULL DEFAULT 22.0,
  `maximum_temperature` decimal(4,1) NOT NULL DEFAULT 26.0,
  `minimum_humidity` decimal(4,1) NOT NULL DEFAULT 40.0,
  `maximum_humidity` decimal(4,1) NOT NULL DEFAULT 60.0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `climate_settings`
--

INSERT INTO `climate_settings` (`id`, `minimum_temperature`, `maximum_temperature`, `minimum_humidity`, `maximum_humidity`, `updated_at`) VALUES
(1, 22.0, 26.0, 40.0, 60.0, '2026-12-04 06:34:14');

-- --------------------------------------------------------

--
-- Table structure for table `configuration_logs`
--

CREATE TABLE `configuration_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `setting_name` varchar(120) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `changed_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `configuration_logs`
--

INSERT INTO `configuration_logs` (`id`, `admin_id`, `setting_name`, `old_value`, `new_value`, `changed_at`) VALUES
(1, 1, 'Hours · Monday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(2, 1, 'Hours · Tuesday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(3, 1, 'Hours · Wednesday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(4, 1, 'Hours · Thursday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(5, 1, 'Hours · Friday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(6, 1, 'Hours · Saturday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04'),
(7, 1, 'Hours · Sunday', '13:00–21:00 open', '01:00–21:00 open', '2026-12-02 09:29:04');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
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
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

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
(11, 'TRIGGER_ H4PPY', NULL, NULL, NULL, 'jokertv1225@gmail.com', '0917 555 0108', '2005-05-25', 'Male', 'san pedro', '6539e6e2ded3d600628e1ad562db.png', 'active', '2026-11-14 14:59:44', NULL, NULL, NULL, '2026-11-18 20:52:48', '$2y$12$LpO4sxX13wX7NRZQIJMNDuE2jkr57McEG80BR1XQZhqy1k7MWWoii', 'BV-000011', '2026-12-04 14:42:12');

-- --------------------------------------------------------

--
-- Table structure for table `customer_rate_limits`
--

CREATE TABLE `customer_rate_limits` (
  `id` int(11) NOT NULL,
  `action` varchar(20) NOT NULL,
  `bucket` char(64) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_rate_limits`
--

INSERT INTO `customer_rate_limits` (`id`, `action`, `bucket`, `created_at`) VALUES
(1, 'paysub', '920af87d31251640f9ae5b27c9d7c1df4cf215a1b2c1b0845bc2f6965df7181b', '2026-11-30 22:08:39'),
(3, 'paysub', '920af87d31251640f9ae5b27c9d7c1df4cf215a1b2c1b0845bc2f6965df7181b', '2026-12-02 09:29:52'),
(6, 'paysub', '920af87d31251640f9ae5b27c9d7c1df4cf215a1b2c1b0845bc2f6965df7181b', '2026-12-04 16:30:22');

-- --------------------------------------------------------

--
-- Table structure for table `customer_tokens`
--

CREATE TABLE `customer_tokens` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `purpose` varchar(12) NOT NULL,
  `selector` varchar(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gift_certificates`
--

CREATE TABLE `gift_certificates` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gift_certificates`
--

INSERT INTO `gift_certificates` (`id`, `code`, `recipient_name`, `amount`, `expiry_date`) VALUES
(1, 'BVO-GIFT0001', 'Olivia Bennett', 5000.00, '2027-05-06'),
(2, 'BVO-GIFT0002', 'Priya Nair', 2500.00, '2027-02-05');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(190) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `last_attempt` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loyalty_settings`
--

CREATE TABLE `loyalty_settings` (
  `setting_key` varchar(40) NOT NULL,
  `setting_value` varchar(120) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loyalty_settings`
--

INSERT INTO `loyalty_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('auto_award', '1', '2026-11-09 00:10:22'),
('membership_term_months', '12', '2026-11-09 00:10:22'),
('peso_per_point', '100', '2026-11-09 00:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `loyalty_transactions`
--

CREATE TABLE `loyalty_transactions` (
  `id` int(11) NOT NULL,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loyalty_transactions`
--

INSERT INTO `loyalty_transactions` (`id`, `transaction_code`, `customer_id`, `transaction_type`, `points`, `reference_type`, `reference_id`, `description`, `notes`, `status`, `processed_by`, `created_at`) VALUES
(1, 'LT-261106-001', 1, 'earned', 12, 'appointment', 1, 'Completed appointment BVO-0001 · Gold 1.5x', NULL, 'completed', NULL, '2026-11-06 14:00:00'),
(2, 'LT-261107-002', 2, 'earned', 22, 'appointment', 2, 'Completed appointment BVO-0002 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-07 15:30:00'),
(3, 'LT-261108-003', 3, 'earned', 80, 'appointment', 3, 'Completed appointment BVO-0003 · Platinum 2x', NULL, 'completed', NULL, '2026-11-08 16:30:00'),
(4, 'LT-261109-004', 4, 'earned', 10, 'appointment', 4, 'Completed appointment BVO-0004 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-09 17:00:00'),
(5, 'LT-261109-005', 5, 'earned', 82, 'appointment', 5, 'Completed appointment BVO-0005 · Gold 1.5x', NULL, 'completed', NULL, '2026-11-09 18:30:00'),
(6, 'LT-261112-011', 2, 'earned', 10, 'appointment', 11, 'Completed appointment BVO-0011 · Silver 1.25x', NULL, 'completed', NULL, '2026-11-12 08:00:00'),
(7, 'LT-261114-011', 11, 'bonus', 500, 'welcome', 11, 'Welcome bonus for new guest profile', NULL, 'completed', NULL, '2026-11-14 06:59:44'),
(8, 'LT-261202-103BE1', 11, 'earned', 6, 'appointment', 25, 'Completed appointment BVO-0025 · Bronze 1x', 'Paid PHP 678.03 / PHP 100 per point x 1x Bronze multiplier = 6 points (rounded down)', 'completed', 1, '2026-12-02 01:31:32'),
(9, 'LT-261204-77F9D8', 2, 'earned', 22, 'appointment', 7, 'Completed appointment BVO-0007 · Silver 1.25x', 'Paid PHP 1,800.00 / PHP 100 per point x 1.25x Silver multiplier = 22 points (rounded down)', 'completed', NULL, '2026-12-04 06:11:07');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `membership_type` varchar(50) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `membership_status` varchar(30) DEFAULT 'active',
  `tier_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `customer_id`, `membership_type`, `start_date`, `expiry_date`, `membership_status`, `tier_id`) VALUES
(1, 1, 'Gold', '2026-07-10', '2027-07-10', 'active', 3),
(2, 2, 'Silver', '2026-09-08', '2027-09-08', 'active', 2),
(3, 3, 'Platinum', '2026-04-21', '2027-04-21', 'active', 4),
(4, 4, 'Silver', '2026-08-09', '2027-08-09', 'active', 2),
(5, 5, 'Gold', '2026-10-08', '2027-10-08', 'active', 3),
(6, 11, 'Bronze', '2026-11-30', '2027-11-30', 'active', 1);

-- --------------------------------------------------------

--
-- Table structure for table `membership_history`
--

CREATE TABLE `membership_history` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `previous_tier_id` int(11) DEFAULT NULL,
  `new_tier_id` int(11) DEFAULT NULL,
  `change_type` varchar(20) NOT NULL DEFAULT 'change',
  `changed_by` int(11) DEFAULT NULL,
  `change_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_history`
--

INSERT INTO `membership_history` (`id`, `customer_id`, `previous_tier_id`, `new_tier_id`, `change_type`, `changed_by`, `change_reason`, `created_at`) VALUES
(1, 11, NULL, 1, 'enroll', NULL, 'Automatic enrollment at registration', '2026-11-30 14:08:09');

-- --------------------------------------------------------

--
-- Table structure for table `membership_tiers`
--

CREATE TABLE `membership_tiers` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_tiers`
--

INSERT INTO `membership_tiers` (`id`, `tier_name`, `description`, `minimum_spending`, `minimum_points`, `discount_percentage`, `points_multiplier`, `tier_color`, `benefits`, `privileges`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Bronze', 'Entry membership for returning guests.', 0.00, 0, 3.00, 1.00, '#B08968', 'Member-only promotions\nBirthday greeting', 'Standard booking', 1, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(2, 'Silver', 'For guests who visit regularly.', 5000.00, 0, 5.00, 1.25, '#A3AA91', 'Treatment discount\n1.25x loyalty points\nBirthday add-on', 'Priority booking', 2, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(3, 'Gold', 'For loyal guests with frequent treatments.', 15000.00, 0, 10.00, 1.50, '#C4B58D', 'Treatment discount\n1.5x loyalty points\nBirthday treatment upgrade\nExclusive promotions', 'Priority booking\nComplimentary welcome drink', 3, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(4, 'Platinum', 'Top tier for our most valued guests.', 30000.00, 0, 15.00, 2.00, '#173D30', 'Treatment discount\n2x loyalty points\nBirthday treatment\nExclusive promotions\nWellness upgrade', 'Priority booking\nPrivate suite preference\nDedicated concierge', 4, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `admin_id`, `title`, `message`, `created_at`) VALUES
(1, NULL, 'New online booking', 'TRIGGER_ H4PPY booked Swedish Full Body Massage (SR-1) on Dec 1, 2026 at 1:00 PM. Waiting for confirmation.', '2026-11-30 14:08:35'),
(2, NULL, 'Pay at Spa selected', 'TRIGGER_ H4PPY will pay ₱678.03 in cash at the spa for BVO-0024.', '2026-11-30 14:08:39'),
(3, NULL, 'New online booking', 'TRIGGER_ H4PPY booked Swedish Full Body Massage (SR-1) on Dec 2, 2026 at 10:00 AM. Waiting for confirmation.', '2026-12-02 01:29:49'),
(4, NULL, 'Pay at Spa selected', 'TRIGGER_ H4PPY will pay ₱678.03 in cash at the spa for BVO-0025.', '2026-12-02 01:29:52'),
(5, NULL, 'Guest checked in (manual)', 'TRIGGER_ H4PPY was checked in manually for Swedish Full Body Massage (SR-1).', '2026-12-02 01:30:41'),
(6, NULL, 'New online booking', 'TRIGGER_ H4PPY booked Hot Stone Massage (HS) on Dec 4, 2026 at 5:00 PM. Waiting for confirmation.', '2026-12-04 08:30:20'),
(7, NULL, 'Pay at Spa selected', 'TRIGGER_ H4PPY will pay ₱1,164.00 in cash at the spa for BVO-0026.', '2026-12-04 08:30:22'),
(8, NULL, 'Guest checked in (manual)', 'TRIGGER_ H4PPY was checked in manually for Hot Stone Massage (HS).', '2026-12-04 08:31:30');

-- --------------------------------------------------------

--
-- Table structure for table `operational_announcements`
--

CREATE TABLE `operational_announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` varchar(30) DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `operational_announcements`
--

INSERT INTO `operational_announcements` (`id`, `title`, `description`, `priority`) VALUES
(1, 'Mandatory 30-min Cleaning Gap', 'A 30-minute cleaning gap is blocked after every session before the same room can be booked again.', 'high'),
(2, 'Arrive 15 Minutes Early', 'Guests must arrive 15 minutes before their schedule. Late arrivals get a shortened session so later bookings stay on time.', 'normal'),
(3, 'Cancellation Policy', 'Cancel or reschedule at least 6 hours before the appointment. Late cancellation forfeits any downpayment.', 'high'),
(4, 'Therapist Hygiene Standard', 'Fresh uniform, sanitized hands and prepared oils before every session.', 'normal');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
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
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `appointment_id`, `customer_id`, `amount`, `payment_method`, `payment_status`, `payment_date`, `invoice_number`, `transaction_reference`, `external_reference`, `reference_key`, `transaction_type`, `payment_type`, `total_amount`, `expected_amount`, `remaining_balance`, `screenshot_path`, `verification_status`, `rejection_reason`, `verified_by`, `verified_at`, `submitted_at`, `resubmit_count`, `resubmission_of`, `balance_before`, `balance_after`, `idempotency_key`, `processed_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 800.00, 'GCash', 'paid', '2026-11-06 13:00:00', 'BVO-INV-0001', 'TXN-LEGACY-000001', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(2, 2, 2, 1800.00, 'GCash', 'paid', '2026-11-07 14:30:00', 'BVO-INV-0002', 'TXN-LEGACY-000002', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(3, 3, 3, 4000.00, 'Cash', 'paid', '2026-11-08 15:00:00', 'BVO-INV-0003', 'TXN-LEGACY-000003', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(4, 4, 4, 800.00, 'GCash', 'paid', '2026-11-09 16:00:00', 'BVO-INV-0004', 'TXN-LEGACY-000004', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(5, 5, 5, 5500.00, 'GCash', 'paid', '2026-11-09 17:00:00', 'BVO-INV-0005', 'TXN-LEGACY-000005', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(6, 7, 2, 1800.00, 'Cash', 'paid', '2026-11-10 13:00:00', 'BVO-INV-0006', 'TXN-LEGACY-000006', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(7, 8, 8, 800.00, 'GCash', 'paid', '2026-11-11 14:30:00', 'BVO-INV-0007', 'TXN-LEGACY-000007', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(8, 11, 2, 800.00, 'Cash', 'paid', '2026-11-12 13:00:00', 'BVO-INV-0010', 'TXN-LEGACY-000010', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-15 21:10:35', '2026-11-21 23:36:49'),
(9, 25, 11, 678.03, 'Cash', 'paid', '2026-12-02 09:31:32', 'BVO-INV-0009', 'TXN-261202-CB0994E8', NULL, NULL, 'payment', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 678.03, 0.00, 'c4af66e4-2597-4bbd-b13e-0cf7ffa63a54', 1, NULL, '2026-12-02 09:31:32', '2026-12-02 09:31:32');

-- --------------------------------------------------------

--
-- Table structure for table `payment_audit`
--

CREATE TABLE `payment_audit` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `action` varchar(10) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(255) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_audit`
--

INSERT INTO `payment_audit` (`id`, `payment_id`, `appointment_id`, `action`, `amount`, `reason`, `admin_id`, `created_at`) VALUES
(1, NULL, 24, 'cash_pick', 0.00, 'Customer chose Pay at Spa (cash). Nothing paid yet; total due ₱678.03', NULL, '2026-11-30 22:08:39'),
(2, NULL, 25, 'cash_pick', 0.00, 'Customer chose Pay at Spa (cash). Nothing paid yet; total due ₱678.03', NULL, '2026-12-02 09:29:52'),
(3, 9, 25, 'cash', 678.03, 'Cash received at the front desk · balance ₱678.03 to ₱0', 1, '2026-12-02 09:31:32'),
(4, NULL, 26, 'cash_pick', 0.00, 'Customer chose Pay at Spa (cash). Nothing paid yet; total due ₱1,164.00', NULL, '2026-12-04 16:30:22');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `id` int(11) NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`id`, `reward_name`, `description`, `reward_image`, `reward_category`, `required_points`, `available_quantity`, `redeemed_count`, `maximum_per_member`, `valid_from`, `valid_until`, `minimum_tier_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Spa Treatment Discount', 'Enjoy ₱200 off your next eligible spa treatment.', NULL, 'Discount', 200, 12, 0, 1, '2026-11-09', '2026-12-09', NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:32:31'),
(2, 'Signature Treatment Discount', 'Discount on a signature treatment.', NULL, 'Discount', 250, NULL, 0, 2, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(3, 'Complimentary Wellness Upgrade', 'Upgrade your session to the next wellness tier.', NULL, 'Upgrade', 400, NULL, 0, 1, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22'),
(4, 'Exclusive Spa Experience', 'A private curated spa experience.', NULL, 'Experience', 800, 20, 0, 1, NULL, NULL, NULL, 'active', '2026-11-09 00:10:22', '2026-11-09 00:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `reward_redemptions`
--

CREATE TABLE `reward_redemptions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `points_used` int(11) NOT NULL,
  `redemption_reference` varchar(30) NOT NULL,
  `request_token` varchar(64) DEFAULT NULL,
  `redemption_status` varchar(12) NOT NULL DEFAULT 'completed',
  `transaction_id` int(11) DEFAULT NULL,
  `redeemed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward_tiers`
--

CREATE TABLE `reward_tiers` (
  `reward_id` int(11) NOT NULL,
  `tier_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `room_name` varchar(150) NOT NULL,
  `room_type` varchar(100) DEFAULT NULL,
  `room_status` varchar(30) DEFAULT 'available',
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_name`, `room_type`, `room_status`, `description`) VALUES
(18, 'SW', 'Single Treatment Room', 'available', 'A private wellness treatment room designed to provide guests with a peaceful and relaxing spa experience. The Sanctuary Suite features a comfortable massage bed, soft ambient lighting, calming lavender accents, and aromatherapy elements to create a serene atmosphere for individual treatments.'),
(19, 'CR', 'Couples Suite', 'available', 'A luxurious couples treatment suite designed for two guests to enjoy a relaxing and intimate wellness experience together. Featuring two comfortable massage beds, warm ambient lighting, elegant lavender accents, and aromatherapy elements, the room provides a peaceful sanctuary for couples seeking relaxation and rejuvenation.'),
(20, 'AR', 'Single Treatment Room', 'available', 'A peaceful aromatherapy treatment room designed to provide guests with a relaxing and rejuvenating spa experience. Featuring a comfortable massage bed, soothing lavender accents, warm ambient lighting, and an essential oil diffuser, this sanctuary creates a calming atmosphere for relaxation and wellness.'),
(21, 'HS', 'Single Treatment Room', 'available', 'A warm and tranquil treatment room specially designed for hot stone massage and deep relaxation. Featuring a comfortable massage bed, heated stone equipment, soothing ambient lighting, natural wooden accents, and calming spa décor, this room provides a peaceful environment for restoring comfort and wellness.'),
(22, 'FR', 'Foot Spa Room', 'available', 'A relaxing foot therapy room designed to provide guests with a soothing and rejuvenating reflexology experience. Featuring two comfortable massage chairs, individual foot spa basins, soft lavender accents, warm ambient lighting, and calming aromatherapy, this room offers a peaceful space for relaxation and foot care.'),
(23, 'FRX', 'Family Spa Room', 'available', 'A spacious and welcoming family spa suite designed to provide a relaxing wellness experience for families and small groups. Featuring multiple comfortable massage beds, soft lavender accents, warm ambient lighting, elegant wooden interiors, and calming aromatherapy, this room offers a peaceful environment where guests can relax and enjoy their spa experience together.');

-- --------------------------------------------------------

--
-- Table structure for table `room_climate_logs`
--

CREATE TABLE `room_climate_logs` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `temperature` decimal(4,1) NOT NULL,
  `humidity` decimal(4,1) NOT NULL,
  `condition_notes` varchar(500) DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `recorded_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_climate_logs`
--

INSERT INTO `room_climate_logs` (`id`, `room_id`, `temperature`, `humidity`, `condition_notes`, `recorded_by`, `recorded_at`) VALUES
(1, 18, 24.0, 50.0, NULL, 1, '2026-12-04 14:34:00'),
(2, 19, 23.0, 48.0, NULL, 1, '2026-12-04 14:34:00'),
(3, 20, 28.0, 52.0, NULL, 1, '2026-12-04 14:34:00'),
(4, 21, 25.0, 50.0, NULL, 1, '2026-12-04 14:35:00'),
(5, 22, 24.0, 55.0, NULL, 1, '2026-12-04 14:35:00'),
(6, 23, 23.0, 49.0, NULL, 1, '2026-12-04 14:35:00');

-- --------------------------------------------------------

--
-- Table structure for table `room_details`
--

CREATE TABLE `room_details` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `amenities` varchar(500) DEFAULT NULL,
  `maximum_capacity` smallint(6) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_details`
--

INSERT INTO `room_details` (`id`, `room_id`, `amenities`, `maximum_capacity`, `image_path`) VALUES
(18, 18, 'Single massage bed, Premium fresh towels, Aromatherapy diffuser, Essential oil setup, Ambient lighting, Air conditioning, Storage cabinet, Relaxing spa décor', 1, 'room_7fed90c43ed2225d.jpg'),
(19, 19, 'Two massage beds, Premium fresh towels, Aromatherapy diffuser, Essential oil setup, Ambient lighting, Air conditioning, Couples treatment setup, Storage cabinet, Orchid decorations, Relaxing spa décor', 2, 'room_290b22bbf3d59c29.jpg'),
(20, 20, 'Single Massage Bed, Premium Fresh Towels, Aromatherapy Diffuser, Essential Oil Set, Air Conditioning, Ambient Lighting, Storage Cabinet, Decorative Plants, Lavender Wall Art, Relaxing Spa Décor', 1, 'room_a04c7e0cfb8a1be2.jpg'),
(21, 21, 'Single Massage Bed, Hot Stone Warmer, Heated Massage Stones, Premium Fresh Towels, Essential Oil Set, Air Conditioning, Ambient Lighting, Storage Cabinet, Decorative Plants, Relaxing Spa Décor', 1, 'room_cda6c120d3cd173c.jpg'),
(22, 22, '2 Foot Massage Recliners, 2 Foot Spa Basins, Premium Fresh Towels, Foot Soak Essentials, Essential Oil Set, Aromatherapy Diffuser, Air Conditioning, Ambient Lighting, Storage Cabinet, Decorative Plants, Relaxing Spa Décor', 2, 'room_c3129f1167fe9b17.jpg'),
(23, 23, '3 Massage Beds, Premium Fresh Towels, Aromatherapy Diffuser, Essential Oil Set, Air Conditioning, Ambient Lighting, Wooden Storage Cabinet, Decorative Plants, Lavender Wall Art, Relaxing Spa Décor', 3, 'room_6bc4cefe1766ed19.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `room_maintenance_logs`
--

CREATE TABLE `room_maintenance_logs` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `maintenance_title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `maintenance_status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `scheduled_date` date NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `room_pricing`
--

CREATE TABLE `room_pricing` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `rate_type` varchar(30) NOT NULL DEFAULT 'per_session',
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'Massage Therapy',
  `room_code` varchar(4) NOT NULL,
  `description` text DEFAULT NULL,
  `duration` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `base_capacity` smallint(6) NOT NULL DEFAULT 1,
  `max_capacity` smallint(6) NOT NULL DEFAULT 1,
  `therapist_per_guest` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_featured` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `service_name`, `category`, `room_code`, `description`, `duration`, `price`, `base_capacity`, `max_capacity`, `therapist_per_guest`, `created_at`, `is_featured`) VALUES
(12, 'Swedish Full Body Massage', 'Massage Therapy', 'SW', 'A relaxing full-body massage using gentle to moderate pressure and smooth massage techniques to help ease muscle tension, improve relaxation, and relieve everyday stress.', 60, 800.00, 1, 1, 1, '2026-12-04 06:41:00', 0),
(13, 'Aromatherapy Massage', 'Massage Therapy', 'AR', 'A soothing massage combining relaxing massage techniques with aromatic essential oils to create a calming atmosphere and promote relaxation.', 60, 950.00, 1, 1, 1, '2026-12-04 07:11:31', 0),
(14, 'Hot Stone Massage', 'Massage Therapy', 'HS', 'A relaxing therapeutic massage using heated stones to provide soothing warmth, ease muscle tension, and deliver a comforting spa experience.', 90, 1200.00, 1, 1, 1, '2026-12-04 08:13:00', 0),
(15, 'Couples Relaxation Massage', 'Massage Therapy', 'CR', 'A shared relaxation experience for two guests, featuring simultaneous individual massage treatments in a comfortable couples suite.', 60, 1800.00, 2, 2, 1, '2026-12-04 08:13:00', 0),
(16, 'Family Spa Relaxation Package', 'Spa Packages', 'FRX', 'A relaxing family spa experience designed for three guests, allowing each person to enjoy an individual treatment in a spacious and comfortable family suite.', 90, 3200.00, 3, 3, 1, '2026-12-04 08:13:00', 0),
(17, 'Foot Reflexology', 'Foot Care', 'FR', 'A soothing foot treatment using focused pressure techniques to help relieve tension, relax tired feet, and provide a refreshing spa experience.', 45, 500.00, 1, 2, 1, '2026-12-04 08:13:00', 0),
(18, 'Deep Tissue Massage', 'Massage Therapy', 'SW', 'A focused massage using firm, controlled pressure to target deeper muscle tension and help relieve stiffness and physical stress.', 60, 1100.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(19, 'Swedish Back Massage', 'Massage Therapy', 'SW', 'A relaxing massage focused on the back using smooth, flowing techniques to ease tension and promote comfort.', 30, 650.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(20, 'Neck and Shoulder Massage', 'Massage Therapy', 'SW', 'A targeted massage focusing on the neck and shoulders to ease everyday tension and provide a refreshing sense of relaxation.', 30, 550.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(21, 'Signature Relaxation Massage', 'Massage Therapy', 'SW', 'A signature full-body treatment combining flowing massage movements and soothing techniques for a complete relaxation experience.', 75, 1000.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(22, 'Balinese Massage', 'Massage Therapy', 'SW', 'A traditional-inspired massage combining gentle stretching, pressure techniques, and flowing movements to encourage relaxation.', 75, 1200.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(23, 'Thai Massage', 'Massage Therapy', 'SW', 'A traditional-inspired body treatment combining assisted stretching and rhythmic pressure techniques to promote flexibility and relaxation.', 90, 1300.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(24, 'Prenatal Relaxation Massage', 'Massage Therapy', 'SW', 'A gentle relaxation massage adapted for expectant clients, subject to spa screening and appropriate therapist qualifications.', 60, 1200.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(25, 'Herbal Compress Massage', 'Massage Therapy', 'HS', 'A soothing massage enhanced with warm herbal compresses to provide comforting warmth and help ease everyday muscle tension.', 75, 1300.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(26, 'Luxury Foot Spa', 'Foot Care', 'FR', 'A relaxing foot care experience featuring a warm foot soak, gentle exfoliation, and soothing foot massage.', 45, 650.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(27, 'Foot and Leg Massage', 'Foot Care', 'FR', 'A focused massage for the feet and lower legs to help ease tiredness and provide a refreshing, relaxing experience.', 60, 750.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(28, 'Hydrating Glow Facial', 'Facial Treatments', 'AR', 'A refreshing facial treatment designed to cleanse and hydrate the skin, leaving it feeling soft, comfortable, and revitalized.', 60, 1000.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(29, 'Deep Cleansing Facial', 'Facial Treatments', 'AR', 'A facial treatment focused on cleansing the skin and removing surface impurities for a refreshed and clean-feeling complexion.', 75, 1200.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(30, 'Calming Botanical Facial', 'Facial Treatments', 'AR', 'A gentle facial experience using botanical-inspired skincare products to refresh the skin and provide a calming spa experience.', 60, 1100.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(31, 'Revitalizing Body Scrub', 'Body Treatments', 'HS', 'A refreshing body exfoliation treatment that gently removes surface dead skin cells, leaving the skin feeling smoother and refreshed.', 60, 1200.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(32, 'Nourishing Body Wrap', 'Body Treatments', 'HS', 'A nourishing body treatment using a hydrating wrap to leave the skin feeling soft, moisturized, and pampered.', 75, 1500.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(33, 'Milk and Honey Body Treatment', 'Body Treatments', 'HS', 'A pampering body treatment featuring a milk-and-honey-inspired blend to leave the skin feeling soft and nourished.', 75, 1600.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(34, 'Lavender Relaxation Ritual', 'Signature Spa Rituals', 'AR', 'A calming spa ritual featuring lavender-inspired aromas and relaxing treatment steps for a soothing wellness experience.', 90, 1400.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(35, 'Rose Petal Spa Ritual', 'Signature Spa Rituals', 'AR', 'An indulgent spa ritual featuring rose-inspired elements and relaxing treatment steps for a luxurious pampering experience.', 90, 1800.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(36, 'Ultimate Wellness Package', 'Spa Packages', 'FRX', 'A curated wellness package combining selected spa treatments into one extended relaxation experience.', 120, 2500.00, 1, 1, 1, '2026-12-04 15:00:00', 0),
(37, 'Full Body Pampering Package', 'Spa Packages', 'SW', 'A comprehensive pampering package combining full-body care and relaxation treatments for an extended spa experience.', 150, 2800.00, 1, 1, 1, '2026-12-04 15:00:00', 0);

-- --------------------------------------------------------

--
-- Table structure for table `service_addons`
--

CREATE TABLE `service_addons` (
  `id` int(11) NOT NULL,
  `addon_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `commissionable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_addons`
--

INSERT INTO `service_addons` (`id`, `addon_name`, `description`, `price`, `sort_order`, `commissionable`, `is_active`, `created_at`) VALUES
(1, 'Aromatherapy Essential Oil', 'Relaxing essential oils to enhance the massage experience.', 150.00, 10, 1, 1, '2026-11-18 23:38:20'),
(2, 'Hot Herbal Compress', 'Warm herbal compress to soothe tired muscles.', 180.00, 10, 1, 1, '2026-11-18 23:39:03'),
(3, 'Foot Scrub Treatment', 'Exfoliating foot scrub for smoother, refreshed feet.', 120.00, 10, 1, 1, '2026-11-18 23:39:25'),
(4, 'Cooling Eye Mask', 'Refreshing eye mask to ease eye fatigue.', 80.00, 10, 1, 1, '2026-11-18 23:40:25'),
(5, 'Head and Scalp Massage', 'Extra scalp massage to relieve tension.', 150.00, 10, 1, 1, '2026-11-18 23:40:42'),
(6, 'Back Scrub', 'Exfoliating treatment focused on the back.', 180.00, 10, 1, 1, '2026-11-18 23:41:20'),
(7, 'Milk and Honey Treatment', 'Nourishing skin treatment with a soothing milk-and-honey blend.', 220.00, 10, 1, 1, '2026-11-18 23:41:37'),
(8, 'Premium Massage Oil', 'Upgrade to premium massage oil.', 100.00, 10, 1, 1, '2026-11-18 23:41:56');

-- --------------------------------------------------------

--
-- Table structure for table `spa_configuration`
--

CREATE TABLE `spa_configuration` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `spa_configuration`
--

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

-- --------------------------------------------------------

--
-- Table structure for table `spa_operating_hours`
--

CREATE TABLE `spa_operating_hours` (
  `id` int(11) NOT NULL,
  `day_of_week` tinyint(4) NOT NULL COMMENT '1 = Monday ... 7 = Sunday',
  `opening_time` time NOT NULL DEFAULT '13:00:00',
  `closing_time` time NOT NULL DEFAULT '21:00:00',
  `is_open` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `spa_operating_hours`
--

INSERT INTO `spa_operating_hours` (`id`, `day_of_week`, `opening_time`, `closing_time`, `is_open`, `updated_at`) VALUES
(1, 1, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(2, 2, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(3, 3, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(4, 4, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(5, 5, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(6, 6, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04'),
(7, 7, '01:00:00', '21:00:00', 1, '2026-12-02 09:29:04');

-- --------------------------------------------------------

--
-- Table structure for table `support_inquiries`
--

CREATE TABLE `support_inquiries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `reference_number` varchar(30) NOT NULL,
  `request_token` varchar(64) NOT NULL,
  `category` varchar(40) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `inquiry_status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_support_reference` (`reference_number`),
  UNIQUE KEY `uq_support_token` (`request_token`),
  KEY `idx_support_customer` (`customer_id`),
  KEY `idx_support_appointment` (`appointment_id`),
  KEY `idx_support_status` (`inquiry_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `therapists`
--

CREATE TABLE `therapists` (
  `id` int(11) NOT NULL,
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
  `employment_status` varchar(20) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `therapists`
--

INSERT INTO `therapists` (`id`, `full_name`, `specialization`, `availability_status`, `first_name`, `middle_name`, `last_name`, `email`, `phone`, `address`, `profile_photo`, `years_experience`, `certifications`, `employment_date`, `employment_type`, `employment_status`) VALUES
(1, 'Maria Santos', 'Aromatherapy & Swedish', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(2, 'Jerome Reyes', 'Deep Tissue & Sports', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(3, 'Liza Mercado', 'Hot Stone & Reflexology', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(4, 'Carlo Dizon', 'Swedish & Thai Massage', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(5, 'Aya Tanaka', 'Prenatal & Shiatsu', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active'),
(6, 'Nico Villanueva', 'Deep Tissue', 'available', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `therapist_assignment_logs`
--

CREATE TABLE `therapist_assignment_logs` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `previous_therapist_id` int(11) DEFAULT NULL,
  `new_therapist_id` int(11) DEFAULT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `notes` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `therapist_assignment_logs`
--

INSERT INTO `therapist_assignment_logs` (`id`, `appointment_id`, `previous_therapist_id`, `new_therapist_id`, `assigned_by`, `notes`, `created_at`) VALUES
(1, 24, NULL, 1, 1, 'Guest 1 – accepted recommendation', '2026-11-30 14:11:31'),
(2, 25, NULL, 1, 1, 'Guest 1 – accepted recommendation', '2026-12-02 01:30:24'),
(3, 26, NULL, 3, 1, 'Guest 1 – accepted recommendation', '2026-12-04 08:30:54');

-- --------------------------------------------------------

--
-- Table structure for table `therapist_capacity`
--

CREATE TABLE `therapist_capacity` (
  `id` int(11) NOT NULL,
  `therapist_id` int(11) NOT NULL,
  `maximum_sessions` smallint(6) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `therapist_leaves`
--

CREATE TABLE `therapist_leaves` (
  `id` int(11) NOT NULL,
  `therapist_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `reason` varchar(300) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `therapist_shifts`
--

CREATE TABLE `therapist_shifts` (
  `id` int(11) NOT NULL,
  `therapist_id` int(11) NOT NULL,
  `day_of_week` tinyint(4) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `administrators`
--
ALTER TABLE `administrators`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `admin_audit_log`
--
ALTER TABLE `admin_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_created` (`admin_id`,`created_at`);

--
-- Indexes for table `admin_preferences`
--
ALTER TABLE `admin_preferences`
  ADD PRIMARY KEY (`admin_id`,`pref_key`);

--
-- Indexes for table `admin_profiles`
--
ALTER TABLE `admin_profiles`
  ADD PRIMARY KEY (`admin_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_appt_date_room` (`appointment_date`,`room_id`),
  ADD KEY `idx_appt_therapist` (`therapist_id`,`appointment_date`),
  ADD KEY `idx_appt_customer` (`customer_id`);

--
-- Indexes for table `appointment_charges`
--
ALTER TABLE `appointment_charges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_charges_appt` (`appointment_id`);

--
-- Indexes for table `appointment_checkins`
--
ALTER TABLE `appointment_checkins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_checkin_token` (`checkin_token_hash`),
  ADD UNIQUE KEY `uq_checkin_once` (`appointment_id`,`checked_in_flag`),
  ADD KEY `idx_checkin_when` (`checked_in_at`),
  ADD KEY `fk_checkin_by` (`checked_in_by`),
  ADD KEY `fk_checkin_creator` (`created_by`);

--
-- Indexes for table `appointment_therapists`
--
ALTER TABLE `appointment_therapists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_apt_guest` (`appointment_id`,`guest_no`),
  ADD UNIQUE KEY `uq_apt_therapist` (`appointment_id`,`therapist_id`),
  ADD KEY `idx_apt_therapist` (`therapist_id`);

--
-- Indexes for table `appointment_waivers`
--
ALTER TABLE `appointment_waivers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_waiver_appt` (`appointment_id`),
  ADD KEY `idx_waiver_customer` (`customer_id`);

--
-- Indexes for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_blocked_date` (`blocked_date`);

--
-- Indexes for table `checkin_activity_logs`
--
ALTER TABLE `checkin_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_checkin_log_created` (`created_at`),
  ADD KEY `idx_checkin_log_appt` (`appointment_id`),
  ADD KEY `idx_checkin_log_type` (`activity_type`,`created_at`),
  ADD KEY `fk_checkin_log_admin` (`processed_by`);

--
-- Indexes for table `checkin_settings`
--
ALTER TABLE `checkin_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_checkin_settings_admin` (`updated_by`);

--
-- Indexes for table `climate_settings`
--
ALTER TABLE `climate_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `configuration_logs`
--
ALTER TABLE `configuration_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_changed` (`changed_at`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_customers_membership_code` (`membership_code`),
  ADD KEY `idx_customers_email` (`email`),
  ADD KEY `idx_customers_status` (`customer_status`);

--
-- Indexes for table `customer_rate_limits`
--
ALTER TABLE `customer_rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer_rate_limits` (`action`,`bucket`,`created_at`);

--
-- Indexes for table `customer_tokens`
--
ALTER TABLE `customer_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_customer_tokens_selector` (`selector`),
  ADD KEY `idx_customer_tokens_customer` (`customer_id`,`purpose`);

--
-- Indexes for table `gift_certificates`
--
ALTER TABLE `gift_certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_email_ip` (`email`,`ip_address`);

--
-- Indexes for table `loyalty_settings`
--
ALTER TABLE `loyalty_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `loyalty_transactions`
--
ALTER TABLE `loyalty_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_loyalty_code` (`transaction_code`),
  ADD KEY `idx_loyalty_customer` (`customer_id`),
  ADD KEY `idx_loyalty_created` (`created_at`),
  ADD KEY `idx_loyalty_type` (`transaction_type`),
  ADD KEY `idx_loyalty_ref` (`reference_type`,`reference_id`,`transaction_type`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_memberships_customer` (`customer_id`),
  ADD KEY `idx_memberships_tier` (`tier_id`);

--
-- Indexes for table `membership_history`
--
ALTER TABLE `membership_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mhist_customer` (`customer_id`);

--
-- Indexes for table `membership_tiers`
--
ALTER TABLE `membership_tiers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tier_name` (`tier_name`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_newsletter_email` (`email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `operational_announcements`
--
ALTER TABLE `operational_announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token_hash`),
  ADD KEY `fk_reset_admin` (`admin_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payments_invoice` (`invoice_number`),
  ADD UNIQUE KEY `uq_payments_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_payments_refkey` (`reference_key`),
  ADD KEY `idx_payments_appt` (`appointment_id`),
  ADD KEY `ix_payments_date` (`payment_date`),
  ADD KEY `ix_payments_verif` (`verification_status`,`submitted_at`),
  ADD KEY `ix_payments_customer` (`customer_id`),
  ADD KEY `ix_payments_verified_by` (`verified_by`),
  ADD KEY `ix_payments_resub` (`resubmission_of`);

--
-- Indexes for table `payment_audit`
--
ALTER TABLE `payment_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_audit_payment` (`payment_id`),
  ADD KEY `ix_audit_appt` (`appointment_id`),
  ADD KEY `fk_audit_admin` (`admin_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reward_name` (`reward_name`);

--
-- Indexes for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_redemption_ref` (`redemption_reference`),
  ADD UNIQUE KEY `uq_redemption_token` (`request_token`),
  ADD KEY `idx_redemption_customer` (`customer_id`),
  ADD KEY `idx_redemption_reward` (`reward_id`),
  ADD KEY `fk_redemptions_admin` (`processed_by`);

--
-- Indexes for table `reward_tiers`
--
ALTER TABLE `reward_tiers`
  ADD PRIMARY KEY (`reward_id`,`tier_id`),
  ADD KEY `fk_reward_tiers_tier` (`tier_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_room_name` (`room_name`);

--
-- Indexes for table `room_climate_logs`
--
ALTER TABLE `room_climate_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_climate_room_time` (`room_id`,`recorded_at`),
  ADD KEY `fk_climate_admin` (`recorded_by`);

--
-- Indexes for table `room_details`
--
ALTER TABLE `room_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_room_details_room` (`room_id`);

--
-- Indexes for table `room_maintenance_logs`
--
ALTER TABLE `room_maintenance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maint_room` (`room_id`,`scheduled_date`),
  ADD KEY `fk_maint_admin` (`created_by`);

--
-- Indexes for table `room_pricing`
--
ALTER TABLE `room_pricing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_room` (`room_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_service_room_code` (`room_code`);

--
-- Indexes for table `service_addons`
--
ALTER TABLE `service_addons`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `spa_configuration`
--
ALTER TABLE `spa_configuration`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_key` (`setting_key`);

--
-- Indexes for table `spa_operating_hours`
--
ALTER TABLE `spa_operating_hours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_day` (`day_of_week`);

--
-- Indexes for table `therapists`
--
ALTER TABLE `therapists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_therapists_email` (`email`);

--
-- Indexes for table `therapist_assignment_logs`
--
ALTER TABLE `therapist_assignment_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_appointment` (`appointment_id`),
  ADD KEY `fk_log_admin` (`assigned_by`);

--
-- Indexes for table `therapist_capacity`
--
ALTER TABLE `therapist_capacity`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_capacity_therapist` (`therapist_id`);

--
-- Indexes for table `therapist_leaves`
--
ALTER TABLE `therapist_leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_therapist` (`therapist_id`,`start_date`),
  ADD KEY `fk_leave_admin` (`created_by`);

--
-- Indexes for table `therapist_shifts`
--
ALTER TABLE `therapist_shifts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shift_day` (`therapist_id`,`day_of_week`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `administrators`
--
ALTER TABLE `administrators`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_audit_log`
--
ALTER TABLE `admin_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `appointment_charges`
--
ALTER TABLE `appointment_charges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointment_checkins`
--
ALTER TABLE `appointment_checkins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `appointment_therapists`
--
ALTER TABLE `appointment_therapists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `appointment_waivers`
--
ALTER TABLE `appointment_waivers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `checkin_activity_logs`
--
ALTER TABLE `checkin_activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `checkin_settings`
--
ALTER TABLE `checkin_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `climate_settings`
--
ALTER TABLE `climate_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `configuration_logs`
--
ALTER TABLE `configuration_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `customer_rate_limits`
--
ALTER TABLE `customer_rate_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `customer_tokens`
--
ALTER TABLE `customer_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gift_certificates`
--
ALTER TABLE `gift_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `loyalty_transactions`
--
ALTER TABLE `loyalty_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `membership_history`
--
ALTER TABLE `membership_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `membership_tiers`
--
ALTER TABLE `membership_tiers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `operational_announcements`
--
ALTER TABLE `operational_announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payment_audit`
--
ALTER TABLE `payment_audit`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `room_climate_logs`
--
ALTER TABLE `room_climate_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `room_details`
--
ALTER TABLE `room_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `room_maintenance_logs`
--
ALTER TABLE `room_maintenance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `room_pricing`
--
ALTER TABLE `room_pricing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `service_addons`
--
ALTER TABLE `service_addons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `spa_configuration`
--
ALTER TABLE `spa_configuration`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `spa_operating_hours`
--
ALTER TABLE `spa_operating_hours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `therapists`
--
ALTER TABLE `therapists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `therapist_assignment_logs`
--
ALTER TABLE `therapist_assignment_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `therapist_capacity`
--
ALTER TABLE `therapist_capacity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `therapist_leaves`
--
ALTER TABLE `therapist_leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `therapist_shifts`
--
ALTER TABLE `therapist_shifts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointment_checkins`
--
ALTER TABLE `appointment_checkins`
  ADD CONSTRAINT `fk_checkin_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_checkin_by` FOREIGN KEY (`checked_in_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_checkin_creator` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `appointment_therapists`
--
ALTER TABLE `appointment_therapists`
  ADD CONSTRAINT `fk_apt_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_apt_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `appointment_waivers`
--
ALTER TABLE `appointment_waivers`
  ADD CONSTRAINT `fk_waiver_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `checkin_activity_logs`
--
ALTER TABLE `checkin_activity_logs`
  ADD CONSTRAINT `fk_checkin_log_admin` FOREIGN KEY (`processed_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_checkin_log_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `checkin_settings`
--
ALTER TABLE `checkin_settings`
  ADD CONSTRAINT `fk_checkin_settings_admin` FOREIGN KEY (`updated_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_reset_admin` FOREIGN KEY (`admin_id`) REFERENCES `administrators` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `payment_audit`
--
ALTER TABLE `payment_audit`
  ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_audit_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_audit_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD CONSTRAINT `fk_redemptions_admin` FOREIGN KEY (`processed_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_redemptions_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_redemptions_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reward_tiers`
--
ALTER TABLE `reward_tiers`
  ADD CONSTRAINT `fk_reward_tiers_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reward_tiers_tier` FOREIGN KEY (`tier_id`) REFERENCES `membership_tiers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `room_climate_logs`
--
ALTER TABLE `room_climate_logs`
  ADD CONSTRAINT `fk_climate_admin` FOREIGN KEY (`recorded_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_climate_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_maintenance_logs`
--
ALTER TABLE `room_maintenance_logs`
  ADD CONSTRAINT `fk_maint_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_maint_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_pricing`
--
ALTER TABLE `room_pricing`
  ADD CONSTRAINT `fk_room_pricing_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `therapist_assignment_logs`
--
ALTER TABLE `therapist_assignment_logs`
  ADD CONSTRAINT `fk_log_admin` FOREIGN KEY (`assigned_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_log_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `therapist_capacity`
--
ALTER TABLE `therapist_capacity`
  ADD CONSTRAINT `fk_capacity_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `therapist_leaves`
--
ALTER TABLE `therapist_leaves`
  ADD CONSTRAINT `fk_leave_admin` FOREIGN KEY (`created_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_leave_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `therapist_shifts`
--
ALTER TABLE `therapist_shifts`
  ADD CONSTRAINT `fk_shift_therapist` FOREIGN KEY (`therapist_id`) REFERENCES `therapists` (`id`) ON DELETE CASCADE;
--
-- Constraints for table `support_inquiries`
--
ALTER TABLE `support_inquiries`
  ADD CONSTRAINT `fk_support_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_support_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
