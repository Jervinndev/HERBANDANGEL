<?php
// Creates customer and motorcycle records; customer-module access is checked here and by the router.
$modulePermissions = ['customer_create' => 'customers', 'customer_update' => 'customers', 'customer_delete' => 'customers', 'motorcycle_delete' => 'customers'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
    case 'customer_create':
        if (!can_manage()) throw new RuntimeException('Only managers may add customer records.');
        $name = post_string('name', 120);
        $phone = post_string('phone', 40);
        if (!preg_match('/\A\d{11}\z/', $phone)) throw new InvalidArgumentException('Customer mobile number must be exactly 11 digits.');
        $email = post_string('email', 190, false);
        $address = post_string('address', 255, false);
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO customers (name,phone,email,address) VALUES (?,?,?,?)')->execute([$name, $phone, $email ?: null, $address ?: null]);
        $customerId = (int)$pdo->lastInsertId();
        $make = post_string('make', 80, false);
        $model = post_string('model', 100, false);
        if ($make !== '' || $model !== '') {
            if ($make === '' || $model === '') throw new InvalidArgumentException('Enter both motorcycle make and model.');
            $year = isset($_POST['year']) && $_POST['year'] !== '' ? post_int('year', 1950) : null;
            $pdo->prepare('INSERT INTO motorcycles (customer_id,plate_no,make,model,year) VALUES (?,?,?,?,?)')
                ->execute([$customerId, post_string('plate_no', 30, false) ?: null, $make, $model, $year]);
        }
        $pdo->commit();
        log_activity($pdo, 'customer_created', 'customer', (string)$customerId, $name);
        flash('success', 'Customer profile saved.');
        break;
    case 'customer_update':
        if (!can_manage()) throw new RuntimeException('Only managers may edit customer records.');
        $customerId = post_int('customer_id', 1);
        $name = post_string('name', 120);
        $phone = post_string('phone', 40);
        if (!preg_match('/\A\d{11}\z/', $phone)) throw new InvalidArgumentException('Customer mobile number must be exactly 11 digits.');
        $email = post_string('email', 190, false);
        $address = post_string('address', 255, false);
        $customerStmt = $pdo->prepare('SELECT id FROM customers WHERE id=?');
        $customerStmt->execute([$customerId]);
        if (!$customerStmt->fetchColumn()) throw new RuntimeException('Customer not found.');
        $pdo->prepare('UPDATE customers SET name=?,phone=?,email=?,address=? WHERE id=?')
            ->execute([$name, $phone, $email ?: null, $address ?: null, $customerId]);
        log_activity($pdo, 'customer_updated', 'customer', (string)$customerId, $name);
        flash('success', 'Customer profile updated.');
        break;
    case 'customer_delete':
        if (!can_manage()) throw new RuntimeException('Only managers may delete customer records.');
        $customerIds = [];
        if (isset($_POST['customer_ids']) && is_array($_POST['customer_ids'])) {
            foreach ($_POST['customer_ids'] as $submittedId) {
                $id = filter_var($submittedId, FILTER_VALIDATE_INT);
                if ($id !== false && $id > 0) $customerIds[(int)$id] = (int)$id;
            }
        } elseif (isset($_POST['customer_id'])) {
            $customerIds[(int)post_int('customer_id', 1)] = (int)post_int('customer_id', 1);
        }
        if (!$customerIds) throw new InvalidArgumentException('Select at least one unused customer.');
        $pdo->beginTransaction();
        $deletedCount = 0;
        foreach ($customerIds as $customerId) {
            $customerStmt = $pdo->prepare('SELECT name FROM customers WHERE id=? FOR UPDATE');
            $customerStmt->execute([$customerId]);
            $customerName = $customerStmt->fetchColumn();
            if (!$customerName) throw new RuntimeException('One of the selected customers could not be found.');
            $usageStmt = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM job_orders WHERE customer_id=?) job_count,
                (SELECT COUNT(*) FROM appointments WHERE customer_id=?) appointment_count,
                (SELECT COUNT(*) FROM transactions WHERE customer_id=?) transaction_count,
                (SELECT COUNT(*) FROM credits WHERE customer_id=?) credit_count,
                (SELECT COUNT(*) FROM motorcycles m JOIN job_orders j ON j.motorcycle_id=m.id WHERE m.customer_id=?) motorcycle_job_count,
                (SELECT COUNT(*) FROM motorcycles m JOIN appointments a ON a.motorcycle_id=m.id WHERE m.customer_id=?) motorcycle_appointment_count'
            );
            $usageStmt->execute([$customerId, $customerId, $customerId, $customerId, $customerId, $customerId]);
            $usage = $usageStmt->fetch();
            if ((int)$usage['job_count'] > 0
            || (int)$usage['appointment_count'] > 0
            || (int)$usage['transaction_count'] > 0
            || (int)$usage['credit_count'] > 0
            || (int)$usage['motorcycle_job_count'] > 0
            || (int)$usage['motorcycle_appointment_count'] > 0) {
                throw new RuntimeException('One of the selected customers has service, appointment, or sales history and cannot be deleted.');
            }
            $pdo->prepare('DELETE FROM customers WHERE id=?')->execute([$customerId]);
            log_activity($pdo, 'customer_deleted', 'customer', (string)$customerId, $customerName);
            $deletedCount++;
        }
        $pdo->commit();
        flash('success', $deletedCount === 1 ? 'Unused customer profile deleted.' : $deletedCount . ' unused customer profiles deleted.');
        break;
    case 'motorcycle_delete':
        if (!can_manage()) throw new RuntimeException('Only managers may delete motorcycle records.');
        $motorcycleId = post_int('motorcycle_id', 1);
        $pdo->beginTransaction();
        $motorcycleStmt = $pdo->prepare('SELECT make,model FROM motorcycles WHERE id=? FOR UPDATE');
        $motorcycleStmt->execute([$motorcycleId]);
        $motorcycle = $motorcycleStmt->fetch();
        if (!$motorcycle) throw new RuntimeException('Motorcycle not found.');
        $usageStmt = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM job_orders WHERE motorcycle_id=?) job_count,
            (SELECT COUNT(*) FROM appointments WHERE motorcycle_id=?) appointment_count'
        );
        $usageStmt->execute([$motorcycleId, $motorcycleId]);
        $usage = $usageStmt->fetch();
        if ((int)$usage['job_count'] > 0 || (int)$usage['appointment_count'] > 0) {
        throw new RuntimeException('This motorcycle has service or appointment history and cannot be deleted.');
        }
        $pdo->prepare('DELETE FROM motorcycles WHERE id=?')->execute([$motorcycleId]);
        $pdo->commit();
        log_activity($pdo, 'motorcycle_deleted', 'motorcycle', (string)$motorcycleId, trim($motorcycle['make'] . ' ' . $motorcycle['model']));
        flash('success', 'Unused motorcycle record deleted.');
        break;
}
