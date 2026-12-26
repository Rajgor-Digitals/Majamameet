<?php
require_once __DIR__ . '/error_handler.php';

function mm_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['REQUEST_SCHEME']) && strtolower((string) $_SERVER['REQUEST_SCHEME']) === 'https') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function mm_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = mm_is_https();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $isHttps ? '1' : '0');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

mm_start_session();

/**
 * Return the per-session CSRF token, generating one if absent.
 */
function mm_csrf_token(): string
{
    if (empty($_SESSION['mm_csrf_token']) || !is_string($_SESSION['mm_csrf_token'])) {
        $_SESSION['mm_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['mm_csrf_token'];
}

/**
 * Rotate the CSRF token (call on privilege changes such as login/OTP/reset).
 */
function mm_rotate_csrf_token(): string
{
    $_SESSION['mm_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['mm_csrf_token'];
}

/**
 * Clear the session cookie cleanly (matching Secure and SameSite attributes).
 */
function mm_clear_session_cookie(): void
{
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => '/',
            'secure' => mm_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function mm_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(mm_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify a submitted CSRF token (from POST body or X-CSRF-Token header).
 */
function mm_verify_csrf(?string $token = null): bool
{
    $sessionToken = $_SESSION['mm_csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Enforce CSRF for standard form POST handlers; redirects with flash on failure.
 */
function mm_require_csrf(string $redirectUrl): void
{
    if (!mm_verify_csrf()) {
        $_SESSION['mm_flash'] = [
            'message' => 'Your session expired or the request was invalid. Please try again.',
            'type' => 'error'
        ];
        header('Location: ' . $redirectUrl);
        exit();
    }
}

/**
 * Enforce CSRF for JSON API endpoints; returns 403 JSON on failure.
 */
function mm_require_json_csrf(): void
{
    if (!mm_verify_csrf()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit();
    }
}

/**
 * Legacy ticket-signing secret formula preserved exactly for backward compatibility
 * with previously emailed ticket links.
 */
function mm_legacy_ticket_secret(): string
{
    static $legacySecret = null;
    if ($legacySecret !== null) {
        return $legacySecret;
    }

    $parts = ['majamameet_ticket_access_v1'];
    $dbCfgPath = dirname(__DIR__) . '/DataBaseConn/db_config.php';
    if (is_file($dbCfgPath)) {
        $dbCfg = require $dbCfgPath;
        if (is_array($dbCfg)) {
            $parts[] = json_encode($dbCfg);
        }
    }
    $mailCfgPath = dirname(__DIR__) . '/DataBaseConn/mail_config.php';
    if (is_file($mailCfgPath)) {
        $mailCfg = require $mailCfgPath;
        if (is_array($mailCfg)) {
            $parts[] = (string) ($mailCfg['brevo_api_key'] ?? '');
            $parts[] = (string) ($mailCfg['from_email'] ?? '');
        }
    }

    $legacySecret = hash('sha256', implode('|', $parts));
    return $legacySecret;
}

/**
 * Return the active ticket-signing secret.
 * Prefers dedicated MM_APP_SECRET env var or DataBaseConn/app_config.php['app_secret']
 * when configured (non-placeholder, >= 32 chars); otherwise preserves legacy secret.
 */
function mm_ticket_secret(): string
{
    $envSecret = getenv('MM_APP_SECRET');
    if (is_string($envSecret)) {
        $envSecret = trim($envSecret);
        if (strlen($envSecret) >= 32 && strpos($envSecret, 'replace-with-') !== 0) {
            return hash('sha256', 'majamameet_app_secret_v2|' . $envSecret);
        }
    }

    $appCfgPath = dirname(__DIR__) . '/DataBaseConn/app_config.php';
    if (is_file($appCfgPath)) {
        $appCfg = require $appCfgPath;
        if (is_array($appCfg)) {
            $cfgSecret = trim((string) ($appCfg['app_secret'] ?? ''));
            if (strlen($cfgSecret) >= 32 && strpos($cfgSecret, 'replace-with-') !== 0) {
                return hash('sha256', 'majamameet_app_secret_v2|' . $cfgSecret);
            }
        }
    }

    return mm_legacy_ticket_secret();
}

/**
 * Generate a URL-safe HMAC token authorizing read-only view of a specific ticket.
 */
function mm_ticket_sign(string $eventCode, string $userEmail, string $ticketId): string
{
    $payload = strtoupper(trim($eventCode)) . '|' . strtolower(trim($userEmail)) . '|' . trim($ticketId);
    return substr(hash_hmac('sha256', $payload, mm_ticket_secret()), 0, 32);
}

/**
 * Verify a ticket access token in constant time against the active secret,
 * falling back to the legacy secret so previously emailed links remain valid.
 */
function mm_ticket_verify(string $eventCode, string $userEmail, string $ticketId, string $token): bool
{
    $token = trim($token);
    if ($token === '' || trim($eventCode) === '' || trim($userEmail) === '' || trim($ticketId) === '') {
        return false;
    }

    $payload = strtoupper(trim($eventCode)) . '|' . strtolower(trim($userEmail)) . '|' . trim($ticketId);
    $activeSecret = mm_ticket_secret();
    $expected = substr(hash_hmac('sha256', $payload, $activeSecret), 0, 32);
    if (hash_equals($expected, $token)) {
        return true;
    }

    $legacySecret = mm_legacy_ticket_secret();
    if (!hash_equals($activeSecret, $legacySecret)) {
        $legacyExpected = substr(hash_hmac('sha256', $payload, $legacySecret), 0, 32);
        return hash_equals($legacyExpected, $token);
    }

    return false;
}

/**
 * Generate a cryptographically secure, collision-checked ticket ID.
 * Format: MTK-XXXXXXXXXXXXXXXX (20 chars, 64 bits CSPRNG entropy, fits VARCHAR(50)).
 * Never falls back to weak PRNGs (rand, mt_rand, uniqid, md5).
 */
function mm_generate_ticket_id(mysqli $conn, int $maxAttempts = 10): string
{
    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM event_participants WHERE ticket_id = ? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('Failed to prepare ticket ID uniqueness check.');
    }

    try {
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $candidate = 'MTK-' . strtoupper(bin2hex(random_bytes(8)));
            mysqli_stmt_bind_param($stmt, 's', $candidate);
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Failed to execute ticket ID uniqueness check.');
            }
            $res = mysqli_stmt_get_result($stmt);
            if ($res instanceof mysqli_result && mysqli_num_rows($res) === 0) {
                return $candidate;
            }
        }
    } finally {
        mysqli_stmt_close($stmt);
    }

    throw new RuntimeException('Unable to generate a unique ticket ID after maximum attempts.');
}

if (!function_exists('mm_password_algo_and_options')) {
    /**
     * Return the preferred password hashing algorithm and modest shared-hosting-safe options.
     * Prefers Argon2id (16 MiB memory, 2 iterations, 1 thread) when supported by PHP,
     * otherwise falls back cleanly to PASSWORD_DEFAULT.
     */
    function mm_password_algo_and_options(): array
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return [
                'algo' => PASSWORD_ARGON2ID,
                'options' => [
                    'memory_cost' => 16384,
                    'time_cost' => 2,
                    'threads' => 1,
                ],
            ];
        }

        return [
            'algo' => PASSWORD_DEFAULT,
            'options' => [],
        ];
    }
}

if (!function_exists('mm_hash_password')) {
    /**
     * Hash a user password using Argon2id when supported, falling back safely to PASSWORD_DEFAULT.
     * Never logs or exposes plaintext passwords or hashes.
     */
    function mm_hash_password(string $password): string
    {
        $cfg = mm_password_algo_and_options();
        $hash = false;

        try {
            $hash = @password_hash($password, $cfg['algo'], $cfg['options']);
        } catch (Throwable $e) {
            $hash = false;
        }

        if (is_string($hash) && $hash !== '') {
            return $hash;
        }

        $fallback = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($fallback) || $fallback === '') {
            throw new RuntimeException('Password hashing failed.');
        }

        return $fallback;
    }
}
