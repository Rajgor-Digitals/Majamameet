<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."]);
    exit();
}

if (!isset($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit();
}

mm_require_json_csrf();

$email = $_SESSION['email'];

// Only allow initial password setup when account has no password or must_set_password is active
$chk = mysqli_prepare($conn, "SELECT password FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1");
mysqli_stmt_bind_param($chk, "s", $email);
mysqli_stmt_execute($chk);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
mysqli_stmt_close($chk);

if (!$row) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Account not found."]);
    exit();
}

if (($row['password'] ?? '') !== '') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Password is already set. Please update it from Profile Settings."]);
    exit();
}

$password = $_POST["password"] ?? '';
$confirm_password = $_POST["confirm_password"] ?? '';

if (strlen($password) < 8) {
    echo json_encode(["success" => false, "message" => "Password must be at least 8 characters long."]);
} elseif (strlen($password) > 72) {
    echo json_encode(["success" => false, "message" => "Password must be 72 characters or fewer."]);
} elseif (!preg_match("/[A-Z]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one uppercase letter."]);
} elseif (!preg_match("/[0-9]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one number."]);
} elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one special character/symbol."]);
} elseif ($password !== $confirm_password) {
    echo json_encode(["success" => false, "message" => "Passwords do not match."]);
} else {
    $hashed_password = mm_hash_password($password);
    $sql = "UPDATE users SET password = ? WHERE email = ? AND is_deleted = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            unset($_SESSION['must_set_password']);
            session_regenerate_id(true);
            mm_rotate_csrf_token();
            echo json_encode(["success" => true, "message" => "Password set successfully!"]);
        } else {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Account not found."]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Database error. Try again."]);
    }
}
?>