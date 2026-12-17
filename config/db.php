<?php
declare(strict_types=1);

$dbHost = getenv('MIMI_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('MIMI_DB_NAME') ?: 'mimi_joki';
$dbUser = getenv('MIMI_DB_USER') ?: 'root';
$dbPass = getenv('MIMI_DB_PASS');
$dbPass = $dbPass === false ? '' : $dbPass;
$dbPort = getenv('MIMI_DB_PORT');
$dbPort = $dbPort === false || $dbPort === '' ? '3306' : $dbPort;
$appEnvironment = getenv('MIMI_ENV') ?: 'development';
$dbCharset = 'utf8mb4';
$validDbPort = filter_var($dbPort, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);
if ($validDbPort === false) {
    http_response_code(500);
    exit('Konfigurasi MIMI_DB_PORT harus berupa port TCP yang valid.');
}
$dsn = "mysql:host={$dbHost};port={$validDbPort};dbname={$dbName};charset={$dbCharset}";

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
