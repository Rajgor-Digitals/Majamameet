<?php
session_start();
require '../DataBaseConn/db.php';

// Redirect if already logged in
if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';

    $sql = "SELECT * FROM Users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $stored = $row['password'] ?? '';
        $isValid = false;

        if ($stored !== '') {
            $pwInfo = password_get_info($stored);
            if (!empty($pwInfo['algo'])) {
                $isValid = password_verify($password, $stored);
            } elseif (hash_equals($stored, $password)) {
                // Seamless upgrade: hash legacy plaintext password on login
                $isValid = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upStmt = mysqli_prepare($conn, "UPDATE Users SET password = ? WHERE email = ?");
                mysqli_stmt_bind_param($upStmt, "ss", $newHash, $email);
                mysqli_stmt_execute($upStmt);
            }
        }

        if ($isValid) {
            if ((int) ($row['is_verified'] ?? 0) !== 1) {
                $_SESSION['pending_verify_email'] = $email;
                header("Location: verify_otp.php?notice=unverified");
                exit();
            }

            session_regenerate_id(true);
            if (!empty($_POST['rememberMe'])) {
                setcookie(session_name(), session_id(), [
                    'expires' => time() + (30 * 24 * 60 * 60),
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            $_SESSION['email'] = $email;
            $_SESSION['name'] = $row['Name'];
            header("Location: ../user/dashboard.php");
            exit();
        }
    }

    // Generic error to prevent account enumeration
    $error = "Invalid email or password.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=1">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css?v=6">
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
        <h2 style="font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; color: #181A18; margin-bottom: 20px;">Welcome to MajamaMeet!</h2>
        <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">

        <form method="POST">
            <h1>Login</h1>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="error-message" id="googleError" style="display: none;"></div>

            <div class="inputbox">
                <input type="email" name="email" placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>

            <div class="inputbox">
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
                <i class="fa-regular fa-eye" id="togglePassword"></i>
            </div>

            <div style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                <label style="color: #555; cursor: pointer;">
                    <input type="checkbox" id="rememberMe" name="rememberMe"
                        style="transform: scale(1.15); margin-right: 5px;"
                        <?php echo !empty($_POST['rememberMe']) ? 'checked' : ''; ?>>
                    Remember Me
                </label>
                <a href="forgot_password.php" class="acc" style="margin-top: 0; font-size: 0.88rem;">Forgot Password?</a>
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

            <p style="margin-top: 10px;">
                Don't have an account? <a href="register.php" class="acc" style="margin-top: 0;">Sign Up</a>
            </p>
        </form>
    </div>

    <script>
        function showGoogleError(message) {
            const errEl = document.getElementById("googleError");
            errEl.textContent = message;
            errEl.style.display = "block";
        }

        function handleCredentialResponse(response) {
            // Send raw Google ID token to PHP backend for server-side verification
            fetch("../BackendFiles/google_login.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    credential: response.credential
                })
            })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        window.location.href = result.redirect || "../user/dashboard.php";
                    } else {
                        showGoogleError("Google Sign-In failed: " + result.message);
                    }
                })
                .catch(() => {
                    showGoogleError("Google Sign-In failed: Network error. Please try again.");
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