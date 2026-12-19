<?php
// Handles job and service actions; role permissions and branch scope are checked here and by the router.
$modulePermissions = ['job_create' => 'jobs', 'job_status' => 'jobs', 'service_create' => 'services', 'service_toggle' => 'services', 'service_update' => 'services', 'service_delete' => 'services'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'job_create':
            if (!can_manage()) throw new RuntimeException('Only managers can create job orders.');
            $branch = require_branch_match(post_int('branch_id', 1));
            $customer = post_int('customer_id', 1);
            $motorcycle = post_int('motorcycle_id', 1);
            $complaint = post_string('complaint', 2000, false);
            $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
            $labor = post_amount('labor_total');
            $mechanic = filter_var($_POST['mechanic_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
            $scheduled = trim((string)($_POST['scheduled_at'] ?? ''));
            $scheduledTime = $scheduled !== '' ? strtotime($scheduled) : false;
            if ($scheduled !== '' && ($scheduledTime === false || $scheduledTime < time())) throw new InvalidArgumentException('Choose a valid future job schedule.');
            $scheduledAt = $scheduledTime !== false ? date('Y-m-d H:i:s', $scheduledTime) : null;
            $partIds = $_POST['job_part_id'] ?? [];
            $partQuantities = $_POST['job_part_quantity'] ?? [];
            if (!is_array($partIds) || !is_array($partQuantities) || count($partIds) !== count($partQuantities)) throw new InvalidArgumentException('Invalid job parts list.');
            $jobParts = [];
            foreach ($partIds as $index => $partValue) {
                if ($partValue === '' || $partValue === null) continue;
                $partId = filter_var($partValue, FILTER_VALIDATE_INT);
                $quantity = filter_var($partQuantities[$index] ?? null, FILTER_VALIDATE_INT);
                if (!$partId || !$quantity || $quantity < 1) throw new InvalidArgumentException('Each job part needs a valid positive quantity.');
                $jobParts[$partId] = ($jobParts[$partId] ?? 0) + $quantity;
            }
            $pdo->beginTransaction();
            $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $branchCheck->execute([$branch]);
            if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch.');
            $check = $pdo->prepare('SELECT id FROM motorcycles WHERE id=? AND customer_id=?');
            $check->execute([$motorcycle, $customer]);
            if (!$check->fetchColumn()) throw new InvalidArgumentException('The motorcycle must belong to the selected customer.');
            if ($mechanic) {
                $check = $pdo->prepare("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.branch_id=? AND u.is_active=1 AND r.role_key='mechanic'");
                $check->execute([$mechanic, $branch]);
                if (!$check->fetchColumn()) throw new InvalidArgumentException('Select an active mechanic from this branch.');
            }
            $warranty = 0;
            $serviceName = 'Custom labor';
            if ($serviceId) {
                $check = $pdo->prepare('SELECT name,price,warranty_days FROM services WHERE id=? AND is_active=1 AND (branch_id IS NULL OR branch_id=?)');
                $check->execute([$serviceId, $branch]);
                $service = $check->fetch();
                if (!$service) throw new InvalidArgumentException('Service is unavailable for this branch.');
                $serviceName = $service['name'];
                $labor = (float)$service['price'];
                $warranty = (int)$service['warranty_days'];
            }
            $pdo->prepare('INSERT INTO job_orders (branch_id,customer_id,motorcycle_id,created_by,mechanic_id,complaint,labor_total,scheduled_at,warranty_until) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$branch, $customer, $motorcycle, $user['id'], $mechanic, $complaint ?: null, $labor, $scheduledAt, null]);
            $jobId = (int)$pdo->lastInsertId();
            if ($serviceId || $labor > 0) $pdo->prepare('INSERT INTO job_order_services (job_order_id,service_id,description,price,warranty_days) VALUES (?,?,?,?,?)')->execute([$jobId, $serviceId, $serviceName, $labor, $warranty]);
            $partsTotal = 0.0;
            foreach ($jobParts as $partId => $quantity) {
                $partStmt = $pdo->prepare('SELECT p.name,p.selling_price,bi.quantity FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.id=? AND p.is_active=1 AND bi.branch_id=? FOR UPDATE');
                $partStmt->execute([$partId, $branch]);
                $product = $partStmt->fetch();
                if (!$product) throw new InvalidArgumentException('A selected job part is not available in this branch.');
                if ((int)$product['quantity'] < $quantity) throw new RuntimeException('Not enough stock for job part ' . $product['name'] . '.');
                $fifoCost = consume_fifo($pdo, $branch, (int)$partId, $quantity);
                $pdo->prepare('UPDATE branch_inventory SET quantity=quantity-? WHERE branch_id=? AND part_id=?')->execute([$quantity, $branch, $partId]);
                $pdo->prepare('INSERT INTO job_order_parts (job_order_id,part_id,quantity,unit_price) VALUES (?,?,?,?)')->execute([$jobId, $partId, $quantity, $product['selling_price']]);
                $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,reference,notes) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$branch, $partId, $user['id'], 'OUT', $quantity, $fifoCost, 'Job #' . $jobId, 'Parts used in service']);
                $partsTotal += (float)$product['selling_price'] * $quantity;
            }
            if ($partsTotal > 0) $pdo->prepare('UPDATE job_orders SET parts_total=? WHERE id=?')->execute([$partsTotal, $jobId]);
            if ($scheduledAt) $pdo->prepare('INSERT INTO appointments (branch_id,customer_id,motorcycle_id,mechanic_id,job_order_id,scheduled_at,notes) VALUES (?,?,?,?,?,?,?)')->execute([$branch, $customer, $motorcycle, $mechanic, $jobId, $scheduledAt, 'Job order #' . $jobId]);
            $pdo->commit();
            log_activity($pdo, 'job_created', 'job_order', (string)$jobId);
            flash('success', 'Job order #' . $jobId . ' created.');
            break;
        case 'job_status':
            $jobId = post_int('job_id', 1);
            $status = post_string('status', 20);
            if (!in_array($status, ['Pending', 'In Progress', 'Completed', 'Released'], true)) throw new InvalidArgumentException('Invalid job status.');
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM job_orders WHERE id=? FOR UPDATE');
            $stmt->execute([$jobId]);
            $job = $stmt->fetch();
            if (!$job) throw new RuntimeException('Job order not found.');
            if (!is_owner() && (int)$job['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('This job is outside your branch.');
            if (($user['role_key'] ?? '') === 'mechanic' && (int)$job['mechanic_id'] !== (int)$user['id']) throw new RuntimeException('You can only update jobs assigned to you.');
            $allowedTransitions = ['Pending' => ['In Progress'], 'In Progress' => ['Pending', 'Completed'], 'Completed' => ['Released', 'In Progress'], 'Released' => []];
            if ($status !== $job['status'] && !in_array($status, $allowedTransitions[$job['status']] ?? [], true)) throw new RuntimeException('This job status transition is not allowed.');
            $warrantyDate = null;
            if ($status === 'Completed') {
                $warrantyStmt = $pdo->prepare('SELECT MAX(warranty_days) FROM job_order_services WHERE job_order_id=?');
                $warrantyStmt->execute([$jobId]);
                $warrantyDays = (int)$warrantyStmt->fetchColumn();
                if ($warrantyDays > 0) $warrantyDate = date('Y-m-d', strtotime("+{$warrantyDays} days"));
            }
            $pdo->prepare('UPDATE job_orders SET status=?,released_at=?,warranty_until=COALESCE(?,warranty_until) WHERE id=?')
                ->execute([$status, $status === 'Released' ? date('Y-m-d H:i:s') : null, $warrantyDate, $jobId]);
            $pdo->commit();
            log_activity($pdo, 'job_status_updated', 'job_order', (string)$jobId, $status);
            flash('success', 'Job order status updated.');
            break;
        case 'service_create':
            $name = post_string('name', 140);
            $description = post_string('description', 2000, false);
            $price = post_amount('price');
            $minutes = post_int('estimated_minutes', 1);
            $warranty = post_int('warranty_days', 0);
            $serviceBranch = null;
            if (is_owner() && isset($_POST['branch_id']) && $_POST['branch_id'] !== '') $serviceBranch = post_int('branch_id', 1);
            elseif (!is_owner()) $serviceBranch = (int)$user['branch_id'];
            if ($serviceBranch !== null) {
                $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
                $branchCheck->execute([$serviceBranch]);
                if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch for this service.');
            }
            $pdo->prepare('INSERT INTO services (branch_id,name,description,price,estimated_minutes,warranty_days) VALUES (?,?,?,?,?,?)')->execute([$serviceBranch, $name, $description ?: null, $price, $minutes, $warranty]);
            log_activity($pdo, 'service_created', 'service', (string)$pdo->lastInsertId(), $name);
            flash('success', 'Service added to the price list.');
            break;
        case 'service_toggle':
            $id = post_int('service_id', 1);
            $stmt = $pdo->prepare('SELECT branch_id FROM services WHERE id=?');
            $stmt->execute([$id]);
            $service = $stmt->fetch();
            if (!$service) throw new RuntimeException('Service not found.');
            if (!is_owner() && (int)$service['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('You can only manage services for your branch.');
            $pdo->prepare('UPDATE services SET is_active=1-is_active WHERE id=?')->execute([$id]);
            log_activity($pdo, 'service_toggled', 'service', (string)$id);
            flash('success', 'Service availability updated.');
            break;
        case 'service_update':
            $id = post_int('service_id', 1);
            $name = post_string('name', 140);
            $description = post_string('description', 2000, false);
            $price = post_amount('price');
            $minutes = post_int('estimated_minutes', 1);
            $warranty = post_int('warranty_days', 0);
            $stmt = $pdo->prepare('SELECT branch_id FROM services WHERE id=?');
            $stmt->execute([$id]);
            $service = $stmt->fetch();
            if (!$service) throw new RuntimeException('Service not found.');
            if (!is_owner() && (int)$service['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('You can only edit services for your branch.');
            $pdo->prepare('UPDATE services SET name=?,description=?,price=?,estimated_minutes=?,warranty_days=? WHERE id=?')
                ->execute([$name, $description ?: null, $price, $minutes, $warranty, $id]);
            log_activity($pdo, 'service_updated', 'service', (string)$id, $name);
            flash('success', 'Service details updated.');
            break;
        case 'service_delete':
            if (!can_manage()) throw new RuntimeException('Only managers may delete services.');
            $id = post_int('service_id', 1);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT name,branch_id FROM services WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $service = $stmt->fetch();
            if (!$service) throw new RuntimeException('Service not found.');
            if (!is_owner() && (int)$service['branch_id'] !== (int)$user['branch_id']) {
                throw new RuntimeException('You can only manage services for your branch.');
            }
            $usageStmt = $pdo->prepare('SELECT COUNT(*) FROM job_order_services WHERE service_id=?');
            $usageStmt->execute([$id]);
            if ((int)$usageStmt->fetchColumn() > 0) {
                throw new RuntimeException('This service is referenced by job history. Deactivate it instead to preserve records.');
            }
            $pdo->prepare('DELETE FROM services WHERE id=?')->execute([$id]);
            $pdo->commit();
            log_activity($pdo, 'service_deleted', 'service', (string)$id, $service['name']);
            flash('success', 'Unused service deleted.');
            break;
}
