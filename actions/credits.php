<?php
// Records credit payments; customer-module access and branch scope are checked here and by the router.
$modulePermissions = ['credit_payment' => 'customers'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'credit_payment':
            $creditId = post_int('credit_id', 1);
            $amount = post_amount('amount', 0.01);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT cr.*,t.branch_id FROM credits cr JOIN transactions t ON t.id=cr.transaction_id WHERE cr.id=? FOR UPDATE');
            $stmt->execute([$creditId]);
            $credit = $stmt->fetch();
            if (!$credit || $credit['balance'] <= 0) throw new RuntimeException('Credit balance is already settled.');
            if (!is_owner() && (int)$credit['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('You can only receive payments for your branch.');
            if ($amount > (float)$credit['balance']) throw new InvalidArgumentException('Payment exceeds the outstanding balance.');
            $balance = round((float)$credit['balance'] - $amount, 2);
            $pdo->prepare('INSERT INTO credit_payments (credit_id,received_by,amount) VALUES (?,?,?)')->execute([$creditId, $user['id'], $amount]);
            $status = $balance === 0.0 ? 'Paid' : 'Partially Paid';
            $pdo->prepare('UPDATE credits SET balance=?,status=? WHERE id=?')->execute([$balance, $status, $creditId]);
            $pdo->commit();
            log_activity($pdo, 'credit_payment', 'credit', (string)$creditId, money($amount));
            flash('success', 'Credit payment recorded. Remaining balance: ' . money($balance) . '.');
            break;
}
