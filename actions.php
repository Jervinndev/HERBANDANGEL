<?php
// Validates and dispatches signed-in POST actions to whitelisted modules.
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
if (!current_user()) redirect('login.php');
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$module = (string)($_POST['module'] ?? '');
$action = (string)($_POST['action'] ?? '');
$returnPage = (string)($_POST['return_page'] ?? 'dashboard');
$returnPages = ['dashboard', 'inventory', 'categories', 'transfers', 'pos', 'pos-history', 'customers', 'credits', 'jobs', 'services', 'schedule', 'reports', 'audit-logs', 'chat', 'users', 'branches', 'settings', 'help'];
if (!in_array($returnPage, $returnPages, true)) $returnPage = 'dashboard';
$allowedModules = ['auth', 'inventory', 'transfers', 'pos', 'customers', 'credits', 'jobs', 'schedule', 'users', 'chat'];
$actionRoutes = [
    'part_create' => ['inventory', 'inventory'],
    'part_update' => ['inventory', 'inventory'],
    'part_toggle' => ['inventory', 'inventory'],
    'part_delete' => ['inventory', 'inventory'],
    'stock_move' => ['inventory', 'inventory'],
    'category_create' => ['inventory', 'inventory'],
    'category_update' => ['inventory', 'inventory'],
    'category_toggle' => ['inventory', 'inventory'],
    'category_delete' => ['inventory', 'inventory'],
    'transfer_request' => ['transfers', 'transfers'],
    'transfer_approve' => ['transfers', 'transfers'],
    'transfer_reject' => ['transfers', 'transfers'],
    'sale_create' => ['pos', 'pos'],
    'sale_void' => ['pos', 'sales'],
    'customer_create' => ['customers', 'customers'],
    'customer_update' => ['customers', 'customers'],
    'customer_delete' => ['customers', 'customers'],
    'motorcycle_delete' => ['customers', 'customers'],
    'credit_payment' => ['credits', 'customers'],
    'job_create' => ['jobs', 'jobs'],
    'job_status' => ['jobs', 'jobs'],
    'service_create' => ['jobs', 'services'],
    'service_toggle' => ['jobs', 'services'],
    'service_update' => ['jobs', 'services'],
    'service_delete' => ['jobs', 'services'],
    'appointment_create' => ['schedule', 'schedule'],
    'appointment_status' => ['schedule', 'schedule'],
    'appointment_delete' => ['schedule', 'schedule'],
    'user_create' => ['users', 'users'],
    'user_update' => ['users', 'users'],
    'user_toggle' => ['users', 'users'],
    'user_delete' => ['users', 'users'],
    'branch_create' => ['users', 'branches'],
    'branch_toggle' => ['users', 'branches'],
    'branch_update' => ['users', 'branches'],
    'permissions_save' => ['users', 'permissions'],
    'chat_send' => ['chat', 'chat'],
];

try {
    if (!in_array($module, $allowedModules, true) || !isset($actionRoutes[$action]) || $actionRoutes[$action][0] !== $module) {
        throw new InvalidArgumentException('Unknown action.');
    }
    require_module($actionRoutes[$action][1]);
    require BASE_PATH . '/actions/' . $module . '.php';
} catch (InvalidArgumentException | RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $exception->getMessage());
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('HAM action error [' . $action . ']: ' . $exception->getMessage());
    flash('danger', 'The operation could not be completed. Check the submitted information and try again.');
}
redirect('index.php?page=' . $returnPage);
