<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $url, int $status = 302): never
    {
        if (!preg_match('#^https?://#i', $url)) {
            $url = '/' . ltrim($url, '/');
        }
        header('Location: ' . $url, true, $status);
        exit;
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function download(string $filename, string $content, string $contentType = 'text/csv; charset=utf-8'): never
    {
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    public static function html(string $html, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    public static function back(string $fallback = '/dashboard'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $refererPath = parse_url($referer, PHP_URL_PATH);
        $host = parse_url($referer, PHP_URL_HOST);
        $currentHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST);

        if ($refererPath && (!$host || $host === $currentHost)) {
            self::redirect($refererPath);
        }

        self::redirect($fallback);
    }

    public static function abort(int $status, string $message): never
    {
        throw new HttpException($status, $message);
    }
}
