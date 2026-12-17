<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/upload.php';

$asset = isset($_GET['asset']) && is_string($_GET['asset']) ? $_GET['asset'] : '';
$settingKey = match ($asset) {
    'logo' => 'site_logo',
    'poster' => 'site_poster',
    'qris' => 'qris_image',
    default => null,
};
if ($settingKey === null) {
    http_response_code(404);
    exit('Media tidak ditemukan.');
}

$query = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :setting_key LIMIT 1');
$query->execute(['setting_key' => $settingKey]);
$relativePath = $query->fetchColumn();
$filePath = is_string($relativePath) ? resolve_storage_file($relativePath) : null;
$extension = is_string($relativePath) ? strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) : '';
$mime = match ($extension) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    default => null,
};
if ($filePath === null || $mime === null || !str_starts_with($relativePath, 'site-media/')) {
    http_response_code(404);
    exit('Media tidak ditemukan.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Cache-Control: ' . ($asset === 'qris'
    ? 'public, max-age=60, must-revalidate'
    : 'public, max-age=3600'));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
