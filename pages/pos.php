<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the pos page; access is checked by the index router (roles permitted to access POS and sales history).
?>
<iframe name="posReceiptPrintFrame" class="receipt-print-frame no-print" title="Receipt print frame" aria-hidden="true" tabindex="-1"></iframe>
<?php
switch ($page_view) {
    case 'pos':
        $branch = (int)($user['branch_id'] ?? ($_GET['branch_id'] ?? 0));
        if (is_owner() && !$branch) $branch = (int)$pdo->query('SELECT id FROM branches WHERE is_active=1 ORDER BY id LIMIT 1')->fetchColumn();
        $posBranches = is_owner() ? $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll() : [];
        $stmt = $pdo->prepare('SELECT p.id,p.name,p.sku,p.barcode,p.category,p.image_path,p.selling_price,p.reorder_level,bi.quantity FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.is_active=1 AND bi.branch_id=? ORDER BY p.name');
        $stmt->execute([$branch]);
        $products = $stmt->fetchAll();
        $categoryStmt = $pdo->prepare('SELECT DISTINCT p.category FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.is_active=1 AND bi.branch_id=? ORDER BY p.category');
        $categoryStmt->execute([$branch]);
        $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
        $customers = $pdo->query('SELECT id,name,phone FROM customers ORDER BY name')->fetchAll();
        $completedSale = null;
        $completedSaleLines = [];
        $completedSaleId = filter_input(INPUT_GET, 'completed_sale', FILTER_VALIDATE_INT);
        if ($completedSaleId) {
            $completedSaleSql = 'SELECT t.id,t.receipt_no,t.created_at,t.subtotal,t.discount,t.total,t.amount_paid,t.change_due,t.payment_method,c.name customer FROM transactions t LEFT JOIN customers c ON c.id=t.customer_id WHERE t.id=?';
            $completedSaleParams = [$completedSaleId];
            if (!is_owner()) {
                $completedSaleSql .= ' AND t.branch_id=?';
                $completedSaleParams[] = (int)$user['branch_id'];
            }
            $completedSaleStmt = $pdo->prepare($completedSaleSql);
            $completedSaleStmt->execute($completedSaleParams);
            $completedSale = $completedSaleStmt->fetch() ?: null;
            if ($completedSale) {
                $completedSaleLinesStmt = $pdo->prepare('SELECT p.name,td.quantity,td.unit_price,td.line_total FROM transaction_details td JOIN parts p ON p.id=td.part_id WHERE td.transaction_id=? ORDER BY td.id');
                $completedSaleLinesStmt->execute([(int)$completedSale['id']]);
                $completedSaleLines = $completedSaleLinesStmt->fetchAll();
            }
        }
?>
        <section class="pos-page" data-pos-page>
            <div class="pos-layout">
                <section class="pos-catalog" aria-label="Available parts">
                    <header class="pos-page-header">
                        <div>
                            <h1>Point of Sale</h1>
                            <p>Find parts, add them to the order, and take payment.</p>
                        </div>
                        <?php if (is_owner()): ?>
                            <form method="get" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="page" value="pos">
                                <label class="visually-hidden" for="pos-branch-select">Branch</label>
                                <select class="form-select" id="pos-branch-select" name="branch_id" onchange="this.form.submit()">
                                    <?php foreach ($posBranches as $posBranch): ?>
                                        <option value="<?= (int)$posBranch['id'] ?>" <?= (int)$posBranch['id'] === $branch ? 'selected' : '' ?>><?= e($posBranch['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        <?php endif; ?>
                        <label class="pos-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input id="product-search" type="search" placeholder="Search by part name or SKU / scan barcode" autocomplete="off" autofocus aria-label="Search parts by name, SKU, or barcode">
                            <kbd>Enter</kbd>
                        </label>
                    </header>
                    <div class="pos-section-heading">
                        <h2 class="icon-heading"><i class="bi bi-box-seam" aria-hidden="true"></i>Available parts</h2>
                        <a class="pos-view-all" href="#product-grid" data-view-all>View all</a>
                    </div>
                    <div class="pos-category-list" id="pos-categories" aria-label="Filter by category">
                        <button class="pos-category-chip is-active" type="button" data-category-filter="all" aria-pressed="true">All</button>
                        <?php foreach ($categories as $category): ?>
                            <?php if (trim((string)$category) !== ''): ?>
                                <button class="pos-category-chip" type="button" data-category-filter="<?= e(mb_strtolower((string)$category)) ?>" aria-pressed="false"><?= e($category) ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <div class="pos-product-grid" id="product-grid">
                        <?php foreach ($products as $product): ?>
                            <?php
                            $stock = (int)$product['quantity'];
                            $imagePath = trim((string)($product['image_path'] ?? ''));
                            $searchText = mb_strtolower($product['name'] . ' ' . $product['sku'] . ' ' . ($product['barcode'] ?? ''));
                            ?>
                            <article class="pos-product-card<?= $stock < 1 ? ' is-out-of-stock' : '' ?>"
                                data-product-card
                                data-id="<?= (int)$product['id'] ?>"
                                data-name="<?= e($product['name']) ?>"
                                data-sku="<?= e(mb_strtolower($product['sku'])) ?>"
                                data-barcode="<?= e(mb_strtolower((string)($product['barcode'] ?? ''))) ?>"
                                data-search="<?= e($searchText) ?>"
                                data-category="<?= e(mb_strtolower((string)$product['category'])) ?>"
                                data-price="<?= e($product['selling_price']) ?>"
                                data-stock="<?= $stock ?>"
                                data-image="<?= $imagePath !== '' ? e(BASE_URL . '/' . ltrim($imagePath, '/')) : '' ?>">
                                <div class="pos-product-image">
                                    <?php if ($imagePath !== ''): ?>
                                        <img src="<?= e(BASE_URL . '/' . ltrim($imagePath, '/')) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="pos-product-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                                    <?php endif; ?>
                                    <?php if ($stock > 0 && $stock <= (int)$product['reorder_level']): ?>
                                        <span class="pos-stock-badge">Low stock</span>
                                    <?php endif; ?>
                                </div>
                                <div class="pos-product-details">
                                    <h3><?= e($product['name']) ?></h3>
                                    <strong class="pos-product-price"><?= money($product['selling_price']) ?></strong>
                                    <div class="pos-product-footer">
                                        <span class="pos-product-meta"><?= e($product['sku']) ?> · <?= $stock ?> in stock</span>
                                        <?php if ($stock > 0): ?>
                                            <button class="pos-add-button" type="button" data-add-cart aria-label="Add <?= e($product['name']) ?> to order">
                                                Add <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="pos-add-button" type="button" data-add-cart disabled>Out of stock</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="pos-empty-results" id="pos-empty-results" <?= $products ? ' hidden' : '' ?>>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <strong><?= $products ? 'No parts match your search.' : 'No parts available at this branch.' ?></strong>
                        <span>Try another search or category.</span>
                    </div>
                </section>

            </div>

            <div class="pos-mobile-cart-bar">
                <button type="button" data-bs-toggle="offcanvas" data-bs-target="#posOrders" aria-controls="posOrders">
                    <span class="pos-mobile-cart-label"><i class="bi bi-bag" aria-hidden="true"></i><span><strong>View order</strong><small id="pos-mobile-count">0 items</small></span></span>
                    <span class="pos-mobile-cart-total" id="pos-mobile-total">₱0.00</span>
                    <i class="bi bi-chevron-up" aria-hidden="true"></i>
                </button>
            </div>
            <p class="visually-hidden" id="pos-announcer" aria-live="polite"></p>
        </section>
        <?php if ($completedSale): ?>
            <div class="modal fade" id="saleCompletedModal" tabindex="-1" aria-labelledby="saleCompletedTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title fs-5" id="saleCompletedTitle">Sale completed</h2>
                                <p class="small text-muted mb-0">Review the sale details or print the receipt.</p>
                            </div>
                            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Receipt number</small>
                                    <strong><?= e($completedSale['receipt_no']) ?></strong>
                                </div>
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Date</small>
                                    <strong><?= e(date('M j, Y g:i A', strtotime($completedSale['created_at']))) ?></strong>
                                </div>
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Customer</small>
                                    <strong><?= e($completedSale['customer'] ?? 'Walk-in') ?></strong>
                                </div>
                                <div class="col-sm-6">
                                    <small class="text-muted d-block">Payment method</small>
                                    <strong><?= e($completedSale['payment_method']) ?></strong>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-end">Price</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($completedSaleLines as $line): ?>
                                            <tr>
                                                <td><?= e($line['name']) ?></td>
                                                <td class="text-end"><?= (int)$line['quantity'] ?></td>
                                                <td class="text-end"><?= money($line['unit_price']) ?></td>
                                                <td class="text-end"><?= money($line['line_total']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-top pt-2">
                                <div class="d-flex justify-content-between"><span>Subtotal</span><strong><?= money($completedSale['subtotal']) ?></strong></div>
                                <div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><strong class="text-success"><?= money($completedSale['total']) ?></strong></div>
                                <div class="d-flex justify-content-between mt-2"><span>Amount paid</span><strong><?= money($completedSale['amount_paid']) ?></strong></div>
                                <?php if ($completedSale['payment_method'] === 'Cash'): ?>
                                    <div class="d-flex justify-content-between"><span>Change</span><strong><?= money($completedSale['change_due']) ?></strong></div>
                                <?php else: ?>
                                    <div class="d-flex justify-content-between"><span>Balance due</span><strong><?= money((float)$completedSale['total'] - (float)$completedSale['amount_paid']) ?></strong></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Done</button>
                            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/index.php?report=receipt&amp;id=<?= (int)$completedSale['id'] ?>&amp;print=1" target="posReceiptPrintFrame">Print receipt</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php break;
    case 'sales':
        [$scope, $params] = branch_scope('t.branch_id');
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $paymentFilter = trim((string)($_GET['payment'] ?? ''));
        $branchFilter = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        $customerFilter = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT);
        $dateFrom = trim((string)($_GET['date_from'] ?? ''));
        $dateTo = trim((string)($_GET['date_to'] ?? ''));
        $searchFilter = trim((string)($_GET['q'] ?? ''));

        if (!in_array($statusFilter, ['Completed', 'Voided'], true)) $statusFilter = '';
        if (!in_array($paymentFilter, ['Cash', 'Credit'], true)) $paymentFilter = '';
        if ($statusFilter !== '') {
            $scope .= ' AND t.status=?';
            $params[] = $statusFilter;
        }
        if ($paymentFilter !== '') {
            $scope .= ' AND t.payment_method=?';
            $params[] = $paymentFilter;
        }
        if ($customerFilter === 0) {
            $scope .= ' AND t.customer_id IS NULL';
        } elseif ($customerFilter) {
            $scope .= ' AND t.customer_id=?';
            $params[] = $customerFilter;
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFrom)) {
            $scope .= ' AND DATE(t.created_at)>=?';
            $params[] = $dateFrom;
        } else {
            $dateFrom = '';
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateTo)) {
            $scope .= ' AND DATE(t.created_at)<=?';
            $params[] = $dateTo;
        } else {
            $dateTo = '';
        }
        if ($searchFilter !== '') {
            $scope .= " AND (t.receipt_no LIKE ? OR COALESCE(c.name,'Walk-in') LIKE ? OR u.name LIKE ? OR b.name LIKE ?)";
            $needle = '%' . $searchFilter . '%';
            array_push($params, $needle, $needle, $needle, $needle);
        }

        $stmt = $pdo->prepare("SELECT t.*,b.name branch_name,u.name cashier,c.name customer,c.id customer_id FROM transactions t JOIN branches b ON b.id=t.branch_id JOIN users u ON u.id=t.cashier_id LEFT JOIN customers c ON c.id=t.customer_id WHERE 1=1{$scope} ORDER BY t.created_at DESC LIMIT 150");
        $stmt->execute($params);
        $sales = $stmt->fetchAll();
        $filterBranches = $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll();
        page_heading('POS history', 'Review receipts, customer balances, and void completed sales with a recorded reason.');
    ?>
        <section class="card">
            <div class="card-header table-filter-header sales-history-card-header">
                <span class="icon-heading"><i class="bi bi-receipt" aria-hidden="true"></i>Sales history</span>
                <form method="get" class="management-filter-bar table-filter-form table-filter-form-nowrap sales-history-filters" data-auto-filter-form>
                    <input type="hidden" name="page" value="pos-history">
                    <?php if ($customerFilter !== false && $customerFilter !== null): ?>
                        <input type="hidden" name="customer_id" value="<?= (int)$customerFilter ?>">
                    <?php endif; ?>
                    <input class="form-control sales-history-search" type="search" name="q" placeholder="Receipt, customer, or cashier" aria-label="Search receipts, customers, or cashiers" value="<?= e($searchFilter) ?>">
                    <div class="table-filter-group" role="group" aria-label="Filter by status">
                        <?php foreach (['' => 'All statuses', 'Completed' => 'Completed', 'Voided' => 'Voided'] as $statusValue => $statusLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="status" value="<?= e($statusValue) ?>"<?php if ($statusFilter === $statusValue): ?> checked<?php endif; ?>>
                                <span><?= e($statusLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="table-filter-group" role="group" aria-label="Filter by payment">
                        <?php foreach (['' => 'All payments', 'Cash' => 'Cash', 'Credit' => 'Credit'] as $paymentValue => $paymentLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="payment" value="<?= e($paymentValue) ?>"<?php if ($paymentFilter === $paymentValue): ?> checked<?php endif; ?>>
                                <span><?= e($paymentLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (is_owner()): ?>
                        <select class="form-select" id="sales-branch" name="branch_id" aria-label="Filter by branch">
                            <option value="">All branches</option>
                            <?php foreach ($filterBranches as $branch): ?>
                                <?php $branchSelected = (int)$branchFilter === (int)$branch['id']; ?>
                                <option value="<?= (int)$branch['id'] ?>"<?php if ($branchSelected): ?> selected<?php endif; ?>><?= e($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <div class="sales-date-range" role="group" aria-label="Filter by date range">
                        <input class="form-control" id="sales-date-from" type="date" name="date_from" aria-label="From date" value="<?= e($dateFrom) ?>">
                        <span aria-hidden="true">to</span>
                        <input class="form-control" id="sales-date-to" type="date" name="date_to" aria-label="To date" value="<?= e($dateTo) ?>">
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped" id="sales-history-table">
                    <thead>
                        <tr>
                            <th>Receipt</th>
                            <th>Date</th>
                            <th>Branch</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?><tr data-search-row>
                                <td><a href="<?= e(BASE_URL) ?>/index.php?report=receipt&amp;id=<?= (int)$sale['id'] ?>&amp;print=1" target="posReceiptPrintFrame"><?= e($sale['receipt_no']) ?></a></td>
                                <td><?= e(date('M j, Y g:i A', strtotime($sale['created_at']))) ?></td>
                                <td><?= e($sale['branch_name']) ?></td>
                                <td>
                                    <?php
                                    $customerName = trim((string)($sale['customer'] ?? ''));
                                    $displayCustomer = $customerName !== '' ? $customerName : 'Walk-in';
                                    $nameParts = preg_split('/\s+/', $displayCustomer, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                    $initials = 'W';
                                    if ($nameParts) {
                                        $initials = mb_strtoupper(mb_substr((string)$nameParts[0], 0, 1));
                                        if (count($nameParts) > 1) {
                                            $initials .= mb_strtoupper(mb_substr((string)$nameParts[count($nameParts) - 1], 0, 1));
                                        }
                                    }
                                    $avatarVariant = $customerName !== '' ? ((int)$sale['customer_id'] % 5) : 0;
                                    ?>
                                    <div class="sales-customer">
                                        <span class="sales-customer-avatar sales-avatar-<?= $avatarVariant ?>"><?= e($initials) ?></span>
                                        <strong><?= e($displayCustomer) ?></strong>
                                    </div>
                                </td>
                                <td><?= e($sale['cashier']) ?></td>
                                <td><?= money($sale['total']) ?></td>
                                <td><?= e($sale['payment_method']) ?></td>
                                <td><?= status_badge($sale['status']) ?></td>
                                <td class="table-actions"><?php if ($sale['status'] === 'Completed' && can_manage()): ?><button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#void<?= (int)$sale['id'] ?>">Void</button>
                                        <div class="modal fade" id="void<?= (int)$sale['id'] ?>">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                                                        <div class="modal-header">
                                                            <h5>Void <?= e($sale['receipt_no']) ?></h5><button class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="pos"><input type="hidden" name="action" value="sale_void"><input type="hidden" name="sale_id" value="<?= (int)$sale['id'] ?>"><input type="hidden" name="return_page" value="pos-history"><label class="form-label">Reason for void</label><input class="form-control" name="void_reason" required maxlength="255"></div>
                                                        <div class="modal-footer"><button class="btn btn-danger">Void sale</button></div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div><?php else: ?>—<?php endif; ?>
                                </td>
                            </tr><?php endforeach; ?>
                        <?php if (!$sales): ?><tr>
                                <td colspan="9">
                                    <div class="empty-state"><b>No sales recorded</b>Completed POS transactions will appear here.</div>
                                </td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php break;
}
