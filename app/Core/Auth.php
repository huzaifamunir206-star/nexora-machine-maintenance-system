<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function attempt(string $login, string $password): array
    {
        $maxAttempts = (int) Config::get('security.login_max_attempts', 5);
        $lockoutSeconds = (int) Config::get('security.login_lockout_seconds', 300);

        $lockedUntil = (int) Session::get('_login_locked_until', 0);
        if ($lockedUntil > time()) {
            $wait = max(1, (int) ceil(($lockedUntil - time()) / 60));
            return ['ok' => false, 'message' => "Too many failed attempts. Try again in {$wait} minute(s)."];
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT user_id, username, email, password_hash, full_name, role, is_active
             FROM USER_ACCOUNT
             WHERE username = :login OR email = :login
             LIMIT 1'
        );
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $attempts = Session::increment('_login_attempts');
            if ($attempts >= $maxAttempts) {
                Session::set('_login_locked_until', time() + $lockoutSeconds);
                Session::set('_login_attempts', 0);
                return ['ok' => false, 'message' => 'Too many failed attempts. Please wait a few minutes before trying again.'];
            }
            return ['ok' => false, 'message' => 'Invalid username/email or password.'];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'This account is inactive. Contact an administrator.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE USER_ACCOUNT SET password_hash = :hash WHERE user_id = :id');
            $update->execute(['hash' => $newHash, 'id' => $user['user_id']]);
        }

        Session::remove('_login_attempts');
        Session::remove('_login_locked_until');
        Session::regenerate(true);
        Session::set('_user_id', (int) $user['user_id']);
        Session::set('_user_role', (string) $user['role']);
        Session::set('_user_name', (string) $user['full_name']);
        Csrf::regenerate();

        self::$cachedUser = null;
        self::$loaded = false;

        return ['ok' => true, 'message' => 'Welcome back.'];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;

        $id = (int) Session::get('_user_id', 0);
        if ($id <= 0) {
            return self::$cachedUser = null;
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT user_id, username, email, full_name, role, is_active, created_at
             FROM USER_ACCOUNT
             WHERE user_id = :id AND is_active = 1'
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if (!$user) {
            Session::remove('_user_id');
            Session::remove('_user_role');
            Session::remove('_user_name');
            return self::$cachedUser = null;
        }

        return self::$cachedUser = $user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['user_id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user ? (string) $user['role'] : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, $roles, true);
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$cachedUser = null;
        self::$loaded = false;
    }

    public static function refresh(): void
    {
        self::$cachedUser = null;
        self::$loaded = false;
    }
}
