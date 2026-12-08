<?php
declare(strict_types=1);

// Shared stock-row and FIFO batch helpers used by inventory workflows.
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
