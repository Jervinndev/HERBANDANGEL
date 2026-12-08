<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
$roleKey = (string)($user['role_key'] ?? '');
$roleMenu = $menus[$roleKey] ?? [];
?>
<aside class="sidebar offcanvas-lg offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Main navigation">
    <div class="sidebar-heading d-flex align-items-center justify-content-between">
        <a class="brand-lockup" href="<?= e(BASE_URL) ?>/index.php" aria-label="Herb &amp; Angel Motorshop home">
            <span class="brand-mark"><img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt=""></span>
            <span class="brand-copy"><b>Herb &amp; Angel</b><small>Motor &amp; Service</small></span>
        </a>
        <button class="sidebar-collapse-toggle" type="button" data-sidebar-collapse aria-label="Collapse sidebar" title="Collapse sidebar" aria-controls="appSidebar" aria-expanded="true">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
        <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="side-nav" aria-label="Workspace">
        <?php foreach ($roleMenu as $item): ?>
            <?php if (in_array($item['page'], $page_access[$roleKey] ?? [], true) && can_use($item['module'])): ?>
                <a class="nav-link <?= $active_page === $item['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($item['page']) ?>" aria-label="<?= e($item['label']) ?>" title="<?= e($item['label']) ?>" <?= $active_page === $item['page'] ? ' aria-current="page"' : '' ?>>
                    <i class="nav-icon bi <?= e($item['icon']) ?>" aria-hidden="true"></i><span class="nav-label"><?= e($item['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="side-user">
            <span class="avatar"><?= e(strtoupper(substr((string)$user['name'], 0, 1))) ?></span>
            <span class="user-meta"><b><?= e($user['name']) ?></b><small><?= e($user['role_name'] ?? $roleKey) ?></small></span>
        </div>
        <form method="post" action="<?= e(BASE_URL) ?>/logout.php">
            <?= csrf_field() ?>
            <button class="nav-link logout-link border-0 bg-transparent w-100 text-start" type="submit" aria-label="Sign out" title="Sign out"><i class="nav-icon bi bi-box-arrow-right" aria-hidden="true"></i><span class="nav-label">Sign out</span></button>
        </form>
        <div class="sidebar-foot">HAM · Inventory &amp; Service</div>
    </div>
</aside>