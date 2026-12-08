<?php
declare(strict_types=1);

// Shared branch selection, filtering, and ownership checks.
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
