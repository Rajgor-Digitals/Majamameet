-- =====================================================================
-- Task 07 Migration: Persistent MySQL Rate-Limit Storage
-- Target: MySQL / MariaDB (XAMPP local & InfinityFree production)
--
-- Privacy: bucket_key stores only HMAC-SHA256 hashes (action|id_type|id).
--          No raw IP addresses or email addresses are ever stored.
-- Safety:  Additive CREATE TABLE IF NOT EXISTS; does not touch existing tables.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `rate_limits` (
    `bucket_key` CHAR(64) NOT NULL,
    `action` VARCHAR(40) NOT NULL,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
    `window_start` INT UNSIGNED NOT NULL,
    `expires_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`bucket_key`),
    INDEX `idx_rate_limits_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
