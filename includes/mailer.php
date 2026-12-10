<?php
/**
 * Mailer Helper for MajamaMeet
 * Supports Brevo HTTPS API (port 443, works on InfinityFree & XAMPP)
 * and Gmail STARTTLS SMTP (port 587, for local use).
 */

function buildOtpHtml(string $toName, string $otp, string $purpose = 'verify'): string
{
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

    $heading = $purpose === 'reset'
        ? 'Reset your MajamaMeet password'
        : 'Verify your MajamaMeet account';
    $intro = $purpose === 'reset'
        ? 'Use the 6-digit verification code below to reset your password. This code expires in <strong>10 minutes</strong>.'
        : 'Use the 6-digit verification code below to activate your account. This code expires in <strong>10 minutes</strong>.';
    $footerNote = $purpose === 'reset'
        ? 'If you did not request a password reset, you can safely ignore this email.'
        : 'If you did not create a MajamaMeet account, you can safely ignore this email.';

    return "
    <div style=\"font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #eee; border-radius: 14px; background: #fff;\">
        <h2 style=\"color: #ff6b6b; margin-top: 0;\">{$heading}</h2>
        <p style=\"color: #444;\">Hi {$safeName},</p>
        <p style=\"color: #444;\">{$intro}</p>
        <div style=\"margin: 22px 0; text-align: center;\">
            <span style=\"display: inline-block; padding: 14px 28px; font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #00BFA6; background: #f0fdfa; border: 1px dashed #00BFA6; border-radius: 10px;\">{$safeOtp}</span>
        </div>
        <p style=\"color: #777; font-size: 12px;\">{$footerNote}</p>
    </div>";
}

function sendViaBrevo(array $cfg, string $toEmail, string $toName, string $otp, string $purpose = 'verify'): array
{
    $apiKey = trim($cfg['brevo_api_key'] ?? '');
    $fromEmail = trim($cfg['from_email'] ?? '');
    $fromName = trim($cfg['from_name'] ?? 'MajamaMeet');

    if ($apiKey === '' || strpos($apiKey, 'your-brevo-api-key') !== false) {
        return ['success' => false, 'error' => 'Brevo API key is not configured yet in DataBaseConn/mail_config.php.'];
    }

    if ($fromEmail === '') {
        return ['success' => false, 'error' => 'Sender email is missing in DataBaseConn/mail_config.php.'];
    }

    if (!function_exists('curl_init')) {
        return ['success' => false, 'error' => 'PHP cURL extension is required for Brevo API.'];
    }

    $subject = $purpose === 'reset'
        ? "MajamaMeet Password Reset Code: {$otp}"
        : "MajamaMeet Email Verification Code: {$otp}";

    $payload = json_encode([
        'sender' => ['name' => $fromName, 'email' => $fromEmail],
        'to' => [['email' => $toEmail, 'name' => $toName]],
        'subject' => $subject,
        'htmlContent' => buildOtpHtml($toName, $otp, $purpose),
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'accept: application/json',
        'content-type: application/json',
        'api-key: ' . $apiKey,
    ]);

    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        return ['success' => false, 'error' => "Brevo request failed: {$curlErr}"];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['success' => true, 'error' => ''];
    }

    $decoded = json_decode($response, true);
    $apiMsg = $decoded['message'] ?? "HTTP {$httpCode}";
    return ['success' => false, 'error' => "Brevo API error: {$apiMsg}"];
}

function smtpReadResponse($socket): string
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function smtpCommand($socket, string $command, int $expectedCode): bool
{
    fwrite($socket, $command . "\r\n");
    $resp = smtpReadResponse($socket);
    return strpos($resp, (string) $expectedCode) === 0;
}

function sendViaSmtp(array $cfg, string $toEmail, string $toName, string $otp, string $purpose = 'verify'): array
{
    $host = $cfg['smtp_host'] ?? 'smtp.gmail.com';
    $port = (int) ($cfg['smtp_port'] ?? 587);
    $user = trim($cfg['smtp_user'] ?? '');
    $pass = str_replace(' ', '', trim($cfg['smtp_pass'] ?? ''));
    $fromName = $cfg['from_name'] ?? 'MajamaMeet';

    if ($user === '' || $pass === '' || strpos($user, 'your_email') !== false) {
        return ['success' => false, 'error' => 'SMTP email is not configured yet in DataBaseConn/mail_config.php.'];
    }

    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 15);
    if (!$socket) {
        return ['success' => false, 'error' => "Could not connect to SMTP server ({$errstr})."];
    }

    stream_set_timeout($socket, 15);

    if (strpos(smtpReadResponse($socket), '220') !== 0) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP server rejected connection.'];
    }

    if (!smtpCommand($socket, "EHLO localhost", 250) || !smtpCommand($socket, "STARTTLS", 220)) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP handshake failed.'];
    }

    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
        fclose($socket);
        return ['success' => false, 'error' => 'Failed to enable TLS encryption.'];
    }

    if (!smtpCommand($socket, "EHLO localhost", 250) ||
        !smtpCommand($socket, "AUTH LOGIN", 334) ||
        !smtpCommand($socket, base64_encode($user), 334) ||
        !smtpCommand($socket, base64_encode($pass), 235)) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP authentication failed.'];
    }

    if (!smtpCommand($socket, "MAIL FROM:<{$user}>", 250) ||
        !smtpCommand($socket, "RCPT TO:<{$toEmail}>", 250) ||
        !smtpCommand($socket, "DATA", 354)) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP rejected recipient address.'];
    }

    $subject = $purpose === 'reset'
        ? "MajamaMeet Password Reset Code: {$otp}"
        : "MajamaMeet Email Verification Code: {$otp}";
    $headers = [
        "From: {$fromName} <{$user}>",
        "To: {$toName} <{$toEmail}>",
        "Subject: {$subject}",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . buildOtpHtml($toName, $otp, $purpose) . "\r\n.";
    if (!smtpCommand($socket, $message, 250)) {
        fclose($socket);
        return ['success' => false, 'error' => 'Failed to send verification email.'];
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return ['success' => true, 'error' => ''];
}

function sendOtpEmail(string $toEmail, string $toName, string $otp, string $purpose = 'verify'): array
{
    $configPath = __DIR__ . '/../DataBaseConn/mail_config.php';
    if (!file_exists($configPath)) {
        return ['success' => false, 'error' => 'Mail configuration file missing (DataBaseConn/mail_config.php).'];
    }

    $cfg = require $configPath;
    $driver = strtolower($cfg['driver'] ?? 'brevo');

    if ($driver === 'smtp') {
        return sendViaSmtp($cfg, $toEmail, $toName, $otp, $purpose);
    }

    return sendViaBrevo($cfg, $toEmail, $toName, $otp, $purpose);
}
