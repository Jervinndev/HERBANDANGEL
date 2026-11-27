<?php
// Handles branch transfer requests and owner reviews; each action checks its role and branch scope.
$modulePermissions = ['transfer_request' => 'transfers', 'transfer_approve' => 'transfers', 'transfer_reject' => 'transfers'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);
switch ($action) {
        case 'transfer_request':
            if (!can_manage() || is_owner()) throw new RuntimeException('Branch managers create transfer requests.');
            $from = (int)$user['branch_id'];
            $to = post_int('to_branch_id', 1);
            if ($from === $to) throw new InvalidArgumentException('Choose a different destination branch.');
            $parts = $_POST['part_id'] ?? [];
            $quantities = $_POST['item_quantity'] ?? [];
            if (!is_array($parts) || !is_array($quantities) || count($parts) === 0 || count($parts) !== count($quantities)) throw new InvalidArgumentException('Add at least one valid transfer item.');
            $items = [];
            foreach ($parts as $index => $partValue) {
                $part = filter_var($partValue, FILTER_VALIDATE_INT);
                $qty = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
                if (!$part || !$qty || $qty < 1) throw new InvalidArgumentException('Each transfer item needs a valid part and quantity.');
                $items[$part] = ($items[$part] ?? 0) + $qty;
            }
            $pdo->beginTransaction();
            $sourceCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $sourceCheck->execute([$from]);
            if (!$sourceCheck->fetchColumn()) throw new InvalidArgumentException('Your assigned branch is inactive.');
            $checkBranch = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $checkBranch->execute([$to]);
            if (!$checkBranch->fetchColumn()) throw new InvalidArgumentException('The destination branch is unavailable.');
            $idStmt = $pdo->prepare('INSERT INTO stock_transfers (from_branch_id,to_branch_id,requested_by,status,request_notes) VALUES (?,?,?,"Pending",?)');
            $idStmt->execute([$from, $to, $user['id'], post_string('request_notes', 255, false) ?: null]);
            $transferId = (int)$pdo->lastInsertId();
            foreach ($items as $part => $qty) {
                ensure_inventory_row($pdo, $from, (int)$part);
                $qtyStmt = $pdo->prepare('SELECT quantity FROM branch_inventory WHERE branch_id=? AND part_id=? FOR UPDATE');
                $qtyStmt->execute([$from, $part]);
                if ((int)$qtyStmt->fetchColumn() < $qty) throw new RuntimeException('Not enough stock to request transfer for part ID ' . $part . '.');
                $pdo->prepare('INSERT INTO stock_transfer_items (transfer_id,part_id,quantity) VALUES (?,?,?)')->execute([$transferId, $part, $qty]);
            }
            $pdo->prepare('INSERT INTO stock_transfer_history (transfer_id,user_id,status,notes) VALUES (?,?,?,?)')->execute([$transferId, $user['id'], 'Pending', 'Request submitted']);
            $pdo->commit();
            log_activity($pdo, 'transfer_requested', 'transfer', (string)$transferId);
            flash('success', 'Stock transfer request submitted for owner review.');
            break;
        case 'transfer_approve':
        case 'transfer_reject':
            if (!is_owner()) throw new RuntimeException('Only the Super Admin can review transfers.');
            $transferId = post_int('transfer_id', 1);
            $note = post_string('review_notes', 255, false);
            $pdo->beginTransaction();
            $transferStmt = $pdo->prepare('SELECT * FROM stock_transfers WHERE id=? FOR UPDATE');
            $transferStmt->execute([$transferId]);
            $transfer = $transferStmt->fetch();
            if (!$transfer || $transfer['status'] !== 'Pending') throw new RuntimeException('This transfer is no longer pending review.');
            $newStatus = $action === 'transfer_approve' ? 'Approved' : 'Rejected';
            $pdo->prepare('UPDATE stock_transfers SET status=?,reviewed_by=?,review_notes=? WHERE id=?')->execute([$newStatus, $user['id'], $note ?: null, $transferId]);
            $pdo->prepare('INSERT INTO stock_transfer_history (transfer_id,user_id,status,notes) VALUES (?,?,?,?)')->execute([$transferId, $user['id'], $newStatus, $note ?: null]);
            if ($newStatus === 'Approved') {
                $itemsStmt = $pdo->prepare('SELECT part_id,quantity FROM stock_transfer_items WHERE transfer_id=?');
                $itemsStmt->execute([$transferId]);
                foreach ($itemsStmt->fetchAll() as $item) {
                    $part = (int)$item['part_id'];
                    $qty = (int)$item['quantity'];
                    ensure_inventory_row($pdo, (int)$transfer['from_branch_id'], $part);
                    ensure_inventory_row($pdo, (int)$transfer['to_branch_id'], $part);
                    $cost = consume_fifo($pdo, (int)$transfer['from_branch_id'], $part, $qty);
                    $pdo->prepare('UPDATE branch_inventory SET quantity=quantity-? WHERE branch_id=? AND part_id=?')->execute([$qty, $transfer['from_branch_id'], $part]);
                    $pdo->prepare('UPDATE branch_inventory SET quantity=quantity+? WHERE branch_id=? AND part_id=?')->execute([$qty, $transfer['to_branch_id'], $part]);
                    $pdo->prepare('INSERT INTO inventory_batches (branch_id,part_id,quantity_remaining,unit_cost) VALUES (?,?,?,?)')->execute([$transfer['to_branch_id'], $part, $qty, $cost]);
                    $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,reference) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$transfer['from_branch_id'], $part, $user['id'], 'TRANSFER_OUT', $qty, $cost, 'Transfer #' . $transferId]);
                    $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,reference) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$transfer['to_branch_id'], $part, $user['id'], 'TRANSFER_IN', $qty, $cost, 'Transfer #' . $transferId]);
                }
                $pdo->prepare('UPDATE stock_transfers SET status="Completed" WHERE id=?')->execute([$transferId]);
                $pdo->prepare('INSERT INTO stock_transfer_history (transfer_id,user_id,status,notes) VALUES (?,?,?,?)')->execute([$transferId, $user['id'], 'Completed', 'Stock adjusted on approval']);
            }
            $pdo->commit();
            log_activity($pdo, 'transfer_' . $newStatus, 'transfer', (string)$transferId, $note);
            flash('success', $newStatus === 'Approved' ? 'Transfer approved; branch stock has been adjusted.' : 'Transfer request rejected.');
            break;
}
