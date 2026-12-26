<?php
require '../DataBaseConn/db.php';
require_once '../includes/security.php';
require_once '../includes/rate_limit.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
    exit();
}

mm_require_json_csrf();

$gLimit = mm_rate_limit_hit($conn, 'google_login', 'ip', mm_client_ip(), 15, 900);
if (!$gLimit['allowed']) {
    mm_rate_limit_deny_json($gLimit, 'Too many sign-in attempts. Please wait a few minutes and try again.');
}

// Must match data-client_id in auth/login.php
$GOOGLE_CLIENT_ID = "729914594815-r93e13tc1jrtflsil0u5jd141j8ob7sj.apps.googleusercontent.com";

$data = json_decode(file_get_contents("php://input"), true);
$id_token = $data['credential'] ?? '';

if (empty($id_token)) {
    echo json_encode([
        "success" => false,
        "message" => "Missing Google credential token"
    ]);
    exit();
}

/**
 * Verify Google ID token server-side via Google's tokeninfo endpoint.
 */
function verifyGoogleIdToken(string $token): ?array
{
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($token);
    $response = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode === 200 && $body !== false) {
            $response = $body;
        }
    } else {
        $context = stream_context_create(['http' => ['timeout' => 10]]);
        $response = @file_get_contents($url, false, $context);
    }

    if ($response === false) {
        return null;
    }

    $payload = json_decode($response, true);
    return is_array($payload) ? $payload : null;
}

$payload = verifyGoogleIdToken($id_token);

if (
    !$payload ||
    !in_array(($payload['iss'] ?? ''), ['accounts.google.com', 'https://accounts.google.com'], true) ||
    ($payload['aud'] ?? '') !== $GOOGLE_CLIENT_ID ||
    empty($payload['email']) ||
    (($payload['email_verified'] ?? false) !== true && ($payload['email_verified'] ?? '') !== 'true') ||
    empty($payload['exp']) ||
    (int) $payload['exp'] <= time()
) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired Google token"
    ]);
    exit();
}

$email = strtolower(trim($payload['email']));
$name = $payload['name'] ?? explode('@', $email)[0];

// Check if user already exists
$sql = "SELECT Name, password, is_verified, is_deleted FROM users WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($existing = mysqli_fetch_assoc($result)) {
    if (!empty($existing['is_deleted'])) {
        echo json_encode([
            "success" => false,
            "message" => "This account has been deleted. Please contact support to restore it."
        ]);
        exit();
    }
    $wasUnverified = ((int) ($existing['is_verified'] ?? 0) !== 1);
    if ($wasUnverified) {
        // Clear any unverified pre-registered password/name to prevent pre-account takeover
        $emptyPw = '';
        $verStmt = mysqli_prepare($conn, "UPDATE users SET Name = ?, password = ?, is_verified = 1 WHERE email = ?");
        mysqli_stmt_bind_param($verStmt, "sss", $name, $emptyPw, $email);
        mysqli_stmt_execute($verStmt);
        $existing['Name'] = $name;
        $existing['password'] = '';
    }

    unset(
        $_SESSION['pending_verify_email'],
        $_SESSION['pending_otp_hash'],
        $_SESSION['pending_otp_expires'],
        $_SESSION['pending_otp_attempts'],
        $_SESSION['otp_last_sent'],
        $_SESSION['reset_email'],
        $_SESSION['reset_otp_hash'],
        $_SESSION['reset_otp_expires'],
        $_SESSION['reset_otp_attempts'],
        $_SESSION['reset_otp_last_sent'],
        $_SESSION['reset_verified']
    );
    session_regenerate_id(true);
    mm_rotate_csrf_token();
    $_SESSION['email'] = $email;
    $_SESSION['name'] = $existing['Name'] ?: $name;

    if (($existing['password'] ?? '') === '') {
        $_SESSION['must_set_password'] = true;
    } else {
        unset($_SESSION['must_set_password']);
    }

    echo json_encode([
        "success" => true,
        "redirect" => "../user/dashboard.php"
    ]);
} else {
    // New user -> register with empty password (prompted on dashboard), pre-verified by Google
    $emptyPassword = "";
    $sql = "INSERT INTO users (email, Name, password, is_verified) VALUES (?, ?, ?, 1)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $email, $name, $emptyPassword);

    if (mysqli_stmt_execute($stmt)) {
        unset(
            $_SESSION['pending_verify_email'],
            $_SESSION['pending_otp_hash'],
            $_SESSION['pending_otp_expires'],
            $_SESSION['pending_otp_attempts'],
            $_SESSION['otp_last_sent'],
            $_SESSION['reset_email'],
            $_SESSION['reset_otp_hash'],
            $_SESSION['reset_otp_expires'],
            $_SESSION['reset_otp_attempts'],
            $_SESSION['reset_otp_last_sent'],
            $_SESSION['reset_verified']
        );
        session_regenerate_id(true);
        mm_rotate_csrf_token();
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $name;
        $_SESSION['must_set_password'] = true;

        echo json_encode([
            "success" => true,
            "redirect" => "../user/dashboard.php"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Database error while creating account"
        ]);
    }
}
?>
