<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
?>
<section class="receipt-customizer-page" data-receipt-customizer>
    <header class="receipt-customizer-header">
        <div>
            <span class="pos-eyebrow">POINT OF SALE</span>
            <h1>Receipt design</h1>
            <p>Preview and customize the receipt. Settings are saved in this browser only.</p>
        </div>
    </header>

    <div class="receipt-customizer-grid">
        <section class="card receipt-preview-card" aria-label="Receipt preview">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-receipt" aria-hidden="true"></i>Full receipt preview</span></div>
            <div class="card-body receipt-preview-stage">
                <article class="receipt receipt-custom-preview" data-receipt-preview>
                    <div class="receipt-shop-header">
                        <img class="receipt-shop-logo" data-receipt-logo alt="Shop logo" hidden>
                        <h2 data-receipt-field="shopName">Herb &amp; Angel Motorshop</h2>
                        <p class="text-center small mb-0">Dalig Branch</p>
                        <p class="text-center small" data-receipt-contact>
                            <span data-receipt-field="address" data-receipt-default="Dalig, Binangonan, Rizal">Dalig, Binangonan, Rizal</span><span data-receipt-contact-separator> · </span><span data-receipt-field="phone" data-receipt-default="(02) 8123 4567">(02) 8123 4567</span>
                        </p>
                    </div>
                    <hr>
                    <div class="receipt-line"><span data-receipt-label="receipt">Receipt</span><strong>HAM-2026-0012</strong></div>
                    <div class="receipt-line"><span data-receipt-label="date">Date</span><span>Dec 8, 2026 4:32 PM</span></div>
                    <div class="receipt-line"><span data-receipt-label="cashier">Cashier</span><span>Sample Cashier</span></div>
                    <div class="receipt-line"><span data-receipt-label="customer">Customer</span><span>Walk-in</span></div>
                    <hr>
                    <div class="receipt-line"><span>10W-40 Engine Oil 1L<small class="d-block text-muted">2 × ₱350.00</small></span><strong>₱700.00</strong></div>
                    <div class="receipt-line"><span>Brake Pads<small class="d-block text-muted">1 × ₱450.00</small></span><strong>₱450.00</strong></div>
                    <hr>
                    <div class="receipt-line"><span data-receipt-label="subtotal">Subtotal</span><span>₱1,150.00</span></div>
                    <div class="receipt-line"><span data-receipt-label="discount">Discount</span><span>₱0.00</span></div>
                    <div class="receipt-line fs-5 fw-bold"><span data-receipt-label="total">Total</span><span>₱1,150.00</span></div>
                    <div class="receipt-line"><span data-receipt-label="payment">Payment</span><span>Cash</span></div>
                    <div class="receipt-line"><span data-receipt-label="amountPaid">Amount paid</span><span>₱1,200.00</span></div>
                    <div class="receipt-line"><span data-receipt-label="change">Change</span><span>₱50.00</span></div>
                    <hr>
                    <p class="text-center small mb-0" data-receipt-footer>Thank you for choosing Herb &amp; Angel Motorshop!</p>
                </article>
            </div>
        </section>

        <section class="card receipt-customizer-settings" aria-label="Receipt customization settings">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-sliders" aria-hidden="true"></i>Customize receipt</span></div>
            <div class="card-body">
                <form data-receipt-form>
                    <div class="mb-3">
                        <label class="form-label" for="receipt-shop-name">Shop name</label>
                        <input class="form-control" id="receipt-shop-name" type="text" maxlength="120" data-receipt-setting="shopName">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="receipt-logo">Logo</label>
                        <input class="form-control" id="receipt-logo" type="file" accept="image/png,image/jpeg,image/webp" data-receipt-logo-input>
                        <small class="text-muted">PNG, JPG, or WebP; maximum 1 MB.</small>
                    </div>
                    <div class="receipt-contact-settings">
                        <div class="mb-3">
                            <label class="form-label" for="receipt-address">Address</label>
                            <input class="form-control" id="receipt-address" type="text" maxlength="200" data-receipt-setting="address">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="receipt-phone">Phone</label>
                            <input class="form-control" id="receipt-phone" type="text" maxlength="50" data-receipt-setting="phone">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="receipt-footer">Footer message</label>
                        <input class="form-control" id="receipt-footer" type="text" maxlength="240" data-receipt-setting="footer">
                    </div>

                    <fieldset class="receipt-label-fieldset">
                        <legend>Receipt labels</legend>
                        <div class="receipt-label-settings">
                            <div><label class="form-label" for="label-receipt">Receipt</label><input class="form-control" id="label-receipt" type="text" maxlength="40" data-receipt-setting="labels.receipt"></div>
                            <div><label class="form-label" for="label-date">Date</label><input class="form-control" id="label-date" type="text" maxlength="40" data-receipt-setting="labels.date"></div>
                            <div><label class="form-label" for="label-cashier">Cashier</label><input class="form-control" id="label-cashier" type="text" maxlength="40" data-receipt-setting="labels.cashier"></div>
                            <div><label class="form-label" for="label-customer">Customer</label><input class="form-control" id="label-customer" type="text" maxlength="40" data-receipt-setting="labels.customer"></div>
                            <div><label class="form-label" for="label-subtotal">Subtotal</label><input class="form-control" id="label-subtotal" type="text" maxlength="40" data-receipt-setting="labels.subtotal"></div>
                            <div><label class="form-label" for="label-discount">Discount</label><input class="form-control" id="label-discount" type="text" maxlength="40" data-receipt-setting="labels.discount"></div>
                            <div><label class="form-label" for="label-total">Total</label><input class="form-control" id="label-total" type="text" maxlength="40" data-receipt-setting="labels.total"></div>
                            <div><label class="form-label" for="label-payment">Payment</label><input class="form-control" id="label-payment" type="text" maxlength="40" data-receipt-setting="labels.payment"></div>
                            <div><label class="form-label" for="label-amount-paid">Amount paid</label><input class="form-control" id="label-amount-paid" type="text" maxlength="40" data-receipt-setting="labels.amountPaid"></div>
                            <div><label class="form-label" for="label-change">Change</label><input class="form-control" id="label-change" type="text" maxlength="40" data-receipt-setting="labels.change"></div>
                            <div><label class="form-label" for="label-balance-due">Balance due</label><input class="form-control" id="label-balance-due" type="text" maxlength="40" data-receipt-setting="labels.balanceDue"></div>
                        </div>
                    </fieldset>

                    <div class="receipt-customizer-actions">
                        <button class="btn btn-primary" type="submit">Save design</button>
                        <button class="btn btn-outline-secondary" type="button" data-receipt-reset>Reset</button>
                    </div>
                    <p class="receipt-customizer-status" aria-live="polite" data-receipt-status></p>
                </form>
            </div>
        </section>
    </div>
</section>
