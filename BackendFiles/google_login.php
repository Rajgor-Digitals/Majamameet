<?php
session_start();
require '../DataBaseConn/db.php';

// Get JSON data from frontend
$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['email']) && isset($data['name'])) {
    $email = $data['email'];
    $name = $data['name'];

    // 🔹 Check if user already exists
    $sql = "SELECT * FROM Users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        // ✅ Existing user -> login
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $name;

        echo json_encode([
            "success" => true,
            "redirect" => "../user/dashboard.php"
        ]);
    } else {
        // ✅ New user -> register with empty password
        $emptyPassword = "";
        $sql = "INSERT INTO Users (email, Name, password) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $email, $name, $emptyPassword);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['email'] = $email;
            $_SESSION['name'] = $name;
            $_SESSION['must_set_password'] = true; // 🔹 mark as first-time Google login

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
} else {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request"
    ]);
}
?>