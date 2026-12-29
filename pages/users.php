<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the users page; access is checked by the index router (roles permitted to access each included admin page).
switch ($page_view) {
    case 'users':
        $userDeleteCheck = "r.role_key <> 'super_admin'
            AND NOT EXISTS (SELECT 1 FROM stock_movements sm WHERE sm.user_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM stock_transfers st WHERE st.requested_by=u.id OR st.reviewed_by=u.id)
            AND NOT EXISTS (SELECT 1 FROM stock_transfer_history sth WHERE sth.user_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM job_orders j WHERE j.created_by=u.id OR j.mechanic_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.mechanic_id=u.id)
            AND NOT EXISTS (SELECT 1 FROM transactions t WHERE t.cashier_id=u.id OR t.voided_by=u.id)
            AND NOT EXISTS (SELECT 1 FROM credit_payments cp WHERE cp.received_by=u.id)
            AND NOT EXISTS (SELECT 1 FROM activity_logs al WHERE al.user_id=u.id)";
        if (is_owner()) $users = $pdo->query("SELECT u.*,r.name role_name,r.role_key,b.name branch_name,({$userDeleteCheck}) can_delete FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id ORDER BY u.name")->fetchAll();
        else {
            $stmt = $pdo->prepare("SELECT u.*,r.name role_name,r.role_key,b.name branch_name,({$userDeleteCheck}) can_delete FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id WHERE u.branch_id=? AND r.role_key IN ('cashier','mechanic') ORDER BY u.name");
            $stmt->execute([(int)$user['branch_id']]);
            $users = $stmt->fetchAll();
        }
        page_heading('User management', 'Create staff accounts for permitted branches, assign roles, and deactivate accounts when access should end.', '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal">＋ Add user</button>');
    ?><section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-people" aria-hidden="true"></i>Staff users</span>
                <form class="management-filter-bar table-filter-form user-management-filter-form" data-table-filter-form data-table-filter-target="#users-table">
                    <div class="table-filter-group" role="group" aria-label="Filter users by status">
                        <?php foreach (['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $statusValue => $statusLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="user_status" data-table-filter-key="status" value="<?= e($statusValue) ?>"<?= $statusValue === '' ? ' checked' : '' ?>>
                                <span><?= e($statusLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <label class="visually-hidden" for="user-role-filter">Filter by role</label>
                        <select class="form-select" id="user-role-filter" data-table-filter-key="role">
                            <option value="">All roles</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="admin">Admin</option>
                            <option value="cashier">Cashier</option>
                            <option value="mechanic">Mechanic</option>
                        </select>
                    </div>
                    <div>
                        <label class="visually-hidden" for="user-table-search">Search users</label>
                        <input class="form-control" id="user-table-search" type="search" data-table-filter-search placeholder="Search name, email, or branch">
                    </div>
                </form>
            </div>
            <?php if (can_manage()): ?>
                <div class="bulk-delete-toolbar">
                    <label class="bulk-delete-select-all">
                        <input class="form-check-input" type="checkbox" data-bulk-delete-select-all aria-label="Select all unused user accounts">
                        <span>Select</span>
                    </label>
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-bulk-delete-form="users" data-confirm="Permanently delete the selected unused accounts? This cannot be undone." class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="module" value="users">
                        <input type="hidden" name="action" value="user_delete">
                        <input type="hidden" name="return_page" value="users">
                        <div data-bulk-delete-values></div>
                        <button class="btn btn-sm btn-outline-danger" type="submit" data-bulk-delete-button disabled>
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Delete selected <span data-bulk-delete-count>(0)</span>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-striped admin-management-table" id="users-table">
                    <thead>
                        <tr>
                            <?php if (can_manage()): ?><th class="bulk-delete-check-column"><span class="visually-hidden">Select</span></th><?php endif; ?>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Branch</th>
                            <th>Role</th>
                            <th>Last sign in</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($users as $u):
                        $nameParts = preg_split('/\s+/', trim((string)$u['name'])) ?: [];
                        $initials = strtoupper(count($nameParts) > 1
                            ? substr((string)$nameParts[0], 0, 1) . substr((string)$nameParts[count($nameParts) - 1], 0, 1)
                            : substr((string)($nameParts[0] ?? ''), 0, 1));
                    ?><tr data-filter-row data-filter-text="<?= e(strtolower($u['name'] . ' ' . $u['email'] . ' ' . ($u['branch_name'] ?? '') . ' ' . $u['role_name'])) ?>" data-status="<?= (int)$u['is_active'] === 1 ? 'active' : 'inactive' ?>" data-role="<?= e($u['role_key']) ?>"<?= can_manage() && (int)$u['id'] !== (int)$user['id'] && (int)$u['can_delete'] === 1 ? ' data-bulk-delete-row="' . (int)$u['id'] . '"' : '' ?>>
                                <?php if (can_manage()): ?>
                                    <td class="bulk-delete-check-column">
                                        <?php if ((int)$u['id'] !== (int)$user['id'] && (int)$u['can_delete'] === 1): ?>
                                            <input class="form-check-input" type="checkbox" value="<?= (int)$u['id'] ?>" data-bulk-delete-checkbox aria-label="Select <?= e($u['name']) ?> for deletion">
                                        <?php else: ?>
                                            <input class="form-check-input" type="checkbox" data-bulk-delete-checkbox disabled title="This account cannot be deleted" aria-label="<?= e($u['name']) ?> cannot be deleted">
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td<?= can_manage() && (int)$u['id'] !== (int)$user['id'] && (int)$u['can_delete'] === 1 ? ' data-bulk-delete-trigger role="button" tabindex="0" aria-label="Select ' . e($u['name']) . ' for deletion"' : ' class="bulk-delete-not-eligible"' ?>><div class="admin-person"><span class="admin-person-avatar" aria-hidden="true"><?= e($initials ?: '?') ?></span><strong><?= e($u['name']) ?></strong></div></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= e($u['branch_name'] ?? 'All branches') ?></td>
                                <td><?= e($u['role_name']) ?></td>
                                <td><?= e($u['last_login_at'] ? date('M j, Y g:i A', strtotime($u['last_login_at'])) : 'Never') ?></td>
                                <td><?= (int)$u['is_active'] ? '<span class="badge badge-soft-green">Active</span>' : '<span class="badge badge-soft-red">Inactive</span>' ?></td>
                                <td class="table-actions">
                                    <div class="admin-row-actions">
                                        <?php if (is_owner() || (int)$u['branch_id'] === (int)$user['branch_id'] && in_array($u['role_key'], ['cashier', 'mechanic'], true)): ?>
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUser<?= (int)$u['id'] ?>">Edit</button>
                                        <?php endif; ?>
                                        <?php if ((int)$u['id'] !== (int)$user['id'] && (is_owner() || (int)$u['branch_id'] === (int)$user['branch_id'] && in_array($u['role_key'], ['cashier', 'mechanic'], true))): ?>
                                            <form class="d-inline" method="post" action="<?= e(BASE_URL) ?>/actions.php"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="user_toggle"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="return_page" value="users"><button class="btn btn-sm btn-outline-secondary" type="submit" <?= (int)$u['is_active'] === 1 ? 'data-confirm="Deactivate this account? Its records will be kept."' : '' ?>><?= (int)$u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button></form>
                                        <?php endif; ?>
                                        <?php if (can_manage() && (int)$u['id'] !== (int)$user['id'] && (int)$u['can_delete'] === 1): ?>
                                            <form class="d-inline" method="post" action="<?= e(BASE_URL) ?>/actions.php"><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="user_delete"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="return_page" value="users"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Permanently delete this unused account?">Delete</button></form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr><?php endforeach; ?>
                        <tr data-filter-empty<?= $users ? ' hidden' : '' ?>><td colspan="<?= can_manage() ? '8' : '7' ?>" class="text-center text-muted py-4">No matching users. Adjust the filters and try again.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <?php foreach($users as $u): ?><div class="modal fade" id="editUser<?= (int)$u['id'] ?>"><div class="modal-dialog"><div class="modal-content"><form method="post" action="<?= e(BASE_URL) ?>/actions.php"><div class="modal-header"><h5>Edit user account</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="user_update"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="return_page" value="users"><label class="form-label">Name</label><input class="form-control mb-2" name="name" value="<?= e($u['name']) ?>" maxlength="120" required><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($u['email']) ?>" maxlength="190" required></div><div class="modal-footer"><button class="btn btn-primary">Save changes</button></div></form></div></div></div><?php endforeach; ?>
        <div class="modal fade" id="userModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                        <div class="modal-header">
                            <h5>Create staff user</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="user_create"><input type="hidden" name="return_page" value="users">
                            <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" maxlength="120" required></div>
                            <div class="col-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="190" required></div>
                            <div class="col-12"><label class="form-label">Temporary password (10+ characters)</label><input class="form-control" type="password" name="password" minlength="10" required></div>
                            <div class="col-6"><label class="form-label">Role</label><select class="form-select" name="role_id" required><?php foreach ($pdo->query('SELECT id,name FROM roles' . (!is_owner() ? ' WHERE role_key IN ("cashier","mechanic")' : '') . ' ORDER BY id')->fetchAll() as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-6"><label class="form-label">Branch</label><?php if (is_owner()): ?><select class="form-select" name="branch_id">
                                        <option value="">All branches (owner only)</option><?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1')->fetchAll() as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
                                    </select><?php else: ?><input type="hidden" name="branch_id" value="<?= (int)$user['branch_id'] ?>"><input class="form-control" value="<?= e($user['branch_name']) ?>" disabled><?php endif; ?></div>
                        </div>
                        <div class="modal-footer"><button class="btn btn-primary">Create account</button></div>
                    </form>
                </div>
            </div>
        </div>
    <?php break;
    case 'branches':
        $branches = $pdo->query('SELECT b.*,COUNT(DISTINCT u.id) staff_count FROM branches b LEFT JOIN users u ON u.branch_id=b.id GROUP BY b.id ORDER BY b.name')->fetchAll();
        page_heading('Branch management', 'Maintain locations and branch access for the centralized inventory workspace.', '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#branchModal">＋ Add branch</button>');
    ?><section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-geo-alt" aria-hidden="true"></i>Branch locations</span>
                <form class="management-filter-bar table-filter-form" data-table-filter-form data-table-filter-target="#branches-table">
                    <div class="table-filter-group" role="group" aria-label="Filter branches by status">
                        <?php foreach (['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $statusValue => $statusLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="branch_status" data-table-filter-key="status" value="<?= e($statusValue) ?>"<?= $statusValue === '' ? ' checked' : '' ?>>
                                <span><?= e($statusLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <label class="visually-hidden" for="branch-table-search">Search branches</label>
                        <input class="form-control" id="branch-table-search" type="search" data-table-filter-search placeholder="Search name, code, or address">
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped admin-management-table" id="branches-table">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Code</th>
                            <th>Address</th>
                            <th>Phone</th>
                            <th>Staff</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($branches as $b): ?><tr data-filter-row data-filter-text="<?= e(strtolower($b['name'] . ' ' . $b['code'] . ' ' . $b['address'] . ' ' . ($b['phone'] ?? ''))) ?>" data-status="<?= (int)$b['is_active'] === 1 ? 'active' : 'inactive' ?>">
                                <td class="fw-semibold"><?= e($b['name']) ?></td>
                                <td><?= e($b['code']) ?></td>
                                <td><?= e($b['address']) ?></td>
                                <td><?= e($b['phone'] ?? '—') ?></td>
                                <td><?= (int)$b['staff_count'] ?></td>
                                <td><?= (int)$b['is_active'] ? '<span class="badge badge-soft-green">Active</span>' : '<span class="badge badge-soft-red">Inactive</span>' ?></td>
                                <td class="table-actions">
                                    <div class="admin-row-actions">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editBranch<?= (int)$b['id'] ?>">Edit</button>
                                        <form class="d-inline" method="post" action="<?= e(BASE_URL) ?>/actions.php"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="branch_toggle"><input type="hidden" name="branch_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="return_page" value="branches"><button class="btn btn-sm btn-outline-secondary" type="submit" <?= (int)$b['is_active'] === 1 ? 'data-confirm="Deactivate this branch? Its inventory and history will be kept."' : '' ?>><?= (int)$b['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button></form>
                                    </div>
                                </td>
                            </tr><?php endforeach; ?>
                        <tr data-filter-empty<?= $branches ? ' hidden' : '' ?>><td colspan="7" class="text-center text-muted py-4">No matching branches. Adjust the filters and try again.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <?php foreach($branches as $b): ?><div class="modal fade" id="editBranch<?= (int)$b['id'] ?>"><div class="modal-dialog"><div class="modal-content"><form method="post" action="<?= e(BASE_URL) ?>/actions.php"><div class="modal-header"><h5>Edit branch</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="branch_update"><input type="hidden" name="branch_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="return_page" value="branches"><label class="form-label">Name</label><input class="form-control mb-2" name="name" value="<?= e($b['name']) ?>" maxlength="120" required><label class="form-label">Code</label><input class="form-control mb-2" name="code" value="<?= e($b['code']) ?>" maxlength="20" required><label class="form-label">Address</label><input class="form-control mb-2" name="address" value="<?= e($b['address']) ?>" maxlength="255" required><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($b['phone']??'') ?>" maxlength="40"></div><div class="modal-footer"><button class="btn btn-primary">Save changes</button></div></form></div></div></div><?php endforeach; ?>
        <div class="modal fade" id="branchModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                        <div class="modal-header">
                            <h5>Add branch</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="branch_create"><input type="hidden" name="return_page" value="branches"><label class="form-label">Branch name</label><input class="form-control mb-2" name="name" maxlength="120" required><label class="form-label">Branch code</label><input class="form-control mb-2" name="code" maxlength="20" required><label class="form-label">Address</label><input class="form-control mb-2" name="address" maxlength="255" required><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="40"></div>
                        <div class="modal-footer"><button class="btn btn-primary">Save branch</button></div>
                    </form>
                </div>
            </div>
        </div>
    <?php break;
    case 'activity':
        [$scope, $params] = branch_scope('al.branch_id');
        $stmt = $pdo->prepare("SELECT al.*,u.name user_name,b.name branch_name FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id LEFT JOIN branches b ON b.id=al.branch_id WHERE 1=1{$scope} ORDER BY al.created_at DESC LIMIT 250");
        $stmt->execute($params);
        $logs = $stmt->fetchAll();
        page_heading('Activity log', 'A traceable record of sign-ins, sales, inventory updates, and administrative actions.');
        branch_filter($pdo);
    ?><section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-activity" aria-hidden="true"></i>Recent activity</span>
                <form class="management-filter-bar table-filter-form" data-table-filter-form data-table-filter-target="#activity-table">
                    <div>
                        <label class="visually-hidden" for="activity-table-search">Search activity</label>
                        <input class="form-control" id="activity-table-search" type="search" data-table-filter-search placeholder="Search user, action, or details">
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped permissions-table" id="activity-table">
                    <thead>
                        <tr>
                            <th>Date / time</th>
                            <th>User</th>
                            <th>Branch</th>
                            <th>Action</th>
                            <th>Record</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($logs as $log): ?><tr data-filter-row data-filter-text="<?= e(strtolower(date('M j, Y g:i A', strtotime($log['created_at'])) . ' ' . ($log['user_name'] ?? 'System') . ' ' . ($log['branch_name'] ?? '') . ' ' . $log['action'] . ' ' . trim(($log['entity_type'] ?? '') . ' ' . ($log['entity_id'] ?? '')) . ' ' . ($log['details'] ?? ''))) ?>">
                                <td><?= e(date('M j, Y g:i A', strtotime($log['created_at']))) ?></td>
                                <td><?= e($log['user_name'] ?? 'System') ?></td>
                                <td><?= e($log['branch_name'] ?? '—') ?></td>
                                <td><?= e($log['action']) ?></td>
                                <td><?= e(trim(($log['entity_type'] ?? '') . ' ' . ($log['entity_id'] ?? ''))) ?></td>
                                <td><?= e($log['details'] ?? '—') ?></td>
                            </tr><?php endforeach; ?>
                        <tr data-filter-empty<?= $logs ? ' hidden' : '' ?>><td colspan="6" class="text-center text-muted py-4">No matching activity found.</td></tr>
                    </tbody>
                </table>
            </div>
        </section><?php break;
                case 'permissions':
                    $roleRows = is_owner()
                        ? $pdo->query("SELECT id,role_key,name FROM roles WHERE role_key IN ('admin','cashier','mechanic') ORDER BY id")->fetchAll()
                        : $pdo->query("SELECT id,role_key,name FROM roles WHERE role_key IN ('cashier','mechanic') ORDER BY id")->fetchAll();
                    $permissionRows = $pdo->query('SELECT role_id,module_key,can_access FROM role_permissions')->fetchAll();
                    $permissionMap = [];
                    foreach ($permissionRows as $permissionRow) {
                        $permissionMap[(int)$permissionRow['role_id']][$permissionRow['module_key']] = (bool)$permissionRow['can_access'];
                    }
                    $permissionModules = [
                        'inventory' => ['Inventory', 'View stock, movements, and catalog operations'],
                        'transfers' => ['Stock transfers', 'Create, approve, reject, and track stock transfers'],
                        'pos' => ['Point of sale', 'Open POS, process sales, discounts, and checkout'],
                        'sales' => ['Sales history', 'View sales receipts and transaction history'],
                        'customers' => ['Customers & credit', 'Manage customers, motorcycles, and credit records'],
                        'jobs' => ['Job orders', 'Create jobs, assign mechanics, use parts, and update status'],
                        'services' => ['Service list', 'Manage service names, prices, labor time, and warranty'],
                        'schedule' => ['Mechanic schedule', 'Create appointments and update schedule status'],
                        'reports' => ['Reports', 'View branch reports and export printable results'],
                        'users' => ['User management', 'Create, edit, activate, and deactivate staff accounts'],
                        'activity' => ['Activity log', 'Review sign-ins and operational audit records'],
                        'help' => ['Help & FAQ', 'Open staff help and system FAQ'],
                    ];
                    page_heading('Settings', is_owner()
                        ? 'Manage module access for Admin, Cashier, and Mechanic accounts.'
                        : 'Manage module access for Cashier and Mechanic accounts.');
                    ?>
        <section class="card">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-shield-lock" aria-hidden="true"></i>Role access controls</span></div>
            <form method="post" action="<?= e(BASE_URL) ?>/actions.php"><?= csrf_field() ?><input type="hidden" name="module" value="users"><input type="hidden" name="action" value="permissions_save"><input type="hidden" name="return_page" value="settings">
                <div class="card-body d-flex flex-wrap gap-2 border-bottom">
                    <span class="mini-muted align-self-center me-1">Quick access preset:</span>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-permission-preset="grant">Grant all modules</button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-permission-preset="clear">Clear all optional modules</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>What this access allows</th>
                                <?php foreach ($roleRows as $roleRow): ?><th><?= e($roleRow['name']) ?></th><?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($permissionModules as $moduleKey => $moduleDetails): ?><tr>
                                    <td class="fw-semibold"><?= e($moduleDetails[0]) ?></td>
                                    <td class="text-muted small"><?= e($moduleDetails[1]) ?></td>
                                    <?php foreach ($roleRows as $roleRow): ?><td><input class="form-check-input" type="checkbox" name="permissions[<?= (int)$roleRow['id'] ?>][<?= e($moduleKey) ?>]" value="1" <?= !empty($permissionMap[(int)$roleRow['id']][$moduleKey]) ? 'checked' : '' ?> aria-label="<?= e($roleRow['name'] . ' access to ' . $moduleDetails[0]) ?>"></td><?php endforeach; ?>
                                </tr><?php endforeach; ?>
                            <tr>
                                <td class="fw-semibold">Dashboard</td>
                                <td class="text-muted small">View the role dashboard and branch overview</td>
                                <?php foreach ($roleRows as $roleRow): ?><td><?= !empty($permissionMap[(int)$roleRow['id']]['dashboard']) ? '<span class="badge badge-soft-green">Always available</span>' : '<span class="badge badge-soft-red">Disabled</span>' ?></td><?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-body permissions-footer"><span class="mini-muted">Role access changes apply across branches; branch scope and privileged actions remain enforced on the server.</span><button class="btn btn-primary">Save permissions</button></div>
            </form>
        </section><?php break;
}
