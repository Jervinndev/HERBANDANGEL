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
        <div class="alert alert-<?= e($flashType) ?> app-flash app-flash-<?= e($flashType) ?> alert-dismissible fade show" role="alert" data-app-flash>
            <div class="app-flash-icon"><i class="bi <?= $flashType === 'success' ? 'bi-check-circle-fill' : ($flashType === 'danger' ? 'bi-exclamation-circle-fill' : 'bi-info-circle-fill') ?>" aria-hidden="true"></i></div>
            <div class="app-flash-content">
                <strong><?= $flashType === 'success' ? 'Success' : ($flashType === 'danger' ? 'Action failed' : 'Notification') ?></strong>
                <span><?= e($flash['message'] ?? '') ?></span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
</div>
