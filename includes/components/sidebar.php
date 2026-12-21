<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$roleKey = (string)($user['role_key'] ?? '');
$roleMenu = $menus[$roleKey] ?? [];
$visibleMenuGroups = [];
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
            <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Close menu" title="Close menu"></button>
        </div>
        <nav class="side-nav" aria-label="Main navigation">
            <?php foreach ($visibleMenuGroups as $group => $items): ?>
                <div class="sidebar-label"><?= e($group) ?></div>
                <?php foreach ($items as $item): ?>
                    <a class="nav-link <?= $active_page === $item['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($item['page']) ?>" aria-label="<?= e($item['label']) ?>" title="<?= e($item['label']) ?>" <?= $active_page === $item['page'] ? ' aria-current="page"' : '' ?>>
                        <i class="nav-icon bi <?= e($item['icon']) ?>" aria-hidden="true"></i><span class="nav-label"><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <?php
            $managementItems = [];
            if (can_use('users')) {
                $managementItems[] = ['page' => 'users', 'label' => 'User management', 'icon' => 'bi-person-gear'];
            }
            if (is_owner() && can_use('branches')) {
                $managementItems[] = ['page' => 'branches', 'label' => 'Branches', 'icon' => 'bi-geo-alt'];
            }
            if (can_use('permissions')) {
                $managementItems[] = ['page' => 'settings', 'label' => 'Settings', 'icon' => 'bi-gear'];
            }
            ?>
            <?php if (!empty($managementItems)): ?>
                <div class="side-user dropup">
                    <button class="avatar management-toggle border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Management menu" title="Management">
                        <i class="bi bi-person-gear" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu side-management-menu">
                        <div class="side-management-heading">
                            <b><?= e($user['name']) ?></b>
                            <small><?= e($user['role_name'] ?? ucfirst(str_replace('_', ' ', $roleKey))) ?></small>
                        </div>
                        <?php foreach ($managementItems as $managementItem): ?>
                            <a class="dropdown-item <?= $active_page === $managementItem['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($managementItem['page']) ?>">
                                <i class="bi <?= e($managementItem['icon']) ?> me-2" aria-hidden="true"></i><?= e($managementItem['label']) ?>
                            </a>
                        <?php endforeach; ?>
                        <button class="dropdown-item d-flex align-items-center" type="button" data-sidebar-style-toggle>
                            <i class="bi bi-layout-sidebar me-2" aria-hidden="true"></i><span data-sidebar-style-label>Use labeled sidebar</span>
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="side-user">
                    <span class="avatar" aria-label="<?= e('Signed in as ' . $user['name']) ?>" title="<?= e($user['name']) ?>"><i class="bi bi-person" aria-hidden="true"></i></span>
                </div>
            <?php endif; ?>
            <button class="nav-link logout-link border-0 w-100 text-start" type="button" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal" aria-label="Sign out" title="Sign out"><i class="nav-icon bi bi-box-arrow-right" aria-hidden="true"></i></button>
            <div class="sidebar-foot">HAM · Inventory &amp; Service</div>
        </div>
    </aside>
</main>


<div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered logout-confirm-dialog">
        <div class="modal-content logout-confirm-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="logoutConfirmModalLabel"><i class="bi bi-box-arrow-right text-danger me-2" aria-hidden="true"></i>Confirm logout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">Are you sure you want to logout?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" action="<?= e(BASE_URL) ?>/logout.php" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger" type="submit"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Yes, logout</button>
                </form>
            </div>
        </div>
    </div>
</div>