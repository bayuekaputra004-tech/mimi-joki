<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/upload.php';

require_login();
$user = current_user();
$paymentId = filter_input(INPUT_GET, 'payment_id', FILTER_VALIDATE_INT);
if (is_int($paymentId) && $paymentId > 0) {
    if ($user['role'] !== 'super_admin') {
        http_response_code(403);
        exit('Bukti pembayaran hanya dapat diakses Super Admin.');
    }

    $paymentQuery = $pdo->prepare(
        'SELECT proof_path, status FROM order_payments WHERE id = :id LIMIT 1'
    );
    $paymentQuery->execute(['id' => $paymentId]);
    $payment = $paymentQuery->fetch();
    if (!$payment || !in_array($payment['status'], ['pending', 'verified', 'rejected'], true)) {
        http_response_code(404);
        exit('Bukti pembayaran tidak ditemukan.');
    }

    $proofPath = resolve_storage_file((string) $payment['proof_path']);
    if ($proofPath === null) {
        http_response_code(404);
        exit('Bukti fisik tidak ditemukan di penyimpanan aman.');
    }

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="payment-proof-' . $paymentId . '"');
    header('Content-Length: ' . (string) filesize($proofPath));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($proofPath);
    exit;
}

$fileId = filter_input(INPUT_GET, 'file_id', FILTER_VALIDATE_INT);
if (!is_int($fileId) || $fileId <= 0) {
    http_response_code(400);
    exit('ID file tidak valid.');
}

$statement = $pdo->prepare(
    "SELECT f.id, f.file_role, f.file_path, f.original_name,
            o.user_id AS owner_id, o.assigned_admin_id, o.payment_status, o.remaining_amount
     FROM order_files f
     JOIN orders o ON o.id = f.order_id
     WHERE f.id = :id
     LIMIT 1"
);
$statement->execute(['id' => $fileId]);
$file = $statement->fetch();
if (!$file) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$isSuperAdmin = $user['role'] === 'super_admin';
$isAssignedAdmin = $user['role'] === 'admin'
    && (int) $file['assigned_admin_id'] === (int) $user['id'];
$isOwner = $user['role'] === 'user'
    && (int) $file['owner_id'] === (int) $user['id'];
if (!$isSuperAdmin && !$isAssignedAdmin && !$isOwner) {
    http_response_code(403);
    exit('Anda tidak berhak mengunduh file ini.');
}

if ($isOwner && $file['file_role'] === 'final'
    && ($file['payment_status'] !== 'paid' || (float) $file['remaining_amount'] > 0)) {
    http_response_code(403);
    exit('File final terkunci sampai pelunasan diverifikasi.');
}

$fullPath = resolve_storage_file((string) $file['file_path']);
if ($fullPath === null) {
    http_response_code(404);
    exit('Berkas fisik tidak ditemukan di penyimpanan aman.');
}

$downloadName = basename(str_replace('\\', '/', (string) $file['original_name']));
$downloadName = preg_replace('/[\x00-\x1F\x7F]/u', '', $downloadName) ?? 'download';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="download"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Content-Length: ' . (string) filesize($fullPath));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (readfile($fullPath) === false) {
    error_log('Mimi Joki could not stream a requested file.');
}
exit;
