<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$scriptName = isset($_SERVER['SCRIPT_NAME']) && is_string($_SERVER['SCRIPT_NAME'])
    ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME'])
    : '';
$isPublicRoot = basename($scriptName) === 'index.php';
$isPublicRoot = $isPublicRoot
    && !isset($_GET['page'])
    && !isset($_GET['report']);

if ($isPublicRoot) {
    if (current_user()) {
        redirect('index.php?page=dashboard');
    }
    $title = 'Welcome';
    require BASE_PATH . '/includes/layouts/public.php';
    exit;
}

if (!current_user()) {
    redirect('login.php');
}

$reportTypes = ['sales', 'stock', 'jobs'];
$report = (string)($_GET['report'] ?? '');
if ($report !== '') {
    if ($report === 'receipt') {
        require BASE_PATH . '/reports/pdf/receipt.php';
        exit;
    }
    if (in_array($report, ['export', 'pdf'], true)) {
        $type = (string)($_GET['type'] ?? '');
        if (!in_array($type, $reportTypes, true)) {
            http_response_code(400);
            exit('Unknown report type.');
        }
        require_module('reports');
        $directory = $report === 'export' ? 'export' : 'pdf';
        require BASE_PATH . '/reports/' . $directory . '/' . $type . '.php';
        exit;
    }
    http_response_code(400);
    exit('Unknown report type.');
}

require BASE_PATH . '/includes/menu.php';

$roleLayouts = [
    'super_admin' => 'superadmin',
    'admin' => 'admin',
    'cashier' => 'cashier',
    'mechanic' => 'mechanic',
];
$user = current_user();
$roleKey = (string)($user['role_key'] ?? '');
$rawPage = $_GET['page'] ?? 'dashboard';
$requestedPage = is_string($rawPage) ? $rawPage : '';
$active_page = $requestedPage;
$router_error = null;
$page = 'dashboard';
$page_view = 'dashboard';
$title = 'Dashboard';

if (!isset($page_routes[$requestedPage])) {
    http_response_code(404);
    $router_error = 404;
    $title = 'Page not found';
    $active_page = 'dashboard';
} else {
    $route = $page_routes[$requestedPage];
    $title = $route['title'];
    if (!isset($roleLayouts[$roleKey])
        || !in_array($requestedPage, $page_access[$roleKey] ?? [], true)
        || !can_use($route['module'])) {
        http_response_code(403);
        $router_error = 403;
        $title = 'Access denied';
    } else {
        $page = $route['file'];
        $page_view = $route['view'];
    }
}

if (!isset($roleLayouts[$roleKey])) {
    http_response_code(403);
    $router_error = 403;
    $title = 'Access denied';
}

$flash = take_flash();
$layout = $roleLayouts[$roleKey] ?? 'mechanic';
require BASE_PATH . '/includes/layouts/' . $layout . '.php';
