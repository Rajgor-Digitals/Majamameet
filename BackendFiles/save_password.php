<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit();
}

$email = $_SESSION['email'];
$password = $_POST["password"] ?? '';
$confirm_password = $_POST["confirm_password"] ?? '';

if (strlen($password) < 8) {
    echo json_encode(["success" => false, "message" => "Password must be at least 8 characters long."]);
} elseif (!preg_match("/[A-Z]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one uppercase letter."]);
} elseif (!preg_match("/[0-9]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one number."]);
} elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
    echo json_encode(["success" => false, "message" => "Password must contain at least one special character/symbol."]);
} elseif ($password !== $confirm_password) {
    echo json_encode(["success" => false, "message" => "Passwords do not match."]);
} else {
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $sql = "UPDATE Users SET password = ? WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);

    if (mysqli_stmt_execute($stmt)) {
        unset($_SESSION['must_set_password']);
        echo json_encode(["success" => true, "message" => "Password set successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error. Try again."]);
    }
}

?>