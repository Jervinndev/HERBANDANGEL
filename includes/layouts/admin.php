<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Herb &amp; Angel Motorshop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?php render_page_assets($router_error === null ? $page_view : 'error', 'css'); ?>
</head>

<body>
    <div class="app-shell admin-app role-app">
        <?php require BASE_PATH . '/includes/components/sidebar.php'; ?>
        <div class="main-column" data-page-view="<?= e($router_error === null ? $page_view : 'error') ?>" <?= $router_error === null && $page_view === 'pos' ? 'data-pos-page' : '' ?>>
            <?php require BASE_PATH . '/includes/components/topbar.php'; ?>
            <main class="content">
                <?php require BASE_PATH . '/includes/components/flash.php'; ?>
                <?php if ($router_error): ?>
                    <section class="card">
                        <div class="card-body py-5 text-center">
                            <div class="display-4 fw-bold text-success"><?= (int)$router_error ?></div>
                            <h1 class="h4 mt-2"><?= $router_error === 403 ? 'Access denied' : 'Page not found' ?></h1>
                            <p class="text-muted mb-4"><?= $router_error === 403 ? 'Your account is not allowed to open this page.' : 'The requested page does not exist.' ?></p>
                            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/index.php">Return to dashboard</a>
                        </div>
                    </section>
                <?php else: ?>
                    <?php include BASE_PATH . '/pages/' . $page . '.php'; ?>
                <?php endif; ?>
            </main>
            <?php if ($router_error === null && $page_view === 'pos'): ?>
                <?php require BASE_PATH . '/includes/components/pos-orders-panel.php'; ?>
            <?php endif; ?>
            <footer class="app-footer">Herb &amp; Angel Motorshop <span>·</span> Dalig, Binangonan, Rizal <span>·</span> Secure branch workspace</footer>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <?php render_page_assets($router_error === null ? $page : 'error', 'js'); ?>
</body>

</html>