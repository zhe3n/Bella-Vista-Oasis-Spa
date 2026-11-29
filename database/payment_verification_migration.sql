-- Migration to add payment verification columns to existing payments table
-- Run this if the payments table was created before payment verification feature

USE bella_vista_oasis;

-- Add verification columns if they don't exist
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'verification_status';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `verification_status` enum("pending_verification","approved","rejected") DEFAULT NULL AFTER `screenshot_path`',
    'SELECT "Column verification_status already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'rejection_reason';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `rejection_reason` varchar(255) DEFAULT NULL AFTER `verification_status`',
    'SELECT "Column rejection_reason already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'verified_by';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `verified_by` int(11) DEFAULT NULL AFTER `rejection_reason`',
    'SELECT "Column verified_by already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'verified_at';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `verified_at` datetime DEFAULT NULL AFTER `verified_by`',
    'SELECT "Column verified_at already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'submitted_at';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `submitted_at` datetime DEFAULT NULL AFTER `verified_at`',
    'SELECT "Column submitted_at already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'resubmit_count';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `resubmit_count` int(11) NOT NULL DEFAULT 0 AFTER `submitted_at`',
    'SELECT "Column resubmit_count already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'resubmission_of';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `resubmission_of` int(11) DEFAULT NULL COMMENT "earlier rejected payment this one replaces" AFTER `resubmit_count`',
    'SELECT "Column resubmission_of already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'balance_before';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `balance_before` decimal(10,2) DEFAULT NULL COMMENT "outstanding balance before this payment was applied" AFTER `resubmission_of`',
    'SELECT "Column balance_before already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'balance_after';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `balance_after` decimal(10,2) DEFAULT NULL COMMENT "outstanding balance after this payment was applied" AFTER `balance_before`',
    'SELECT "Column balance_after already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND COLUMN_NAME = 'idempotency_key';

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `payments` ADD COLUMN `idempotency_key` varchar(64) DEFAULT NULL AFTER `balance_after`',
    'SELECT "Column idempotency_key already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add indexes for verification
SET @idx_exists = 0;
SELECT COUNT(*) INTO @idx_exists FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND INDEX_NAME = 'ix_payments_verif';

SET @sql = IF(@idx_exists = 0,
    'ALTER TABLE `payments` ADD KEY `ix_payments_verif` (`verification_status`,`submitted_at`)',
    'SELECT "Index ix_payments_verif already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = 0;
SELECT COUNT(*) INTO @idx_exists FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND INDEX_NAME = 'ix_payments_verified_by';

SET @sql = IF(@idx_exists = 0,
    'ALTER TABLE `payments` ADD KEY `ix_payments_verified_by` (`verified_by`)',
    'SELECT "Index ix_payments_verified_by already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @idx_exists = 0;
SELECT COUNT(*) INTO @idx_exists FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND INDEX_NAME = 'ix_payments_resub';

SET @sql = IF(@idx_exists = 0,
    'ALTER TABLE `payments` ADD KEY `ix_payments_resub` (`resubmission_of`)',
    'SELECT "Index ix_payments_resub already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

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

-- Add foreign keys if they don't exist
SET @fk_exists = 0;
SELECT COUNT(*) INTO @fk_exists FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'bella_vista_oasis'
AND TABLE_NAME = 'payments'
AND CONSTRAINT_NAME = 'fk_payments_verified_by';

SET @sql = IF(@fk_exists = 0,
    'ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `administrators` (`id`) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT "FK fk_payments_verified_by already exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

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

SELECT 'payment_verification_migration.sql completed' AS status;