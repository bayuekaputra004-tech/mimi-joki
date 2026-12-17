<?php
declare(strict_types=1);

$previewUser = getenv('MIMI_PREVIEW_USER');
$previewPassword = getenv('MIMI_PREVIEW_PASS');
$previewPasswordHash = null;
$storageDirectory = getenv('MIMI_STORAGE_DIR');
$previewAuthFile = $storageDirectory === false || $storageDirectory === ''
    ? null
    : rtrim($storageDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.preview-auth.json';
if (is_string($previewAuthFile) && is_file($previewAuthFile)) {
    $previewAuthJson = file_get_contents($previewAuthFile);
    $previewAuth = is_string($previewAuthJson) ? json_decode($previewAuthJson, true) : null;
    if (!is_array($previewAuth)
        || !isset($previewAuth['user'], $previewAuth['password_hash'])
        || !is_string($previewAuth['user'])
        || !is_string($previewAuth['password_hash'])
        || $previewAuth['user'] === ''
        || $previewAuth['password_hash'] === '') {
        http_response_code(500);
        exit('Konfigurasi autentikasi preview tidak valid.');
    }

    $previewUser = $previewAuth['user'];
    $previewPasswordHash = $previewAuth['password_hash'];
}
if ($previewUser !== false || $previewPassword !== false) {
    if ($previewUser === false || $previewUser === ''
        || ($previewPasswordHash === null && ($previewPassword === false || $previewPassword === ''))) {
        http_response_code(500);
        exit('Autentikasi preview belum dikonfigurasi dengan lengkap.');
    }

    $providedUser = (string) ($_SERVER['PHP_AUTH_USER'] ?? '');
    $providedPassword = (string) ($_SERVER['PHP_AUTH_PW'] ?? '');
    $passwordMatches = $previewPasswordHash !== null
        ? password_verify($providedPassword, $previewPasswordHash)
        : hash_equals($previewPassword, $providedPassword);
    if (!hash_equals($previewUser, $providedUser) || !$passwordMatches) {
        header('WWW-Authenticate: Basic realm="MIMI JOKI Preview", charset="UTF-8"');
        http_response_code(401);
        exit('Autentikasi diperlukan untuk preview.');
    }
}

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
