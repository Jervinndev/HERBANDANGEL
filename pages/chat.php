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
$activeUsersStmt = $pdo->prepare('SELECT id, name FROM users WHERE is_active = 1 ORDER BY name');
$activeUsersStmt->execute();
$activeUsers = $activeUsersStmt->fetchAll();
$pdo->prepare('INSERT INTO chat_read_receipts (user_id,last_read_at) VALUES (?,NOW()) ON DUPLICATE KEY UPDATE last_read_at=NOW()')->execute([(int)$user['id']]);
page_heading('Staff channel', 'Shared staff conversations across branches and roles.');
?>
<section class="card chat-page" data-chat-page data-current-user-id="<?= (int)$user['id'] ?>">
    <div class="card-header chat-channel-header">
        <div class="chat-channel-title">
            <img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt="Herb and Angel Motorshop">
            <strong>HAM Staff Channel</strong>
        </div>
        <div class="chat-active-users" aria-label="<?= count($activeUsers) ?> active staff accounts">
            <div class="chat-active-avatars">
                <?php foreach (array_slice($activeUsers, 0, 5) as $activeUser): ?>
                    <?php
                    $activeNameParts = preg_split('/\s+/', trim((string)$activeUser['name']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $activeInitials = mb_strtoupper(mb_substr((string)($activeNameParts[0] ?? '?'), 0, 1));
                    if (count($activeNameParts) > 1) $activeInitials .= mb_strtoupper(mb_substr((string)$activeNameParts[count($activeNameParts)-1], 0, 1));
                    ?>
                    <span class="chat-active-avatar" title="<?= e($activeUser['name']) ?>" aria-label="<?= e($activeUser['name']) ?>"><?= e($activeInitials ?: '?') ?><i aria-hidden="true"></i></span>
                <?php endforeach; ?>
            </div>
            <?php if (count($activeUsers) > 5): ?><span class="chat-active-more">+<?= count($activeUsers) - 5 ?></span><?php endif; ?>
        </div>
    </div>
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
        <div class="chat-compose-box">
            <label class="visually-hidden" for="chat-message">Message</label>
            <textarea id="chat-message" name="message" rows="1" maxlength="2000" required placeholder="Ask or write a message to the team"></textarea>
            <div class="chat-compose-actions">
                <span class="chat-compose-hint">Shift + Enter for a new line</span>
                <button class="chat-send-button" type="submit" aria-label="Send message" title="Send">
                    <i class="bi bi-arrow-up" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </form>
</section>
