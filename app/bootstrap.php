<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'helpers.php';

$config = require BASE_PATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
Config::load($config);

date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Karachi'));

$debug = (bool) ($config['app']['debug'] ?? false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php-error.log');

foreach (['logs', 'sessions', 'locks'] as $runtimeDir) {
    $dir = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $runtimeDir;
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

if (PHP_SAPI !== 'cli') {
    Session::start($config);

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "img-src 'self' data:; "
        . "style-src 'self' 'unsafe-inline'; "
        . "script-src 'self'; "
        . "font-src 'self' data:; "
        . "connect-src 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'none'; "
        . "base-uri 'self'"
    );
}

set_exception_handler(static function (Throwable $e) use ($debug): void {
    Logger::error('Uncaught exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    if ($debug) {
        echo '<h1>Application error</h1><pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo '<h1>Something went wrong</h1><p>Please try again or contact the administrator.</p>';
    }
    exit;
});

$databasePassword = (string) ($config['db']['pass'] ?? '');
if ($databasePassword === 'CHANGE_ME' || $databasePassword === '') {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database credentials are not configured. Run: php bin/setup.php\n");
        exit(1);
    }
    require BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'setup-required.php';
    exit;
}

// Connect lazily, but provide a clear error if the database is unreachable
// when a web request needs it.
Database::connect($config['db']);

return $config;
