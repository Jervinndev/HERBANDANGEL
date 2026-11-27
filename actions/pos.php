<?php
// Handles POS sales and manager voids; each action checks its role and branch scope.
$modulePermissions = ['sale_create' => 'pos', 'sale_void' => 'sales'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'sale_create':
            $branch = require_branch_match(post_int('branch_id', 1));
            $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $branchCheck->execute([$branch]);
            if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch.');
            $cart = json_decode((string)($_POST['cart_json'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($cart) || count($cart) < 1 || count($cart) > 100) throw new InvalidArgumentException('The cart is empty or invalid.');
            $quantities = [];
            foreach ($cart as $line) {
                if (!is_array($line)) throw new InvalidArgumentException('Invalid cart item.');
                $part = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT);
                $qty = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT);
                if (!$part || !$qty || $qty < 1 || $qty > 10000) throw new InvalidArgumentException('Cart quantities must be positive whole numbers.');
                $quantities[$part] = ($quantities[$part] ?? 0) + $qty;
            }
            $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
            $payment = (string)($_POST['payment_method'] ?? 'Cash');
            if (!in_array($payment, ['Cash', 'Credit'], true)) throw new InvalidArgumentException('Invalid payment type.');
            $discountInput = post_amount('discount');
            $discountType = (string)($_POST['discount_type'] ?? 'amount');
            if (!in_array($discountType, ['amount', 'percent'], true)) throw new InvalidArgumentException('Invalid discount type.');
            $paid = post_amount('amount_paid');
            $dueDate = (string)($_POST['due_date'] ?? '');
            if ($payment === 'Credit' && !$customerId) throw new InvalidArgumentException('A customer is required for credit sales.');
            if ($payment === 'Credit' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) || $dueDate < date('Y-m-d'))) throw new InvalidArgumentException('Choose a valid credit due date.');
            $pdo->beginTransaction();
            if ($customerId) {
                $customerCheck = $pdo->prepare('SELECT id FROM customers WHERE id=?');
                $customerCheck->execute([$customerId]);
                if (!$customerCheck->fetchColumn()) throw new InvalidArgumentException('Customer not found.');
            }
            $saleLines = [];
            $subtotal = 0;
            foreach ($quantities as $part => $qty) {
                $lineStmt = $pdo->prepare('SELECT p.id,p.name,p.selling_price,p.unit_cost,bi.quantity FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.id=? AND p.is_active=1 AND bi.branch_id=? FOR UPDATE');
                $lineStmt->execute([$part, $branch]);
                $product = $lineStmt->fetch();
                if (!$product) throw new InvalidArgumentException('A selected part is unavailable at this branch.');
                if ((int)$product['quantity'] < $qty) throw new RuntimeException('Insufficient stock for ' . $product['name'] . '.');
                $total = (float)$product['selling_price'] * $qty;
                $subtotal += $total;
                $saleLines[] = ['part' => $part, 'qty' => $qty, 'price' => (float)$product['selling_price'], 'fallback_cost' => (float)$product['unit_cost'], 'total' => $total];
            }
            if ($discountType === 'percent') {
                if ($discountInput > 100) throw new InvalidArgumentException('Percentage discount cannot exceed 100%.');
                $discount = round($subtotal * $discountInput / 100, 2);
            } else {
                $discount = $discountInput;
            }
            if ($discount > $subtotal) throw new InvalidArgumentException('Discount cannot exceed the sale subtotal.');
            $total = round($subtotal - $discount, 2);
            if ($payment === 'Cash' && $paid < $total) throw new InvalidArgumentException('Cash received must cover the amount due.');
            if ($payment === 'Credit' && $paid > $total) throw new InvalidArgumentException('Credit payment cannot exceed the amount due.');
            $receipt = 'HAM-' . $branch . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO transactions (receipt_no,branch_id,cashier_id,customer_id,subtotal,discount,total,amount_paid,change_due,payment_method) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$receipt, $branch, $user['id'], $customerId ?: null, $subtotal, $discount, $total, $paid, $payment === 'Cash' ? round($paid - $total, 2) : 0, $payment]);
            $saleId = (int)$pdo->lastInsertId();
            foreach ($saleLines as $line) {
                $fifoCost = consume_fifo($pdo, $branch, (int)$line['part'], $line['qty']);
                $pdo->prepare('UPDATE branch_inventory SET quantity=quantity-? WHERE branch_id=? AND part_id=?')->execute([$line['qty'], $branch, $line['part']]);
                $pdo->prepare('INSERT INTO transaction_details (transaction_id,part_id,quantity,unit_price,unit_cost,line_total) VALUES (?,?,?,?,?,?)')
                    ->execute([$saleId, $line['part'], $line['qty'], $line['price'], $fifoCost, $line['total']]);
                $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,reference) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$branch, $line['part'], $user['id'], 'SALE', $line['qty'], $fifoCost, $receipt]);
            }
            if ($payment === 'Credit') {
                $balance = round($total - $paid, 2);
                $creditStatus=$balance===0.0?'Paid':($paid>0?'Partially Paid':'Open');
                $pdo->prepare('INSERT INTO credits (transaction_id,customer_id,original_amount,balance,due_date,status) VALUES (?,?,?,?,?,?)')
                    ->execute([$saleId,$customerId,$total,$balance,$dueDate,$creditStatus]);
                $creditId = (int)$pdo->lastInsertId();
                if ($paid > 0) $pdo->prepare('INSERT INTO credit_payments (credit_id,received_by,amount,notes) VALUES (?,?,?,?)')->execute([$creditId, $user['id'], $paid, 'Initial POS payment']);
            }
            $pdo->commit();
            log_activity($pdo, 'sale_completed', 'transaction', (string)$saleId, $receipt . ' · ' . money($total));
            flash('success', 'Sale completed. Receipt ' . $receipt . ' is ready to print.');
            redirect(BASE_URL . '/index.php?report=receipt&id=' . $saleId);
        case 'sale_void':
            if (!can_manage()) throw new RuntimeException('Only managers can void transactions.');
            $saleId = post_int('sale_id', 1);
            $reason = post_string('void_reason', 255);
            $pdo->beginTransaction();
            $saleStmt = $pdo->prepare('SELECT * FROM transactions WHERE id=? FOR UPDATE');
            $saleStmt->execute([$saleId]);
            $sale = $saleStmt->fetch();
            if (!$sale || $sale['status'] !== 'Completed') throw new RuntimeException('Only completed sales can be voided.');
            if (!is_owner() && (int)$sale['branch_id'] !== (int)$user['branch_id']) throw new RuntimeException('You can only void transactions from your branch.');
            $lines = $pdo->prepare('SELECT part_id,quantity,unit_cost FROM transaction_details WHERE transaction_id=?');
            $lines->execute([$saleId]);
            foreach ($lines->fetchAll() as $line) {
                $branch = (int)$sale['branch_id'];
                $part = (int)$line['part_id'];
                $qty = (int)$line['quantity'];
                ensure_inventory_row($pdo, $branch, $part);
                $pdo->prepare('UPDATE branch_inventory SET quantity=quantity+? WHERE branch_id=? AND part_id=?')->execute([$qty, $branch, $part]);
                $pdo->prepare('INSERT INTO inventory_batches (branch_id,part_id,quantity_remaining,unit_cost) VALUES (?,?,?,?)')->execute([$branch, $part, $qty, $line['unit_cost']]);
                $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,reference,notes) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$branch, $part, $user['id'], 'IN', $qty, $line['unit_cost'], $sale['receipt_no'], 'Voided sale: ' . $reason]);
            }
            $pdo->prepare('UPDATE transactions SET status="Voided",void_reason=?,voided_by=? WHERE id=?')->execute([$reason, $user['id'], $saleId]);
            $pdo->prepare('UPDATE credits SET balance=0,status="Paid" WHERE transaction_id=?')->execute([$saleId]);
            $pdo->commit();
            log_activity($pdo, 'sale_voided', 'transaction', (string)$saleId, $reason);
            flash('success', 'Sale voided and stock returned. Review any credit payments separately.');
            break;
}
