<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\NotificationRepository;
use PDO;

abstract class BaseController
{
    protected NotificationRepository $notifications;

    public function __construct(
        protected readonly PDO $db,
        protected readonly array $config,
        protected readonly Request $request
    ) {
        $this->notifications = new NotificationRepository($db);
    }

    protected function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $sessionFlash = Session::takeFlash();
        $sessionErrors = Session::takeErrors();
        $sessionOld = Session::takeOld();

        $data['authUser'] = $data['authUser'] ?? Auth::user();
        $data['flash'] = $data['flash'] ?? $sessionFlash;
        $data['errors'] = $data['errors'] ?? $sessionErrors;
        $data['old'] = $data['old'] ?? $sessionOld;
        $data['currentPath'] = $data['currentPath'] ?? $this->request->path();
        $data['unreadCount'] = $data['unreadCount'] ?? 0;
        $data['recentNotifications'] = $data['recentNotifications'] ?? [];

        if ($data['authUser'] !== null) {
            try {
                $userId = (int) $data['authUser']['user_id'];
                $data['unreadCount'] = $this->notifications->unreadCount($userId);
                $data['recentNotifications'] = $this->notifications->recent($userId, 5);
            } catch (\Throwable) {
                $data['unreadCount'] = 0;
                $data['recentNotifications'] = [];
            }
        }

        View::render($view, $data, $layout);
    }

    protected function redirect(string $url, int $status = 302): never
    {
        Response::redirect($url, $status);
    }

    protected function back(string $fallback = '/dashboard'): never
    {
        Response::back($fallback);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        Response::json($data, $status);
    }

    protected function abort(int $status, string $message): never
    {
        throw new HttpException($status, $message);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    protected function failBack(array $errors, array $old, string $fallback = '/dashboard'): never
    {
        Session::setErrors($errors);
        Session::setOld($old);
        $this->back($fallback);
    }

    protected function userId(): int
    {
        return (int) (Auth::id() ?? 0);
    }

    protected function role(): string
    {
        return (string) (Auth::role() ?? '');
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $this->request->input($key, $default);
    }

    protected function string(string $key, string $default = ''): string
    {
        return $this->request->string($key, $default);
    }

    protected function int(string $key, int $default = 0): int
    {
        return $this->request->int($key, $default);
    }

    protected function boolean(string $key, bool $default = false): bool
    {
        return $this->request->boolean($key, $default);
    }

    protected function isApi(): bool
    {
        return $this->request->isApi();
    }

    protected function csrfField(): string
    {
        return Csrf::field();
    }

    protected function perPage(): int
    {
        return max(1, (int) ($this->config['pagination']['per_page'] ?? 12));
    }

    protected function page(): int
    {
        return max(1, $this->request->int('page', 1));
    }
}
