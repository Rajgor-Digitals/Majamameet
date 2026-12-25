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

// Resolve table casing safely for both Windows XAMPP and Linux/MariaDB
$usersTable = table_exists($conn, 'Users') ? 'Users' : 'users';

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

if ($hasFailures) {
    echo "Database update finished with errors. Review the PHP error log.\n";
    exit(1);
}

echo "Database update completed cleanly.\n";
exit(0);
