<?php
// Displays and prints a receipt; access is limited to the sale's authorized branch.
require_once BASE_PATH . '/reports/lib/pdf-base.php';
if (!current_user()) redirect('login.php');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('A valid receipt ID is required.');
}
$stmt = $pdo->prepare('SELECT t.*,b.name branch_name,b.address branch_address,b.phone branch_phone,c.name customer,c.phone customer_phone,u.name cashier FROM transactions t JOIN branches b ON b.id=t.branch_id LEFT JOIN customers c ON c.id=t.customer_id JOIN users u ON u.id=t.cashier_id WHERE t.id=?');
$stmt->execute([$id]);
$sale = $stmt->fetch();
if (!$sale) {
    http_response_code(404);
    exit('Receipt not found.');
}
if (!is_owner() && (int)$sale['branch_id'] !== (int)current_user()['branch_id']) {
    http_response_code(403);
    exit('You cannot view receipts from another branch.');
}
$items = $pdo->prepare('SELECT td.*,p.name,p.sku FROM transaction_details td JOIN parts p ON p.id=td.part_id WHERE td.transaction_id=?');
$items->execute([$id]);
$lines = $items->fetchAll();
?>
<!doctype html>
<html lang="en">

<head>
    <?php pdf_document_assets('Receipt ' . $sale['receipt_no']); ?>
</head>

<body class="bg-light">
    <div class="no-print text-center py-3"><button class="btn btn-primary" onclick="window.print()">Print receipt</button> <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=pos-history">Back to POS history</a></div>
    <main class="receipt">
        <?php pdf_shop_header($sale['branch_name'], $sale['branch_address'], $sale['branch_phone']); ?>
        <hr>
        <div class="receipt-line"><span>Receipt</span><strong><?= e($sale['receipt_no']) ?></strong></div>
        <div class="receipt-line"><span>Date</span><span><?= e(date('M j, Y g:i A', strtotime($sale['created_at']))) ?></span></div>
        <div class="receipt-line"><span>Cashier</span><span><?= e($sale['cashier']) ?></span></div>
        <div class="receipt-line"><span>Customer</span><span><?= e($sale['customer'] ?? 'Walk-in') ?></span></div>
        <hr>
        <?php foreach ($lines as $line): ?><div class="receipt-line"><span><?= e($line['name']) ?><small class="d-block text-muted"><?= (int)$line['quantity'] ?> × <?= money($line['unit_price']) ?></small></span><strong><?= money($line['line_total']) ?></strong></div><?php endforeach; ?>
        <hr>
        <div class="receipt-line"><span>Subtotal</span><span><?= money($sale['subtotal']) ?></span></div>
        <div class="receipt-line"><span>Discount</span><span><?= money($sale['discount']) ?></span></div>
        <div class="receipt-line fs-5 fw-bold"><span>Total</span><span><?= money($sale['total']) ?></span></div>
        <div class="receipt-line"><span>Payment</span><span><?= e($sale['payment_method']) ?></span></div>
        <div class="receipt-line"><span>Amount paid</span><span><?= money($sale['amount_paid']) ?></span></div><?php if ($sale['payment_method'] === 'Cash'): ?><div class="receipt-line"><span>Change</span><span><?= money($sale['change_due']) ?></span></div><?php else: ?><div class="receipt-line"><span>Balance due</span><span><?= money((float)$sale['total'] - (float)$sale['amount_paid']) ?></span></div><?php endif; ?>
        <?php if ($sale['status'] === 'Voided'): ?>
            <hr>
            <p class="text-danger fw-bold text-center">VOIDED · <?= e($sale['void_reason']) ?></p><?php endif; ?>
        <hr>
        <p class="text-center small mb-0">Thank you for choosing Herb &amp; Angel Motorshop!</p>
    </main>
</body>

</html>