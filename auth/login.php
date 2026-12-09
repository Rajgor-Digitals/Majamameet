<?php
session_start();
require '../DataBaseConn/db.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM Users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if ($password === $row['password']) { // Use password_hash() in production
            $_SESSION['email'] = $email;
            $_SESSION['name'] = $row['Name'];
            header("Location: ../user/dashboard.php");
            exit();
        } else {
            $error = "Wrong password!";
        }
    } else {
        $error = "Email has not been registered!!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=0.7">
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css">
    <!-- Google Sign-In -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        /* Make Google button centered and professional */
        .google-btn-wrapper {
            display: flex;
            justify-content: center;
            margin: 25px 0;
        }

        .g_id_signin {
            border-radius: 8px !important;
            overflow: hidden;
        }
    </style>
</head>

<body>
    <div class="wrappers <?php echo !empty($error) ? 'shake' : ''; ?>" id="wrapper">
        <h2 style="font-family: 'Baloo 2', cursive; color: #ff6b6b; margin-bottom: 20px;">Welcome to MajamaMeet!</h2>
        <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">

        <form method="POST">
            <h1>Login</h1>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="inputbox">
                <input type="email" name="email" placeholder="Enter your email" required>
            </div>

            <div class="inputbox">
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
                <i class="fa-regular fa-eye" id="togglePassword"></i>
            </div>

            <div style="margin-bottom: 15px; text-align: right;">
                <input type="checkbox" id="rememberMe" name="rememberMe"
                    style="transform: scale(1.2); margin-right: 5px;">
                <label for="rememberMe" style="font-size: 0.95rem; color: #555;">Remember Me</label>
            </div>

            <div class="btw">
                <button type="submit">Enter Website</button>
            </div>

            <!-- Google Sign-In Button -->
            <div id="g_id_onload"
                data-client_id="729914594815-r93e13tc1jrtflsil0u5jd141j8ob7sj.apps.googleusercontent.com"
                data-callback="handleCredentialResponse" data-auto_prompt="false">
            </div>

            <div class="google-btn-wrapper">
                <div class="g_id_signin" data-type="standard" data-shape="rectangular" data-theme="outline"
                    data-text="signin_with" data-size="large" data-logo_alignment="left">
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jwt-decode/build/jwt-decode.min.js"></script>
    <script>
        function handleCredentialResponse(response) {
            const data = jwt_decode(response.credential);
            console.log("Google User:", data);

            // Show welcome popup
            alert("Welcome " + data.name + " (" + data.email + ")");

            // Send user data to PHP backend
            fetch("../BackendFiles/google_login.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    email: data.email,
                    name: data.name
                })
            })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        window.location.href = "../user/dashboard.php";
                    } else {
                        alert("Login failed: " + result.message);
                    }
                });
        }

        // Show/Hide Password Script
        const togglePassword = document.querySelector("#togglePassword");
        const password = document.querySelector("#password");

        togglePassword.addEventListener("click", function () {
            const type = password.getAttribute("type") === "password" ? "text" : "password";
            password.setAttribute("type", type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>

</html>