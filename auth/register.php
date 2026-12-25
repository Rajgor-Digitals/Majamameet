<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';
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

    if (!mm_verify_csrf()) {
        $error = "Your session expired. Please refresh and try again.";
    } else {
        $regLimit = mm_rate_limit_hit($conn, 'register', 'ip', mm_client_ip(), 5, 900);
        if (!$regLimit['allowed']) {
            mm_rate_limit_status_headers($regLimit);
            $error = !empty($regLimit['db_error'])
                ? "Service temporarily unavailable. Please try again shortly."
                : "Too many registration attempts. Please wait a few minutes and try again.";
        }
    }

    if ($error !== '') {
        // Rate limit or CSRF error already set
    } elseif (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (mb_strlen($name) > 100) {
        $error = "Full name must be 100 characters or fewer.";
    } elseif (strlen($password) > 72) {
        $error = "Password must be 72 characters or fewer.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $domain = substr(strrchr($email, "@"), 1);
        $dnsFailed = false;
        if (function_exists('checkdnsrr') && $domain !== '') {
            try {
                $dnsFailed = (!@checkdnsrr($domain, 'MX') && !@checkdnsrr($domain, 'A'));
            } catch (Throwable $e) {
                // DNS lookup unavailable on shared hosting; OTP verification still enforces real inbox ownership
                $dnsFailed = false;
            }
        }
        if (in_array($domain, $disposableDomains, true)) {
            $error = "Disposable or temporary email addresses are not allowed.";
        } elseif ($dnsFailed) {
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
            $check_sql = "SELECT is_verified, is_deleted FROM users WHERE email = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            $existing = mysqli_fetch_assoc($check_result);

            if ($existing && !empty($existing['is_deleted'])) {
                $error = "This email belongs to a deactivated account. Please contact support to restore it.";
            } elseif ($existing && (int) ($existing['is_verified'] ?? 0) === 1) {
                $error = "An account with this email already exists.";
            } elseif ((time() - (int) ($_SESSION['otp_last_sent'] ?? 0)) < 60 && ($_SESSION['pending_verify_email'] ?? '') === $email) {
                $wait = 60 - (time() - (int) $_SESSION['otp_last_sent']);
                $error = "Please wait {$wait}s before requesting another verification email.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $otp = (string) random_int(100000, 999999);
                $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
                $expires_at = time() + 600; // 10 minutes

                $mailResult = sendOtpEmail($email, $name, $otp);
                if (!$mailResult['success']) {
                    $error = "Verification email could not be sent right now. Please try again.";
                } else {
                    if ($existing) {
                        // Unverified account retrying signup -> refresh details
                        $save_sql = "UPDATE users SET Name = ?, password = ?, is_verified = 0 WHERE email = ?";
                        $save_stmt = mysqli_prepare($conn, $save_sql);
                        mysqli_stmt_bind_param($save_stmt, "sss", $name, $hashed_password, $email);
                    } else {
                        $save_sql = "INSERT INTO users (Name, email, password, is_verified) VALUES (?, ?, ?, 0)";
                        $save_stmt = mysqli_prepare($conn, $save_sql);
                        mysqli_stmt_bind_param($save_stmt, "sss", $name, $email, $hashed_password);
                    }

                    if (mysqli_stmt_execute($save_stmt)) {
                        $_SESSION['pending_verify_email'] = $email;
                        $_SESSION['pending_otp_hash'] = $otp_hash;
                        $_SESSION['pending_otp_expires'] = $expires_at;
                        $_SESSION['otp_last_sent'] = time();
                        $_SESSION['pending_otp_attempts'] = 0;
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
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=2">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css?v=22">
    <!-- Google Sign-In -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>

<body class="auth-body">
    <div class="auth-split signup-split">
        <!-- Left (Desktop): Brevo Lime-Mint Decorative Line-Art & Trust Card -->
        <aside class="auth-brand-side signup-art-side" aria-hidden="true">
            <svg class="signup-line-art" viewBox="0 0 600 700" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <path d="M-10 590 H95 C120 590 130 578 130 555 V455 C130 432 142 420 165 420 H240" stroke="#181A18" stroke-width="1.3"/>
                <path d="M360 350 H485 C510 350 520 338 520 315 V145 C520 122 532 110 555 110 H610" stroke="#181A18" stroke-width="1.3"/>
                <!-- 4-point sparkles -->
                <path d="M130 486 L134 497 L145 501 L134 505 L130 516 L126 505 L115 501 L126 497 Z" fill="#FFFFFF" stroke="#181A18" stroke-width="1.3"/>
                <path d="M520 202 L525 215 L538 220 L525 225 L520 238 L515 225 L502 220 L515 215 Z" fill="#FFFFFF" stroke="#181A18" stroke-width="1.3"/>
            </svg>

            <div class="signup-trust-card">
                <h3>Trusted by event organizers &amp; campuses</h3>
                <div class="trust-pill-row">
                    <span class="trust-badge-icon"><i class="fa-solid fa-star"></i></span>
                    <span class="trust-score">4.8</span>
                    <span class="trust-stars">
                        <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star-half-stroke"></i>
                    </span>
                </div>
                <div class="trust-pill-row">
                    <span class="trust-badge-icon green"><i class="fa-solid fa-qrcode"></i></span>
                    <span class="trust-score">Instant</span>
                    <span class="trust-label-text">QR Ticketing</span>
                </div>
                <div class="trust-pill-row">
                    <span class="trust-badge-icon dark"><i class="fa-solid fa-envelope-circle-check"></i></span>
                    <span class="trust-score">100%</span>
                    <span class="trust-label-text">Free Platform</span>
                </div>
            </div>
        </aside>

        <!-- Right (Desktop) / Main (Mobile): Clean White Sign-Up Form -->
        <div class="auth-form-side signup-form-side">
            <div class="auth-brand-bar signup-mobile-bar">
                <div class="auth-brand-inner">
                    <a href="../index.php" class="auth-wordmark">MajamaMeet</a>
                    <a href="login.php" class="auth-top-link">Log in</a>
                </div>
            </div>

            <div class="auth-card signup-card <?php echo !empty($error) ? 'shake' : ''; ?>">
                <a href="../index.php" class="signup-desktop-wordmark">MajamaMeet</a>
                <div class="auth-head signup-head">
                    <h1>Events made simple</h1>
                    <p>Free to use &ndash; no credit card required.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="error-message"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <div class="error-message" id="googleError" style="display: none;"></div>

                <!-- Google Sign-Up Button at Top (Brevo-matched) -->
                <div class="google-btn-wrapper google-outline-wrap" id="googleBtnWrapper">
                    <div class="google-visual-btn google-outline-btn" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                        </svg>
                        <span>Sign up with Google</span>
                    </div>
                    <div id="googleSignInBtn" class="google-gsi-overlay"></div>
                </div>

                <div class="auth-divider"><span>OR</span></div>

                <form method="POST">
                    <?php echo mm_csrf_field(); ?>
                    <div class="auth-field">
                        <label for="name">Full name <span class="req-star">*</span></label>
                        <div class="inputbox has-icon">
                            <i class="fa-regular fa-user field-icon"></i>
                            <input type="text" id="name" name="name" placeholder="Your full name"
                                autocomplete="name"
                                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="email">Email address <span class="req-star">*</span></label>
                        <div class="inputbox has-icon">
                            <i class="fa-regular fa-envelope field-icon"></i>
                            <input type="email" id="email" name="email" placeholder="you@example.com"
                                autocomplete="email"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="password">Create your password <span class="req-star">*</span></label>
                        <div class="inputbox has-icon">
                            <i class="fa-solid fa-lock field-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Create a strong password"
                                autocomplete="new-password" required>
                            <button type="button" class="eye-toggle-btn" id="togglePassword" aria-label="Toggle password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="confirm_password">Confirm password <span class="req-star">*</span></label>
                        <div class="inputbox has-icon">
                            <i class="fa-solid fa-shield-halved field-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password"
                                autocomplete="new-password" required>
                            <button type="button" class="eye-toggle-btn" id="toggleConfirmPassword" aria-label="Toggle confirm password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <ul class="pwd-rules" aria-label="Password requirements">
                        <li class="pwd-rule" id="rule-length"><input type="checkbox" tabindex="-1" disabled> <span>8+ characters</span></li>
                        <li class="pwd-rule" id="rule-upper"><input type="checkbox" tabindex="-1" disabled> <span>1 uppercase (A-Z)</span></li>
                        <li class="pwd-rule" id="rule-number"><input type="checkbox" tabindex="-1" disabled> <span>1 number (0-9)</span></li>
                        <li class="pwd-rule" id="rule-symbol"><input type="checkbox" tabindex="-1" disabled> <span>1 special character</span></li>
                    </ul>

                    <button type="submit" class="auth-submit-btn">Create your account</button>

                    <p class="auth-switch">
                        Already have an account? <a href="login.php" class="acc">Log in</a>
                    </p>
                </form>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector("#togglePassword");
        const toggleConfirmPassword = document.querySelector("#toggleConfirmPassword");
        const password = document.querySelector("#password");
        const confirmPassword = document.querySelector("#confirm_password");

        togglePassword.addEventListener("click", function () {
            const type = password.getAttribute("type") === "password" ? "text" : "password";
            password.setAttribute("type", type);
            const icon = this.querySelector("i");
            if (icon) {
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }
        });

        toggleConfirmPassword.addEventListener("click", function () {
            const type = confirmPassword.getAttribute("type") === "password" ? "text" : "password";
            confirmPassword.setAttribute("type", type);
            const icon = this.querySelector("i");
            if (icon) {
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            }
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

        function showGoogleError(message) {
            const errEl = document.getElementById("googleError");
            if (!errEl) return;
            errEl.textContent = message;
            errEl.style.display = "block";
        }

        function handleCredentialResponse(response) {
            fetch("../BackendFiles/google_login.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": <?= json_encode(mm_csrf_token()) ?>
                },
                body: JSON.stringify({ credential: response.credential })
            })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        window.location.href = result.redirect || "../user/dashboard.php";
                    } else {
                        showGoogleError("Google Sign-Up failed: " + result.message);
                    }
                })
                .catch(() => {
                    showGoogleError("Google Sign-Up failed: Network error. Please try again.");
                });
        }

        let googleRegAttempts = 0;
        function initGoogleSignUp() {
            const btnTarget = document.getElementById("googleSignInBtn");
            const wrapper = document.getElementById("googleBtnWrapper");
            if (!btnTarget || !wrapper) return;
            if (typeof google === "undefined" || !google.accounts || !google.accounts.id) {
                if (googleRegAttempts < 15) {
                    googleRegAttempts++;
                    setTimeout(initGoogleSignUp, 300);
                }
                return;
            }
            google.accounts.id.initialize({
                client_id: "729914594815-r93e13tc1jrtflsil0u5jd141j8ob7sj.apps.googleusercontent.com",
                callback: handleCredentialResponse,
                auto_prompt: false
            });
            const btnWidth = Math.max(240, Math.min(420, wrapper.offsetWidth || 400));
            google.accounts.id.renderButton(btnTarget, {
                type: "standard",
                theme: "outline",
                size: "large",
                shape: "rectangular",
                text: "signup_with",
                logo_alignment: "center",
                width: btnWidth
            });
        }
        window.addEventListener("load", initGoogleSignUp);
    </script>
</body>

</html>
