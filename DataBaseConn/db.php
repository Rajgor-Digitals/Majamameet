<?php
require_once __DIR__ . '/../includes/error_handler.php';
date_default_timezone_set('Asia/Kolkata');

$configFile = __DIR__ . '/db_config.php';
$allConfigs = file_exists($configFile) ? require $configFile : [];

$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = php_sapi_name() === 'cli'
    || stripos($httpHost, 'localhost') !== false
    || strpos($httpHost, '127.0.0.1') !== false;

$envKey = $isLocal ? 'local' : 'production';
$dbCfg = $allConfigs[$envKey] ?? [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'majamameet',
    'base_url' => 'http://localhost/Majamameet',
];

$conn = mysqli_connect(
    $dbCfg['host'],
    $dbCfg['user'],
    $dbCfg['pass'],
    $dbCfg['name']
);

if (!$conn) {
    mm_handle_db_error(null, 'Database connection failed');
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    ? 'https' : 'http';
$base_url = rtrim((string) ($dbCfg['base_url'] ?? ''), '/');
if ($base_url === '' && !empty($_SERVER['HTTP_HOST'])) {
    $base_url = $scheme . '://' . $_SERVER['HTTP_HOST'];
}
?>
