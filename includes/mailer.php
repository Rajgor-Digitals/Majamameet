<?php
/**
 * Mailer Helper for MajamaMeet
 * Supports Brevo HTTPS API (port 443, works on InfinityFree & XAMPP)
 * and Gmail STARTTLS SMTP (port 587, for local use).
 */

function sendViaBrevo(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody): array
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

    $safeToName = str_replace(["\r", "\n"], '', $toName);
    $safeSubject = str_replace(["\r", "\n"], '', $subject);

    $payload = json_encode([
        'sender' => ['name' => $fromName, 'email' => $fromEmail],
        'to' => [['email' => $toEmail, 'name' => $safeToName]],
        'subject' => $safeSubject,
        'htmlContent' => $htmlBody,
    ], JSON_INVALID_UTF8_SUBSTITUTE);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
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

function sendViaSmtp(array $cfg, string $toEmail, string $toName, string $subject, string $htmlBody): array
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

    $safeToEmail = str_replace(["\r", "\n"], '', $toEmail);
    $safeToName = str_replace(["\r", "\n"], '', $toName);
    $safeSubject = str_replace(["\r", "\n"], '', $subject);
    $safeFromName = str_replace(["\r", "\n"], '', $fromName);

    if (!smtpCommand($socket, "MAIL FROM:<{$user}>", 250) ||
        !smtpCommand($socket, "RCPT TO:<{$safeToEmail}>", 250) ||
        !smtpCommand($socket, "DATA", 354)) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP rejected recipient address.'];
    }

    $headers = [
        "From: {$safeFromName} <{$user}>",
        "To: {$safeToName} <{$safeToEmail}>",
        "Subject: {$safeSubject}",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
    ];

    $normBody = str_replace(["\r\n", "\r"], "\n", $htmlBody);
    $normBody = str_replace("\n", "\r\n", $normBody);
    $normBody = preg_replace('/^\./m', '..', $normBody);
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $normBody . "\r\n.";
    if (!smtpCommand($socket, $message, 250)) {
        fclose($socket);
        return ['success' => false, 'error' => 'Failed to send email.'];
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return ['success' => true, 'error' => ''];
}

function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody): array
{
    $configPath = __DIR__ . '/../DataBaseConn/mail_config.php';
    if (!file_exists($configPath)) {
        return ['success' => false, 'error' => 'Mail configuration file missing (DataBaseConn/mail_config.php).'];
    }

    $cfg = require $configPath;
    $driver = strtolower($cfg['driver'] ?? 'brevo');

    if ($driver === 'smtp') {
        return sendViaSmtp($cfg, $toEmail, $toName, $subject, $htmlBody);
    }

    return sendViaBrevo($cfg, $toEmail, $toName, $subject, $htmlBody);
}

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
    <div style=\"font-family: 'Inter', Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #D9EBD3; border-radius: 14px; background: #fff;\">
        <h2 style=\"color: #0B462B; margin-top: 0;\">{$heading}</h2>
        <p style=\"color: #444;\">Hi {$safeName},</p>
        <p style=\"color: #444;\">{$intro}</p>
        <div style=\"margin: 22px 0; text-align: center;\">
            <span style=\"display: inline-block; padding: 14px 28px; font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #0B462B; background: #EDFFE5; border: 1px dashed #0B462B; border-radius: 10px;\">{$safeOtp}</span>
        </div>
        <p style=\"color: #777; font-size: 12px;\">{$footerNote}</p>
    </div>";
}

function sendOtpEmail(string $toEmail, string $toName, string $otp, string $purpose = 'verify'): array
{
    $subject = $purpose === 'reset'
        ? "MajamaMeet Password Reset Code: {$otp}"
        : "MajamaMeet Email Verification Code: {$otp}";

    return sendEmail($toEmail, $toName, $subject, buildOtpHtml($toName, $otp, $purpose));
}

function sendEventStatusEmail(
    string $toEmail,
    string $toName,
    string $eventName,
    string $eventCode,
    string $status,
    ?string $ticketId = null,
    string $baseUrl = ''
): array {
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $safeEvent = htmlspecialchars($eventName, ENT_QUOTES, 'UTF-8');
    $safeCode = htmlspecialchars($eventCode, ENT_QUOTES, 'UTF-8');

    if ($status === 'approved') {
        $subject = "Approved! Your ticket for {$eventName} is ready";
        $safeTicket = htmlspecialchars($ticketId ?? '', ENT_QUOTES, 'UTF-8');
        $ticketUrl = '';
        if ($baseUrl && !empty($ticketId)) {
            require_once __DIR__ . '/security.php';
            $token = mm_ticket_sign($eventCode, $toEmail, $ticketId);
            $ticketUrl = rtrim($baseUrl, '/') . '/tickets/ticket.php?event_code=' . urlencode($eventCode)
                . '&ticket_id=' . urlencode($ticketId)
                . '&token=' . urlencode($token);
        } elseif ($baseUrl) {
            $ticketUrl = rtrim($baseUrl, '/') . '/tickets/ticket.php?event_code=' . urlencode($eventCode);
        }
        $btnHtml = $ticketUrl
            ? "<div style=\"margin: 22px 0; text-align: center;\">
                   <a href=\"" . htmlspecialchars($ticketUrl, ENT_QUOTES, 'UTF-8') . "\" style=\"display: inline-block; padding: 12px 24px; background: #181A18; color: #fff; text-decoration: none; border-radius: 12px; font-weight: bold;\">View Digital Ticket</a>
               </div>"
            : '';

        $htmlBody = "
        <div style=\"font-family: 'Inter', Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #D9EBD3; border-radius: 14px; background: #fff;\">
            <h2 style=\"color: #0B462B; margin-top: 0;\">You're Approved! 🎉</h2>
            <p style=\"color: #444;\">Hi {$safeName},</p>
            <p style=\"color: #444;\">The host has approved your request to join <strong>{$safeEvent}</strong> (Code: <code>{$safeCode}</code>).</p>
            <p style=\"color: #444;\"><strong>Ticket ID:</strong> <span style=\"color: #0B462B; font-weight: bold;\">{$safeTicket}</span></p>
            {$btnHtml}
            <p style=\"color: #777; font-size: 12px;\">Present your QR ticket at the event entrance.</p>
        </div>";
    } else {
        $subject = "Update on your request for {$eventName}";
        $htmlBody = "
        <div style=\"font-family: 'Inter', Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #D9EBD3; border-radius: 14px; background: #fff;\">
            <h2 style=\"color: #181A18; margin-top: 0;\">Request Update</h2>
            <p style=\"color: #444;\">Hi {$safeName},</p>
            <p style=\"color: #444;\">Unfortunately, your request to join <strong>{$safeEvent}</strong> (Code: <code>{$safeCode}</code>) was not approved by the host.</p>
            <p style=\"color: #777; font-size: 12px;\">You can explore or join other events anytime on MajamaMeet.</p>
        </div>";
    }

    return sendEmail($toEmail, $toName, $subject, $htmlBody);
}
