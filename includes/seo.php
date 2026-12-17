<?php
declare(strict_types=1);

function mimi_seo_base_url(): string
{
    $configured = trim((string) (getenv('MIMI_SITE_URL') ?: ''));
    if ($configured !== '') {
        $parts = parse_url($configured);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || $host === '' || !mimi_seo_valid_host($host)
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('MIMI_SITE_URL must be a canonical HTTPS origin with an optional base path.');
        }
        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        if (str_contains($path, '..') || str_contains($path, '\\')) {
            throw new RuntimeException('MIMI_SITE_URL base path is invalid.');
        }
        return 'https://' . $host . (isset($parts['port']) ? ':' . (int) $parts['port'] : '') . $path;
    }

    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (str_starts_with($requestHost, 'www.')) {
        $requestHost = substr($requestHost, 4);
    }
    $host = parse_url('http://' . $requestHost, PHP_URL_HOST);
    $port = parse_url('http://' . $requestHost, PHP_URL_PORT);
    if (!is_string($host) || !mimi_seo_valid_host($host)) {
        $host = 'localhost';
        $port = null;
    }
    $isLocal = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    $scheme = $isLocal && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') ? 'http' : 'https';
    $path = rtrim((string) (getenv('MIMI_BASE_PATH') ?: ''), '/');

    return $scheme . '://' . $host . ($port !== null ? ':' . (int) $port : '') . $path;
}

function mimi_seo_valid_host(string $host): bool
{
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return true;
    }
    return preg_match(
        '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',
        $host
    ) === 1 || $host === 'localhost';
}

function mimi_seo_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
