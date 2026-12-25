<?php
/**
 * Centralized Error Logging & Error Handling for MajamaMeet
 *
 * - Single-guard bootstrap (never registers duplicate handlers, never starts sessions).
 * - Uses PHP's native error_log() so logs stay outside public webroot where supported.
 * - PHP warnings/notices are logged privately and NEVER terminate requests or send HTTP 500.
 * - Uncaught exceptions and fatal errors return safe generic HTTP 500 responses with
 *   a correlation ID (JSON for APIs, friendly HTML for browser pages).
 * - Strips query strings and control characters to prevent token leaks and log injection.
 * - Includes recursion protection so errors inside logging/handlers cannot loop.
 */

if (!defined('MM_ERROR_HANDLER_INITIALIZED')) {
define('MM_ERROR_HANDLER_INITIALIZED', true);

error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

function mm_error_sanitize(string $value, int $maxLen = 500): string
{
    // Strip CR, LF, NUL and other ASCII control characters to prevent log injection
    $clean = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value);
    $clean = trim((string) $clean);
    if (strlen($clean) > $maxLen) {
        $clean = substr($clean, 0, $maxLen) . '...';
    }
    return $clean;
}

function mm_request_path(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($uri === '') {
        return PHP_SAPI === 'cli' ? 'CLI' : '/';
    }
    // Always exclude query strings so signed tokens/ticket IDs never enter logs
    $path = parse_url($uri, PHP_URL_PATH);
    return mm_error_sanitize(is_string($path) && $path !== '' ? $path : '/', 200);
}

function mm_correlation_id(): string
{
    static $id = null;
    if ($id === null) {
        try {
            $id = bin2hex(random_bytes(4));
        } catch (Throwable $e) {
            $id = substr(hash('sha256', microtime(true) . getmypid()), 0, 8);
        }
    }
    return $id;
}

function mm_expects_json(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }
    $headers = headers_list();
    foreach ($headers as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'application/json') !== false) {
            return true;
        }
    }
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    if (strpos($accept, 'application/json') !== false) {
        return true;
    }
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (strpos($contentType, 'application/json') !== false) {
        return true;
    }
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $jsonScripts = ['gate_scan_api.php', 'google_login.php', 'save_password.php'];
    return in_array($script, $jsonScripts, true);
}

/**
 * Safely write a structured, sanitized entry to PHP's private error log.
 * Never logs $_POST, $_COOKIE, $_SESSION, passwords, OTPs, tokens, or query strings.
 */
function mm_log_error(string $type, string $message, string $file = '', int $line = 0): string
{
    static $inLogger = false;
    $ref = mm_correlation_id();
    if ($inLogger) {
        return $ref;
    }
    $inLogger = true;
    try {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $safeType = mm_error_sanitize($type, 40);
        $safePath = mm_request_path();
        $safeMsg = mm_error_sanitize($message, 500);
        $location = '';
        if ($file !== '') {
            $safeFile = mm_error_sanitize(basename($file), 120);
            $location = " [{$safeFile}:{$line}]";
        }
        @error_log("[{$timestamp}] [MajamaMeet] [ref={$ref}] [{$safeType}] [path={$safePath}]{$location} {$safeMsg}");
    } catch (Throwable $ignored) {
        // Never leak logging failures to visitors
    } finally {
        $inLogger = false;
    }
    return $ref;
}

/**
 * Send a safe generic HTTP 500 response matching JSON API or HTML page expectations.
 */
function mm_send_safe_500(string $ref, ?bool $forceJson = null): void
{
    static $alreadySent = false;
    if ($alreadySent) {
        return;
    }
    $alreadySent = true;

    $isJson = ($forceJson !== null) ? $forceJson : mm_expects_json();
    $message = 'Something went wrong. Please try again later.';

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error (ref: {$ref}): {$message}\n");
        return;
    }

    if (!headers_sent()) {
        http_response_code(500);
        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
        } else {
            header('Content-Type: text/html; charset=utf-8');
        }
    }

    if ($isJson) {
        echo json_encode([
            'success' => false,
            'status' => 'error',
            'message' => $message,
            'ref' => $ref,
        ]);
        return;
    }

    $safeRef = htmlspecialchars($ref, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1.0\"><title>MajamaMeet | Error</title></head>"
        . "<body style=\"margin:0;padding:24px;font-family:Inter,Arial,sans-serif;background:#F6FFF2;color:#181A18;display:flex;align-items:center;justify-content:center;min-height:100vh;box-sizing:border-box;\">"
        . "<div style=\"max-width:440px;width:100%;background:#fff;border:1px solid #D9EBD3;border-radius:16px;padding:28px;text-align:center;box-shadow:0 8px 24px rgba(11,70,43,0.06);\">"
        . "<h1 style=\"font-size:1.3rem;margin:0 0 8px;color:#0B462B;\">Temporary Error</h1>"
        . "<p style=\"margin:0 0 14px;color:#4A554A;line-height:1.5;\">{$message}</p>"
        . "<p style=\"margin:0;font-size:0.8rem;color:#6B7280;\">Reference ID: <code>{$safeRef}</code></p>"
        . "</div></body></html>";
}

/**
 * Safely log a database error and terminate the current request with HTTP 500.
 */
function mm_handle_db_error(?mysqli $conn, string $contextLabel, ?bool $forceJson = null): void
{
    $detail = 'Database operation failed';
    if ($conn instanceof mysqli) {
        $err = @mysqli_error($conn);
        if ($err !== '') {
            $detail = $err;
        }
    } else {
        $connErr = @mysqli_connect_error();
        if (is_string($connErr) && $connErr !== '') {
            $detail = $connErr;
        }
    }
    $ref = mm_log_error('DB_ERROR', "{$contextLabel}: {$detail}");
    mm_send_safe_500($ref, $forceJson);
    exit(1);
}

set_error_handler(function (int $errno, string $errstr, string $errfile = '', int $errline = 0): bool {
    static $inErrorHandler = false;
    if ($inErrorHandler || !(error_reporting() & $errno)) {
        return false;
    }
    $inErrorHandler = true;
    try {
        $type = match ($errno) {
            E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 'WARNING',
            E_NOTICE, E_USER_NOTICE => 'NOTICE',
            E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
            E_USER_ERROR => 'USER_ERROR',
            default => "PHP_{$errno}",
        };
        $ref = mm_log_error($type, $errstr, $errfile, $errline);
        // Warnings/notices/deprecations are logged privately and MUST NOT terminate the request
        if ($errno === E_USER_ERROR) {
            mm_send_safe_500($ref);
            exit(1);
        }
    } catch (Throwable $ignored) {
        // Recursion guard: never crash inside the error handler
    } finally {
        $inErrorHandler = false;
    }
    return true;
});

set_exception_handler(function (Throwable $e): void {
    static $inExceptionHandler = false;
    if ($inExceptionHandler) {
        return;
    }
    $inExceptionHandler = true;
    try {
        $ref = mm_log_error(get_class($e), $e->getMessage(), $e->getFile(), $e->getLine());
        mm_send_safe_500($ref);
    } catch (Throwable $ignored) {
        // Recursion guard
    } finally {
        $inExceptionHandler = false;
    }
    exit(1);
});

register_shutdown_function(function (): void {
    static $inShutdown = false;
    if ($inShutdown) {
        return;
    }
    $inShutdown = true;
    try {
        $err = error_get_last();
        if (is_array($err) && in_array($err['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            $ref = mm_log_error('FATAL', (string) ($err['message'] ?? 'Fatal error'), (string) ($err['file'] ?? ''), (int) ($err['line'] ?? 0));
            mm_send_safe_500($ref);
        }
    } catch (Throwable $ignored) {
        // Recursion guard
    } finally {
        $inShutdown = false;
    }
});
}
