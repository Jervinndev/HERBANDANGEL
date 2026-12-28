<?php
declare(strict_types=1);

// Shared signed-in user and module authorization helpers.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_owner(): bool
{
    return (current_user()['role_key'] ?? '') === 'super_admin';
}

function can_manage(): bool
{
    return in_array(current_user()['role_key'] ?? '', ['super_admin', 'admin'], true);
}

function can_use(string $module): bool
{
    $role = current_user()['role_key'] ?? '';
    if ($module === 'permissions') {
        return in_array($role, ['super_admin', 'admin'], true);
    }
    $access = [
        'dashboard' => ['super_admin', 'admin', 'cashier', 'mechanic'],
        'inventory' => ['super_admin', 'admin', 'cashier'],
        'transfers' => ['super_admin', 'admin'],
        'pos' => ['super_admin', 'admin', 'cashier'],
        'sales' => ['super_admin', 'admin', 'cashier'],
        'customers' => ['super_admin', 'admin', 'cashier'],
        'jobs' => ['super_admin', 'admin', 'mechanic'],
        'services' => ['super_admin', 'admin'],
        'schedule' => ['super_admin', 'admin', 'mechanic'],
        'reports' => ['super_admin', 'admin'],
        'users' => ['super_admin', 'admin'],
        'branches' => ['super_admin'],
        'activity' => ['super_admin', 'admin'],
        'help' => ['super_admin', 'admin', 'cashier', 'mechanic'],
        'chat' => ['super_admin', 'admin', 'cashier', 'mechanic'],
        'permissions' => ['super_admin', 'admin'],
    ];
    if ($role === 'super_admin') {
        return in_array($module, array_keys($access), true);
    }
    if (!isset($access[$module])) {
        return false;
    }
    static $permissions = [];
    if (!array_key_exists($role, $permissions)) {
        global $pdo;
        $stmt = $pdo->prepare(
            'SELECT rp.module_key,rp.can_access FROM role_permissions rp
             JOIN roles r ON r.id=rp.role_id WHERE r.role_key=?'
        );
        $stmt->execute([$role]);
        $permissions[$role] = [];
        foreach ($stmt->fetchAll() as $row) {
            $permissions[$role][$row['module_key']] = (bool)$row['can_access'];
        }
    }
    if (array_key_exists($module, $permissions[$role])) {
        return $permissions[$role][$module];
    }
    return in_array($role, $access[$module] ?? [], true);
}

function require_module(string $module): void
{
    if (!can_use($module)) {
        http_response_code(403);
        flash('danger', 'You do not have permission to access that page.');
        redirect('index.php');
    }
}
