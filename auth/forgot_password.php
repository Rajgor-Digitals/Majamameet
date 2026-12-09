<?php
session_start();

if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$submitted = false;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? '');
    if (!empty($email)) {
        $submitted = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Forgot Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=0.7">
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css">
</head>

<body>
    <div class="wrappers">
        <h2 style="font-family: 'Baloo 2', cursive; color: #ff6b6b; margin-bottom: 16px;">Reset Password</h2>
        <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">

        <form method="POST">
            <h1>Forgot Password</h1>

            <?php if ($submitted): ?>
                <div style="background:#e6fffa; color:#0f766e; padding:12px; border-radius:8px; margin-bottom:15px; font-size:0.9rem; font-weight:600;">
                    If an account exists for <strong><?php echo htmlspecialchars($email); ?></strong>, please contact
                    <a href="mailto:majamameet@gmail.com" style="color:#00BFA6;">majamameet@gmail.com</a>
                    (email reset links require an SMTP mail server in production).
                </div>
            <?php else: ?>
                <p style="margin-bottom: 10px;">Enter your registered email address to request a password reset.</p>
                <div class="inputbox">
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
                <div class="btw">
                    <button type="submit">Request Reset</button>
                </div>
            <?php endif; ?>

            <p style="margin-top: 14px;">
                <a href="login.php" class="acc" style="margin-top: 0;">&larr; Back to Login</a>
            </p>
            <p style="margin-top: 8px;">
                <a href="../index.php" class="acc" style="margin-top: 0; color: #00BFA6;">&larr; Back to Home</a>
            </p>
        </form>
    </div>
</body>

</html>
