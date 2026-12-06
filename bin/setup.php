<?php

declare(strict_types=1);

/**
 * Interactive installer for a local MySQL 8.0 server.
 *
 * Run:
 *   php bin/setup.php
 *
 * It creates/updates the database, applies the non-destructive schema and
 * views, creates a least-privilege application user, writes
 * config/config.local.php, and creates the first administrator account.
 *
 * It never drops or truncates tables.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

$basePath = dirname(__DIR__);
$options = [];
$flags = [];

foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-zA-Z0-9_-]+)=(.*)$/', $arg, $m)) {
        $options[$m[1]] = $m[2];
    } elseif (preg_match('/^--([a-zA-Z0-9_-]+)$/', $arg, $m)) {
        $flags[$m[1]] = true;
    }
}

function ask(string $label, string $default = ''): string
{
    $suffix = $default !== '' ? " [{$default}]" : '';
    fwrite(STDOUT, $label . $suffix . ': ');
    $line = fgets(STDIN);
    $value = $line === false ? '' : trim($line);
    return $value !== '' ? $value : $default;
}

function askSecret(string $label): string
{
    fwrite(STDOUT, $label . ' (input is visible locally): ');
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

function optionOrAsk(array $options, array $flags, string $key, string $label, string $default = ''): string
{
    if (array_key_exists($key, $options)) {
        return (string) $options[$key];
    }
    $envKey = 'NEXORA_SETUP_' . strtoupper(str_replace('-', '_', $key));
    $envValue = getenv($envKey);
    if ($envValue !== false && $envValue !== '') {
        return $envValue;
    }
    if (isset($flags[$key]) && $flags[$key] === true) {
        return '1';
    }
    return ask($label, $default);
}

function optionOrSecret(array $options, string $key, string $label): string
{
    if (array_key_exists($key, $options)) {
        return (string) $options[$key];
    }
    $envKey = 'NEXORA_SETUP_' . strtoupper(str_replace('-', '_', $key));
    $envValue = getenv($envKey);
    if ($envValue !== false) {
        return (string) $envValue;
    }
    return askSecret($label);
}

function runSqlFile(PDO $pdo, string $path): void
{
    if (!is_file($path)) {
        throw new RuntimeException('SQL file not found: ' . $path);
    }
    $sql = (string) file_get_contents($path);
    // The installer can target a staging database name. Remove the fixed
    // CREATE DATABASE / USE statements; the selected database is already active.
    $sql = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+.*?;/is', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+.*?;/im', '', $sql) ?? $sql;
    if (trim($sql) !== '') {
        $pdo->exec($sql);
    }
}

fwrite(STDOUT, "NEXORA — MySQL setup\n");
fwrite(STDOUT, "This installer is non-destructive. It creates missing tables and never drops data.\n\n");

$configFile = $basePath . '/config/config.local.php';
if (is_file($configFile) && !isset($flags['force'])) {
    $overwrite = strtolower(ask('config/config.local.php already exists. Overwrite it? (y/N)', 'n'));
    if ($overwrite !== 'y' && $overwrite !== 'yes') {
        fwrite(STDOUT, "Setup cancelled. Existing configuration was left untouched.\n");
        exit(0);
    }
}

$host = optionOrAsk($options, $flags, 'host', 'MySQL host', '127.0.0.1');
$port = optionOrAsk($options, $flags, 'port', 'MySQL port', '3306');
$dbName = optionOrAsk($options, $flags, 'db', 'Database name', 'machine_maintenance_alerts');
$dbAdminUser = optionOrAsk($options, $flags, 'db-admin-user', 'MySQL administrator user', 'root');
$dbAdminPass = optionOrSecret($options, 'db-admin-pass', 'MySQL administrator password');
$appUser = optionOrAsk($options, $flags, 'app-user', 'Application MySQL user', 'mma_app');
$appPass = array_key_exists('app-pass', $options)
    ? (string) $options['app-pass']
    : bin2hex(random_bytes(20));

if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
    fwrite(STDERR, "Database name may contain only letters, numbers and underscores.\n");
    exit(1);
}
if (!preg_match('/^[A-Za-z0-9_]+$/', $appUser)) {
    fwrite(STDERR, "Application user may contain only letters, numbers and underscores.\n");
    exit(1);
}
if (strcasecmp($appUser, $dbAdminUser) === 0 || strcasecmp($appUser, 'root') === 0) {
    fwrite(STDERR, "Use a dedicated application MySQL user (for example mma_app), not the administrator account.\n");
    exit(1);
}
if (strlen($appPass) < 12) {
    fwrite(STDERR, "Application database password must be at least 12 characters.\n");
    exit(1);
}

try {
    $serverPdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $dbAdminUser,
        $dbAdminPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ]
    );
    $serverPdo->exec("SET time_zone = '+05:00'");
    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $serverPdo->exec("USE `{$dbName}`");

    fwrite(STDOUT, "Applying non-destructive schema...\n");
    runSqlFile($serverPdo, $basePath . '/database/01_schema.sql');
    runSqlFile($serverPdo, $basePath . '/database/02_views.sql');
    runSqlFile($serverPdo, $basePath . '/database/03_reference_seed.sql');

    fwrite(STDOUT, "Creating least-privilege application user...\n");
    foreach (['localhost', '127.0.0.1'] as $accountHost) {
        $quotedUser = $serverPdo->quote($appUser);
        $quotedPass = $serverPdo->quote($appPass);
        $serverPdo->exec("CREATE USER IF NOT EXISTS {$quotedUser}@'{$accountHost}' IDENTIFIED BY {$quotedPass}");
        $serverPdo->exec("ALTER USER {$quotedUser}@'{$accountHost}' IDENTIFIED BY {$quotedPass}");
        $serverPdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `{$dbName}`.* TO {$quotedUser}@'{$accountHost}'");
    }
    $serverPdo->exec('FLUSH PRIVILEGES');

    $localConfig = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export([
        'db' => [
            'host' => $host,
            'port' => (string) $port,
            'name' => $dbName,
            'user' => $appUser,
            'pass' => $appPass,
            'charset' => 'utf8mb4',
        ],
        'app' => [
            'debug' => false,
        ],
    ], true) . ";\n";

    if (file_put_contents($configFile, $localConfig, LOCK_EX) === false) {
        throw new RuntimeException('Could not write config/config.local.php.');
    }

    $appPdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
        $appUser,
        $appPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $appPdo->query('SELECT 1');

    $adminUsername = optionOrAsk($options, $flags, 'admin-user', 'Application administrator username', 'admin');
    $adminEmail = optionOrAsk($options, $flags, 'admin-email', 'Application administrator email', 'admin@example.local');
    $adminName = optionOrAsk($options, $flags, 'admin-name', 'Application administrator full name', 'System Administrator');
    $adminPass = array_key_exists('admin-pass', $options)
        ? (string) $options['admin-pass']
        : askSecret('Application administrator password (minimum 8 characters)');

    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('The administrator email address is invalid.');
    }
    if (strlen($adminPass) < 8) {
        throw new RuntimeException('The administrator password must be at least 8 characters.');
    }

    $check = $appPdo->prepare(
        'SELECT user_id, password_hash, role, is_active FROM USER_ACCOUNT
         WHERE username = :username OR email = :email LIMIT 1'
    );
    $check->execute(['username' => $adminUsername, 'email' => $adminEmail]);
    $existingAdmin = $check->fetch();

    if ($existingAdmin === false) {
        $insert = $appPdo->prepare(
            "INSERT INTO USER_ACCOUNT (username, email, password_hash, full_name, role, is_active)
             VALUES (:username, :email, :hash, :name, 'ADMIN', 1)"
        );
        $insert->execute([
            'username' => $adminUsername,
            'email' => $adminEmail,
            'hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            'name' => $adminName,
        ]);
        fwrite(STDOUT, "Administrator account created: {$adminUsername}\n");
    } else {
        $existingHash = (string) $existingAdmin['password_hash'];
        $hashInfo = password_get_info($existingHash);
        $placeholderHash = $existingHash === 'REPLACE_WITH_PHP_PASSWORD_HASH'
            || (int) ($hashInfo['algo'] ?? 0) === 0;
        $resetPassword = $placeholderHash || isset($flags['reset-admin-password']);

        if ($resetPassword) {
            $update = $appPdo->prepare('UPDATE USER_ACCOUNT SET password_hash = :hash WHERE user_id = :id');
            $update->execute([
                'hash' => password_hash($adminPass, PASSWORD_DEFAULT),
                'id' => (int) $existingAdmin['user_id'],
            ]);
            fwrite(STDOUT, "Administrator password updated for existing account: {$adminUsername}\n");
        } else {
            fwrite(STDOUT, "Administrator account already exists; password left unchanged.\n");
            fwrite(STDOUT, "Use --reset-admin-password on setup to replace it.\n");
        }

        if ((string) $existingAdmin['role'] !== 'ADMIN' || (int) $existingAdmin['is_active'] !== 1) {
            fwrite(STDERR, "WARNING: that account is not an active ADMIN. Review it in the Users screen.\n");
        }
    }

    $loadDemo = isset($flags['demo']) && !isset($flags['no-demo']);
    if (!isset($flags['demo']) && !isset($flags['no-demo'])) {
        $loadDemo = in_array(strtolower(ask('Load optional demo data? (y/N)', 'n')), ['y', 'yes'], true);
    }

    if ($loadDemo) {
        fwrite(STDOUT, "Loading demo data...\n");
        foreach (['NEXORA_DB_HOST', 'NEXORA_DB_PORT', 'NEXORA_DB_NAME', 'NEXORA_DB_USER', 'NEXORA_DB_PASS', 'NEXORA_CONFIG'] as $envKey) {
            putenv($envKey);
        }
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($basePath . '/bin/seed_demo.php');
        passthru($command, $exitCode);
        if ($exitCode !== 0) {
            fwrite(STDERR, "Demo seeding failed. The application itself is installed.\n");
        }
    }

    fwrite(STDOUT, "\nSetup complete.\n");
    fwrite(STDOUT, "Database: {$dbName} on {$host}:{$port}\n");
    fwrite(STDOUT, "Application DB user: {$appUser}\n");
    fwrite(STDOUT, "Configuration: config/config.local.php\n");
    fwrite(STDOUT, "Admin sign-in: {$adminUsername}\n\n");
    fwrite(STDOUT, "Start the development server:\n");
    fwrite(STDOUT, "  php -S 127.0.0.1:8000 -t public public/router.php\n\n");
    fwrite(STDOUT, "Then open http://127.0.0.1:8000\n");
} catch (Throwable $e) {
    fwrite(STDERR, "\nSETUP FAILED: " . $e->getMessage() . "\n");
    fwrite(STDERR, "No data was dropped. Fix the connection/privileges and retry.\n");
    exit(1);
}
