<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$stmt = $pdo->prepare("SELECT cm.id,cm.message,cm.created_at,u.name,u.id user_id,r.name role_name,
(SELECT GROUP_CONCAT(DISTINCT seen.name ORDER BY seen.name SEPARATOR ', ') FROM chat_read_receipts rr JOIN users seen ON seen.id=rr.user_id WHERE rr.last_read_at>=cm.created_at AND rr.user_id<>cm.user_id) seen_names
FROM chat_messages cm JOIN users u ON u.id=cm.user_id JOIN roles r ON r.id=u.role_id ORDER BY cm.created_at DESC,cm.id DESC LIMIT 100");
$stmt->execute();
$messages = array_reverse($stmt->fetchAll());
$pdo->prepare('INSERT INTO chat_read_receipts (user_id,last_read_at) VALUES (?,NOW()) ON DUPLICATE KEY UPDATE last_read_at=NOW()')->execute([(int)$user['id']]);
page_heading('Staff channel', 'Shared staff conversations across branches and roles.');
?>
<section class="card chat-page" data-chat-page data-current-user-id="<?= (int)$user['id'] ?>">
    <div class="card-header chat-channel-header"><img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt="Herb and Angel Motorshop"><strong>HAM Staff Channel</strong></div>
    <div class="chat-messages" data-chat-messages>
        <?php foreach ($messages as $message): ?>
            <?php
            $nameParts = preg_split('/\s+/', trim((string)$message['name']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $initials = mb_strtoupper(mb_substr((string)($nameParts[0] ?? '?'), 0, 1));
            if (count($nameParts) > 1) $initials .= mb_strtoupper(mb_substr((string)$nameParts[count($nameParts)-1], 0, 1));
            ?>
            <article class="chat-message <?= (int)$message['user_id'] === (int)$user['id'] ? 'is-own' : '' ?>">
                <span class="chat-avatar"><?= e($initials) ?></span>
                <div class="chat-message-content">
                    <strong><?= e($message['name']) ?> <small><?= e($message['role_name']) ?></small></strong>
                    <p><?= nl2br(e($message['message'])) ?></p>
                    <time><?= e(date('M j, Y g:i A', strtotime($message['created_at']))) ?></time>
                    <?php if (!empty($message['seen_names'])): ?><span class="chat-seen">Seen by <?= e($message['seen_names']) ?></span><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <form class="chat-compose" method="post" action="<?= e(BASE_URL) ?>/actions.php">
        <?= csrf_field() ?>
        <input type="hidden" name="module" value="chat">
        <input type="hidden" name="action" value="chat_send">
        <input type="hidden" name="return_page" value="chat">
        <label class="visually-hidden" for="chat-message">Message</label>
        <textarea class="form-control" id="chat-message" name="message" rows="2" maxlength="2000" required placeholder="Write a message to the team"></textarea>
        <button class="btn btn-primary" type="submit">Send</button>
    </form>
</section>
