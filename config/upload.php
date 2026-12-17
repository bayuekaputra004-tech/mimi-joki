<?php
declare(strict_types=1);

$storageBaseDir = getenv('MIMI_STORAGE_DIR');
if ($storageBaseDir === false || $storageBaseDir === '') {
    $storageBaseDir = __DIR__ . '/../storage';
}
define('STORAGE_BASE_DIR', $storageBaseDir);
const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;
const ALLOWED_EXTENSIONS = [
    'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'sav', 'zip', 'jpg', 'jpeg', 'png',
];

const ALLOWED_MIMES_BY_EXTENSION = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/vnd.ms-word'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
    ],
    'ppt' => ['application/vnd.ms-powerpoint'],
    'pptx' => [
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip',
    ],
    'xls' => ['application/vnd.ms-excel'],
    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ],
    'sav' => ['application/octet-stream'],
    'zip' => ['application/zip', 'application/x-zip-compressed'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
];

function handle_secure_upload(array $file, string $subdir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file. Silakan coba kembali.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    $size = $file['size'] ?? 0;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File unggahan tidak valid.');
    }
    if (!is_int($size) || $size < 1 || $size > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Ukuran file harus lebih dari 0 dan maksimal 10 MB.');
    }

    $originalName = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
    if ($originalName === '' || strlen($originalName) > 255) {
        throw new RuntimeException('Nama file tidak valid atau terlalu panjang.');
    }
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('Format file tidak diizinkan.');
    }
    if (!class_exists(finfo::class)) {
        throw new RuntimeException('Ekstensi PHP fileinfo wajib aktif untuk memeriksa unggahan.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($temporaryPath);
    if (!is_string($mime) || !in_array($mime, ALLOWED_MIMES_BY_EXTENSION[$extension], true)) {
        throw new RuntimeException('Isi file tidak sesuai dengan format yang diizinkan.');
    }
    if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $subdir)) {
        throw new InvalidArgumentException('Folder penyimpanan tidak valid.');
    }

    if (!is_dir(STORAGE_BASE_DIR) && !mkdir(STORAGE_BASE_DIR, 0750, true) && !is_dir(STORAGE_BASE_DIR)) {
        throw new RuntimeException('Folder penyimpanan tidak dapat dibuat.');
    }

    $storageRoot = realpath(STORAGE_BASE_DIR);
    if ($storageRoot === false) {
        throw new RuntimeException('Folder penyimpanan tidak dapat diakses.');
    }
    $targetDir = $storageRoot . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
    }
    $resolvedTargetDir = realpath($targetDir);
    if ($resolvedTargetDir === false
        || !str_starts_with(
            strtolower($resolvedTargetDir),
            strtolower(rtrim($storageRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        )) {
        throw new RuntimeException('Folder unggahan berada di luar area penyimpanan aman.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $resolvedTargetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('File gagal disimpan ke server.');
    }

    return [
        'path' => $subdir . '/' . $filename,
        'original_name' => $originalName,
    ];
}

function resolve_storage_file(string $relativePath): ?string
{
    if (!preg_match('~^[a-zA-Z0-9_-]{1,60}/[a-f0-9]{32}\.[a-z0-9]{1,10}$~', $relativePath)) {
        return null;
    }

    $root = realpath(STORAGE_BASE_DIR);
    $file = realpath(STORAGE_BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    if ($root === false || $file === false || !is_file($file)) {
        return null;
    }

    $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with(strtolower($file), strtolower($prefix))) {
        return null;
    }

    return $file;
}

function remove_stored_upload(string $relativePath): void
{
    $path = resolve_storage_file($relativePath);
    if ($path !== null && !unlink($path)) {
        error_log('Mimi Joki could not remove an orphaned uploaded file.');
    }
}
