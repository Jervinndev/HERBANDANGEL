<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$roleKey = (string)($user['role_key'] ?? '');
$roleMenu = $menus[$roleKey] ?? [];
$visibleMenuGroups = [];
$groupIcons = [
    'Workspace' => 'bi-grid',
    'Operations' => 'bi-box-seam',
    'Management' => 'bi-sliders',
    'Service' => 'bi-tools',
];
foreach ($roleMenu as $item) {
    if (($item['sidebar'] ?? true) && in_array($item['page'], $page_access[$roleKey] ?? [], true) && can_use($item['module'])) {
        $visibleMenuGroups[$item['group']][] = $item;
    }
}
?>
<main class="pads" <?= $router_error === null && $page_view === 'pos' ? 'data-pos-sidebar' : '' ?>>
    <aside class="sidebar offcanvas-lg offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Main navigation">
        <div class="sidebar-heading d-flex align-items-center justify-content-center">
            <a class="brand-lockup" href="<?= e(BASE_URL) ?>/index.php" aria-label="Herb &amp; Angel Motorshop home">
                <img src="assets/img/logo.png" alt="Herb &amp; Angel Motorshop">
                <span class="brand-copy"><b>Herb &amp; Angel</b><small>Motor &amp; Service</small></span>
            </a>
            <button class="sidebar-style-toggle" type="button" data-sidebar-style-toggle aria-label="Use labeled sidebar" title="Use labeled sidebar" aria-pressed="false">
                <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
            </button>
        </div>
        <nav class="side-nav" aria-label="Main navigation">
            <?php foreach ($visibleMenuGroups as $group => $items): ?>
                <?php if ($group === 'Workspace'): ?>
                    <div class="sidebar-label"><?= e($group) ?></div>
                    <?php foreach ($items as $item): ?>
                        <a class="nav-link <?= $active_page === $item['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($item['page']) ?>" aria-label="<?= e($item['label']) ?>" title="<?= e($item['label']) ?>" <?= $active_page === $item['page'] ? ' aria-current="page"' : '' ?>>
                            <i class="nav-icon bi <?= e($item['icon']) ?>" aria-hidden="true"></i><span class="nav-label"><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php
                    $groupHasActive = false;
                    foreach ($items as $item) {
                        if ($active_page === $item['page']) {
                            $groupHasActive = true;
                            break;
                        }
                    }
                    ?>
                    <details class="sidebar-group" <?= $groupHasActive ? 'open' : '' ?>>
                        <summary class="sidebar-group-summary" aria-label="<?= e($group) ?>" title="<?= e($group) ?>">
                            <i class="sidebar-group-icon bi <?= e($groupIcons[$group] ?? 'bi-chevron-down') ?>" aria-hidden="true"></i>
                            <span class="sidebar-group-label"><?= e($group) ?></span>
                            <i class="sidebar-group-chevron bi bi-chevron-down" aria-hidden="true"></i>
                        </summary>
                        <div class="sidebar-group-items">
                            <?php foreach ($items as $item): ?>
                                <a class="nav-link <?= $active_page === $item['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($item['page']) ?>" aria-label="<?= e($item['label']) ?>" title="<?= e($item['label']) ?>" <?= $active_page === $item['page'] ? ' aria-current="page"' : '' ?>>
                                    <i class="nav-icon bi <?= e($item['icon']) ?>" aria-hidden="true"></i><span class="nav-label"><?= e($item['label']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <button class="nav-link logout-link border-0 w-100 text-start" type="button" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal" aria-label="Sign out" title="Sign out"><i class="nav-icon bi bi-box-arrow-right" aria-hidden="true"></i><span class="nav-label">Sign out</span></button>
            <?php if (can_manage()): ?>
                <a class="nav-link sidebar-settings-link <?= $active_page === 'settings' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=settings" aria-label="Settings" title="Settings"><i class="nav-icon bi bi-gear" aria-hidden="true"></i><span class="nav-label">Settings</span></a>
            <?php else: ?>
                <button class="nav-link sidebar-settings-link border-0 w-100 text-start" type="button" data-bs-toggle="modal" data-bs-target="#settingsPermissionModal" aria-label="Settings are private" title="Settings"><i class="nav-icon bi bi-gear" aria-hidden="true"></i><span class="nav-label">Settings</span></button>
            <?php endif; ?>
            <div class="sidebar-foot">HAM · Inventory &amp; Service</div>
        </div>
    </aside>
</main>

<?php if (!can_manage()): ?>
    <div class="modal fade" id="settingsPermissionModal" tabindex="-1" aria-labelledby="settingsPermissionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered settings-permission-dialog">
            <div class="modal-content settings-permission-modal">
                <div class="modal-header border-0 pb-0"><button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body text-center pt-0"><span class="private-settings-icon"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
                    <h2 class="h5 mt-3" id="settingsPermissionModalLabel">Private settings</h2>
                    <p class="text-muted mb-0">You need permission to open access controls. Please ask an Admin or Super Admin.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center pt-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Got it</button></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered logout-confirm-dialog">
        <div class="modal-content logout-confirm-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutConfirmModalLabel">Confirm sign out</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="logout-confirm-content">
                    <span class="logout-confirm-icon" aria-hidden="true"><i class="bi bi-box-arrow-right"></i></span>
                    <div>
                        <p class="logout-confirm-message">Are you sure you want to sign out?</p>
                        <p class="logout-confirm-help">You'll need to sign in again to continue.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" action="<?= e(BASE_URL) ?>/logout.php" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger" type="submit"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign out</button>
                </form>
            </div>
        </div>
    </div>
</div>