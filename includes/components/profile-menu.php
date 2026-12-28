<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}

global $active_page;
$profileUser = current_user();
$roleName = $profileUser['role_name'] ?? ucfirst(str_replace('_', ' ', (string)($profileUser['role_key'] ?? '')));
$profileBranchName = (string)($profileUser['branch_name'] ?? 'All branches');
if (is_owner()) {
    $profileBranchName = 'All branches';
    $selectedProfileBranch = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
    if ($selectedProfileBranch) {
        $selectedProfileBranchStmt = $pdo->prepare('SELECT name FROM branches WHERE id=? AND is_active=1');
        $selectedProfileBranchStmt->execute([$selectedProfileBranch]);
        $selectedProfileBranchName = $selectedProfileBranchStmt->fetchColumn();
        if ($selectedProfileBranchName !== false) {
            $profileBranchName = (string)$selectedProfileBranchName;
        }
    } elseif (in_array($active_page, ['pos', 'inventory'], true)) {
        $profileBranchName = 'Select branch';
    }
}
$profileMenuItems = [];
if (can_use('users')) {
    $profileMenuItems[] = ['page' => 'users', 'label' => 'User management', 'icon' => 'bi-person-gear'];
}
if (is_owner() && can_use('branches')) {
    $profileMenuItems[] = ['page' => 'branches', 'label' => 'Branches', 'icon' => 'bi-geo-alt'];
}
?>
<div class="dropdown profile-menu-dropdown">
    <button class="page-heading-tool profile-menu-toggle" type="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Open account menu" title="Account">
        <i class="bi bi-person-fill" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end profile-menu">
        <div class="profile-menu-heading">
            <strong><?= e($profileUser['name']) ?></strong>
            <small><?= e($roleName) ?></small>
            <span class="profile-menu-branch"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($profileBranchName) ?></span>
        </div>
        <?php foreach ($profileMenuItems as $menuItem): ?>
            <a class="dropdown-item <?= $active_page === $menuItem['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($menuItem['page']) ?>">
                <i class="bi <?= e($menuItem['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($menuItem['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <div class="theme-menu-section">
            <div class="theme-menu-heading">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m17 14 3 5H4l3-5"></path>
                    <path d="m12 8 4 6H8l4-6"></path>
                    <path d="M12 2v6"></path>
                    <path d="M12 14v8"></path>
                </svg>
                <span>Theme</span>
            </div>
            <div class="theme-menu-options" role="group" aria-label="Theme preference">
                <button class="dropdown-item theme-menu-option" type="button" data-theme-choice="light" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2"></path><path d="M12 20v2"></path>
                        <path d="m4.93 4.93 1.42 1.42"></path><path d="m17.65 17.65 1.42 1.42"></path>
                        <path d="M2 12h2"></path><path d="M20 12h2"></path>
                        <path d="m6.35 17.65-1.42 1.42"></path><path d="m19.07 4.93-1.42 1.42"></path>
                    </svg>
                    <span>Light Mode</span>
                </button>
                <button class="dropdown-item theme-menu-option" type="button" data-theme-choice="dark" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.463.402.807a6.5 6.5 0 0 0 8.268 8.268c.344-.215.829-.003.803.397"></path>
                    </svg>
                    <span>Dark Mode</span>
                </button>
                <button class="dropdown-item theme-menu-option" type="button" data-theme-choice="system" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="14" rx="2"></rect>
                        <path d="M8 21h8"></path>
                        <path d="M12 17v4"></path>
                    </svg>
                    <span>System Default</span>
                </button>
            </div>
        </div>
    </div>
</div>
