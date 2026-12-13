<?php
session_start();
require '../DataBaseConn/db.php';
require '../includes/mailer.php';

// Redirect if already logged in
if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';
$disposableDomains = [
    'mailinator.com', 'tempmail.com', '10minutemail.com', 'yopmail.com',
    'guerrillamail.com', 'throwawaymail.com', 'trashmail.com', 'fakeinbox.com'
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"] ?? '');
    $email = strtolower(trim($_POST["email"] ?? ''));
    $password = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirm_password"] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $domain = substr(strrchr($email, "@"), 1);
        if (in_array($domain, $disposableDomains, true)) {
            $error = "Disposable or temporary email addresses are not allowed.";
        } elseif (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
            $error = "This email domain does not appear to accept emails.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long.";
        } elseif (!preg_match("/[A-Z]/", $password)) {
            $error = "Password must contain at least one uppercase letter.";
        } elseif (!preg_match("/[0-9]/", $password)) {
            $error = "Password must contain at least one number.";
        } elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
            $error = "Password must contain at least one special character.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            // Check if email already exists
            $check_sql = "SELECT is_verified FROM Users WHERE email = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            $existing = mysqli_fetch_assoc($check_result);

            if ($existing && (int) ($existing['is_verified'] ?? 0) === 1) {
                $error = "An account with this email already exists.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $otp = (string) random_int(100000, 999999);
                $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
                $expires_at = time() + 600; // 10 minutes

                $mailResult = sendOtpEmail($email, $name, $otp);
                if (!$mailResult['success']) {
                    $error = "Verification email could not be sent: " . $mailResult['error'];
                } else {
                    if ($existing) {
                        // Unverified account retrying signup -> refresh details
                        $save_sql = "UPDATE Users SET Name = ?, password = ?, is_verified = 0 WHERE email = ?";
                        $save_stmt = mysqli_prepare($conn, $save_sql);
                        mysqli_stmt_bind_param($save_stmt, "sss", $name, $hashed_password, $email);
                    } else {
                        $save_sql = "INSERT INTO Users (Name, email, password, is_verified) VALUES (?, ?, ?, 0)";
                        $save_stmt = mysqli_prepare($conn, $save_sql);
                        mysqli_stmt_bind_param($save_stmt, "sss", $name, $email, $hashed_password);
                    }

                    if (mysqli_stmt_execute($save_stmt)) {
                        $_SESSION['pending_verify_email'] = $email;
                        $_SESSION['pending_otp_hash'] = $otp_hash;
                        $_SESSION['pending_otp_expires'] = $expires_at;
                        $_SESSION['otp_last_sent'] = time();
                        header("Location: verify_otp.php");
                        exit();
                    } else {
                        $error = "Could not create account. Please try again.";
                    }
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
    <title>MajamaMeet | Sign Up</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=1">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css?v=6">
</head>

<body>
    <div class="wrappers <?php echo !empty($error) ? 'shake' : ''; ?>">
        <h2 style="font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; color: #181A18; margin-bottom: 16px;">Join MajamaMeet!</h2>
        <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">

        <form method="POST">
            <h1>Sign Up</h1>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="inputbox">
                <input type="text" name="name" placeholder="Full Name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
            </div>

            <div class="inputbox">
                <input type="email" name="email" placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>

            <div class="inputbox">
                <input type="password" id="password" name="password" placeholder="Create password" required>
                <i class="fa-regular fa-eye" id="togglePassword"></i>
            </div>

            <div class="inputbox">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                <i class="fa-regular fa-eye" id="toggleConfirmPassword"></i>
            </div>

            <ul class="pwd-rules" aria-label="Password requirements">
                <li class="pwd-rule" id="rule-length"><input type="checkbox" tabindex="-1"> <span>8+ characters</span></li>
                <li class="pwd-rule" id="rule-upper"><input type="checkbox" tabindex="-1"> <span>1 uppercase (A-Z)</span></li>
                <li class="pwd-rule" id="rule-number"><input type="checkbox" tabindex="-1"> <span>1 number (0-9)</span></li>
                <li class="pwd-rule" id="rule-symbol"><input type="checkbox" tabindex="-1"> <span>1 special character</span></li>
            </ul>

            <div class="btw">
                <button type="submit">Send Verification Code</button>
            </div>

            <p style="margin-top: 14px;">
                Already have an account? <a href="login.php" class="acc" style="margin-top: 0;">Login</a>
            </p>
        </form>
    </div>

    <script>
        const togglePassword = document.querySelector("#togglePassword");
        const toggleConfirmPassword = document.querySelector("#toggleConfirmPassword");
        const password = document.querySelector("#password");
        const confirmPassword = document.querySelector("#confirm_password");

        togglePassword.addEventListener("click", function () {
            const type = password.getAttribute("type") === "password" ? "text" : "password";
            password.setAttribute("type", type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        toggleConfirmPassword.addEventListener("click", function () {
            const type = confirmPassword.getAttribute("type") === "password" ? "text" : "password";
            confirmPassword.setAttribute("type", type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        function checkPasswordRules() {
            const pwd = password.value;
            const rules = {
                length: pwd.length >= 8,
                upper: /[A-Z]/.test(pwd),
                number: /[0-9]/.test(pwd),
                symbol: /[^A-Za-z0-9]/.test(pwd)
            };
            Object.keys(rules).forEach((key) => {
                const li = document.getElementById('rule-' + key);
                const cb = li.querySelector('input[type="checkbox"]');
                li.classList.toggle('met', rules[key]);
                cb.checked = rules[key];
            });
        }

        password.addEventListener("input", checkPasswordRules);
    </script>
</body>

</html>
