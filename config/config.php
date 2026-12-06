<?php

declare(strict_types=1);

$config = require __DIR__ . '/config.example.php';

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

// Environment overrides are useful for the isolated development database
// and for Windows Task Scheduler without editing tracked files.
$envMap = [
    'NEXORA_DB_HOST' => ['db', 'host'],
    'NEXORA_DB_PORT' => ['db', 'port'],
    'NEXORA_DB_NAME' => ['db', 'name'],
    'NEXORA_DB_USER' => ['db', 'user'],
    'NEXORA_DB_PASS' => ['db', 'pass'],
    'NEXORA_DEBUG' => ['app', 'debug'],
    'NEXORA_TIMEZONE' => ['app', 'timezone'],
];

foreach ($envMap as $envName => [$section, $key]) {
    $value = getenv($envName);
    if ($value !== false && ($value !== '' || $envName === 'NEXORA_DB_PASS')) {
        $config[$section][$key] = $envName === 'NEXORA_DEBUG'
            ? in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true)
            : $value;
    }
}

return $config;
