<?php

declare(strict_types=1);

/**
 * Read-only schema verification.
 * Usage: php bin/verify_schema.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Core\Database;

$db = Database::pdo();
$expectedTables = [
    'alert', 'machine', 'machine_type', 'maintenance_activity',
    'maintenance_schedule', 'maintenance_type', 'maintenance_work_order',
    'notification', 'plant', 'user_account',
];
$expectedViews = ['vw_machine_maintenance_summary', 'vw_open_alerts'];

$tables = $db->query(
    "SELECT LOWER(TABLE_NAME) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
)->fetchAll(PDO::FETCH_COLUMN);
$views = $db->query(
    "SELECT LOWER(TABLE_NAME) FROM information_schema.VIEWS
     WHERE TABLE_SCHEMA = DATABASE()"
)->fetchAll(PDO::FETCH_COLUMN);

$foreignKeys = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
)->fetchColumn();

$uniqueKeys = (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'UNIQUE'"
)->fetchColumn();

$missingTables = array_diff($expectedTables, array_map('strtolower', $tables));
$missingViews = array_diff($expectedViews, array_map('strtolower', $views));

$ok = $missingTables === [] && $missingViews === [] && $foreignKeys >= 10;

fwrite(STDOUT, "Database: " . $db->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL);
fwrite(STDOUT, "Tables: " . count($tables) . " / 10" . ($missingTables ? ' — missing: ' . implode(', ', $missingTables) : '') . PHP_EOL);
fwrite(STDOUT, "Views: " . count($views) . " / 2" . ($missingViews ? ' — missing: ' . implode(', ', $missingViews) : '') . PHP_EOL);
fwrite(STDOUT, "Foreign keys: {$foreignKeys}" . PHP_EOL);
fwrite(STDOUT, "Unique constraints: {$uniqueKeys}" . PHP_EOL);
fwrite(STDOUT, $ok ? "SCHEMA CHECK: PASS\n" : "SCHEMA CHECK: FAIL\n");

exit($ok ? 0 : 1);
