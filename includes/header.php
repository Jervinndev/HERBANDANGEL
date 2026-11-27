<?php
$user = current_user();
$navigation = [
  'dashboard' => ['Dashboard', '◫'],
  'inventory' => ['Inventory', '▦'],
  'transfers' => ['Stock transfers', '⇄'],
  'pos' => ['Point of sale', '▣'],
  'sales' => ['Sales history', '↗'],
  'customers' => ['Customers & credit', '♙'],
  'jobs' => ['Job orders', '⚙'],
  'services' => ['Service list', '✚'],
  'schedule' => ['Mechanic schedule', '▣'],
  'reports' => ['Reports', '▤'],
  'users' => ['User management', '♧'],
  'branches' => ['Branches', '⌖'],
  'activity' => ['Activity log', '≡'],
  'permissions' => ['Role permissions', '⚑'],
  'help' => ['Help & FAQ', '?'],
];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Herb &amp; Angel Motorshop</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <?php render_page_assets($page_view ?? $page ?? 'dashboard', 'css'); ?>
</head>

<body>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand-lockup" href="<?= e(BASE_URL) ?>/index.php">
        <span class="brand-mark"><img src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt="Herb &amp; Angel Motorshop logo"></span>
        <span>
          <b>Herb &amp; Angel</b><small>Motor &amp; Service</small>
        </span>
      </a>
      <div class="sidebar-label">WORKSPACE</div>
      <nav class="side-nav">
        <?php foreach ($navigation as $key => [$label, $icon]): ?>
          <?php if (can_use($key)): ?>
            <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php?page=<?= e($key) ?>"><span class="nav-icon"><?= e($icon) ?></span><?= e($label) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-bottom">
        <div class="side-user"><span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span><span class="user-meta"><b><?= e($user['name']) ?></b><small><?= e($user['role_name']) ?></small></span></div>
        <form method="post" action="<?= e(BASE_URL) ?>/logout.php"><?= csrf_field() ?><button class="nav-link logout-link border-0 bg-transparent w-100 text-start"><span class="nav-icon">↪</span>Sign out</button></form>
        <div class="sidebar-foot">HAM · Inventory &amp; Service</div>
      </div>
    </aside>
    <div class="main-column">
      <header class="topbar">
        <button class="menu-toggle" type="button" data-sidebar-toggle="sidebar" aria-label="Toggle menu">☰</button>
        <div>
          <div class="top-title"><?= e($title) ?></div>
          <div class="top-subtitle"><?= e($user['branch_name'] ?? 'All branches') ?> · <?= date('D, M j, Y') ?></div>
        </div>
        <div class="topbar-right"><span class="status-dot"></span><span><?= e($user['name']) ?></span><span class="top-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span></div>
      </header>
      <main class="content">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
</body>