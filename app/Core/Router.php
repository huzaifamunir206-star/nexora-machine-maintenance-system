<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

final class Router
{
    public function __construct(
        private readonly PDO $db,
        private readonly array $config,
        private readonly array $routes
    ) {
    }

    public function dispatch(Request $request): void
    {
        try {
            $this->run($request);
        } catch (HttpException $e) {
            $this->renderHttpException($request, $e);
        } catch (PDOException $e) {
            Logger::error('Database query failed', [
                'path' => $request->path(),
                'error' => $e->getMessage(),
            ]);
            $this->renderHttpException($request, new HttpException(500, 'A database error occurred. Please try again.'));
        } catch (Throwable $e) {
            Logger::error('Unhandled application error', [
                'path' => $request->path(),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            $this->renderHttpException($request, new HttpException(500, 'Something went wrong. Please try again.'));
        }
    }

    private function run(Request $request): void
    {
        $path = $request->path();
        $method = $request->method();
        $allowedMethods = [];
        $matchedRoute = null;

        foreach ($this->routes as $route) {
            $params = $this->matchPath($route['path'], $path);
            if ($params === null) {
                continue;
            }

            if (strtoupper($route['method']) !== $method) {
                $allowedMethods[] = strtoupper($route['method']);
                continue;
            }

            $matchedRoute = $route;
            $matchedRoute['params'] = $params;
            break;
        }

        if ($matchedRoute === null) {
            if ($allowedMethods !== []) {
                header('Allow: ' . implode(', ', array_unique($allowedMethods)));
                throw new HttpException(405, 'Method not allowed.');
            }
            throw new HttpException(404, 'The page you requested could not be found.');
        }

        $isApi = $request->isApi() || str_starts_with($path, '/api/');
        $isGuest = (bool) ($matchedRoute['guest'] ?? false);

        if ($isGuest) {
            if (Auth::check()) {
                Response::redirect('/dashboard');
            }
        } else {
            if (!Auth::check()) {
                if ($isApi) {
                    Response::json(['ok' => false, 'message' => 'Authentication required.'], 401);
                }
                Session::set('_intended', $_SERVER['REQUEST_URI'] ?? '/dashboard');
                Response::redirect('/login');
            }

            $roles = $matchedRoute['roles'] ?? ['ADMIN', 'MANAGER', 'TECHNICIAN', 'VIEWER'];
            if (!in_array(Auth::role(), $roles, true)) {
                Logger::warning('Role access denied', [
                    'user_id' => Auth::id(),
                    'role' => Auth::role(),
                    'path' => $path,
                ]);
                throw new HttpException(403, 'You do not have permission to access this area.');
            }
        }

        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && ($matchedRoute['csrf'] ?? true) !== false) {
            Csrf::verify();
        }

        $handler = $matchedRoute['handler'];
        if (is_callable($handler)) {
            $handler($request);
            return;
        }

        if (!is_string($handler) || !str_contains($handler, '@')) {
            throw new HttpException(500, 'Invalid route handler.');
        }

        [$controllerName, $action] = explode('@', $handler, 2);
        $class = 'App\\Controllers\\' . $controllerName;

        if (!class_exists($class)) {
            throw new HttpException(500, 'Controller not found.');
        }

        $controller = new $class($this->db, $this->config, $request);
        if (!method_exists($controller, $action)) {
            throw new HttpException(500, 'Controller action not found.');
        }

        $controller->{$action}($matchedRoute['params'] ?? []);
    }

    private function matchPath(string $routePath, string $requestPath): ?array
    {
        if ($routePath === $requestPath) {
            return [];
        }

        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn (array $m): string => '(?P<' . $m[1] . '>[0-9]+)',
            $routePath
        );

        $pattern = '#^' . $pattern . '$#';
        if (preg_match($pattern, $requestPath, $matches)) {
            $params = [];
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }
            return $params;
        }

        return null;
    }

    private function renderHttpException(Request $request, HttpException $e): void
    {
        $isApi = $request->isApi() || str_starts_with($request->path(), '/api/');

        if ($isApi) {
            Response::json([
                'ok' => false,
                'message' => $e->getMessage(),
                'status' => $e->status,
            ], $e->status);
        }

        http_response_code($e->status);
        $isLoggedIn = false;
        $authUser = null;
        try {
            $isLoggedIn = Auth::check();
            $authUser = $isLoggedIn ? Auth::user() : null;
        } catch (Throwable) {
            // Keep the public error layout if the database is unavailable.
        }

        $data = [
            'title' => $e->status . ' Error',
            'status' => $e->status,
            'message' => $e->getMessage(),
            'authUser' => $authUser,
            'unreadCount' => 0,
            'flash' => [],
            'errors' => [],
            'old' => [],
            'currentPath' => $request->path(),
        ];

        View::render('errors/error', $data, $isLoggedIn ? 'layouts/app' : 'layouts/auth');
    }
}
