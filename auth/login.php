<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';
require_once '../includes/mailer.php';

// Redirect if already logged in
if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';
$loginSuccess = false;
$redirectTarget = '../user/dashboard.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!mm_verify_csrf()) {
        $error = "Your session expired. Please refresh and try again.";
    } else {
        $email = strtolower(trim($_POST["email"] ?? ''));
        $password = $_POST["password"] ?? '';
        $clientIp = mm_client_ip();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email or password.";
        } else {
            $ipCheck = mm_rate_limit_check($conn, 'login', 'ip', $clientIp, 8, 900);
            $acctCheck = mm_rate_limit_check($conn, 'login', 'ip_email', $clientIp . '|' . $email, 5, 900);

            if (!$ipCheck['allowed'] || !$acctCheck['allowed']) {
                $blocked = !$ipCheck['allowed'] ? $ipCheck : $acctCheck;
                mm_rate_limit_status_headers($blocked);
                $error = !empty($blocked['db_error'])
                    ? "Service temporarily unavailable. Please try again shortly."
                    : "Too many failed login attempts. Please wait a few minutes and try again.";
            } else {
            $sql = "SELECT * FROM users WHERE email = ? AND is_deleted = 0";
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
                        if ($isValid) {
                            // Transparently upgrade existing hashes (e.g. bcrypt -> Argon2id)
                            // Conditional WHERE prevents overwriting a concurrent password change
                            try {
                                $pwCfg = mm_password_algo_and_options();
                                if (password_needs_rehash($stored, $pwCfg['algo'], $pwCfg['options'])) {
                                    $newHash = mm_hash_password($password);
                                    $rehashStmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ? AND password = ?");
                                    if ($rehashStmt) {
                                        mysqli_stmt_bind_param($rehashStmt, "sss", $newHash, $row['email'], $stored);
                                        mysqli_stmt_execute($rehashStmt);
                                        mysqli_stmt_close($rehashStmt);
                                    }
                                }
                            } catch (Throwable $e) {
                                // Never block an otherwise valid login if transparent rehashing fails
                            }
                        }
                    } elseif (hash_equals($stored, $password)) {
                        // Seamless upgrade: hash legacy plaintext password on login
                        $isValid = true;
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upStmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
                        mysqli_stmt_bind_param($upStmt, "ss", $newHash, $row['email']);
                        mysqli_stmt_execute($upStmt);
                    }
                }

                if ($isValid) {
                    if ((int) ($row['is_verified'] ?? 0) !== 1) {
                        $userEmail = $row['email'];
                        $samePending = (($_SESSION['pending_verify_email'] ?? '') === $userEmail);
                        $_SESSION['pending_verify_email'] = $userEmail;
                        $lastSent = (int) ($_SESSION['otp_last_sent'] ?? 0);
                        $needNewOtp = !$samePending || empty($_SESSION['pending_otp_hash']) || (time() - $lastSent) >= 60;
                        if ($needNewOtp) {
                            $otp = (string) random_int(100000, 999999);
                            $mailResult = sendOtpEmail($userEmail, $row['Name'] ?? 'User', $otp);
                            if (empty($mailResult['success'])) {
                                $error = "Your email is unverified and we could not send a verification code right now. Please try again.";
                            } else {
                                $_SESSION['pending_otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
                                $_SESSION['pending_otp_expires'] = time() + 600;
                                $_SESSION['otp_last_sent'] = time();
                                $_SESSION['pending_otp_attempts'] = 0;
                                header("Location: verify_otp.php?notice=unverified");
                                exit();
                            }
                        } else {
                            header("Location: verify_otp.php?notice=unverified");
                            exit();
                        }
                    } else {
                        mm_rate_limit_clear($conn, 'login', 'ip_email', $clientIp . '|' . $email);
                        session_regenerate_id(true);
                        mm_rotate_csrf_token();
                        if (!empty($_POST['rememberMe'])) {
                            setcookie(session_name(), session_id(), [
                                'expires' => time() + (30 * 24 * 60 * 60),
                                'path' => '/',
                                'secure' => mm_is_https(),
                                'httponly' => true,
                                'samesite' => 'Lax',
                            ]);
                        }
                        $_SESSION['email'] = $row['email'];
                        $_SESSION['name'] = $row['Name'];
                        $loginSuccess = true;
                    }
                }
            }

            if (!$loginSuccess && $error === '') {
                // Count only failed login attempts (never clear shared IP bucket on success)
                mm_rate_limit_hit($conn, 'login', 'ip', $clientIp, 8, 900);
                mm_rate_limit_hit($conn, 'login', 'ip_email', $clientIp . '|' . $email, 5, 900);
                // Generic error to prevent account enumeration
                $error = "Invalid email or password.";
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
    <title>MajamaMeet | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=2">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css?v=20">
    <!-- Google Sign-In -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>

<body class="auth-body">
    <div class="auth-split">
        <!-- Left: Clean White Form Panel -->
        <div class="auth-form-side">
            <div class="auth-brand-bar">
                <div class="auth-brand-inner">
                    <a href="../index.php" class="auth-wordmark">MajamaMeet</a>
                    <a href="register.php" class="auth-top-link">Sign up free</a>
                </div>
            </div>

            <div class="auth-card <?php echo !empty($error) ? 'shake' : ''; ?>" id="wrapper">
                <div class="login-form-view <?php echo $loginSuccess ? 'hidden' : ''; ?>" id="loginFormView">
                    <div class="auth-head">
                        <h1>Log in to <span>MajamaMeet</span></h1>
                        <p>Access your hosted events, attendee approvals, and digital QR passes.</p>
                    </div>

                    <form method="POST" id="loginForm">
                    <?php echo mm_csrf_field(); ?>
                    <?php if (!empty($error)): ?>
                        <div class="error-message"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <div class="error-message" id="googleError" style="display: none;"></div>

                    <div class="auth-field">
                        <label for="email">Email address</label>
                        <div class="inputbox has-icon">
                            <i class="fa-regular fa-envelope field-icon"></i>
                            <input type="email" id="email" name="email" placeholder="you@example.com"
                                autocomplete="email"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="inputbox has-icon">
                            <i class="fa-solid fa-lock field-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" required>
                            <button type="button" class="eye-toggle-btn" id="togglePassword" aria-label="Toggle password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="auth-meta">
                        <label class="auth-remember">
                            <input type="checkbox" id="rememberMe" name="rememberMe"
                                <?php echo !empty($_POST['rememberMe']) ? 'checked' : ''; ?>>
                            <span>Remember me</span>
                        </label>
                        <a href="forgot_password.php" class="acc">Forgot password?</a>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="loginSubmitBtn">Log in</button>

                    <div class="auth-divider"><span>OR</span></div>

                    <!-- Google Sign-In Button (exact Log in box size & width) -->
                    <div class="google-btn-wrapper" id="googleBtnWrapper">
                        <div class="google-visual-btn" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                            </svg>
                            <span>Sign in with Google</span>
                        </div>
                        <div id="googleSignInBtn" class="google-gsi-overlay"></div>
                    </div>

                    <p class="auth-switch">
                        Don't have an account? <a href="register.php" class="acc">Sign up free</a>
                    </p>
                </form>
                </div>

                <!-- Animated Success & Redirect View -->
                <div class="login-success-view <?php echo $loginSuccess ? 'active' : ''; ?>" id="loginSuccessView">
                    <div class="lc-wrapper">
                        <svg class="login-checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                            <circle class="lc-circle" cx="26" cy="26" r="25" fill="none" />
                            <path class="lc-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
                        </svg>
                    </div>
                    <h2 class="login-success-title">Login Successful!</h2>
                    <p class="login-success-sub">Redirecting to your dashboard...</p>
                </div>
            </div>
        </div>

        <!-- Right: Brevo Lime-Mint Brand Panel (Desktop) -->
        <aside class="auth-brand-side" aria-hidden="true">
            <div class="brand-showcase">
                <span class="showcase-pill"><i class="fa-solid fa-wand-magic-sparkles"></i> 100% Free Event Platform</span>
                <h2>Manage every event, approval, and QR ticket in one place.</h2>
                <ul class="showcase-list">
                    <li><i class="fa-solid fa-circle-check"></i> Create public or private events in under a minute</li>
                    <li><i class="fa-solid fa-circle-check"></i> Approve attendee requests with instant email alerts</li>
                    <li><i class="fa-solid fa-circle-check"></i> Validate QR tickets at entry right from your phone</li>
                </ul>
                <div class="showcase-ticket">
                    <div class="st-qr"><i class="fa-solid fa-qrcode"></i></div>
                    <div>
                        <div class="st-title">Digital QR Entry Pass</div>
                        <div class="st-sub">Instant generation &bull; Zero paper</div>
                    </div>
                </div>
            </div>
        </aside>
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
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": <?= json_encode(mm_csrf_token()) ?>
                },
                body: JSON.stringify({
                    credential: response.credential
                })
            })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        showLoginSuccessAndRedirect(result.redirect || "../user/dashboard.php");
                    } else {
                        showGoogleError("Google Sign-In failed: " + result.message);
                    }
                })
                .catch(() => {
                    showGoogleError("Google Sign-In failed: Network error. Please try again.");
                });
        }

        // Initialize full-width pill black Google Sign-In button (with retry for async gsi/client)
        let googleInitAttempts = 0;
        function initGoogleSignIn() {
            const btnTarget = document.getElementById("googleSignInBtn");
            const wrapper = document.getElementById("googleBtnWrapper");
            if (!btnTarget || !wrapper) return;
            if (typeof google === "undefined" || !google.accounts || !google.accounts.id) {
                if (googleInitAttempts < 15) {
                    googleInitAttempts++;
                    setTimeout(initGoogleSignIn, 300);
                }
                return;
            }
            google.accounts.id.initialize({
                client_id: "729914594815-r93e13tc1jrtflsil0u5jd141j8ob7sj.apps.googleusercontent.com",
                callback: handleCredentialResponse,
                auto_prompt: false
            });
            const btnWidth = Math.max(240, Math.min(400, wrapper.offsetWidth || 400));
            google.accounts.id.renderButton(btnTarget, {
                type: "standard",
                theme: "filled_black",
                size: "large",
                shape: "pill",
                text: "signin_with",
                logo_alignment: "center",
                width: btnWidth
            });
        }

        window.addEventListener("load", initGoogleSignIn);

        function showLoginSuccessAndRedirect(targetUrl) {
            const formView = document.getElementById("loginFormView");
            const successView = document.getElementById("loginSuccessView");
            if (formView) formView.classList.add("hidden");
            if (successView) successView.classList.add("active");
            setTimeout(function () {
                window.location.href = targetUrl;
            }, 1350);
        }

        <?php if ($loginSuccess): ?>
        setTimeout(function () {
            window.location.href = <?php echo json_encode($redirectTarget); ?>;
        }, 1350);
        <?php endif; ?>

        // Show/Hide Password Script
        const togglePassword = document.querySelector("#togglePassword");
        const password = document.querySelector("#password");

        if (togglePassword && password) {
            togglePassword.addEventListener("click", function () {
                const type = password.getAttribute("type") === "password" ? "text" : "password";
                password.setAttribute("type", type);
                const icon = this.querySelector("i");
                if (icon) {
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                }
            });
        }
    </script>
</body>

</html>