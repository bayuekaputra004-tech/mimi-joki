<?php
declare(strict_types=1);

$dbHost = getenv('MIMI_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('MIMI_DB_NAME') ?: 'mimi_joki';
$dbUser = getenv('MIMI_DB_USER') ?: 'root';
$dbPass = getenv('MIMI_DB_PASS');
$dbPass = $dbPass === false ? '' : $dbPass;
$appEnvironment = getenv('MIMI_ENV') ?: 'development';
$dbCharset = 'utf8mb4';
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

if ($appEnvironment === 'production' && ($dbUser === 'root' || $dbPass === '')) {
    http_response_code(500);
    exit('Kredensial database produksi belum dikonfigurasi dengan aman.');
}

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('Mimi Joki database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database tidak dapat dihubungi. Periksa konfigurasi dan ekstensi PDO MySQL.');
}
