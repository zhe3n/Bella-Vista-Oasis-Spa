-- Migration to add payment management tables (appointment_charges, service_addons, payment_audit)
-- Run this if these tables don't exist

USE bella_vista_oasis;

-- Create appointment_charges table if it doesn't exist
CREATE TABLE IF NOT EXISTS `appointment_charges` (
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

-- Add foreign key if it doesn't exist
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'appointment_charges'
AND CONSTRAINT_NAME = 'fk_charges_appt';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `appointment_charges` ADD CONSTRAINT `fk_charges_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE',
    'SELECT "FK fk_charges_appt already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create service_addons table if it doesn't exist
CREATE TABLE IF NOT EXISTS `service_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `addon_name` varchar(120) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `commissionable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create payment_audit table if it doesn't exist
CREATE TABLE IF NOT EXISTS `payment_audit` (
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

-- Add foreign keys for payment_audit
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payment_audit'
AND CONSTRAINT_NAME = 'fk_audit_payment';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `payment_audit` ADD CONSTRAINT `fk_audit_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_audit_payment already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payment_audit'
AND CONSTRAINT_NAME = 'fk_audit_appt';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `payment_audit` ADD CONSTRAINT `fk_audit_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_audit_appt already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payment_audit'
AND CONSTRAINT_NAME = 'fk_audit_admin';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `payment_audit` ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_audit_admin already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Insert default service addons if table is empty
INSERT IGNORE INTO `service_addons` (`addon_name`, `price`, `commissionable`, `is_active`) VALUES
('Aromatherapy Upgrade', 300.00, 1, 1),
('Hot Stone Add-on', 400.00, 1, 1),
('Scalp Massage', 250.00, 1, 1),
('Foot Scrub', 200.00, 1, 1),
('Herbal Compress', 350.00, 1, 1),
('Extra Essential Oil', 150.00, 0, 1);

SELECT 'payment_management_migration.sql completed' AS status;