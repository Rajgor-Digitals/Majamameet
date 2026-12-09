<?php
// Copy this file to DataBaseConn/mail_config.php and fill in your credentials.
// Never commit mail_config.php to GitHub.
return [
    // 'brevo' (recommended for InfinityFree & XAMPP) or 'smtp' (local Gmail SMTP)
    'driver' => 'brevo',

    // Brevo HTTPS API settings (used when driver = 'brevo')
    'brevo_api_key' => 'xkeysib-your-brevo-api-key-here',
    'from_email' => 'majamameet@gmail.com',
    'from_name' => 'MajamaMeet',

    // Optional Gmail SMTP settings (used when driver = 'smtp')
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => '',
    'smtp_pass' => '',
];
