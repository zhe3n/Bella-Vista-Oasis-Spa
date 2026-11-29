-- Migration to add QR check-in tables (appointment_checkins, checkin_activity_logs, checkin_settings)
-- Run this if these tables don't exist

USE bella_vista_oasis;

-- Create appointment_checkins table if it doesn't exist
CREATE TABLE IF NOT EXISTS `appointment_checkins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `checkin_token_hash` char(64) DEFAULT NULL,
  `token_expires_at` datetime DEFAULT NULL,
  `verification_status` varchar(12) NOT NULL DEFAULT 'pending',
  `checkin_method` varchar(10) DEFAULT NULL,
  `checkin_status` varchar(12) NOT NULL DEFAULT 'pending',
  `checked_in_at` datetime DEFAULT NULL,
  `checked_in_by` int(11) DEFAULT NULL,
  `checked_in_flag` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `verified_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_checkin_appt` (`appointment_id`),
  KEY `idx_checkin_token` (`checkin_token_hash`),
  KEY `idx_checkin_status` (`checkin_status`),
  KEY `idx_checkin_verified` (`verified_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key if it doesn't exist
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'appointment_checkins'
AND CONSTRAINT_NAME = 'fk_checkin_appt';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `appointment_checkins` ADD CONSTRAINT `fk_checkin_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT "FK fk_checkin_appt already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create checkin_activity_logs table if it doesn't exist
CREATE TABLE IF NOT EXISTS `checkin_activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) DEFAULT NULL,
  `activity_type` varchar(30) NOT NULL,
  `activity_details` varchar(500) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_activity_appt` (`appointment_id`),
  KEY `idx_activity_type` (`activity_type`),
  KEY `idx_activity_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign keys for checkin_activity_logs
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'checkin_activity_logs'
AND CONSTRAINT_NAME = 'fk_activity_appt';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `checkin_activity_logs` ADD CONSTRAINT `fk_activity_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_activity_appt already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'checkin_activity_logs'
AND CONSTRAINT_NAME = 'fk_activity_admin';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `checkin_activity_logs` ADD CONSTRAINT `fk_activity_admin` FOREIGN KEY (`processed_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_activity_admin already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create checkin_settings table if it doesn't exist
CREATE TABLE IF NOT EXISTS `checkin_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `early_minutes` int(11) NOT NULL DEFAULT 60,
  `late_minutes` int(11) NOT NULL DEFAULT 30,
  `allow_pending` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default check-in settings if table is empty
INSERT IGNORE INTO `checkin_settings` (`id`, `early_minutes`, `late_minutes`, `allow_pending`, `updated_by`, `updated_at`) VALUES
(1, 60, 30, 0, NULL, NULL);

-- Add foreign key for checkin_settings
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'checkin_settings'
AND CONSTRAINT_NAME = 'fk_checkin_settings_admin';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `checkin_settings` ADD CONSTRAINT `fk_checkin_settings_admin` FOREIGN KEY (`updated_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_checkin_settings_admin already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'qr-checkin-extensions.sql completed' AS status;