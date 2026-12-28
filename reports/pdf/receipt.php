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
$receiptBranchId = is_owner() ? filter_input(INPUT_GET, 'receipt_branch', FILTER_VALIDATE_INT) : null;
$selectedReceiptBranchId = (int)$sale['branch_id'];
if (is_owner() && $receiptBranchId) {
    $branchStmt = $pdo->prepare('SELECT id,name,address,phone FROM branches WHERE id=? AND is_active=1');
    $branchStmt->execute([$receiptBranchId]);
    $receiptBranch = $branchStmt->fetch();
    if ($receiptBranch) {
        $selectedReceiptBranchId = (int)$receiptBranch['id'];
        $sale['branch_name'] = $receiptBranch['name'];
        $sale['branch_address'] = $receiptBranch['address'];
        $sale['branch_phone'] = $receiptBranch['phone'];
    }
}
$receiptBranches = is_owner() ? $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll() : [];
$items = $pdo->prepare('SELECT td.*,p.name,p.sku FROM transaction_details td JOIN parts p ON p.id=td.part_id WHERE td.transaction_id=?');
$items->execute([$id]);
$lines = $items->fetchAll();
$autoPrint = (string)($_GET['print'] ?? '') === '1';
?>
<!doctype html>
<html lang="en">

<head>
    <?php pdf_document_assets('Receipt ' . $sale['receipt_no']); ?>
</head>

<body class="bg-light">
    <div class="no-print text-center py-3">
        <?php if (is_owner()): ?>
            <form class="d-inline-flex gap-2 align-items-center me-2" method="get" action="<?= e(BASE_URL) ?>/index.php">
                <input type="hidden" name="report" value="receipt">
                <input type="hidden" name="id" value="<?= (int)$sale['id'] ?>">
                <label class="visually-hidden" for="receipt-branch">Receipt branch</label>
                <select class="form-select form-select-sm" id="receipt-branch" name="receipt_branch" onchange="this.form.submit()">
                    <?php foreach ($receiptBranches as $receiptBranchOption): ?>
                        <option value="<?= (int)$receiptBranchOption['id'] ?>" <?= (int)$receiptBranchOption['id'] === $selectedReceiptBranchId ? 'selected' : '' ?>><?= e($receiptBranchOption['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
        <button class="btn btn-primary" onclick="window.print()">Print receipt</button> <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=pos-history">Back to POS history</a>
    </div>
    <main class="receipt" data-receipt-document>
        <div class="receipt-shop-header">
            <img class="receipt-shop-logo" data-receipt-logo alt="Shop logo" hidden>
            <h2 data-receipt-field="shopName">Herb &amp; Angel Motorshop</h2>
            <p class="text-center small mb-0"><?= e($sale['branch_name']) ?></p>
            <p class="receipt-shop-contact text-center small" data-receipt-contact>
                <span data-receipt-field="address" data-receipt-default="<?= e($sale['branch_address'] ?? '') ?>"><?= e($sale['branch_address'] ?? '') ?></span><span data-receipt-contact-separator> · </span><span data-receipt-field="phone" data-receipt-default="<?= e($sale['branch_phone'] ?? '') ?>"><?= e($sale['branch_phone'] ?? '') ?></span>
            </p>
        </div>
        <hr>
        <div class="receipt-line"><span data-receipt-label="receipt">Receipt</span><strong><?= e($sale['receipt_no']) ?></strong></div>
        <div class="receipt-line"><span data-receipt-label="date">Date</span><span><?= e(date('M j, Y g:i A', strtotime($sale['created_at']))) ?></span></div>
        <div class="receipt-line"><span data-receipt-label="cashier">Cashier</span><span><?= e($sale['cashier']) ?></span></div>
        <div class="receipt-line"><span data-receipt-label="customer">Customer</span><span><?= e($sale['customer'] ?? 'Walk-in') ?></span></div>
        <hr>
        <?php foreach ($lines as $line): ?><div class="receipt-line"><span><?= e($line['name']) ?><small class="d-block text-muted"><?= (int)$line['quantity'] ?> × <?= money($line['unit_price']) ?></small></span><strong><?= money($line['line_total']) ?></strong></div><?php endforeach; ?>
        <hr>
        <div class="receipt-line"><span data-receipt-label="subtotal">Subtotal</span><span><?= money($sale['subtotal']) ?></span></div>
        <div class="receipt-line"><span data-receipt-label="discount">Discount</span><span><?= money($sale['discount']) ?></span></div>
        <div class="receipt-line fs-5 fw-bold"><span data-receipt-label="total">Total</span><span><?= money($sale['total']) ?></span></div>
        <div class="receipt-line"><span data-receipt-label="payment">Payment</span><span><?= e($sale['payment_method']) ?></span></div>
        <div class="receipt-line"><span data-receipt-label="amountPaid">Amount paid</span><span><?= money($sale['amount_paid']) ?></span></div><?php if ($sale['payment_method'] === 'Cash'): ?><div class="receipt-line"><span data-receipt-label="change">Change</span><span><?= money($sale['change_due']) ?></span></div><?php else: ?><div class="receipt-line"><span data-receipt-label="balanceDue">Balance due</span><span><?= money((float)$sale['total'] - (float)$sale['amount_paid']) ?></span></div><?php endif; ?>
        <?php if ($sale['status'] === 'Voided'): ?>
            <hr>
            <p class="text-danger fw-bold text-center">VOIDED · <?= e($sale['void_reason']) ?></p><?php endif; ?>
        <hr>
        <p class="text-center small mb-0" data-receipt-footer>Thank you for choosing Herb &amp; Angel Motorshop!</p>
    </main>
    <script src="<?= e(BASE_URL) ?>/assets/js/modules/receipt-customizer.js?v=<?= (int)filemtime(BASE_PATH . '/assets/js/modules/receipt-customizer.js') ?>"></script>
    <?php if ($autoPrint): ?>
        <script>window.addEventListener('load', () => window.print());</script>
    <?php endif; ?>
</body>

</html>