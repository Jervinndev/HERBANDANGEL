<?php
// Creates customer and motorcycle records; customer-module access is checked here and by the router.
$modulePermissions = ['customer_create' => 'customers'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
    case 'customer_create':
        $name = post_string('name', 120);
        $phone = post_string('phone', 40);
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
}
