<?php
// Handles user, branch, and permission actions; role and branch restrictions are checked here and by the router.
$modulePermissions = ['user_create' => 'users', 'user_toggle' => 'users', 'user_update' => 'users', 'user_delete' => 'users', 'branch_create' => 'branches', 'branch_toggle' => 'branches', 'branch_update' => 'branches', 'permissions_save' => 'permissions'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'user_create':
            if (!can_manage()) throw new RuntimeException('Not permitted.');
            $name = post_string('name', 120);
            $email = post_string('email', 190);
            $password = (string)($_POST['password'] ?? '');
            $roleId = post_int('role_id', 1);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
            if (strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) throw new InvalidArgumentException('Password must be at least 10 characters and contain a letter and a number.');
            $roleStmt = $pdo->prepare('SELECT role_key FROM roles WHERE id=?');
            $roleStmt->execute([$roleId]);
            $roleKey = $roleStmt->fetchColumn();
            if (!$roleKey) throw new InvalidArgumentException('Choose a valid role.');
            if (!is_owner() && !in_array($roleKey, ['cashier', 'mechanic'], true)) throw new RuntimeException('Branch admins can only create cashier and mechanic accounts.');
            $branchValue = trim((string)($_POST['branch_id'] ?? ''));
            if (is_owner() && $roleKey === 'super_admin') $branch = null;
            else $branch = require_branch_match((int)$branchValue);
            if ($roleKey === 'super_admin' && $branch !== null) throw new InvalidArgumentException('Super Admin accounts must be assigned to all branches.');
            if ($roleKey !== 'super_admin' && $branch === null) throw new InvalidArgumentException('Select a branch for this user.');
            if ($branch !== null) {
                $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
                $branchCheck->execute([$branch]);
                if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch for this user.');
            }
            $pdo->prepare('INSERT INTO users (branch_id,role_id,name,email,password_hash) VALUES (?,?,?,?,?)')->execute([$branch, $roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            log_activity($pdo, 'user_created', 'user', (string)$pdo->lastInsertId(), $email);
            flash('success', 'User account created.');
            break;
        case 'user_toggle':
            $id = post_int('user_id', 1);
            if ($id === (int)$user['id']) throw new RuntimeException('You cannot deactivate your own account.');
            $stmt = $pdo->prepare('SELECT u.branch_id,r.role_key FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?');
            $stmt->execute([$id]);
            $target = $stmt->fetch();
            if (!$target) throw new RuntimeException('User not found.');
            if (!is_owner()) {
                if ((int)$target['branch_id'] !== (int)$user['branch_id'] || !in_array($target['role_key'], ['cashier', 'mechanic'], true)) throw new RuntimeException('You can only manage cashier and mechanic accounts in your branch.');
            }
            $pdo->prepare('UPDATE users SET is_active=1-is_active WHERE id=?')->execute([$id]);
            log_activity($pdo, 'user_toggled', 'user', (string)$id);
            flash('success', 'User access updated.');
            break;
        case 'user_delete':
            if (!can_manage()) throw new RuntimeException('Only managers may delete user accounts.');
            $ids = [];
            if (isset($_POST['user_ids']) && is_array($_POST['user_ids'])) {
                foreach ($_POST['user_ids'] as $submittedId) {
                    $id = filter_var($submittedId, FILTER_VALIDATE_INT);
                    if ($id !== false && $id > 0) $ids[(int)$id] = (int)$id;
                }
            } elseif (isset($_POST['user_id'])) {
                $ids[(int)post_int('user_id', 1)] = (int)post_int('user_id', 1);
            }
            if (!$ids) throw new InvalidArgumentException('Select at least one unused user account.');
            $pdo->beginTransaction();
            $deletedCount = 0;
            foreach ($ids as $id) {
                if ($id === (int)$user['id']) throw new RuntimeException('You cannot delete your own account.');
                $stmt = $pdo->prepare('SELECT u.name,u.branch_id,r.role_key FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? FOR UPDATE');
                $stmt->execute([$id]);
                $target = $stmt->fetch();
                if (!$target) throw new RuntimeException('One of the selected user accounts could not be found.');
                if ($target['role_key'] === 'super_admin') throw new RuntimeException('Super Admin accounts cannot be deleted.');
                if (!is_owner() && ((int)$target['branch_id'] !== (int)$user['branch_id'] || !in_array($target['role_key'], ['cashier', 'mechanic'], true))) {
                    throw new RuntimeException('You can only manage cashier and mechanic accounts in your branch.');
                }
                $usageStmt = $pdo->prepare(
                    'SELECT
                        (SELECT COUNT(*) FROM stock_movements WHERE user_id=?) movement_count,
                        (SELECT COUNT(*) FROM stock_transfers WHERE requested_by=? OR reviewed_by=?) transfer_count,
                        (SELECT COUNT(*) FROM stock_transfer_history WHERE user_id=?) transfer_history_count,
                        (SELECT COUNT(*) FROM job_orders WHERE created_by=? OR mechanic_id=?) job_count,
                        (SELECT COUNT(*) FROM appointments WHERE mechanic_id=?) appointment_count,
                        (SELECT COUNT(*) FROM transactions WHERE cashier_id=? OR voided_by=?) transaction_count,
                        (SELECT COUNT(*) FROM credit_payments WHERE received_by=?) payment_count,
                        (SELECT COUNT(*) FROM activity_logs WHERE user_id=?) activity_count'
                );
                $usageStmt->execute([$id, $id, $id, $id, $id, $id, $id, $id, $id, $id, $id]);
                $usage = $usageStmt->fetch();
                foreach ($usage as $count) {
                    if ((int)$count > 0) {
                        throw new RuntimeException('One of the selected accounts has operational or activity history. Deactivate it instead to preserve records.');
                    }
                }
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                $deletedCount++;
                log_activity($pdo, 'user_deleted', 'user', (string)$id, $target['name']);
            }
            $pdo->commit();
            flash('success', $deletedCount === 1 ? 'Unused user account deleted.' : $deletedCount . ' unused user accounts deleted.');
            break;
        case 'user_update':
            $id = post_int('user_id', 1);
            $name = post_string('name', 120);
            $email = post_string('email', 190);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
            $stmt = $pdo->prepare('SELECT u.branch_id,r.role_key FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?');
            $stmt->execute([$id]);
            $target = $stmt->fetch();
            if (!$target) throw new RuntimeException('User not found.');
            if (!is_owner() && ((int)$target['branch_id'] !== (int)$user['branch_id'] || !in_array($target['role_key'], ['cashier', 'mechanic'], true))) {
                throw new RuntimeException('You can only edit cashier and mechanic accounts in your branch.');
            }
            $pdo->prepare('UPDATE users SET name=?,email=? WHERE id=?')->execute([$name, $email, $id]);
            log_activity($pdo, 'user_updated', 'user', (string)$id, $email);
            flash('success', 'User account updated.');
            break;
        case 'branch_create':
            if (!is_owner()) throw new RuntimeException('Only the Super Admin can add branches.');
            $name = post_string('name', 120);
            $code = strtoupper(post_string('code', 20));
            $address = post_string('address', 255);
            $phone = post_string('phone', 40, false);
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO branches (name,code,address,phone) VALUES (?,?,?,?)')->execute([$name, $code, $address, $phone ?: null]);
            $branchId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO branch_inventory (branch_id,part_id,quantity) SELECT ?,id,0 FROM parts WHERE is_active=1')->execute([$branchId]);
            $pdo->commit();
            log_activity($pdo,'branch_created','branch',(string)$branchId,$name);
            flash('success', 'Branch added.');
            break;
        case 'branch_toggle':
            if (!is_owner()) throw new RuntimeException('Only the Super Admin can update branches.');
            $id = post_int('branch_id', 1);
            if ($id === (int)$user['branch_id']) throw new RuntimeException('You cannot deactivate your own assigned branch.');
            $pdo->prepare('UPDATE branches SET is_active=1-is_active WHERE id=?')->execute([$id]);
            log_activity($pdo, 'branch_toggled', 'branch', (string)$id);
            flash('success', 'Branch status updated.');
            break;
        case 'branch_update':
            if (!is_owner()) throw new RuntimeException('Only the Super Admin can edit branches.');
            $id = post_int('branch_id', 1);
            $name = post_string('name', 120);
            $code = strtoupper(post_string('code', 20));
            $address = post_string('address', 255);
            $phone = post_string('phone', 40, false);
            $pdo->prepare('UPDATE branches SET name=?,code=?,address=?,phone=? WHERE id=?')
                ->execute([$name, $code, $address, $phone ?: null, $id]);
            log_activity($pdo, 'branch_updated', 'branch', (string)$id, $name);
            flash('success', 'Branch details updated.');
            break;
        case 'permissions_save':
            if (!can_manage()) throw new RuntimeException('Only an Admin or Super Admin can manage role permissions.');
            $configurableModules = ['inventory','transfers','pos','sales','customers','jobs','services','schedule','reports','users','activity','help'];
            $submitted = $_POST['permissions'] ?? [];
            if (!is_array($submitted)) throw new InvalidArgumentException('Invalid permissions data.');
            $roleRows = is_owner()
                ? $pdo->query("SELECT id,role_key FROM roles WHERE role_key IN ('admin','cashier','mechanic')")->fetchAll()
                : $pdo->query("SELECT id,role_key FROM roles WHERE role_key IN ('cashier','mechanic')")->fetchAll();
            $permissionStmt = $pdo->prepare(
                'INSERT INTO role_permissions (role_id,module_key,can_access) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE can_access=VALUES(can_access)'
            );
            $pdo->beginTransaction();
            foreach ($roleRows as $roleRow) {
                foreach ($configurableModules as $moduleKey) {
                    $allowed = isset($submitted[(int)$roleRow['id']][$moduleKey]) ? 1 : 0;
                    $permissionStmt->execute([(int)$roleRow['id'], $moduleKey, $allowed]);
                }
            }
            $pdo->commit();
            log_activity($pdo, 'role_permissions_updated', 'role', null, is_owner()
                ? 'Updated Admin, Cashier, and Mechanic module access'
                : 'Updated Cashier and Mechanic module access');
            flash('success', 'Role permissions saved. Users will see the updated modules on their next page load.');
            break;
}
