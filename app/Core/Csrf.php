<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf_token', $token);
        }
        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $token): bool
    {
        $stored = Session::get('_csrf_token');
        return is_string($stored) && is_string($token) && $token !== '' && hash_equals($stored, $token);
    }

    public static function fromRequest(): ?string
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return is_string($token) ? $token : null;
    }

    public static function verify(): void
    {
        if (!self::validate(self::fromRequest())) {
            throw new HttpException(419, 'Your session expired or the security token is invalid. Please refresh the page and try again.');
        }
    }

    public static function regenerate(): void
    {
        Session::set('_csrf_token', bin2hex(random_bytes(32)));
    }
}
