<?php
session_start();
header('Content-Type: application/json');
require '../DataBaseConn/db.php';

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
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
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

$email = $payload['email'];
$name = $payload['name'] ?? explode('@', $email)[0];

// Check if user already exists
$sql = "SELECT Name, password, is_verified FROM Users WHERE email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($existing = mysqli_fetch_assoc($result)) {
    if ((int) ($existing['is_verified'] ?? 0) !== 1) {
        $verStmt = mysqli_prepare($conn, "UPDATE Users SET is_verified = 1 WHERE email = ?");
        mysqli_stmt_bind_param($verStmt, "s", $email);
        mysqli_stmt_execute($verStmt);
    }

    session_regenerate_id(true);
    $_SESSION['email'] = $email;
    $_SESSION['name'] = $existing['Name'] ?: $name;

    if (($existing['password'] ?? '') === '') {
        $_SESSION['must_set_password'] = true;
    }

    echo json_encode([
        "success" => true,
        "redirect" => "../user/dashboard.php"
    ]);
} else {
    // New user -> register with empty password (prompted on dashboard), pre-verified by Google
    $emptyPassword = "";
    $sql = "INSERT INTO Users (email, Name, password, is_verified) VALUES (?, ?, ?, 1)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $email, $name, $emptyPassword);

    if (mysqli_stmt_execute($stmt)) {
        session_regenerate_id(true);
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
