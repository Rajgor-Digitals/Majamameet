<?php
/**
 * Centralized MySQL-Backed Rate Limiter for MajamaMeet
 *
 * Security & Compatibility:
 * - Compatible with procedural PHP 8.5, MySQL/MariaDB, and InfinityFree shared hosting.
 * - Uses REMOTE_ADDR only (never blindly trusts X-Forwarded-For).
 * - Stores only HMAC-SHA256(action|id_type|identifier) keys — zero raw IPs or emails.
 * - Uses atomic INSERT ... ON DUPLICATE KEY UPDATE to avoid race conditions.
 * - Fails safely (db_error = true -> HTTP 503) on DB errors; never silently bypasses
 *   or falsely returns HTTP 429.
 */

require_once __DIR__ . '/security.php';

function mm_client_ip(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    return ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) ? $ip : 'unknown';
}

function mm_rate_limit_key(string $action, string $idType, string $identifier): string
{
    $payload = strtolower(trim($action)) . '|' . strtolower(trim($idType)) . '|' . strtolower(trim($identifier));
    return hash_hmac('sha256', $payload, mm_ticket_secret());
}

/**
 * Check a rate-limit bucket WITHOUT incrementing attempts.
 * Useful for failed-only limiters (login, OTP verify).
 *
 * @return array{allowed:bool, attempts:int, retry_after:int, db_error:bool}
 */
function mm_rate_limit_check(
    mysqli $conn,
    string $action,
    string $idType,
    string $identifier,
    int $maxAttempts,
    int $windowSeconds
): array {
    $now = time();
    $key = mm_rate_limit_key($action, $idType, $identifier);

    try {
        $stmt = mysqli_prepare($conn, 'SELECT `attempts`, `expires_at` FROM `rate_limits` WHERE `bucket_key` = ? LIMIT 1');
        if (!$stmt) {
            throw new RuntimeException('Prepare failed for rate_limit check');
        }
        mysqli_stmt_bind_param($stmt, 's', $key);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = ($res instanceof mysqli_result) ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$row || (int) $row['expires_at'] <= $now) {
            return ['allowed' => true, 'attempts' => 0, 'retry_after' => 0, 'db_error' => false];
        }

        $attempts = (int) $row['attempts'];
        $retryAfter = max(1, (int) $row['expires_at'] - $now);
        return [
            'allowed' => $attempts < $maxAttempts,
            'attempts' => $attempts,
            'retry_after' => $attempts >= $maxAttempts ? $retryAfter : 0,
            'db_error' => false,
        ];
    } catch (Throwable $e) {
        error_log('[MajamaMeet RateLimit Check Error] ' . $action . ': ' . $e->getMessage());
        return ['allowed' => false, 'attempts' => 0, 'retry_after' => 30, 'db_error' => true];
    }
}

/**
 * Atomically increment a rate-limit bucket and evaluate whether it is allowed.
 *
 * @return array{allowed:bool, attempts:int, retry_after:int, db_error:bool}
 */
function mm_rate_limit_hit(
    mysqli $conn,
    string $action,
    string $idType,
    string $identifier,
    int $maxAttempts,
    int $windowSeconds,
    bool $allowCleanup = true
): array {
    $now = time();
    $expiresAt = $now + $windowSeconds;
    $key = mm_rate_limit_key($action, $idType, $identifier);
    $safeAction = substr(strtolower(trim($action)), 0, 40);

    try {
        $upsertSql = 'INSERT INTO `rate_limits` (`bucket_key`, `action`, `attempts`, `window_start`, `expires_at`)
                      VALUES (?, ?, 1, ?, ?)
                      ON DUPLICATE KEY UPDATE
                          `attempts` = IF(`expires_at` <= ?, 1, `attempts` + 1),
                          `window_start` = IF(`expires_at` <= ?, ?, `window_start`),
                          `expires_at` = IF(`expires_at` <= ?, ?, `expires_at`)';
        $stmt = mysqli_prepare($conn, $upsertSql);
        if (!$stmt) {
            throw new RuntimeException('Prepare failed for rate_limit upsert');
        }
        mysqli_stmt_bind_param(
            $stmt,
            'ssiiiiiii',
            $key,
            $safeAction,
            $now,
            $expiresAt,
            $now,
            $now,
            $now,
            $now,
            $expiresAt
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $readStmt = mysqli_prepare($conn, 'SELECT `attempts`, `expires_at` FROM `rate_limits` WHERE `bucket_key` = ? LIMIT 1');
        if (!$readStmt) {
            throw new RuntimeException('Prepare failed for rate_limit readback');
        }
        mysqli_stmt_bind_param($readStmt, 's', $key);
        mysqli_stmt_execute($readStmt);
        $res = mysqli_stmt_get_result($readStmt);
        $row = ($res instanceof mysqli_result) ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($readStmt);

        if (!$row) {
            throw new RuntimeException('Missing rate_limit row after atomic upsert');
        }

        // Probabilistic lightweight cleanup (~2% of hits) — no cron required
        if ($allowCleanup && random_int(1, 50) === 1) {
            mm_rate_limit_cleanup($conn, 100);
        }

        $attempts = (int) $row['attempts'];
        $retryAfter = max(1, (int) $row['expires_at'] - $now);
        return [
            'allowed' => $attempts <= $maxAttempts,
            'attempts' => $attempts,
            'retry_after' => $attempts > $maxAttempts ? $retryAfter : 0,
            'db_error' => false,
        ];
    } catch (Throwable $e) {
        error_log('[MajamaMeet RateLimit Hit Error] ' . $action . ': ' . $e->getMessage());
        return ['allowed' => false, 'attempts' => 0, 'retry_after' => 30, 'db_error' => true];
    }
}

/**
 * Clear a single specific rate-limit bucket (e.g., failed login for IP+email after success).
 */
function mm_rate_limit_clear(mysqli $conn, string $action, string $idType, string $identifier): void
{
    $key = mm_rate_limit_key($action, $idType, $identifier);
    try {
        $stmt = mysqli_prepare($conn, 'DELETE FROM `rate_limits` WHERE `bucket_key` = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $key);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } catch (Throwable $e) {
        error_log('[MajamaMeet RateLimit Clear Error] ' . $action . ': ' . $e->getMessage());
    }
}

/**
 * Remove expired rate-limit records in bounded batches.
 */
function mm_rate_limit_cleanup(mysqli $conn, int $limit = 100): int
{
    $now = time();
    $safeLimit = max(1, min(1000, $limit));
    try {
        $stmt = mysqli_prepare($conn, 'DELETE FROM `rate_limits` WHERE `expires_at` < ? LIMIT ?');
        if (!$stmt) {
            return 0;
        }
        mysqli_stmt_bind_param($stmt, 'ii', $now, $safeLimit);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return max(0, $deleted);
    } catch (Throwable $e) {
        error_log('[MajamaMeet RateLimit Cleanup Error] ' . $e->getMessage());
        return 0;
    }
}

/**
 * Emit a standard HTTP 429 or 503 response (JSON or plain HTML/redirect).
 */
function mm_rate_limit_deny_json(array $result, string $limitMsg = 'Too many requests. Please try again later.'): void
{
    if (!empty($result['db_error'])) {
        http_response_code(503);
        header('Retry-After: 30');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Service temporarily unavailable. Please try again shortly.']);
        exit();
    }
    $retryAfter = max(1, (int) ($result['retry_after'] ?? 60));
    http_response_code(429);
    header('Retry-After: ' . $retryAfter);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'status' => 'error',
        'message' => $limitMsg,
        'retry_after' => $retryAfter,
    ]);
    exit();
}

function mm_rate_limit_status_headers(array $result): void
{
    if (!empty($result['db_error'])) {
        http_response_code(503);
        header('Retry-After: 30');
    } else {
        http_response_code(429);
        header('Retry-After: ' . max(1, (int) ($result['retry_after'] ?? 60)));
    }
}
