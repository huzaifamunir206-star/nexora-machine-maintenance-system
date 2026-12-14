<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $path = '/' . ltrim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        $version = is_file($file) ? '?v=' . filemtime($file) : '';
        return '/assets/' . $path . $version;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id(): int
    {
        return (int) (Auth::id() ?? 0);
    }
}

if (!function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return Auth::hasRole(...$roles);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $values = $GLOBALS['view_old'] ?? [];
        return array_key_exists($key, $values) ? $values[$key] : $default;
    }
}

if (!function_exists('error')) {
    function error(string $key): ?string
    {
        $errors = $GLOBALS['view_errors'] ?? [];
        return $errors[$key] ?? null;
    }
}

if (!function_exists('has_error')) {
    function has_error(string $key): bool
    {
        return error($key) !== null;
    }
}

if (!function_exists('selected')) {
    function selected(mixed $value, mixed $current): string
    {
        return (string) $value === (string) $current ? ' selected' : '';
    }
}

if (!function_exists('checked')) {
    function checked(mixed $value): string
    {
        return (bool) $value ? ' checked' : '';
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $fallback = '—'): string
    {
        if ($date === null || trim($date) === '' || str_starts_with($date, '0000-00-00')) {
            return $fallback;
        }
        try {
            return (new DateTimeImmutable(substr($date, 0, 10)))->format('d M Y');
        } catch (Throwable) {
            return $fallback;
        }
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $datetime, string $fallback = '—'): string
    {
        if ($datetime === null || trim($datetime) === '' || str_starts_with($datetime, '0000-00-00')) {
            return $fallback;
        }
        try {
            return (new DateTimeImmutable($datetime))->format('d M Y, H:i');
        } catch (Throwable) {
            return $fallback;
        }
    }
}

if (!function_exists('date_input')) {
    function date_input(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '';
        }
        return substr($date, 0, 10);
    }
}

if (!function_exists('datetime_input')) {
    function datetime_input(?string $datetime): string
    {
        if ($datetime === null || trim($datetime) === '') {
            return '';
        }
        try {
            return (new DateTimeImmutable($datetime))->format('Y-m-d\TH:i');
        } catch (Throwable) {
            return '';
        }
    }
}

if (!function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if ($datetime === null || trim($datetime) === '') {
            return '—';
        }
        try {
            $then = new DateTimeImmutable($datetime);
            $now = new DateTimeImmutable('now');
            $seconds = max(0, $now->getTimestamp() - $then->getTimestamp());
        } catch (Throwable) {
            return '—';
        }

        if ($seconds < 60) {
            return 'just now';
        }
        if ($seconds < 3600) {
            return floor($seconds / 60) . 'm ago';
        }
        if ($seconds < 86400) {
            return floor($seconds / 3600) . 'h ago';
        }
        if ($seconds < 604800) {
            return floor($seconds / 86400) . 'd ago';
        }
        return $then->format('d M Y');
    }
}

if (!function_exists('initials')) {
    function initials(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'NX';
        }
        $parts = preg_split('/\s+/', $name) ?: [];
        $letters = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            if (mb_strlen($letters) >= 2) {
                break;
            }
        }
        return $letters !== '' ? $letters : 'NX';
    }
}

if (!function_exists('record_no')) {
    function record_no(string $prefix, int|string|null $id, int $width = 5): string
    {
        return $prefix . '-' . str_pad((string) ($id ?? 0), $width, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('truncate_text')) {
    function truncate_text(?string $text, int $limit = 80): string
    {
        $text = trim((string) $text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
    }
}

if (!function_exists('human_minutes')) {
    function human_minutes(int|string|null $minutes): string
    {
        $minutes = max(0, (int) $minutes);
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;
        return $remaining > 0 ? "{$hours}h {$remaining}m" : "{$hours}h";
    }
}

if (!function_exists('percent')) {
    function percent(int|float $part, int|float $total, int $decimals = 0): string
    {
        if ($total <= 0) {
            return '0%';
        }
        return number_format(($part / $total) * 100, $decimals) . '%';
    }
}

if (!function_exists('status_class')) {
    function status_class(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'OPERATIONAL', 'ACTIVE', 'RESOLVED', 'COMPLETED' => 'chip-success',
            'MAINTENANCE', 'PAUSED', 'ACKNOWLEDGED', 'ASSIGNED', 'ON_HOLD', 'HIGH' => 'chip-warning',
            'OUT_OF_SERVICE', 'OPEN', 'OVERDUE_MAINTENANCE', 'CRITICAL', 'CANCELLED' => 'chip-danger',
            'IN_PROGRESS', 'MAINTENANCE_DUE', 'MEDIUM' => 'chip-info',
            'RETIRED', 'DISMISSED', 'LOW', 'MANUAL' => 'chip-muted',
            default => 'chip-muted',
        };
    }
}

if (!function_exists('priority_class')) {
    function priority_class(?string $priority): string
    {
        return match (strtoupper((string) $priority)) {
            'CRITICAL' => 'chip-critical',
            'HIGH' => 'chip-high',
            'MEDIUM' => 'chip-medium',
            'LOW' => 'chip-low',
            default => 'chip-muted',
        };
    }
}

if (!function_exists('alert_type_class')) {
    function alert_type_class(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            'OVERDUE_MAINTENANCE' => 'chip-danger',
            'MAINTENANCE_DUE' => 'chip-warning',
            'UPCOMING_MAINTENANCE' => 'chip-info',
            'MANUAL' => 'chip-muted',
            default => 'chip-muted',
        };
    }
}

if (!function_exists('role_class')) {
    function role_class(?string $role): string
    {
        return match (strtoupper((string) $role)) {
            'ADMIN' => 'chip-critical',
            'MANAGER' => 'chip-warning',
            'TECHNICIAN' => 'chip-info',
            'VIEWER' => 'chip-muted',
            default => 'chip-muted',
        };
    }
}

if (!function_exists('frequency_label')) {
    function frequency_label($value, ?string $unit): string
    {
        if (empty($value) || $unit === null || trim($unit) === '') {
            return 'One-time';
        }
        $label = strtolower(trim($unit));
        if ((int) $value === 1) {
            $label = rtrim($label, 's');
        }
        return (int) $value . ' ' . $label;
    }
}

if (!function_exists('labelize')) {
    function labelize(?string $value): string
    {
        $value = strtolower(str_replace('_', ' ', (string) $value));
        return ucwords($value);
    }
}

if (!function_exists('alert_type_label')) {
    function alert_type_label(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            'UPCOMING_MAINTENANCE' => 'Upcoming',
            'MAINTENANCE_DUE' => 'Due today',
            'OVERDUE_MAINTENANCE' => 'Overdue',
            'MANUAL' => 'Manual',
            default => labelize($type),
        };
    }
}

if (!function_exists('priority_label')) {
    function priority_label(?string $priority): string
    {
        return ucfirst(strtolower((string) $priority));
    }
}

if (!function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match (strtoupper((string) $role)) {
            'ADMIN' => 'Administrator',
            'MANAGER' => 'Maintenance Manager',
            'TECHNICIAN' => 'Technician',
            'VIEWER' => 'Viewer',
            default => labelize($role),
        };
    }
}

if (!function_exists('activity_label')) {
    function activity_label(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            'NOTE' => 'Note',
            'INSPECTION' => 'Inspection',
            'REPAIR' => 'Repair',
            'PART_REPLACEMENT' => 'Part replacement',
            'COMPLETION' => 'Completion',
            default => labelize($type),
        };
    }
}

if (!function_exists('activity_icon')) {
    function activity_icon(?string $type): string
    {
        return match (strtoupper((string) $type)) {
            'NOTE' => 'bi-chat-left-text',
            'INSPECTION' => 'bi-search',
            'REPAIR' => 'bi-tools',
            'PART_REPLACEMENT' => 'bi-box-seam',
            'COMPLETION' => 'bi-check2-circle',
            default => 'bi-dot',
        };
    }
}

if (!function_exists('query_string')) {
    function query_string(array $overrides = []): string
    {
        $params = $_GET;
        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($params[$key]);
            } else {
                $params[$key] = $value;
            }
        }
        return $params === [] ? '' : '?' . http_build_query($params);
    }
}

if (!function_exists('page_url')) {
    function page_url(int $page): string
    {
        return query_string(['page' => $page]);
    }
}

if (!function_exists('current_path_is')) {
    function current_path_is(string $path): bool
    {
        $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . ltrim($path, '/');
        return $current === $path || ($path !== '/' && str_starts_with($current, rtrim($path, '/') . '/'));
    }
}

if (!function_exists('due_label')) {
    function due_label(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return 'No due date';
        }
        try {
            $due = new DateTimeImmutable(substr($date, 0, 10));
            $today = new DateTimeImmutable('today');
            $days = (int) $today->diff($due)->format('%r%a');
        } catch (Throwable) {
            return '—';
        }

        if ($days === 0) {
            return 'Due today';
        }
        if ($days === 1) {
            return 'Due tomorrow';
        }
        if ($days === -1) {
            return '1 day overdue';
        }
        if ($days < 0) {
            return abs($days) . ' days overdue';
        }
        return 'In ' . $days . ' days';
    }
}

if (!function_exists('is_overdue')) {
    function is_overdue(?string $date): bool
    {
        if ($date === null || trim($date) === '') {
            return false;
        }
        try {
            return (new DateTimeImmutable(substr($date, 0, 10))) < new DateTimeImmutable('today');
        } catch (Throwable) {
            return false;
        }
    }
}

if (!function_exists('json_for_attr')) {
    function json_for_attr(mixed $data): string
    {
        return htmlspecialchars(
            json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}

if (!function_exists('flash_icon')) {
    function flash_icon(string $type): string
    {
        return match ($type) {
            'success' => 'bi-check-circle',
            'danger', 'error' => 'bi-exclamation-octagon',
            'warning' => 'bi-exclamation-triangle',
            default => 'bi-info-circle',
        };
    }
}
