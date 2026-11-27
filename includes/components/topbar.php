<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$roleKey = (string)($user['role_key'] ?? '');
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
    <div class="topbar-heading">
        <div class="top-title"><?= e($title) ?></div>
        <div class="top-subtitle"><?= e($branchName) ?> · <?= e(date('D, M j, Y')) ?></div>
    </div>
    <div class="topbar-right">
        <span class="status-dot" aria-hidden="true"></span>
        <span class="topbar-user"><?= e($user['name']) ?></span>
        <span class="badge rounded-pill text-bg-success"><?= e($user['role_name'] ?? ucfirst(str_replace('_', ' ', $roleKey))) ?></span>
        <form method="post" action="<?= e(BASE_URL) ?>/logout.php">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="ms-1">Logout</span></button>
        </form>
    </div>
</header>