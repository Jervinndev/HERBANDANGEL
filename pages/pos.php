<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the pos page; access is checked by the index router (roles permitted to access POS and sales history).
switch ($page_view) {
    case 'pos':
        $branch = (int)($user['branch_id'] ?? ($_GET['branch_id'] ?? 0));
        if (is_owner() && !$branch) $branch = (int)$pdo->query('SELECT id FROM branches WHERE is_active=1 ORDER BY id LIMIT 1')->fetchColumn();
        $stmt = $pdo->prepare('SELECT p.id,p.name,p.sku,p.barcode,p.category,p.image_path,p.selling_price,p.reorder_level,bi.quantity FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.is_active=1 AND bi.branch_id=? ORDER BY p.name');
        $stmt->execute([$branch]);
        $products = $stmt->fetchAll();
        $categoryStmt = $pdo->prepare('SELECT DISTINCT p.category FROM parts p JOIN branch_inventory bi ON bi.part_id=p.id WHERE p.is_active=1 AND bi.branch_id=? ORDER BY p.category');
        $categoryStmt->execute([$branch]);
        $categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
        $customers = $pdo->query('SELECT id,name,phone FROM customers ORDER BY name')->fetchAll();
        ?>
        <section class="pos-page" data-pos-page>
            <header class="pos-page-header">
                <div>
                    <span class="pos-eyebrow">SALES TERMINAL</span>
                    <h1>Point of Sale</h1>
                    <p>Find parts, add them to the order, and take payment.</p>
                </div>
                <label class="pos-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input id="product-search" type="search" placeholder="Search by part name or SKU / scan barcode" autocomplete="off" autofocus aria-label="Search parts by name, SKU, or barcode">
                    <kbd>Enter</kbd>
                </label>
            </header>

            <div class="pos-layout">
                <section class="pos-catalog" aria-label="Available parts">
                    <div class="pos-section-heading">
                        <h2>Available parts</h2>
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
                    <div class="pos-empty-results" id="pos-empty-results"<?= $products ? ' hidden' : '' ?>>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <strong><?= $products ? 'No parts match your search.' : 'No parts available at this branch.' ?></strong>
                        <span>Try another search or category.</span>
                    </div>
                </section>

                <aside class="offcanvas offcanvas-lg offcanvas-bottom pos-orders-panel" id="posOrders" tabindex="-1" aria-labelledby="pos-orders-title">
                    <div class="pos-orders-content">
                        <div class="pos-orders-header">
                            <h2 id="pos-orders-title">Orders</h2>
                            <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Close orders"></button>
                        </div>
                        <div class="offcanvas-body pos-orders-body">
                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" id="pos-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="module" value="pos">
                                <input type="hidden" name="action" value="sale_create">
                                <input type="hidden" name="return_page" value="pos">
                                <input type="hidden" name="branch_id" value="<?= $branch ?>">
                                <input type="hidden" id="cart-json" name="cart_json" value="[]">
                                <input type="hidden" id="payment-method" name="payment_method" value="Cash">

                                <label class="form-label" for="pos-customer">Customer <span>(optional for cash)</span></label>
                                <select class="form-select pos-customer-select" name="customer_id" id="pos-customer">
                                    <option value="">Walk-in customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?= (int)$customer['id'] ?>"><?= e($customer['name']) ?> · <?= e($customer['phone']) ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <div class="pos-cart-list" id="cart-lines" aria-live="polite">
                                    <div class="pos-cart-empty">Your order is empty.</div>
                                </div>

                                <div class="pos-summary">
                                    <div class="pos-summary-row"><span>Items subtotal</span><strong id="cart-subtotal">₱0.00</strong></div>
                                    <div class="pos-discount-row">
                                        <label for="discount">Discount</label>
                                        <div class="pos-discount-input">
                                            <input id="discount" class="form-control" type="number" name="discount" value="0" min="0" step="0.01" inputmode="decimal" required aria-label="Discount value">
                                            <select id="discount-type" class="form-select" name="discount_type" aria-label="Discount type">
                                                <option value="amount">₱</option>
                                                <option value="percent">%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="pos-summary-row pos-summary-discount"><span>Discount amount</span><strong id="cart-discount">−₱0.00</strong></div>
                                    <div class="pos-summary-row pos-summary-total"><span>Total Amount</span><strong id="cart-total">₱0.00</strong></div>
                                </div>

                                <section class="pos-payment-section" aria-label="Payment">
                                    <h3>Payments</h3>
                                    <div class="pos-payment-tabs" role="tablist" aria-label="Payment method">
                                        <button class="is-active" type="button" role="tab" aria-selected="true" data-payment-choice="Cash">Cash</button>
                                        <button type="button" role="tab" aria-selected="false" data-payment-choice="Credit">Customer credit</button>
                                    </div>
                                    <label class="form-label" for="amount-paid"><span data-amount-label>Amount received</span></label>
                                    <input id="amount-paid" class="form-control" type="number" name="amount_paid" min="0" step="0.01" value="0" inputmode="decimal" required>
                                    <div class="pos-change-row" id="pos-change-row"><span>Change</span><strong id="cart-change">₱0.00</strong></div>
                                    <div class="pos-credit-fields" id="pos-credit-fields" hidden>
                                        <label class="form-label" for="due-date">Credit due date</label>
                                        <input class="form-control" type="date" name="due_date" id="due-date" min="<?= date('Y-m-d') ?>" disabled>
                                    </div>
                                </section>

                                <div class="pos-order-footer">
                                    <button class="pos-complete-button" id="complete-sale" type="submit" disabled>
                                        Complete Sale <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </aside>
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
    <?php break;
    case 'sales':
        [$scope, $params] = branch_scope('t.branch_id');
        $customerFilter = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT);
        if ($customerFilter) {
            $scope .= ' AND t.customer_id=?';
            $params[] = $customerFilter;
        }
        $stmt = $pdo->prepare("SELECT t.*,b.name branch_name,u.name cashier,c.name customer FROM transactions t JOIN branches b ON b.id=t.branch_id JOIN users u ON u.id=t.cashier_id LEFT JOIN customers c ON c.id=t.customer_id WHERE 1=1{$scope} ORDER BY t.created_at DESC LIMIT 150");
        $stmt->execute($params);
        $sales = $stmt->fetchAll();
        page_heading('POS history', 'Review receipts, customer balances, and void completed sales with a recorded reason.');
        branch_filter($pdo);
    ?>
        <section class="card">
            <div class="card-header"><input class="form-control sales-history-search" placeholder="Search receipts or customers…" data-table-search></div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Receipt</th>
                            <th>Date</th>
                            <th>Branch</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status / action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?><tr data-search-row>
                                <td><a href="<?= e(BASE_URL) ?>/index.php?report=receipt&amp;id=<?= (int)$sale['id'] ?>" target="_blank"><?= e($sale['receipt_no']) ?></a></td>
                                <td><?= e(date('M j, Y g:i A', strtotime($sale['created_at']))) ?></td>
                                <td><?= e($sale['branch_name']) ?></td>
                                <td><?= e($sale['customer'] ?? 'Walk-in') ?></td>
                                <td><?= e($sale['cashier']) ?></td>
                                <td><?= money($sale['total']) ?></td>
                                <td><?= e($sale['payment_method']) ?></td>
                                <td><?= status_badge($sale['status']) ?><?php if ($sale['status'] === 'Completed' && can_manage()): ?><button class="btn btn-sm btn-outline-danger ms-1" data-bs-toggle="modal" data-bs-target="#void<?= (int)$sale['id'] ?>">Void</button>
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
                                    </div><?php endif; ?>
                                </td>
                            </tr><?php endforeach; ?>
                        <?php if (!$sales): ?><tr>
                                <td colspan="8">
                                    <div class="empty-state"><b>No sales recorded</b>Completed POS transactions will appear here.</div>
                                </td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php break;
}
