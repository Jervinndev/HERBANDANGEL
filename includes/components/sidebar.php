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
        <a class="brand-lockup" href="<?= e(BASE_URL) ?>/index.php">
            <span class="brand-mark"><img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt=""></span>
            <span><b>Herb &amp; Angel</b><small>Motor &amp; Service</small></span>
        </a>
        <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="sidebar-label">WORKSPACE</div>
    <nav class="side-nav" aria-label="Workspace">
        <?php foreach ($roleMenu as $item): ?>
            <?php if (in_array($item['page'], $page_access[$roleKey] ?? [], true) && can_use($item['module'])): ?>
                <a class="nav-link <?= $active_page === $item['page'] ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($item['page']) ?>"<?= $active_page === $item['page'] ? ' aria-current="page"' : '' ?>>
                    <i class="nav-icon bi <?= e($item['icon']) ?>" aria-hidden="true"></i><?= e($item['label']) ?>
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
            <button class="nav-link logout-link border-0 bg-transparent w-100 text-start" type="submit"><i class="nav-icon bi bi-box-arrow-right" aria-hidden="true"></i>Sign out</button>
        </form>
        <div class="sidebar-foot">HAM · Inventory &amp; Service</div>
    </div>
</aside>
