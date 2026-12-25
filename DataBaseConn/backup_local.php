<?php
/**
 * CLI-Only Local Database Backup Script for MajamaMeet
 *
 * Security:
 * - Refuses all HTTP/browser requests with HTTP 403 Forbidden.
 * - Also blocked from direct web access by DataBaseConn/.htaccess.
 * - Uses pure PHP mysqli (no mysqldump dependency, no DB passwords in shell args).
 * - Saves timestamped SQL backups strictly OUTSIDE the project directory/webroot.
 * - Preserves ALL table structures, indexes, and constraints; skips ephemeral rate_limits data.
 * - Never includes db_config.php, mail_config.php, or app_config.php in SQL dumps.
 * - Never deletes existing backups automatically.
 *
 * Usage (local XAMPP):
 *   C:\xampp\php\php.exe DataBaseConn\backup_local.php
 *   C:\xampp\php\php.exe DataBaseConn\backup_local.php --dir="D:\Backups\MajamaMeet"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    exit(1);
}

$projectRoot = realpath(dirname(__DIR__));
$defaultDir = dirname($projectRoot) . DIRECTORY_SEPARATOR . 'MajamaMeet_Backups';
$backupDir = $defaultDir;

foreach ($argv ?? [] as $arg) {
    if (strpos($arg, '--dir=') === 0) {
        $candidate = trim(substr($arg, 6), " \t\n\r\0\x0B\"'");
        if ($candidate !== '') {
            $backupDir = $candidate;
        }
    }
}

if (!is_dir($backupDir)) {
    if (!@mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
        fwrite(STDERR, "[ERROR] Could not create backup directory outside the project root.\n");
        exit(1);
    }
}

$resolvedBackupDir = realpath($backupDir);
if ($resolvedBackupDir === false) {
    fwrite(STDERR, "[ERROR] Could not resolve backup directory path.\n");
    exit(1);
}

// Refuse to store SQL backups inside the public project/webroot directory
$normRoot = rtrim(strtolower(str_replace('\\', '/', $projectRoot)), '/') . '/';
$normDest = rtrim(strtolower(str_replace('\\', '/', $resolvedBackupDir)), '/') . '/';
if (strpos($normDest, $normRoot) === 0 || $normDest === $normRoot) {
    fwrite(STDERR, "[ERROR] Backup destination must be OUTSIDE the project directory.\n");
    exit(1);
}

require __DIR__ . '/db.php';

// Tables whose schema is preserved, but ephemeral runtime data is skipped
$schemaOnlyTables = ['rate_limits'];

$timestamp = date('Y-m-d_His');
$filename = "majamameet_local_{$timestamp}.sql";
$targetPath = $resolvedBackupDir . DIRECTORY_SEPARATOR . $filename;

if (file_exists($targetPath)) {
    fwrite(STDERR, "[ERROR] Backup file already exists; refusing to overwrite.\n");
    exit(1);
}

try {
    $tablesRes = mysqli_query($conn, 'SHOW TABLES');
    if (!$tablesRes) {
        throw new RuntimeException('Failed to enumerate database tables.');
    }

    $tables = [];
    while ($row = mysqli_fetch_row($tablesRes)) {
        $tables[] = (string) $row[0];
    }
    if (empty($tables)) {
        throw new RuntimeException('No tables found in database.');
    }

    // Export in clean dependency order first (users -> events -> event_participants -> others)
    $preferredOrder = ['users', 'events', 'event_participants', 'rate_limits'];
    usort($tables, function (string $a, string $b) use ($preferredOrder): int {
        $ia = array_search($a, $preferredOrder, true);
        $ib = array_search($b, $preferredOrder, true);
        $pa = ($ia === false) ? 999 : $ia;
        $pb = ($ib === false) ? 999 : $ib;
        return $pa === $pb ? strcmp($a, $b) : ($pa <=> $pb);
    });

    $fh = @fopen($targetPath, 'wb');
    if ($fh === false) {
        throw new RuntimeException('Could not open backup destination file for writing.');
    }

    $write = function (string $chunk) use ($fh): void {
        if (fwrite($fh, $chunk) === false) {
            throw new RuntimeException('Write failed while creating backup.');
        }
    };

    $write("-- MajamaMeet Local Database Backup\n");
    $write('-- Generated: ' . gmdate('Y-m-d\TH:i:s\Z') . "\n");
    $write("-- Note: Does not contain config files or credentials.\n");
    $write("SET NAMES utf8mb4;\n");
    $write("SET FOREIGN_KEY_CHECKS=0;\n\n");

    $tableSummary = [];
    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', $table);
        $createRes = mysqli_query($conn, "SHOW CREATE TABLE `{$safeTable}`");
        if (!$createRes) {
            throw new RuntimeException("Failed to read schema for table {$table}.");
        }
        $createRow = mysqli_fetch_row($createRes);
        if (!$createRow || empty($createRow[1])) {
            throw new RuntimeException("Missing CREATE TABLE output for {$table}.");
        }

        $write("-- ------------------------------------------------------------\n");
        $write("-- Table structure for `{$safeTable}`\n");
        $write("-- ------------------------------------------------------------\n");
        $write("DROP TABLE IF EXISTS `{$safeTable}`;\n");
        $write($createRow[1] . ";\n\n");

        if (in_array(strtolower($table), $schemaOnlyTables, true)) {
            $write("-- Ephemeral data intentionally excluded for `{$safeTable}`\n\n");
            $tableSummary[] = "{$table} (schema only)";
            continue;
        }

        $dataRes = mysqli_query($conn, "SELECT * FROM `{$safeTable}`");
        if (!$dataRes) {
            throw new RuntimeException("Failed to read rows for table {$table}.");
        }

        $rowCount = 0;
        while ($row = mysqli_fetch_assoc($dataRes)) {
            $cols = array_map(fn($c) => '`' . str_replace('`', '``', (string) $c) . '`', array_keys($row));
            $vals = array_map(function ($v) use ($conn): string {
                if ($v === null) {
                    return 'NULL';
                }
                return "'" . mysqli_real_escape_string($conn, (string) $v) . "'";
            }, array_values($row));
            $write("INSERT INTO `{$safeTable}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n");
            $rowCount++;
        }
        mysqli_free_result($dataRes);
        $write("-- {$rowCount} row(s) exported for `{$safeTable}`\n\n");
        $tableSummary[] = "{$table} ({$rowCount} rows)";
    }

    $write("SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
    @chmod($targetPath, 0600);

    clearstatcache(true, $targetPath);
    $size = @filesize($targetPath);
    if ($size === false || $size <= 0) {
        throw new RuntimeException('Backup file verification failed (empty or missing).');
    }

    $sha256 = @hash_file('sha256', $targetPath) ?: 'unavailable';
    echo "[OK] Backup created successfully.\n";
    echo "File:   {$targetPath}\n";
    echo "Size:   {$size} bytes\n";
    echo "SHA256: {$sha256}\n";
    echo "Tables: " . implode(', ', $tableSummary) . "\n";
    exit(0);
} catch (Throwable $e) {
    if (isset($fh) && is_resource($fh)) {
        fclose($fh);
    }
    if (file_exists($targetPath)) {
        @unlink($targetPath);
    }
    error_log('[MajamaMeet Backup Error] ' . $e->getMessage());
    fwrite(STDERR, "[ERROR] Backup failed. Check the PHP error log for details.\n");
    exit(1);
}
