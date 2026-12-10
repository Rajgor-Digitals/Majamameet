<?php
// Copy this file to DataBaseConn/db_config.php and fill in your credentials.
// Never commit db_config.php to GitHub.
return [
    'local' => [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'name' => 'majamameet',
        'base_url' => 'http://localhost/Majamameet',
    ],
    'production' => [
        'host' => 'sqlXXX.infinityfree.com',
        'user' => 'if0_XXXXXXXX',
        'pass' => 'your_infinityfree_db_password',
        'name' => 'if0_XXXXXXXX_majamameet',
        'base_url' => 'https://your-site-domain.example',
    ],
];
