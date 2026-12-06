<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset'] ?? 'utf8mb4'
        );

        try {
            $pdo = new PDO($dsn, (string) $config['user'], (string) $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Emulated prepares let the same named placeholder appear more
                // than once (used by multi-column search filters). Every value
                // is still bound through PDO, never interpolated.
                PDO::ATTR_EMULATE_PREPARES => true,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);

            $timezone = Config::get('app.timezone', 'Asia/Karachi');
            $offset = (new \DateTimeImmutable('now', new \DateTimeZone($timezone)))->format('P');
            $pdo->exec("SET time_zone = " . $pdo->quote($offset));
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci");

            self::$pdo = $pdo;
            return $pdo;
        } catch (PDOException $e) {
            Logger::error('Database connection failed', [
                'host' => $config['host'] ?? null,
                'port' => $config['port'] ?? null,
                'database' => $config['name'] ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public static function pdo(): PDO
    {
        if (!self::$pdo instanceof PDO) {
            throw new \RuntimeException('Database connection has not been initialised.');
        }
        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();

        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
