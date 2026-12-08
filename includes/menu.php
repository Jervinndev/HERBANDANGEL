<?php
declare(strict_types=1);
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}

$menus = [
    'super_admin' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
        ['page' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory'],
        ['page' => 'transfers', 'label' => 'Stock transfers', 'icon' => 'bi-arrow-left-right', 'module' => 'transfers'],
        ['page' => 'pos-history', 'label' => 'POS history', 'icon' => 'bi-receipt', 'module' => 'sales'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers'],
        ['page' => 'jobs', 'label' => 'Job orders', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule'],
        ['page' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart', 'module' => 'reports'],
        ['page' => 'users', 'label' => 'Users', 'icon' => 'bi-person-gear', 'module' => 'users'],
        ['page' => 'branches', 'label' => 'Branches', 'icon' => 'bi-geo-alt', 'module' => 'branches'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help'],
    ],
    'admin' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
        ['page' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory'],
        ['page' => 'transfers', 'label' => 'Stock transfers', 'icon' => 'bi-arrow-left-right', 'module' => 'transfers'],
        ['page' => 'pos', 'label' => 'Point of sale', 'icon' => 'bi-cart3', 'module' => 'pos'],
        ['page' => 'pos-history', 'label' => 'POS history', 'icon' => 'bi-receipt', 'module' => 'sales'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers'],
        ['page' => 'jobs', 'label' => 'Job orders', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule'],
        ['page' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart', 'module' => 'reports'],
        ['page' => 'users', 'label' => 'Users', 'icon' => 'bi-person-gear', 'module' => 'users'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help'],
    ],
    'cashier' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
        ['page' => 'pos', 'label' => 'Point of sale', 'icon' => 'bi-cart3', 'module' => 'pos'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers'],
        ['page' => 'credits', 'label' => 'Credits', 'icon' => 'bi-credit-card', 'module' => 'customers'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help'],
    ],
    'mechanic' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
        ['page' => 'jobs', 'label' => 'My job queue', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help'],
    ],
];

$page_access = [];
foreach ($menus as $role => $items) {
    $page_access[$role] = array_column($items, 'page');
}

$page_routes = [
    'dashboard' => ['file' => 'dashboard', 'view' => 'dashboard', 'title' => 'Dashboard', 'module' => 'dashboard'],
    'inventory' => ['file' => 'inventory', 'view' => 'inventory', 'title' => 'Inventory', 'module' => 'inventory'],
    'transfers' => ['file' => 'transfers', 'view' => 'transfers', 'title' => 'Stock transfers', 'module' => 'transfers'],
    'pos' => ['file' => 'pos', 'view' => 'pos', 'title' => 'Point of sale', 'module' => 'pos'],
    'pos-history' => ['file' => 'pos', 'view' => 'sales', 'title' => 'POS history', 'module' => 'sales'],
    'receipt-customizer' => ['file' => 'receipt-customizer', 'view' => 'receipt-customizer', 'title' => 'Receipt design', 'module' => 'pos'],
    'customers' => ['file' => 'customers', 'view' => 'customers', 'title' => 'Customers', 'module' => 'customers'],
    'credits' => ['file' => 'customers', 'view' => 'credits', 'title' => 'Customer credits', 'module' => 'customers'],
    'jobs' => ['file' => 'jobs', 'view' => 'jobs', 'title' => 'Job orders', 'module' => 'jobs'],
    'schedule' => ['file' => 'schedule', 'view' => 'schedule', 'title' => 'Schedule', 'module' => 'schedule'],
    'reports' => ['file' => 'reports', 'view' => 'reports', 'title' => 'Reports', 'module' => 'reports'],
    'users' => ['file' => 'users', 'view' => 'users', 'title' => 'Users', 'module' => 'users'],
    'branches' => ['file' => 'users', 'view' => 'branches', 'title' => 'Branches', 'module' => 'branches'],
    'help' => ['file' => 'help', 'view' => 'help', 'title' => 'Help', 'module' => 'help'],
];
