<?php
require __DIR__ . '/includes/bootstrap.php';
if (!current_user() || !can_use('chat')) {
    http_response_code(403);
    exit;
}
header('Content-Type: application/json');
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $message = post_string('message', 2000);
    $stmt = $pdo->prepare('INSERT INTO chat_messages (user_id,message) VALUES (?,?)');
    $stmt->execute([(int)$user['id'], $message]);
    log_activity($pdo, 'chat_message_sent', 'chat', (string)$pdo->lastInsertId(), substr($message, 0, 120));
    echo json_encode(['ok' => true]);
    exit;
}

$pdo->prepare('INSERT INTO chat_read_receipts (user_id,last_read_at) VALUES (?,NOW()) ON DUPLICATE KEY UPDATE last_read_at=NOW()')->execute([(int)current_user()['id']]);
$stmt = $pdo->query("SELECT cm.id,cm.message,cm.created_at,u.name,u.id user_id,r.name role_name,
(SELECT GROUP_CONCAT(DISTINCT seen.name ORDER BY seen.name SEPARATOR ', ') FROM chat_read_receipts rr JOIN users seen ON seen.id=rr.user_id WHERE rr.last_read_at>=cm.created_at AND rr.user_id<>cm.user_id) seen_names
FROM chat_messages cm JOIN users u ON u.id=cm.user_id JOIN roles r ON r.id=u.role_id ORDER BY cm.created_at ASC,cm.id ASC LIMIT 100");
$rows = $stmt->fetchAll();
echo json_encode(['messages' => $rows]);
