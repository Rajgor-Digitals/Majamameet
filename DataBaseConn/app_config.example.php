<?php
// Copy this file to DataBaseConn/app_config.php and fill in your own secret.
// Never commit DataBaseConn/app_config.php to GitHub.
//
// Optional: Dedicated signing secret decouples emailed ticket links from DB/mail
// credential rotation. If omitted or left as placeholder, MajamaMeet preserves
// existing ticket link compatibility using the legacy derived secret.
//
// Generate a strong 64-char hex secret locally with:
//   php -r "echo bin2hex(random_bytes(32));"
//
// Environment variable alternative (where hosting supports it):
//   MM_APP_SECRET=<64-char-hex-secret>
return [
    'app_secret' => 'replace-with-64-char-hex-secret-from-random-bytes',
];
