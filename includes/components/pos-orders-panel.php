<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the POS order form using the branch and customer data loaded by pages/pos.php.
?>
<aside class="offcanvas offcanvas-lg offcanvas-bottom pos-orders-panel" id="posOrders" tabindex="-1" aria-labelledby="pos-orders-title">
    <div class="pos-orders-content">
        <div class="pos-orders-header">
            <h2 id="pos-orders-title">Orders</h2>
            <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Close orders"></button>
        </div>
        <div class="offcanvas-body pos-orders-body">
            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" id="pos-form">
                <?= csrf_field() ?>
                <section>
                    <input type="hidden" name="module" value="pos">
                    <input type="hidden" name="action" value="sale_create">
                    <input type="hidden" name="return_page" value="pos">
                    <input type="hidden" name="branch_id" value="<?= $branch ?>">
                    <input type="hidden" id="cart-json" name="cart_json" value="[]">
                    <input type="hidden" id="payment-method" name="payment_method" value="Cash">

                    <div class="pos-orders-top">
                        <label class="form-label" for="pos-customer">Customer <span>(optional for cash)</span></label>
                        <select class="form-select pos-customer-select" name="customer_id" id="pos-customer">
                            <option value="">Walk-in customer</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= (int)$customer['id'] ?>"><?= e($customer['name']) ?> · <?= e($customer['phone']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <div class="pos-cart-list is-empty" id="cart-lines" aria-live="polite">
                            <div class="pos-cart-empty">Your order is empty.</div>
                        </div>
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
                        <div class="pos-summary-payment">
                            <div class="pos-payment-amount">
                                <label class="form-label" for="amount-paid"><span data-amount-label>Amount received</span></label>
                                <input id="amount-paid" class="form-control" type="number" name="amount_paid" min="0" step="0.01" value="0" inputmode="decimal" required>
                            </div>
                            <div class="pos-change-row" id="pos-change-row"><span>Change</span><strong id="cart-change">₱0.00</strong></div>
                        </div>
                    </div>

                </section>

                <section class="pos-payment-section" aria-label="Payment">
                    <h3>Payments</h3>
                    <div class="pos-payment-tabs" role="tablist" aria-label="Payment method">
                        <button class="is-active" type="button" role="tab" aria-selected="true" data-payment-choice="Cash">Cash</button>
                        <button type="button" role="tab" aria-selected="false" data-payment-choice="Credit">Customer credit</button>
                    </div>
                    <div class="pos-payment-controls">
                        <div class="pos-order-footer">
                            <button class="pos-complete-button" id="complete-sale" type="submit" disabled>
                                Complete Sale <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="pos-credit-fields" id="pos-credit-fields" hidden>
                        <label class="form-label" for="due-date">Credit due date</label>
                        <input class="form-control" type="date" name="due_date" id="due-date" min="<?= date('Y-m-d') ?>" disabled>
                    </div>
                </section>
            </form>
        </div>
    </div>
</aside>