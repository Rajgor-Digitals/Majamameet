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

$email = $_SESSION['pending_verify_email'] ?? '';
if (empty($email)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please sign up or log in again.', 'redirect' => 'login.php']);
        exit();
    }
    header("Location: login.php");
    exit();
}

// Handle AJAX POST requests (Verify OTP or Resend OTP)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'resend') {
        $lastSent = (int) ($_SESSION['otp_last_sent'] ?? 0);
        $wait = 60 - (time() - $lastSent);

        if ($wait > 0) {
            echo json_encode(['success' => false, 'message' => "Please wait {$wait}s before requesting a new code.", 'cooldown' => $wait]);
            exit();
        }

        $clientIp = mm_client_ip();
        $ipLimit = mm_rate_limit_hit($conn, 'otp_resend', 'ip', $clientIp, 5, 900);
        $emailLimit = mm_rate_limit_hit($conn, 'otp_resend', 'email', $email, 3, 900);
        if (!$ipLimit['allowed'] || !$emailLimit['allowed']) {
            mm_rate_limit_deny_json(!$ipLimit['allowed'] ? $ipLimit : $emailLimit, 'Too many code requests. Please wait a few minutes and try again.');
        }

        $stmt = mysqli_prepare($conn, "SELECT Name, is_verified FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Account not found. Please sign up again.']);
            exit();
        }

        if ((int) $user['is_verified'] === 1) {
            unset(
                $_SESSION['pending_verify_email'],
                $_SESSION['pending_otp_hash'],
                $_SESSION['pending_otp_expires'],
                $_SESSION['pending_otp_attempts'],
                $_SESSION['otp_last_sent']
            );
            echo json_encode(['success' => false, 'message' => 'Email is already verified. Please log in.', 'redirect' => 'login.php']);
            exit();
        }

        $otp = (string) random_int(100000, 999999);
        $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
        $expires_at = time() + 600;

        $mailResult = sendOtpEmail($email, $user['Name'], $otp);
        if (!$mailResult['success']) {
            echo json_encode(['success' => false, 'message' => 'Could not resend verification code right now. Please try again.']);
            exit();
        }

        $_SESSION['pending_otp_hash'] = $otp_hash;
        $_SESSION['pending_otp_expires'] = $expires_at;
        $_SESSION['otp_last_sent'] = time();
        $_SESSION['pending_otp_attempts'] = 0;

        echo json_encode(['success' => true, 'message' => 'A fresh 6-digit code has been sent to your email.', 'cooldown' => 60]);
        exit();
    }

    if ($action === 'verify') {
        $entered_otp = trim($_POST['otp'] ?? '');

        if (!preg_match('/^\d{6}$/', $entered_otp)) {
            echo json_encode(['success' => false, 'message' => 'Please enter all 6 digits of your code.']);
            exit();
        }

        $otpKeyId = mm_client_ip() . '|' . strtolower(trim($email));
        $otpCheck = mm_rate_limit_check($conn, 'otp_verify', 'ip_email', $otpKeyId, 10, 900);
        if (!$otpCheck['allowed']) {
            mm_rate_limit_deny_json($otpCheck, 'Too many incorrect verification attempts. Please try again later.');
        }

        $stmt = mysqli_prepare($conn, "SELECT Name, is_verified FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        $sessionOtpHash = $_SESSION['pending_otp_hash'] ?? '';
        $sessionOtpExpires = (int) ($_SESSION['pending_otp_expires'] ?? 0);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Account not found. Please sign up again.']);
            exit();
        }

        if (empty($sessionOtpHash) || $sessionOtpExpires < time()) {
            echo json_encode(['success' => false, 'message' => 'Code expired or missing. Click Resend Code to get a new one.']);
            exit();
        }

        if (!password_verify($entered_otp, $sessionOtpHash)) {
            mm_rate_limit_hit($conn, 'otp_verify', 'ip_email', $otpKeyId, 10, 900);
            $attempts = (int) ($_SESSION['pending_otp_attempts'] ?? 0) + 1;
            $_SESSION['pending_otp_attempts'] = $attempts;
            if ($attempts >= 5) {
                unset($_SESSION['pending_otp_hash'], $_SESSION['pending_otp_expires']);
                echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts. Please click Resend Code for a new code.']);
                exit();
            }
            echo json_encode(['success' => false, 'message' => 'Invalid verification code. Please check and try again.']);
            exit();
        }

        if ((int) $user['is_verified'] !== 1) {
            $up = mysqli_prepare($conn, "UPDATE users SET is_verified = 1 WHERE email = ?");
            mysqli_stmt_bind_param($up, "s", $email);
            if (!mysqli_stmt_execute($up)) {
                echo json_encode(['success' => false, 'message' => 'Could not verify your account. Please try again.']);
                exit();
            }
        }

        mm_rate_limit_clear($conn, 'otp_verify', 'ip_email', $otpKeyId);
        unset(
            $_SESSION['pending_verify_email'],
            $_SESSION['pending_otp_hash'],
            $_SESSION['pending_otp_expires'],
            $_SESSION['otp_last_sent'],
            $_SESSION['pending_otp_attempts']
        );
        session_regenerate_id(true);
        mm_rotate_csrf_token();
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $user['Name'];

        echo json_encode(['success' => true, 'redirect' => '../user/dashboard.php']);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

$initialCooldown = max(0, 60 - (time() - (int) ($_SESSION['otp_last_sent'] ?? 0)));
$initialExpiry = max(0, (int) ($_SESSION['pending_otp_expires'] ?? 0) - time());
$initialNotice = (isset($_GET['notice']) && $_GET['notice'] === 'unverified')
    ? 'Please verify your email address first to log in.'
    : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Verify Email</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=2">
    <link rel="stylesheet" href="../frontend/SajavatSheet/verify_otp.css?v=13">
</head>

<body>
    <div class="otp-card" id="otpCard">
        <!-- Minimal Form View -->
        <div class="otp-form-view" id="formView">
            <a href="../index.php" class="otp-wordmark">MajamaMeet</a>
            <div class="otp-icon-badge" aria-hidden="true">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
            <h1 class="otp-title">Verify your email</h1>
            <p class="otp-subtitle">
                Enter the 6-digit code sent to<br>
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </p>

            <div id="otpAlert" class="otp-alert <?php echo $initialNotice ? 'error show' : ''; ?>">
                <?php echo htmlspecialchars($initialNotice); ?>
            </div>

            <form id="otpForm" autocomplete="off">
                <div class="otp-inputs" id="otpInputs">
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
                    <span class="btn-label">Verify &amp; Continue</span>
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
            <a href="register.php" class="otp-back-link">Use a different email</a>
        </div>

        <!-- Animated Success View -->
        <div class="otp-success-view" id="successView">
            <div class="checkmark-wrapper">
                <div class="checkmark-halo"></div>
                <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" />
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
                </svg>
            </div>
            <h2 class="success-title">Email Verified!</h2>
            <p class="success-subtitle">Redirecting to your dashboard...</p>
            <div class="otp-progress" aria-hidden="true"><span></span></div>
        </div>
    </div>

    <script>
        (function () {
            const card = document.getElementById('otpCard');
            const formView = document.getElementById('formView');
            const successView = document.getElementById('successView');
            const otpForm = document.getElementById('otpForm');
            const digits = Array.from(document.querySelectorAll('.otp-digit'));
            const verifyBtn = document.getElementById('verifyBtn');
            const resendBtn = document.getElementById('resendBtn');
            const alertBox = document.getElementById('otpAlert');
            const expiryEl = document.getElementById('expiryTimer');

            let cooldown = <?php echo (int) $initialCooldown; ?>;
            let expirySeconds = <?php echo (int) $initialExpiry; ?>;
            let timerId = null;
            let expiryTimerId = null;

            function showAlert(msg, type) {
                alertBox.textContent = msg;
                alertBox.className = 'otp-alert show ' + type;
            }

            function hideAlert() {
                alertBox.className = 'otp-alert';
                alertBox.textContent = '';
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

                hideAlert();
                verifyBtn.disabled = true;
                verifyBtn.classList.add('loading');

                const body = new FormData();
                body.append('action', 'verify');
                body.append('otp', code);
                body.append('csrf_token', <?= json_encode(mm_csrf_token()) ?>);

                fetch('verify_otp.php', { method: 'POST', body })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            formView.classList.add('fade-out');
                            setTimeout(() => {
                                formView.classList.add('hidden');
                                successView.classList.add('active');
                                setTimeout(() => {
                                    window.location.href = data.redirect || '../user/dashboard.php';
                                }, 1800);
                            }, 250);
                        } else {
                            verifyBtn.classList.remove('loading');
                            verifyBtn.disabled = false;
                            showAlert(data.message || 'Verification failed.', 'error');
                            triggerShake();
                            if (data.redirect) {
                                setTimeout(() => { window.location.href = data.redirect; }, 1400);
                            }
                        }
                    })
                    .catch(() => {
                        verifyBtn.classList.remove('loading');
                        verifyBtn.disabled = false;
                        showAlert('Network error. Please try again.', 'error');
                        triggerShake();
                    });
            });

            resendBtn.addEventListener('click', () => {
                if (resendBtn.disabled) return;
                hideAlert();
                resendBtn.disabled = true;
                resendBtn.textContent = 'Sending...';

                const body = new FormData();
                body.append('action', 'resend');
                body.append('csrf_token', <?= json_encode(mm_csrf_token()) ?>);

                fetch('verify_otp.php', { method: 'POST', body })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            showAlert(data.message, 'success');
                            digits.forEach(d => { d.value = ''; });
                            syncButtonState();
                            digits[0].focus();
                            startCooldown(data.cooldown || 60);
                            startExpiryTimer(600);
                        } else {
                            showAlert(data.message || 'Could not resend code.', 'error');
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
                        showAlert('Network error while resending.', 'error');
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Resend Code';
                    });
            });

            startCooldown(cooldown);
            startExpiryTimer(expirySeconds);
        })();
    </script>
</body>

</html>
