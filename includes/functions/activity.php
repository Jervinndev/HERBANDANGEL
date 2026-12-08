<?php
declare(strict_types=1);

// Writes user actions to the activity log.
function log_activity(PDO $pdo, string $action, ?string $entityType = null, ?string $entityId = null, ?string $details = null): void
{
    $user = current_user();
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, branch_id, action, entity_type, entity_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user['id'] ?? null,
        $user['branch_id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $details,
        substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    ]);
}
