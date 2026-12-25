<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';
require '../includes/mailer.php';

if (isset($_SESSION['email'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'redirect' => '../user/dashboard.php']);
        exit();
    }
    header("Location: ../user/dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    mm_require_json_csrf();
}

$email = $_SESSION['reset_email'] ?? '';
if (empty($email)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please enter your email again.', 'redirect' => 'forgot_password.php']);
        exit();
    }
    header("Location: forgot_password.php");
    exit();
}

// Handle AJAX requests: resend | verify_otp | update_password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'resend') {
        $lastSent = (int) ($_SESSION['reset_otp_last_sent'] ?? 0);
        $wait = 60 - (time() - $lastSent);

        if ($wait > 0) {
            echo json_encode(['success' => false, 'message' => "Please wait {$wait}s before requesting a new code.", 'cooldown' => $wait]);
            exit();
        }

        $clientIp = mm_client_ip();
        $ipLimit = mm_rate_limit_hit($conn, 'reset_resend', 'ip', $clientIp, 5, 900);
        $emailLimit = mm_rate_limit_hit($conn, 'reset_resend', 'email', $email, 3, 900);
        if (!$ipLimit['allowed'] || !$emailLimit['allowed']) {
            mm_rate_limit_deny_json(!$ipLimit['allowed'] ? $ipLimit : $emailLimit, 'Too many reset code requests. Please wait a few minutes and try again.');
        }

        $stmt = mysqli_prepare($conn, "SELECT Name FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Account not found.', 'redirect' => 'forgot_password.php']);
            exit();
        }

        $otp = (string) random_int(100000, 999999);
        $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
        $expires_at = time() + 600;

        $mailResult = sendOtpEmail($email, $user['Name'], $otp, 'reset');
        if (!$mailResult['success']) {
            echo json_encode(['success' => false, 'message' => 'Could not resend reset code right now. Please try again.']);
            exit();
        }

        $_SESSION['reset_otp_hash'] = $otp_hash;
        $_SESSION['reset_otp_expires'] = $expires_at;
        $_SESSION['reset_otp_last_sent'] = time();
        $_SESSION['reset_verified'] = false;
        $_SESSION['reset_otp_attempts'] = 0;

        echo json_encode(['success' => true, 'message' => 'A fresh 6-digit reset code has been sent.', 'cooldown' => 60]);
        exit();
    }

    if ($action === 'verify_otp') {
        $entered_otp = trim($_POST['otp'] ?? '');
        if (!preg_match('/^\d{6}$/', $entered_otp)) {
            echo json_encode(['success' => false, 'message' => 'Please enter all 6 digits of your code.']);
            exit();
        }

        $resetKeyId = mm_client_ip() . '|' . strtolower(trim($email));
        $otpCheck = mm_rate_limit_check($conn, 'reset_verify', 'ip_email', $resetKeyId, 10, 900);
        if (!$otpCheck['allowed']) {
            mm_rate_limit_deny_json($otpCheck, 'Too many incorrect reset attempts. Please try again later.');
        }

        $sessionOtpHash = $_SESSION['reset_otp_hash'] ?? '';
        $sessionOtpExpires = (int) ($_SESSION['reset_otp_expires'] ?? 0);

        if (empty($sessionOtpHash) || $sessionOtpExpires < time()) {
            echo json_encode(['success' => false, 'message' => 'Code expired or missing. Click Resend Code to get a new one.']);
            exit();
        }

        if (!password_verify($entered_otp, $sessionOtpHash)) {
            mm_rate_limit_hit($conn, 'reset_verify', 'ip_email', $resetKeyId, 10, 900);
            $attempts = (int) ($_SESSION['reset_otp_attempts'] ?? 0) + 1;
            $_SESSION['reset_otp_attempts'] = $attempts;
            if ($attempts >= 5) {
                unset($_SESSION['reset_otp_hash'], $_SESSION['reset_otp_expires']);
                echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts. Please click Resend Code for a new code.']);
                exit();
            }
            echo json_encode(['success' => false, 'message' => 'Invalid reset code. Please check and try again.']);
            exit();
        }

        // Mark OTP verified & clear single-use OTP hash
        mm_rate_limit_clear($conn, 'reset_verify', 'ip_email', $resetKeyId);
        $_SESSION['reset_verified'] = true;
        unset($_SESSION['reset_otp_hash'], $_SESSION['reset_otp_expires'], $_SESSION['reset_otp_attempts']);

        echo json_encode(['success' => true]);
        exit();
    }

    if ($action === 'update_password') {
        if (empty($_SESSION['reset_verified'])) {
            echo json_encode(['success' => false, 'message' => 'Please verify your OTP code first.']);
            exit();
        }

        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
            exit();
        }
        if (strlen($password) > 72) {
            echo json_encode(['success' => false, 'message' => 'Password must be 72 characters or fewer.']);
            exit();
        }
        if (!preg_match("/[A-Z]/", $password)) {
            echo json_encode(['success' => false, 'message' => 'Password must contain at least one uppercase letter.']);
            exit();
        }
        if (!preg_match("/[0-9]/", $password)) {
            echo json_encode(['success' => false, 'message' => 'Password must contain at least one number.']);
            exit();
        }
        if (!preg_match("/[^A-Za-z0-9]/", $password)) {
            echo json_encode(['success' => false, 'message' => 'Password must contain at least one special character.']);
            exit();
        }
        if ($password !== $confirm) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit();
        }

        $curStmt = mysqli_prepare($conn, "SELECT Name, password FROM users WHERE email = ?");
        mysqli_stmt_bind_param($curStmt, "s", $email);
        mysqli_stmt_execute($curStmt);
        $userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($curStmt));

        if (!$userRow) {
            echo json_encode(['success' => false, 'message' => 'Account not found.', 'redirect' => 'forgot_password.php']);
            exit();
        }

        $existingPassword = $userRow['password'] ?? '';
        if ($existingPassword !== '') {
            $pwInfo = password_get_info($existingPassword);
            $sameAsOld = !empty($pwInfo['algo'])
                ? password_verify($password, $existingPassword)
                : hash_equals($existingPassword, $password);

            if ($sameAsOld) {
                echo json_encode(['success' => false, 'message' => 'New password cannot be the same as your current password.']);
                exit();
            }
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $up = mysqli_prepare($conn, "UPDATE users SET password = ?, is_verified = 1, password_changed_at = NOW() WHERE email = ?");
        mysqli_stmt_bind_param($up, "ss", $hashed, $email);

        if (mysqli_stmt_execute($up)) {
            unset(
                $_SESSION['reset_email'],
                $_SESSION['reset_otp_hash'],
                $_SESSION['reset_otp_expires'],
                $_SESSION['reset_otp_attempts'],
                $_SESSION['reset_otp_last_sent'],
                $_SESSION['reset_verified'],
                $_SESSION['must_set_password']
            );
            session_regenerate_id(true);
            mm_rotate_csrf_token();
            $_SESSION['email'] = $email;
            $_SESSION['name'] = $userRow['Name'] ?? '';

            echo json_encode(['success' => true, 'redirect' => '../user/dashboard.php']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
        }
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$isOtpVerified = !empty($_SESSION['reset_verified']);
$initialCooldown = max(0, 60 - (time() - (int) ($_SESSION['reset_otp_last_sent'] ?? 0)));
$initialExpiry = max(0, (int) ($_SESSION['reset_otp_expires'] ?? 0) - time());
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Reset Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=1">
    <link rel="stylesheet" href="../frontend/SajavatSheet/verify_otp.css?v=11">
</head>

<body>
    <div class="otp-card" id="otpCard">
        <!-- Step 1: OTP Verification View -->
        <div class="otp-form-view <?php echo $isOtpVerified ? 'hidden' : ''; ?>" id="otpStepView">
            <picture>
                <source srcset="../frontend/MajamaMeet_logo_design.webp" type="image/webp">
                <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo" class="otp-logo" width="512" height="512" decoding="async">
            </picture>
            <h1 class="otp-title">Verify Reset Code</h1>
            <p class="otp-subtitle">
                Enter the 6-digit code sent to<br>
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </p>

            <div id="otpAlert" class="otp-alert"></div>

            <form id="otpForm" autocomplete="off">
                <div class="otp-inputs">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="text"
                               class="otp-digit"
                               inputmode="numeric"
                               maxlength="1"
                               pattern="[0-9]"
                               aria-label="Digit <?php echo $i + 1; ?>"
                               <?php echo $i === 0 ? 'autocomplete="one-time-code" autofocus' : ''; ?>>
                    <?php endfor; ?>
                </div>

                <button type="submit" id="verifyBtn" class="otp-verify-btn" disabled>
                    <span class="btn-label">Verify Code</span>
                    <div class="btn-spinner" aria-hidden="true"></div>
                </button>
            </form>

            <div class="otp-meta-row">
                <span>Didn't receive it?</span>
                <button type="button" id="resendBtn" class="otp-resend-btn" <?php echo $initialCooldown > 0 ? 'disabled' : ''; ?>>
                    <?php echo $initialCooldown > 0 ? "Resend in {$initialCooldown}s" : 'Resend Code'; ?>
                </button>
            </div>
            <p class="otp-timer">Code expires in <span id="expiryTimer">--:--</span></p>
            <a href="forgot_password.php" class="otp-back-link">Use a different email</a>
        </div>

        <!-- Step 2: New Password View -->
        <div class="otp-form-view <?php echo $isOtpVerified ? '' : 'hidden'; ?>" id="passwordStepView">
            <picture>
                <source srcset="../frontend/MajamaMeet_logo_design.webp" type="image/webp">
                <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo" class="otp-logo" width="512" height="512" decoding="async">
            </picture>
            <h1 class="otp-title">Create New Password</h1>
            <p class="otp-subtitle">
                Set a strong new password for<br>
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </p>

            <div id="pwdAlert" class="otp-alert"></div>

            <form id="passwordForm">
                <div class="otp-field-wrap">
                    <input type="password" id="newPassword" name="password" class="otp-text-input"
                           placeholder="New password" required>
                    <i class="fa-regular fa-eye otp-eye-btn" id="toggleNewPwd"></i>
                </div>

                <div class="otp-field-wrap">
                    <input type="password" id="confirmPassword" name="confirm_password" class="otp-text-input"
                           placeholder="Confirm new password" required>
                    <i class="fa-regular fa-eye otp-eye-btn" id="toggleConfirmPwd"></i>
                </div>

                <ul class="pwd-rules" aria-label="Password requirements">
                    <li class="pwd-rule" id="rule-length"><input type="checkbox" tabindex="-1"> <span>8+ characters</span></li>
                    <li class="pwd-rule" id="rule-upper"><input type="checkbox" tabindex="-1"> <span>1 uppercase (A-Z)</span></li>
                    <li class="pwd-rule" id="rule-number"><input type="checkbox" tabindex="-1"> <span>1 number (0-9)</span></li>
                    <li class="pwd-rule" id="rule-symbol"><input type="checkbox" tabindex="-1"> <span>1 special character</span></li>
                </ul>

                <button type="submit" id="savePwdBtn" class="otp-verify-btn" disabled>
                    <span class="btn-label">Update Password</span>
                    <div class="btn-spinner" aria-hidden="true"></div>
                </button>
            </form>
        </div>

        <!-- Step 3: Animated Success View -->
        <div class="otp-success-view" id="successView">
            <div class="checkmark-wrapper">
                <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" />
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
                </svg>
            </div>
            <h2 class="success-title">Password Updated!</h2>
            <p class="success-subtitle">Redirecting you to dashboard...</p>
        </div>
    </div>

    <script>
        (function () {
            const card = document.getElementById('otpCard');
            const otpStepView = document.getElementById('otpStepView');
            const passwordStepView = document.getElementById('passwordStepView');
            const successView = document.getElementById('successView');

            const otpForm = document.getElementById('otpForm');
            const digits = Array.from(document.querySelectorAll('.otp-digit'));
            const verifyBtn = document.getElementById('verifyBtn');
            const resendBtn = document.getElementById('resendBtn');
            const otpAlert = document.getElementById('otpAlert');
            const expiryEl = document.getElementById('expiryTimer');

            const passwordForm = document.getElementById('passwordForm');
            const pwdAlert = document.getElementById('pwdAlert');
            const savePwdBtn = document.getElementById('savePwdBtn');
            const newPwdInput = document.getElementById('newPassword');
            const confirmPwdInput = document.getElementById('confirmPassword');
            const toggleNewPwd = document.getElementById('toggleNewPwd');
            const toggleConfirmPwd = document.getElementById('toggleConfirmPwd');

            function checkPasswordRules() {
                const pwd = newPwdInput.value;
                const conf = confirmPwdInput.value;
                const rules = {
                    length: pwd.length >= 8,
                    upper: /[A-Z]/.test(pwd),
                    number: /[0-9]/.test(pwd),
                    symbol: /[^A-Za-z0-9]/.test(pwd)
                };
                let allMet = true;
                Object.keys(rules).forEach((key) => {
                    const li = document.getElementById('rule-' + key);
                    const cb = li.querySelector('input[type="checkbox"]');
                    li.classList.toggle('met', rules[key]);
                    cb.checked = rules[key];
                    if (!rules[key]) allMet = false;
                });
                savePwdBtn.disabled = !(allMet && pwd === conf);
            }

            newPwdInput.addEventListener('input', checkPasswordRules);
            confirmPwdInput.addEventListener('input', checkPasswordRules);

            let cooldown = <?php echo (int) $initialCooldown; ?>;
            let expirySeconds = <?php echo (int) $initialExpiry; ?>;
            let timerId = null;
            let expiryTimerId = null;

            function showAlert(el, msg, type) {
                el.textContent = msg;
                el.className = 'otp-alert show ' + type;
            }

            function hideAlert(el) {
                el.className = 'otp-alert';
                el.textContent = '';
            }

            function triggerShake() {
                card.classList.remove('shake');
                void card.offsetWidth;
                card.classList.add('shake');
            }

            function getOtpCode() {
                return digits.map(d => d.value).join('');
            }

            function syncButtonState() {
                let count = 0;
                digits.forEach(d => {
                    const hasVal = d.value !== '';
                    d.classList.toggle('filled', hasVal);
                    if (hasVal) count++;
                });
                verifyBtn.disabled = count !== 6;
            }

            function startExpiryTimer(seconds) {
                expirySeconds = Math.max(0, seconds);
                if (expiryTimerId) clearInterval(expiryTimerId);
                function renderExpiry() {
                    if (expirySeconds <= 0) {
                        expiryEl.textContent = 'Expired';
                        clearInterval(expiryTimerId);
                        return;
                    }
                    const m = String(Math.floor(expirySeconds / 60)).padStart(2, '0');
                    const s = String(expirySeconds % 60).padStart(2, '0');
                    expiryEl.textContent = `${m}:${s}`;
                }
                renderExpiry();
                if (expirySeconds > 0) {
                    expiryTimerId = setInterval(() => {
                        expirySeconds--;
                        renderExpiry();
                    }, 1000);
                }
            }

            function startCooldown(seconds) {
                cooldown = seconds;
                if (timerId) clearInterval(timerId);
                if (cooldown <= 0) {
                    resendBtn.disabled = false;
                    resendBtn.textContent = 'Resend Code';
                    return;
                }
                resendBtn.disabled = true;
                resendBtn.textContent = `Resend in ${cooldown}s`;
                timerId = setInterval(() => {
                    cooldown--;
                    if (cooldown <= 0) {
                        clearInterval(timerId);
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Resend Code';
                    } else {
                        resendBtn.textContent = `Resend in ${cooldown}s`;
                    }
                }, 1000);
            }

            digits.forEach((input, idx) => {
                input.addEventListener('input', (e) => {
                    const clean = e.target.value.replace(/\D/g, '');
                    if (clean.length > 1) {
                        clean.slice(0, 6).split('').forEach((ch, offset) => {
                            if (digits[offset]) digits[offset].value = ch;
                        });
                        digits[Math.min(clean.length, 5)].focus();
                    } else {
                        e.target.value = clean;
                        if (clean && idx < digits.length - 1) {
                            digits[idx + 1].focus();
                        }
                    }
                    syncButtonState();
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        digits[idx - 1].value = '';
                        digits[idx - 1].focus();
                        syncButtonState();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        digits[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < digits.length - 1) {
                        digits[idx + 1].focus();
                    }
                });

                input.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                    if (!pasted) return;
                    pasted.slice(0, 6).split('').forEach((ch, offset) => {
                        if (digits[offset]) digits[offset].value = ch;
                    });
                    digits[Math.min(pasted.length, 6) - 1].focus();
                    syncButtonState();
                });
            });

            otpForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const code = getOtpCode();
                if (code.length !== 6) return;

                hideAlert(otpAlert);
                verifyBtn.disabled = true;
                verifyBtn.classList.add('loading');

                const body = new FormData();
                body.append('action', 'verify_otp');
                body.append('otp', code);
                body.append('csrf_token', <?= json_encode(mm_csrf_token()) ?>);

                fetch('reset_password.php', { method: 'POST', body })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            otpStepView.classList.add('fade-out');
                            setTimeout(() => {
                                otpStepView.classList.add('hidden');
                                passwordStepView.classList.remove('hidden');
                                newPwdInput.focus();
                            }, 250);
                        } else {
                            verifyBtn.classList.remove('loading');
                            verifyBtn.disabled = false;
                            showAlert(otpAlert, data.message || 'Verification failed.', 'error');
                            triggerShake();
                            if (data.redirect) {
                                setTimeout(() => { window.location.href = data.redirect; }, 1400);
                            }
                        }
                    })
                    .catch(() => {
                        verifyBtn.classList.remove('loading');
                        verifyBtn.disabled = false;
                        showAlert(otpAlert, 'Network error. Please try again.', 'error');
                        triggerShake();
                    });
            });

            resendBtn.addEventListener('click', () => {
                if (resendBtn.disabled) return;
                hideAlert(otpAlert);
                resendBtn.disabled = true;
                resendBtn.textContent = 'Sending...';

                const body = new FormData();
                body.append('action', 'resend');
                body.append('csrf_token', <?= json_encode(mm_csrf_token()) ?>);

                fetch('reset_password.php', { method: 'POST', body })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            showAlert(otpAlert, data.message, 'success');
                            digits.forEach(d => { d.value = ''; });
                            syncButtonState();
                            digits[0].focus();
                            startCooldown(data.cooldown || 60);
                            startExpiryTimer(600);
                        } else {
                            showAlert(otpAlert, data.message || 'Could not resend code.', 'error');
                            if (data.cooldown) {
                                startCooldown(data.cooldown);
                            } else {
                                resendBtn.disabled = false;
                                resendBtn.textContent = 'Resend Code';
                            }
                            if (data.redirect) {
                                setTimeout(() => { window.location.href = data.redirect; }, 1400);
                            }
                        }
                    })
                    .catch(() => {
                        showAlert(otpAlert, 'Network error while resending.', 'error');
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Resend Code';
                    });
            });

            toggleNewPwd.addEventListener('click', function () {
                const type = newPwdInput.getAttribute('type') === 'password' ? 'text' : 'password';
                newPwdInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });

            toggleConfirmPwd.addEventListener('click', function () {
                const type = confirmPwdInput.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPwdInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });

            passwordForm.addEventListener('submit', (e) => {
                e.preventDefault();
                hideAlert(pwdAlert);
                savePwdBtn.disabled = true;
                savePwdBtn.classList.add('loading');

                const body = new FormData(passwordForm);
                body.append('action', 'update_password');
                body.append('csrf_token', <?= json_encode(mm_csrf_token()) ?>);

                fetch('reset_password.php', { method: 'POST', body })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            passwordStepView.classList.add('fade-out');
                            setTimeout(() => {
                                passwordStepView.classList.add('hidden');
                                successView.classList.add('active');
                                setTimeout(() => {
                                    window.location.href = data.redirect || '../user/dashboard.php';
                                }, 1800);
                            }, 250);
                        } else {
                            savePwdBtn.classList.remove('loading');
                            savePwdBtn.disabled = false;
                            showAlert(pwdAlert, data.message || 'Could not update password.', 'error');
                            triggerShake();
                            if (data.redirect) {
                                setTimeout(() => { window.location.href = data.redirect; }, 1400);
                            }
                        }
                    })
                    .catch(() => {
                        savePwdBtn.classList.remove('loading');
                        savePwdBtn.disabled = false;
                        showAlert(pwdAlert, 'Network error. Please try again.', 'error');
                        triggerShake();
                    });
            });

            startCooldown(cooldown);
            startExpiryTimer(expirySeconds);
        })();
    </script>
</body>

</html>
