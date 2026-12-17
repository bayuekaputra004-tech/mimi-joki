<?php
declare(strict_types=1);

function log_activity(
    PDO $pdo,
    ?int $userId,
    string $action,
    string $targetType = '',
    ?int $targetId = null,
    array $meta = []
): void {
    try {
        $details = $meta === []
            ? null
            : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $statement = $pdo->prepare(
            'INSERT INTO audit_logs
                (user_id, action, target_type, target_id, details, ip_address, user_agent)
             VALUES
                (:user_id, :action, :target_type, :target_id, :details, :ip_address, :user_agent)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => substr($action, 0, 100),
            'target_type' => substr($targetType, 0, 80),
            'target_id' => $targetId,
            'details' => $details,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $exception) {
        error_log('Mimi Joki audit log could not be written: ' . $exception->getMessage());
    }
}
