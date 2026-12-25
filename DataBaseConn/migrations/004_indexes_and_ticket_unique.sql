-- =====================================================================
-- Task 04 Migration: Performance Indexes & ticket_id Uniqueness
-- Target: MySQL / MariaDB (XAMPP local & InfinityFree production)
--
-- IMPORTANT SAFETY NOTES:
-- 1. Take a full database backup BEFORE running this migration.
-- 2. MySQL DDL statements (ALTER TABLE) IMPLICITLY COMMIT and cannot be
--    rolled back with ROLLBACK. Your SQL backup is the rollback path.
-- 3. Before adding unique_ticket_id on production, run the read-only
--    pre-check queries below and confirm BOTH return 0 rows!
-- =====================================================================

-- ---------------------------------------------------------------------
-- Pre-Check 1: Check for empty string ('') ticket IDs (MUST return 0)
-- ---------------------------------------------------------------------
SELECT id, event_code, user_email, status, ticket_id
FROM event_participants
WHERE ticket_id = '';

-- ---------------------------------------------------------------------
-- Pre-Check 2: Check for duplicate ticket IDs (MUST return 0)
-- ---------------------------------------------------------------------
SELECT ticket_id, COUNT(*) AS duplicate_count
FROM event_participants
WHERE ticket_id IS NOT NULL AND ticket_id <> ''
GROUP BY ticket_id
HAVING duplicate_count > 1;

-- ---------------------------------------------------------------------
-- Migration Statements (only run after Pre-Checks return 0 rows)
-- Note: Multiple NULL values are allowed in a MySQL UNIQUE index, so
-- pending private requests (ticket_id IS NULL) continue working cleanly.
-- ---------------------------------------------------------------------
ALTER TABLE `events`
    ADD INDEX `idx_events_host_deleted_date` (`host_email`, `is_deleted`, `event_date`);

ALTER TABLE `event_participants`
    ADD INDEX `idx_ep_event_status_deleted` (`event_code`, `status`, `is_deleted`);

ALTER TABLE `event_participants`
    ADD UNIQUE KEY `unique_ticket_id` (`ticket_id`);
