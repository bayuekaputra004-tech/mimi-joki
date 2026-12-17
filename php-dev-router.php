<?php
declare(strict_types=1);

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';
$normalizedPath = str_replace('\\', '/', $requestPath);

if (preg_match('~^/robots\.txt$~i', $normalizedPath) === 1) {
    require __DIR__ . '/robots.php';
    return true;
}
if (preg_match('~^/sitemap\.xml$~i', $normalizedPath) === 1) {
    require __DIR__ . '/sitemap.php';
    return true;
}

if (preg_match('~(?:^|/)(?:config|includes|storage|vendor|node_modules|src)(?:/|$)|(?:^|/)\.[^/]*~i', $normalizedPath)
    || preg_match('/^(database\.sql|composer\.(json|lock)|robots\.php|sitemap\.php|php-dev-router\.php)$/i', ltrim($normalizedPath, '/')) === 1) {
    http_response_code(404);
    exit('Not found.');
}

$requestedFile = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($normalizedPath, '/'));
if (is_file($requestedFile) && strtolower(pathinfo($requestedFile, PATHINFO_EXTENSION)) === 'php') {
    return false;
}

if (is_file($requestedFile)) {
    return false;
}

return false;
