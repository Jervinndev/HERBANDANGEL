<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the customers page; access is checked by the index router (roles permitted to access customers and credit).
switch ($page_view) {
    case 'customers':
    case 'credits':
        $customers = $page_view === 'customers'
            ? $pdo->query("SELECT c.*,
                (SELECT COUNT(*) FROM motorcycles m WHERE m.customer_id=c.id) motorcycle_count,
                (NOT EXISTS (SELECT 1 FROM job_orders j WHERE j.customer_id=c.id)
                    AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.customer_id=c.id)
                    AND NOT EXISTS (SELECT 1 FROM transactions t WHERE t.customer_id=c.id)
                    AND NOT EXISTS (SELECT 1 FROM credits cr WHERE cr.customer_id=c.id)
                    AND NOT EXISTS (SELECT 1 FROM motorcycles cm JOIN job_orders cj ON cj.motorcycle_id=cm.id WHERE cm.customer_id=c.id)
                    AND NOT EXISTS (SELECT 1 FROM motorcycles cm JOIN appointments ca ON ca.motorcycle_id=cm.id WHERE cm.customer_id=c.id)) can_delete
                FROM customers c
                ORDER BY c.name")->fetchAll()
            : [];
        [$creditScope, $creditParams] = is_owner() ? ['', []] : [' AND t.branch_id=?', [(int)$user['branch_id']]];
        $creditsStmt = $pdo->prepare("SELECT cr.*,c.name customer,c.phone,t.receipt_no FROM credits cr JOIN customers c ON c.id=cr.customer_id JOIN transactions t ON t.id=cr.transaction_id WHERE cr.balance>0{$creditScope} ORDER BY cr.due_date");
        $creditsStmt->execute($creditParams);
        $credits = $creditsStmt->fetchAll();
        $motorcycles = $page_view === 'customers'
            ? $pdo->query("SELECT m.*,c.name customer,
                (NOT EXISTS (SELECT 1 FROM job_orders j WHERE j.motorcycle_id=m.id)
                    AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.motorcycle_id=m.id)) can_delete
                FROM motorcycles m
                JOIN customers c ON c.id=m.customer_id
                ORDER BY m.id DESC
                LIMIT 100")->fetchAll()
            : [];
        $rolePages = $page_access[$user['role_key'] ?? ''] ?? [];
        $creditReturnPage = in_array('credits', $rolePages, true) ? 'credits' : 'customers';
        page_heading(
            $page_view === 'credits' ? 'Customer credits' : 'Customers & credit',
            $page_view === 'credits' ? 'Review outstanding balances and record full or partial credit payments.' : 'Maintain customer profiles and motorcycles, review history, and receive partial credit payments.',
            $page_view === 'customers' && can_manage() ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal">＋ Add customer</button>' : ''
        );
    ?>
        <div class="customer-overview mb-3">
            <?php if ($page_view === 'customers'): ?>
            <section class="card customer-directory-card">
                <div class="card-header customer-card-header table-filter-header">
                    <span class="icon-heading"><i class="bi bi-people" aria-hidden="true"></i>Customer directory <span class="customer-count"><?= count($customers) ?></span></span>
                    <form class="management-filter-bar table-filter-form" data-table-filter-form data-table-filter-target="#customer-directory-table">
                        <label class="customer-search" for="customerSearch">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="customerSearch" data-table-filter-search placeholder="Search customer or phone">
                        </label>
                    </form>
                </div>
                <?php if (can_manage()): ?>
                <div class="bulk-delete-toolbar">
                    <label class="bulk-delete-select-all">
                        <input class="form-check-input" type="checkbox" data-bulk-delete-select-all aria-label="Select all unused customers">
                        <span>Select</span>
                    </label>
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-bulk-delete-form="customers" data-confirm="Permanently delete the selected unused customers? This cannot be undone." class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="module" value="customers">
                        <input type="hidden" name="action" value="customer_delete">
                        <input type="hidden" name="return_page" value="customers">
                        <div data-bulk-delete-values></div>
                        <button class="btn btn-sm btn-outline-danger" type="submit" data-bulk-delete-button disabled>
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Delete selected <span data-bulk-delete-count>(0)</span>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover customer-directory-table" id="customer-directory-table">
                        <thead><tr>
                            <?php if (can_manage()): ?><th class="bulk-delete-check-column"><span class="visually-hidden">Select</span></th><?php endif; ?>
                            <th>Customer</th><th>Phone</th><th>Email</th><th>Motorcycles</th><th>Added</th><th>Actions</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($customers as $customer):
                            $nameParts = preg_split('/\s+/', trim((string)$customer['name'])) ?: [];
                            $initials = strtoupper(count($nameParts) > 1
                                ? substr((string)$nameParts[0], 0, 1) . substr((string)$nameParts[count($nameParts) - 1], 0, 1)
                                : substr((string)($nameParts[0] ?? ''), 0, 1));
                        ?>
                            <tr data-filter-row data-filter-text="<?= e(strtolower($customer['name'] . ' ' . $customer['phone'] . ' ' . ($customer['email'] ?? ''))) ?>"<?= can_manage() && (int)$customer['can_delete'] === 1 ? ' data-bulk-delete-row="' . (int)$customer['id'] . '"' : '' ?>>
                                <?php if (can_manage()): ?>
                                <td class="bulk-delete-check-column">
                                    <?php if ((int)$customer['can_delete'] === 1): ?>
                                        <input class="form-check-input" type="checkbox" value="<?= (int)$customer['id'] ?>" data-bulk-delete-checkbox aria-label="Select <?= e($customer['name']) ?> for deletion">
                                    <?php else: ?>
                                        <input class="form-check-input" type="checkbox" data-bulk-delete-checkbox disabled title="Customer has history and cannot be deleted">
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                                <td><div class="customer-table-person"><span class="customer-avatar customer-avatar-<?= abs((int)crc32((string)$customer['name'])) % 5 ?>" aria-hidden="true"><?= e($initials ?: '?') ?></span><strong><?= e($customer['name']) ?></strong></div></td>
                                <td><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$customer['phone'])) ?>"><?= e($customer['phone']) ?></a></td>
                                <td><?= e($customer['email'] ?: '—') ?></td>
                                <td><?= (int)$customer['motorcycle_count'] ?></td>
                                <td><?= e(date('M j, Y', strtotime($customer['created_at']))) ?></td>
                                <td class="table-actions">
                                    <div class="customer-row-actions">
                                        <button class="btn btn-sm btn-outline-secondary customer-details-button" type="button" data-bs-toggle="modal" data-bs-target="#customerDetailsModal" data-name="<?= e($customer['name']) ?>" data-phone="<?= e($customer['phone']) ?>" data-email="<?= e($customer['email'] ?? 'Not provided') ?>" data-address="<?= e($customer['address'] ?? 'Not provided') ?>" data-motorcycles="<?= (int)$customer['motorcycle_count'] ?>">View</button>
                                        <?php if (can_manage()): ?>
                                        <button class="btn btn-sm btn-outline-primary customer-edit-button" type="button" data-bs-toggle="modal" data-bs-target="#editCustomerModal" data-id="<?= (int)$customer['id'] ?>" data-name="<?= e($customer['name']) ?>" data-phone="<?= e($customer['phone']) ?>" data-email="<?= e($customer['email'] ?? '') ?>" data-address="<?= e($customer['address'] ?? '') ?>">Edit</button>
                                        <?php endif; ?>
                                        <?php if (in_array('pos-history', $rolePages, true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=pos-history&amp;customer_id=<?= (int)$customer['id'] ?>">Purchases</a><?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr data-filter-empty<?= $customers ? ' hidden' : '' ?>><td colspan="<?= can_manage() ? '7' : '6' ?>" class="text-center text-muted py-4">No matching customers found.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php endif; ?>
            <section class="card credit-card">
                <div class="card-header"><span class="icon-heading"><i class="bi bi-credit-card" aria-hidden="true"></i>Outstanding credit <span class="customer-count"><?= count($credits) ?></span></span></div>
                <div class="credit-list">
                    <?php foreach ($credits as $credit):
                        $creditNameParts = preg_split('/\s+/', trim((string)$credit['customer'])) ?: [];
                        $creditInitials = strtoupper(count($creditNameParts) > 1
                            ? substr((string)$creditNameParts[0], 0, 1) . substr((string)$creditNameParts[count($creditNameParts) - 1], 0, 1)
                            : substr((string)($creditNameParts[0] ?? ''), 0, 1));
                        $overdue = $credit['due_date'] < date('Y-m-d');
                    ?>
                    <article class="credit-item">
                        <div class="credit-avatar" aria-hidden="true"><?= e($creditInitials ?: '?') ?></div>
                        <div class="credit-person">
                            <strong><?= e($credit['customer']) ?></strong>
                            <span><?= e($credit['receipt_no']) ?></span>
                        </div>
                        <div class="credit-balance">
                            <span>Balance</span>
                            <strong><?= money($credit['balance']) ?></strong>
                        </div>
                        <div class="credit-due <?= $overdue ? 'overdue' : '' ?>">
                            <span><?= $overdue ? 'Overdue' : 'Due date' ?></span>
                            <strong><?= e(date('M j, Y', strtotime($credit['due_date']))) ?></strong>
                        </div>
                        <button class="btn btn-sm btn-outline-primary credit-pay-button" type="button" data-bs-toggle="modal" data-bs-target="#pay<?= (int)$credit['id'] ?>"><i class="bi bi-cash-stack"></i>Receive</button>
                        <div class="modal fade" id="pay<?= (int)$credit['id'] ?>">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                                        <div class="modal-header">
                                            <h5>Receive credit payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="credits"><input type="hidden" name="action" value="credit_payment"><input type="hidden" name="credit_id" value="<?= (int)$credit['id'] ?>"><input type="hidden" name="return_page" value="<?= e($creditReturnPage) ?>">
                                            <p>Outstanding: <strong><?= money($credit['balance']) ?></strong></p><label class="form-label">Amount received</label><input class="form-control" type="number" name="amount" min=".01" max="<?= e($credit['balance']) ?>" step=".01" required>
                                        </div>
                                        <div class="modal-footer"><button class="btn btn-primary">Record payment</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                    <?php if (!$credits): ?><div class="credit-empty"><i class="bi bi-check-circle"></i><span>No open credit balances.</span></div><?php endif; ?>
                </div>
            </section>
        </div>
        <?php if ($page_view === 'customers'): ?>
        <section class="card mb-3">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-bicycle" aria-hidden="true"></i>Linked motorcycles</span>
                <form class="management-filter-bar table-filter-form" data-table-filter-form data-table-filter-target="#motorcycles-table">
                    <div>
                        <label class="visually-hidden" for="motorcycle-table-search">Search motorcycles</label>
                        <input class="form-control" id="motorcycle-table-search" type="search" data-table-filter-search placeholder="Search plate, make, model, or customer">
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table" id="motorcycles-table">
                    <thead>
                        <tr>
                            <th>Plate</th>
                            <th>Make / model</th>
                            <th>Year</th>
                            <th>Customer</th>
                            <th>Service history</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($motorcycles as $m): ?><tr data-filter-row data-filter-text="<?= e(strtolower(($m['plate_no'] ?? '') . ' ' . $m['make'] . ' ' . $m['model'] . ' ' . $m['customer'] . ' ' . ($m['year'] ?? ''))) ?>">
                                <td><?= e($m['plate_no'] ?: 'Not provided') ?></td>
                                <td><?= e($m['make'] . ' ' . $m['model']) ?></td>
                                <td><?= e($m['year'] ?: '—') ?></td>
                                <td><?= e($m['customer']) ?></td>
                                <td><?php if (in_array('jobs', $rolePages, true)): ?><a href="<?= e(BASE_URL) ?>/index.php?page=jobs&amp;motorcycle_id=<?= (int)$m['id'] ?>">View jobs</a><?php endif; ?></td>
                                <td class="table-actions"><?php if (can_manage() && (int)$m['can_delete'] === 1): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Permanently delete this motorcycle? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="module" value="customers"><input type="hidden" name="action" value="motorcycle_delete"><input type="hidden" name="motorcycle_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="return_page" value="customers"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php elseif (can_manage()): ?><span class="mini-muted">History kept</span><?php endif; ?></td>
                            </tr><?php endforeach; ?>
                        <tr data-filter-empty<?= $motorcycles ? ' hidden' : '' ?>><td colspan="6" class="text-center text-muted py-4">No matching motorcycles found.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <div class="modal fade" id="customerModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                        <div class="modal-header">
                            <h5>Add customer &amp; motorcycle</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="customers"><input type="hidden" name="action" value="customer_create"><input type="hidden" name="return_page" value="customers">
                            <div class="col-12"><label class="form-label">Customer name</label><input class="form-control" name="name" required maxlength="120"></div>
                            <div class="col-6"><label class="form-label">Mobile number</label><input class="form-control" name="phone" required minlength="11" maxlength="11" pattern="[0-9]{11}" inputmode="numeric" title="Enter exactly 11 digits"></div>
                            <div class="col-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="190"></div>
                            <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" maxlength="255"></div>
                            <hr class="my-2">
                            <div class="col-6"><label class="form-label">Plate number</label><input class="form-control" name="plate_no" maxlength="30"></div>
                            <div class="col-6"><label class="form-label">Make</label><input class="form-control" name="make" maxlength="80"></div>
                            <div class="col-6"><label class="form-label">Model</label><input class="form-control" name="model" maxlength="100"></div>
                            <div class="col-6"><label class="form-label">Year</label><input class="form-control" type="number" name="year" min="1950" max="<?= date('Y') + 1 ?>"></div>
                        </div>
                        <div class="modal-footer"><button class="btn btn-primary">Save customer</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal fade" id="customerDetailsModal">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5>Customer details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="customer-avatar" id="detailsCustomerAvatar" aria-hidden="true"></div>
                            <div><strong class="d-block" id="detailsCustomerName"></strong><span class="mini-muted" id="detailsCustomerMotorcycles"></span></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6"><small class="text-muted d-block">Phone</small><strong id="detailsCustomerPhone"></strong></div>
                            <div class="col-sm-6"><small class="text-muted d-block">Email</small><strong id="detailsCustomerEmail"></strong></div>
                            <div class="col-12"><small class="text-muted d-block">Address</small><strong id="detailsCustomerAddress"></strong></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button></div>
                </div>
            </div>
        </div>
        <?php if (can_manage()): ?>
        <div class="modal fade" id="editCustomerModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                        <div class="modal-header">
                            <h5>Edit customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="customers"><input type="hidden" name="action" value="customer_update"><input type="hidden" name="return_page" value="customers"><input type="hidden" name="customer_id" id="editCustomerId">
                            <div class="col-12"><label class="form-label">Customer name</label><input class="form-control" name="name" id="editCustomerName" required maxlength="120"></div>
                            <div class="col-6"><label class="form-label">Mobile number</label><input class="form-control" name="phone" id="editCustomerPhone" required minlength="11" maxlength="11" pattern="[0-9]{11}" inputmode="numeric" title="Enter exactly 11 digits"></div>
                            <div class="col-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" id="editCustomerEmail" maxlength="190"></div>
                            <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" id="editCustomerAddress" maxlength="255"></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    <?php break;
}
