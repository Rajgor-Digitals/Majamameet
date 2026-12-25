<?php
/**
 * CLI-Only Database Schema Migration Script for MajamaMeet
 *
 * Security:
 * - Blocked from all direct HTTP/web access via DataBaseConn/.htaccess AND the CLI guard below.
 * - Idempotent: checks existing columns and indexes before altering tables so repeated runs
 *   are safe and do not modify or delete existing data.
 *
 * Usage (local CLI):
 *   php DataBaseConn/update_schema.php
 *
 * On InfinityFree shared hosting (no SSH/CLI):
 *   Apply schema changes directly via phpMyAdmin after taking a database backup.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    exit(1);
}

require __DIR__ . '/db.php';

$hasFailures = false;

function table_exists(mysqli $conn, string $table): bool
{
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
    return ($res instanceof mysqli_result) && mysqli_num_rows($res) > 0;
}

function column_info(mysqli $conn, string $table, string $column): ?array
{
    $safeTable = str_replace('`', '', $table);
    $safeCol = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'");
    if ($res instanceof mysqli_result && mysqli_num_rows($res) > 0) {
        return mysqli_fetch_assoc($res) ?: null;
    }
    return null;
}

function index_exists(mysqli $conn, string $table, string $indexName): bool
{
    $safeTable = str_replace('`', '', $table);
    $safeIdx = mysqli_real_escape_string($conn, $indexName);
    $res = mysqli_query($conn, "SHOW INDEX FROM `{$safeTable}` WHERE Key_name = '{$safeIdx}'");
    return ($res instanceof mysqli_result) && mysqli_num_rows($res) > 0;
}

function run_migration(mysqli $conn, string $label, string $sql, bool &$hasFailures): void
{
    try {
        mysqli_query($conn, $sql);
        echo "[OK]      {$label}\n";
    } catch (Throwable $e) {
        $hasFailures = true;
        error_log("[MajamaMeet Migration Error] {$label}: " . $e->getMessage());
        echo "[FAILED]  {$label} (check PHP error log for details)\n";
    }
}

function ensure_column(mysqli $conn, string $table, string $column, string $definition, bool &$hasFailures): void
{
    $label = "{$table}.{$column}";
    if (column_info($conn, $table, $column) !== null) {
        echo "[SKIP]    Column {$label} already exists\n";
        return;
    }
    run_migration(
        $conn,
        "Add column {$label}",
        "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}",
        $hasFailures
    );
}

function drop_column_if_exists(mysqli $conn, string $table, string $column, bool &$hasFailures): void
{
    $label = "{$table}.{$column}";
    if (column_info($conn, $table, $column) === null) {
        echo "[SKIP]    Legacy column {$label} already removed\n";
        return;
    }
    run_migration(
        $conn,
        "Drop legacy column {$label}",
        "ALTER TABLE `{$table}` DROP COLUMN `{$column}`",
        $hasFailures
    );
}

function ensure_unique_key(mysqli $conn, string $table, string $indexName, string $columnsSql, bool &$hasFailures): void
{
    $label = "{$table}.{$indexName}";
    if (index_exists($conn, $table, $indexName)) {
        echo "[SKIP]    Unique key {$label} already exists\n";
        return;
    }
    run_migration(
        $conn,
        "Add unique key {$label}",
        "ALTER TABLE `{$table}` ADD UNIQUE KEY `{$indexName}` ({$columnsSql})",
        $hasFailures
    );
}

function ensure_index(mysqli $conn, string $table, string $indexName, string $columnsSql, bool &$hasFailures): void
{
    $label = "{$table}.{$indexName}";
    if (index_exists($conn, $table, $indexName)) {
        echo "[SKIP]    Index {$label} already exists\n";
        return;
    }
    run_migration(
        $conn,
        "Add index {$label}",
        "ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})",
        $hasFailures
    );
}

// Resolve table casing safely (prefer canonical lowercase 'users')
$usersTable = table_exists($conn, 'users') ? 'users' : 'Users';

// 1. Update events table
echo "Updating events table...\n";
ensure_column($conn, 'events', 'is_private', 'TINYINT(1) DEFAULT 0', $hasFailures);
ensure_column($conn, 'events', 'approval_required', 'TINYINT(1) DEFAULT 0', $hasFailures);

// 2. Update event_participants table
echo "Updating event_participants table...\n";
$ticketCol = column_info($conn, 'event_participants', 'ticket_id');
if ($ticketCol !== null && strtoupper((string) ($ticketCol['Null'] ?? '')) === 'YES') {
    echo "[SKIP]    event_participants.ticket_id is already nullable\n";
} else {
    run_migration(
        $conn,
        'Modify event_participants.ticket_id to nullable VARCHAR(50)',
        'ALTER TABLE `event_participants` MODIFY `ticket_id` VARCHAR(50) NULL',
        $hasFailures
    );
}

ensure_column($conn, 'event_participants', 'status', "ENUM('pending','approved','rejected') DEFAULT 'pending'", $hasFailures);
ensure_column($conn, 'event_participants', 'ticket_status', "ENUM('unused','used') DEFAULT 'unused'", $hasFailures);
ensure_column($conn, 'event_participants', 'guest_count', 'INT NOT NULL DEFAULT 1', $hasFailures);
ensure_column($conn, 'event_participants', 'family_members', 'TEXT NULL', $hasFailures);
ensure_column($conn, 'event_participants', 'requested_at', 'DATETIME DEFAULT CURRENT_TIMESTAMP', $hasFailures);
ensure_column($conn, 'event_participants', 'approved_at', 'DATETIME NULL', $hasFailures);
ensure_column($conn, 'event_participants', 'checked_in_at', 'DATETIME NULL', $hasFailures);
ensure_unique_key($conn, 'event_participants', 'unique_participant', '`user_email`, `event_code`', $hasFailures);

// 3. Update Users table for Email verification & 7-day change cooldowns
echo "Updating {$usersTable} table...\n";
ensure_column($conn, $usersTable, 'is_verified', 'TINYINT(1) NOT NULL DEFAULT 0', $hasFailures);
ensure_column($conn, $usersTable, 'name_changed_at', 'DATETIME NULL', $hasFailures);
ensure_column($conn, $usersTable, 'password_changed_at', 'DATETIME NULL', $hasFailures);
drop_column_if_exists($conn, $usersTable, 'otp_code', $hasFailures);
drop_column_if_exists($conn, $usersTable, 'otp_expires_at', $hasFailures);

// 4. Add Soft Delete columns across Users, events, and event_participants
echo "Checking soft delete columns...\n";
ensure_column($conn, $usersTable, 'is_deleted', 'TINYINT(1) NOT NULL DEFAULT 0', $hasFailures);
ensure_column($conn, $usersTable, 'deleted_at', 'DATETIME NULL', $hasFailures);
ensure_column($conn, 'events', 'is_deleted', 'TINYINT(1) NOT NULL DEFAULT 0', $hasFailures);
ensure_column($conn, 'events', 'deleted_at', 'DATETIME NULL', $hasFailures);
ensure_column($conn, 'event_participants', 'is_deleted', 'TINYINT(1) NOT NULL DEFAULT 0', $hasFailures);
ensure_column($conn, 'event_participants', 'deleted_at', 'DATETIME NULL', $hasFailures);

// 5. Add performance indexes & UNIQUE ticket_id (Task 04)
echo "Checking performance indexes and ticket_id uniqueness...\n";
ensure_index($conn, 'events', 'idx_events_host_deleted_date', '`host_email`, `is_deleted`, `event_date`', $hasFailures);
ensure_index($conn, 'event_participants', 'idx_ep_event_status_deleted', '`event_code`, `status`, `is_deleted`', $hasFailures);

// Only add unique_ticket_id after verifying there are zero empty or duplicate ticket IDs
if (index_exists($conn, 'event_participants', 'unique_ticket_id')) {
    echo "[SKIP]    Unique key event_participants.unique_ticket_id already exists\n";
} else {
    $emptyCnt = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM `event_participants` WHERE `ticket_id` = ''"))[0] ?? 0);
    $dupRes = mysqli_query($conn, "SELECT `ticket_id`, COUNT(*) AS cnt FROM `event_participants` WHERE `ticket_id` IS NOT NULL AND `ticket_id` <> '' GROUP BY `ticket_id` HAVING cnt > 1");
    $dupCnt = ($dupRes instanceof mysqli_result) ? mysqli_num_rows($dupRes) : 0;
    if ($emptyCnt > 0 || $dupCnt > 0) {
        $hasFailures = true;
        error_log("[MajamaMeet Migration Error] Cannot add unique_ticket_id: empty={$emptyCnt}, duplicates={$dupCnt}");
        echo "[FAILED]  event_participants.unique_ticket_id blocked (empty={$emptyCnt}, duplicate_groups={$dupCnt})\n";
    } else {
        ensure_unique_key($conn, 'event_participants', 'unique_ticket_id', '`ticket_id`', $hasFailures);
    }
}

// 6. Create persistent rate_limits table (Task 07)
echo "Checking rate_limits table...\n";
if (table_exists($conn, 'rate_limits')) {
    echo "[SKIP]    Table rate_limits already exists\n";
} else {
    run_migration(
        $conn,
        'Create table rate_limits',
        "CREATE TABLE IF NOT EXISTS `rate_limits` (
            `bucket_key` CHAR(64) NOT NULL,
            `action` VARCHAR(40) NOT NULL,
            `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
            `window_start` INT UNSIGNED NOT NULL,
            `expires_at` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`bucket_key`),
            INDEX `idx_rate_limits_expires` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        $hasFailures
    );
}

if ($hasFailures) {
    echo "Database update finished with errors. Review the PHP error log.\n";
    exit(1);
}

echo "Database update completed cleanly.\n";
exit(0);
