<?php

declare(strict_types=1);

/**
 * Automatic maintenance alert generator.
 *
 * Usage:
 *   php bin/generate_alerts.php
 *   php bin/generate_alerts.php --dry-run --verbose
 *
 * Windows Task Scheduler can run the first command daily. The lock file
 * prevents overlapping runs, and the database unique key prevents
 * duplicate alerts for the same schedule, due date and stage.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Core\Logger;
use App\Services\AlertService;

$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $options['dry_run'] = true;
    } elseif ($arg === '--verbose' || $arg === '-v') {
        $options['verbose'] = true;
    }
}

$dryRun = (bool) ($options['dry_run'] ?? false);
$verbose = (bool) ($options['verbose'] ?? false);

$lockDir = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'locks';
if (!is_dir($lockDir)) {
    @mkdir($lockDir, 0775, true);
}
$lockPath = $lockDir . DIRECTORY_SEPARATOR . 'generate_alerts.lock';
$lockHandle = fopen($lockPath, 'c');

if ($lockHandle === false) {
    fwrite(STDERR, "Could not open the alert generator lock file.\n");
    exit(1);
}

if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
    fwrite(STDOUT, "Another alert generation run is already in progress. Exiting.\n");
    fclose($lockHandle);
    exit(0);
}

try {
    ftruncate($lockHandle, 0);
    fwrite($lockHandle, (string) getmypid());
    fflush($lockHandle);

    $started = microtime(true);
    $summary = AlertService::make(\App\Core\Database::pdo())->generateAutomatic($dryRun, $verbose);
    $elapsed = round(microtime(true) - $started, 2);

    $prefix = $dryRun ? '[DRY RUN] ' : '';
    fwrite(STDOUT, sprintf(
        "%sAlert scan complete in %.2fs — scanned: %d, created: %d, escalated: %d, skipped: %d, errors: %d\n",
        $prefix,
        $elapsed,
        $summary['scanned'],
        $summary['created'],
        $summary['escalated'],
        $summary['skipped'],
        $summary['errors']
    ));

    if ($verbose && !empty($summary['events'])) {
        foreach ($summary['events'] as $event) {
            fwrite(STDOUT, '  - ' . json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
        }
    }

    Logger::info('Alert generator completed', [
        'dry_run' => $dryRun,
        'scanned' => $summary['scanned'],
        'created' => $summary['created'],
        'escalated' => $summary['escalated'],
        'skipped' => $summary['skipped'],
        'errors' => $summary['errors'],
        'elapsed_seconds' => $elapsed,
    ]);

    exit($summary['errors'] > 0 ? 1 : 0);
} catch (Throwable $e) {
    Logger::error('Alert generator crashed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
