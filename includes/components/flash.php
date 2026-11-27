<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
?>
<div data-flash-container>
    <?php if ($flash): ?>
        <?php
        $flashTypes = ['success' => 'success', 'danger' => 'danger', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
        $flashType = $flashTypes[$flash['type'] ?? ''] ?? 'info';
        ?>
        <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
</div>
