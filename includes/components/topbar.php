<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$branchName = $user['branch_name'] ?? 'All branches';
if (is_owner()) {
    $branchName = 'All branches';
    $selectedBranch = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
    if (!$selectedBranch && $active_page === 'pos') {
        $selectedBranch = (int)$pdo->query('SELECT id FROM branches WHERE is_active=1 ORDER BY id LIMIT 1')->fetchColumn();
    }
    if ($selectedBranch) {
        $selectedBranchStmt = $pdo->prepare('SELECT name FROM branches WHERE id=? AND is_active=1');
        $selectedBranchStmt->execute([$selectedBranch]);
        $selectedBranchName = $selectedBranchStmt->fetchColumn();
        if ($selectedBranchName !== false) {
            $branchName = (string)$selectedBranchName;
        }
    }
}
?>
<header class="topbar">
    <button class="menu-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open navigation">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
    <?php if ($page_view === 'dashboard'): ?>
        <a class="topbar-brand topbar-home-brand" href="<?= e(BASE_URL) ?>/index.php" aria-label="Herb &amp; Angel Motorshop home">
            <img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt="">
        </a>
    <?php endif; ?>
    <div class="topbar-heading">
        <div class="top-title"><?= e($title) ?></div>
        <div class="top-subtitle"><?= e($branchName) ?> · <?= e(date('D, M j, Y')) ?></div>
    </div>
    <div class="topbar-mobile-tools">
        <?php render_notification_menu($pdo); ?>
        <?php require BASE_PATH . '/includes/components/profile-menu.php'; ?>
        <?php if (can_manage()): ?>
            <a class="page-heading-tool" href="<?= e(BASE_URL) ?>/index.php?page=settings" aria-label="Settings" title="Settings">
                <i class="bi bi-gear" aria-hidden="true"></i>
            </a>
        <?php else: ?>
            <button class="page-heading-tool" type="button" data-bs-toggle="modal" data-bs-target="#settingsPermissionModal" aria-label="Settings are private" title="Settings">
                <i class="bi bi-gear" aria-hidden="true"></i>
            </button>
        <?php endif; ?>
    </div>
    <?php if (in_array($page_view, ['pos', 'receipt-customizer'], true) || $router_error !== null): ?>
        <div class="topbar-right"><?php require BASE_PATH . '/includes/components/profile-menu.php'; ?></div>
    <?php endif; ?>
</header>