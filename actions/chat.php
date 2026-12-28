<?php
// Sends messages to the shared staff group chat.
$modulePermissions = ['chat_send' => 'chat'];
require_module($modulePermissions[$action]);
$message = post_string('message', 2000);
$stmt = $pdo->prepare('INSERT INTO chat_messages (user_id,message) VALUES (?,?)');
$stmt->execute([(int)$user['id'], $message]);
log_activity($pdo, 'chat_message_sent', 'chat', (string)$pdo->lastInsertId(), substr($message, 0, 120));
