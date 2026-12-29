<?php
declare(strict_types=1);
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}

$menus = [
    'super_admin' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard', 'group' => 'Workspace'],
        ['page' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory', 'group' => 'Operations'],
        ['page' => 'transfers', 'label' => 'Stock transfers', 'icon' => 'bi-arrow-left-right', 'module' => 'transfers', 'group' => 'Operations'],
        ['page' => 'pos-history', 'label' => 'POS history', 'icon' => 'bi-receipt', 'module' => 'sales', 'group' => 'Operations'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos', 'group' => 'Management'],
        ['page' => 'categories', 'label' => 'Categories', 'icon' => 'bi-tags', 'module' => 'inventory', 'group' => 'Management'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers', 'group' => 'Operations'],
        ['page' => 'jobs', 'label' => 'Job orders', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs', 'group' => 'Operations'],
        ['page' => 'services', 'label' => 'Services', 'icon' => 'bi-tools', 'module' => 'services', 'group' => 'Operations'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule', 'group' => 'Operations'],
        ['page' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart', 'module' => 'reports', 'group' => 'Management'],
        ['page' => 'audit-logs', 'label' => 'Audit logs', 'icon' => 'bi-journal-text', 'module' => 'activity', 'group' => 'Management'],
        ['page' => 'chat', 'label' => 'Staff channel', 'icon' => 'bi-chat-dots', 'module' => 'chat', 'group' => 'Workspace'],
        ['page' => 'users', 'label' => 'User management', 'icon' => 'bi-person-gear', 'module' => 'users', 'group' => 'Management', 'sidebar' => false],
        ['page' => 'branches', 'label' => 'Branches', 'icon' => 'bi-geo-alt', 'module' => 'branches', 'group' => 'Management', 'sidebar' => false],
        ['page' => 'settings', 'label' => 'Settings', 'icon' => 'bi-gear', 'module' => 'permissions', 'group' => 'Management', 'sidebar' => false],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help', 'group' => 'Workspace'],
    ],
    'admin' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard', 'group' => 'Workspace'],
        ['page' => 'inventory', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory', 'group' => 'Operations'],
        ['page' => 'transfers', 'label' => 'Stock transfers', 'icon' => 'bi-arrow-left-right', 'module' => 'transfers', 'group' => 'Operations'],
        ['page' => 'pos', 'label' => 'Point of sale', 'icon' => 'bi-cart3', 'module' => 'pos', 'group' => 'Operations'],
        ['page' => 'pos-history', 'label' => 'POS history', 'icon' => 'bi-receipt', 'module' => 'sales', 'group' => 'Operations'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos', 'group' => 'Management'],
        ['page' => 'categories', 'label' => 'Categories', 'icon' => 'bi-tags', 'module' => 'inventory', 'group' => 'Management'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers', 'group' => 'Operations'],
        ['page' => 'jobs', 'label' => 'Job orders', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs', 'group' => 'Operations'],
        ['page' => 'services', 'label' => 'Services', 'icon' => 'bi-tools', 'module' => 'services', 'group' => 'Operations'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule', 'group' => 'Operations'],
        ['page' => 'reports', 'label' => 'Reports', 'icon' => 'bi-bar-chart', 'module' => 'reports', 'group' => 'Management'],
        ['page' => 'audit-logs', 'label' => 'Audit logs', 'icon' => 'bi-journal-text', 'module' => 'activity', 'group' => 'Management'],
        ['page' => 'chat', 'label' => 'Staff channel', 'icon' => 'bi-chat-dots', 'module' => 'chat', 'group' => 'Workspace'],
        ['page' => 'users', 'label' => 'User management', 'icon' => 'bi-person-gear', 'module' => 'users', 'group' => 'Management', 'sidebar' => false],
        ['page' => 'settings', 'label' => 'Settings', 'icon' => 'bi-gear', 'module' => 'permissions', 'group' => 'Management', 'sidebar' => false],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help', 'group' => 'Workspace'],
    ],
    'cashier' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard', 'group' => 'Workspace'],
        ['page' => 'pos', 'label' => 'Point of sale', 'icon' => 'bi-cart3', 'module' => 'pos', 'group' => 'Operations'],
        ['page' => 'receipt-customizer', 'label' => 'Receipt design', 'icon' => 'bi-receipt-cutoff', 'module' => 'pos', 'group' => 'Management'],
        ['page' => 'customers', 'label' => 'Customers', 'icon' => 'bi-people', 'module' => 'customers', 'group' => 'Operations'],
        ['page' => 'credits', 'label' => 'Credits', 'icon' => 'bi-credit-card', 'module' => 'customers', 'group' => 'Operations'],
        ['page' => 'chat', 'label' => 'Staff channel', 'icon' => 'bi-chat-dots', 'module' => 'chat', 'group' => 'Workspace'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help', 'group' => 'Workspace'],
    ],
    'mechanic' => [
        ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard', 'group' => 'Workspace'],
        ['page' => 'jobs', 'label' => 'My job queue', 'icon' => 'bi-wrench-adjustable', 'module' => 'jobs', 'group' => 'Service'],
        ['page' => 'schedule', 'label' => 'Schedule', 'icon' => 'bi-calendar3', 'module' => 'schedule', 'group' => 'Service'],
        ['page' => 'chat', 'label' => 'Staff channel', 'icon' => 'bi-chat-dots', 'module' => 'chat', 'group' => 'Workspace'],
        ['page' => 'help', 'label' => 'Help', 'icon' => 'bi-question-circle', 'module' => 'help', 'group' => 'Workspace'],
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
    'categories' => ['file' => 'categories', 'view' => 'categories', 'title' => 'Categories', 'module' => 'inventory'],
    'customers' => ['file' => 'customers', 'view' => 'customers', 'title' => 'Customers', 'module' => 'customers'],
    'credits' => ['file' => 'customers', 'view' => 'credits', 'title' => 'Customer credits', 'module' => 'customers'],
    'jobs' => ['file' => 'jobs', 'view' => 'jobs', 'title' => 'Job orders', 'module' => 'jobs'],
    'services' => ['file' => 'jobs', 'view' => 'services', 'title' => 'Services', 'module' => 'services'],
    'schedule' => ['file' => 'schedule', 'view' => 'schedule', 'title' => 'Schedule', 'module' => 'schedule'],
    'reports' => ['file' => 'reports', 'view' => 'reports', 'title' => 'Reports', 'module' => 'reports'],
    'audit-logs' => ['file' => 'users', 'view' => 'activity', 'title' => 'Audit logs', 'module' => 'activity'],
    'chat' => ['file' => 'chat', 'view' => 'chat', 'title' => 'Staff channel', 'module' => 'chat'],
    'users' => ['file' => 'users', 'view' => 'users', 'title' => 'Users', 'module' => 'users'],
    'branches' => ['file' => 'users', 'view' => 'branches', 'title' => 'Branches', 'module' => 'branches'],
    'settings' => ['file' => 'users', 'view' => 'permissions', 'title' => 'Settings', 'module' => 'permissions'],
    'help' => ['file' => 'help', 'view' => 'help', 'title' => 'Help', 'module' => 'help'],
];
