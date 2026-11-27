<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url = 'index.php'): never
{
    if (!preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|/)~i', $url)) {
        $url = BASE_URL . '/' . $url;
    }
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419);
        exit('Your session token expired. Go back, refresh the page, and try again.');
    }
}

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
        'permissions' => ['super_admin'],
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

function branch_id(): ?int
{
    $user = current_user();
    return is_owner() ? null : (int)($user['branch_id'] ?? 0);
}

function branch_scope(string $column = 'branch_id'): array
{
    if (is_owner()) {
        $selected = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        return $selected ? [" AND {$column} = ?", [$selected]] : ['', []];
    }
    return [" AND {$column} = ?", [(int)(current_user()['branch_id'] ?? 0)]];
}

function log_activity(PDO $pdo, string $action, ?string $entityType = null, ?string $entityId = null, ?string $details = null): void
{
    $user = current_user();
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, branch_id, action, entity_type, entity_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user['id'] ?? null,
        $user['branch_id'] ?? null,
        $action,
        $entityType,
        $entityId,
        $details,
        substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    ]);
}

function money(mixed $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function post_string(string $key, int $max = 255, bool $required = true): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    if ($required && $value === '') {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is required.');
    }
    if (mb_strlen($value) > $max) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is too long.');
    }
    return $value;
}

function post_int(string $key, int $min = 0): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $min) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is invalid.');
    }
    return $value;
}

function post_amount(string $key, float $min = 0): float
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_FLOAT);
    if ($value === false || !is_finite((float)$value) || $value < $min) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is invalid.');
    }
    return round((float)$value, 2);
}

function require_branch_match(int $requestedBranch): int
{
    if (is_owner()) {
        return $requestedBranch;
    }
    $ownBranch = (int)(current_user()['branch_id'] ?? 0);
    if ($requestedBranch !== $ownBranch) {
        throw new RuntimeException('You can only manage your assigned branch.');
    }
    return $ownBranch;
}

function page_heading(string $heading, string $description, string $action = ''): void
{
    echo '<div class="page-heading"><div><h1>' . e($heading) . '</h1><p>' . e($description) . '</p></div>' . $action . '</div>';
}

function branch_filter(PDO $pdo): void
{
    if (!is_owner()) return;
    $branches = $pdo->query('SELECT id, name FROM branches WHERE is_active = 1 ORDER BY name')->fetchAll();
    $selected = (int)($_GET['branch_id'] ?? 0);
    echo '<form method="get" class="toolbar mb-3"><input type="hidden" name="page" value="' . e($_GET['page'] ?? 'dashboard') . '"><select class="form-select" name="branch_id" onchange="this.form.submit()"><option value="0">All branches</option>';
    foreach ($branches as $branch) {
        echo '<option value="' . (int)$branch['id'] . '"' . ($selected === (int)$branch['id'] ? ' selected' : '') . '>' . e($branch['name']) . '</option>';
    }
    echo '</select></form>';
}

function status_badge(string $status): string
{
    $class = match (strtolower($status)) {
        'pending', 'scheduled', 'open', 'partially paid', 'in progress' => 'badge-soft-amber',
        'rejected', 'overdue', 'cancelled', 'voided', 'no show' => 'badge-soft-red',
        'approved', 'completed', 'released', 'paid', 'confirmed' => 'badge-soft-green',
        default => 'badge-soft-blue',
    };
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

function ensure_inventory_row(PDO $pdo, int $branch, int $part): void
{
    $stmt = $pdo->prepare('SELECT id FROM parts WHERE id=? AND is_active=1');
    $stmt->execute([$part]);
    if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Selected part is unavailable.');
    $pdo->prepare('INSERT IGNORE INTO branch_inventory (branch_id,part_id,quantity) VALUES (?,?,0)')->execute([$branch, $part]);
}

function consume_fifo(PDO $pdo, int $branch, int $part, int $quantity): float
{
    $stmt = $pdo->prepare('SELECT id,quantity_remaining,unit_cost FROM inventory_batches WHERE branch_id=? AND part_id=? AND quantity_remaining>0 ORDER BY received_at,id FOR UPDATE');
    $stmt->execute([$branch, $part]);
    $batches = $stmt->fetchAll();
    $remaining = $quantity;
    $costTotal = 0.0;
    foreach ($batches as $batch) {
        if ($remaining <= 0) break;
        $take = min($remaining, (int)$batch['quantity_remaining']);
        $pdo->prepare('UPDATE inventory_batches SET quantity_remaining=quantity_remaining-? WHERE id=?')->execute([$take, $batch['id']]);
        $costTotal += $take * (float)$batch['unit_cost'];
        $remaining -= $take;
    }
    if ($remaining > 0) {
        $stock = $pdo->prepare('SELECT quantity FROM branch_inventory WHERE branch_id=? AND part_id=? FOR UPDATE');
        $stock->execute([$branch, $part]);
        $available = (int)$stock->fetchColumn();
        if ($available < $quantity) throw new RuntimeException('Insufficient stock available.');
        $partCost = $pdo->prepare('SELECT unit_cost FROM parts WHERE id=?');
        $partCost->execute([$part]);
        $fallback = (float)$partCost->fetchColumn();
        $costTotal += ($remaining * $fallback);
    }
    return round($costTotal / $quantity, 2);
}

function render_page_assets(string $page, string $type): void
{
    if (!in_array($type, ['css', 'js'], true)) {
        throw new InvalidArgumentException('Unsupported page asset type.');
    }
    if (!preg_match('/\A[a-z0-9_-]+\z/', $page)) {
        throw new InvalidArgumentException('Invalid page asset name.');
    }

    $files = $type === 'css'
        ? [
            'assets/css/base.css',
            'assets/css/layout.css',
            'assets/css/components/sidebar.css',
            'assets/css/components/topbar.css',
            'assets/css/components/flash.css',
            'assets/css/print.css'
        ]
        : ['assets/js/app.js'];
    $moduleFile = 'assets/' . $type . '/modules/' . $page . '.' . $type;
    if (is_file(BASE_PATH . '/' . $moduleFile)) {
        $files[] = $moduleFile;
    }

    foreach ($files as $file) {
        $path = BASE_PATH . '/' . $file;
        if (!is_file($path)) {
            throw new RuntimeException('Required page asset is missing: ' . $file);
        }
        $modifiedAt = filemtime($path);
        if ($modifiedAt === false) {
            throw new RuntimeException('Unable to read page asset timestamp: ' . $file);
        }

        $url = e(BASE_URL . '/' . $file . '?v=' . $modifiedAt);
        if ($type === 'css') {
            echo '<link rel="stylesheet" href="' . $url . '">' . PHP_EOL;
        } else {
            echo '<script src="' . $url . '"></script>' . PHP_EOL;
        }
    }
}
