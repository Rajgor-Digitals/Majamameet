<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';
require '../includes/mailer.php';

if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ''));

    if (!mm_verify_csrf()) {
        $error = "Your session expired. Please refresh and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ((time() - (int) ($_SESSION['reset_otp_last_sent'] ?? 0)) < 60 && ($_SESSION['reset_email'] ?? '') === $email) {
        $wait = 60 - (time() - (int) $_SESSION['reset_otp_last_sent']);
        $error = "Please wait {$wait}s before requesting another reset code.";
    } else {
        $clientIp = mm_client_ip();
        $ipLimit = mm_rate_limit_hit($conn, 'forgot_pw', 'ip', $clientIp, 5, 900);
        $emailLimit = mm_rate_limit_hit($conn, 'forgot_pw', 'email', $email, 3, 900);
        if (!$ipLimit['allowed'] || !$emailLimit['allowed']) {
            $blocked = !$ipLimit['allowed'] ? $ipLimit : $emailLimit;
            mm_rate_limit_status_headers($blocked);
            $error = !empty($blocked['db_error'])
                ? "Service temporarily unavailable. Please try again shortly."
                : "Too many reset requests. Please wait a few minutes and try again.";
        } else {
        $stmt = mysqli_prepare($conn, "SELECT Name FROM users WHERE email = ? AND is_deleted = 0");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$user) {
            $error = "No registered account found with this email address.";
        } else {
            $otp = (string) random_int(100000, 999999);
            $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
            $expires_at = time() + 600; // 10 minutes

            $mailResult = sendOtpEmail($email, $user['Name'], $otp, 'reset');
            if (!$mailResult['success']) {
                $error = "Could not send reset code right now. Please try again.";
            } else {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_otp_hash'] = $otp_hash;
                $_SESSION['reset_otp_expires'] = $expires_at;
                $_SESSION['reset_otp_last_sent'] = time();
                $_SESSION['reset_verified'] = false;
                $_SESSION['reset_otp_attempts'] = 0;

                header("Location: reset_password.php");
                exit();
            }
        }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Forgot Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=1">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css?v=6">
</head>

<body>
    <div class="wrappers <?php echo !empty($error) ? 'shake' : ''; ?>">
        <h2 style="font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; color: #181A18; margin-bottom: 16px;">Reset Password</h2>
        <picture>
            <source srcset="../frontend/MajamaMeet_logo_design.webp" type="image/webp">
            <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo" width="512" height="512" decoding="async">
        </picture>

        <form method="POST">
            <?php echo mm_csrf_field(); ?>
            <h1>Forgot Password</h1>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <p style="margin-bottom: 10px;">Enter your registered email to receive a 6-digit reset OTP.</p>
            <div class="inputbox">
                <input type="email" name="email" placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="btw">
                <button type="submit">Send Reset Code</button>
            </div>

            <p style="margin-top: 14px;">
                <a href="login.php" class="acc" style="margin-top: 0;">&larr; Back to Login</a>
            </p>
        </form>
    </div>
</body>

</html>
