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
            $page_view === 'customers' ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal">＋ Add customer</button>' : ''
        );
    ?>
        <div class="row g-3 mb-3">
            <?php if ($page_view === 'customers'): ?>
            <div class="col-xl-7">
                <section class="card h-100">
                    <div class="card-header"><span class="icon-heading"><i class="bi bi-people" aria-hidden="true"></i>Customer directory</span></div>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Motorcycles</th>
                                    <th>Added</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?><tr>
                                        <td><strong><?= e($customer['name']) ?></strong><small class="d-block"><?php if (in_array('pos-history', $rolePages, true)): ?><a href="<?= e(BASE_URL) ?>/index.php?page=pos-history&amp;customer_id=<?= (int)$customer['id'] ?>">Purchase history</a><?php endif; ?><?php if (in_array('jobs', $rolePages, true)): ?><?= in_array('pos-history', $rolePages, true) ? ' · ' : '' ?><a href="<?= e(BASE_URL) ?>/index.php?page=jobs&amp;customer_id=<?= (int)$customer['id'] ?>">Service history</a><?php endif; ?></small></td>
                                        <td><?= e($customer['phone']) ?></td>
                                        <td><?= e($customer['email'] ?? '—') ?></td>
                                        <td><?= (int)$customer['motorcycle_count'] ?></td>
                                        <td><?= e(date('M j, Y', strtotime($customer['created_at']))) ?></td>
                                        <td class="table-actions"><?php if (can_manage() && (int)$customer['can_delete'] === 1): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Permanently delete this unused customer and their unlinked motorcycles? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="module" value="customers"><input type="hidden" name="action" value="customer_delete"><input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>"><input type="hidden" name="return_page" value="customers"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php elseif (can_manage()): ?><span class="mini-muted">History kept</span><?php endif; ?></td>
                                    </tr><?php endforeach;
                                        if (!$customers): ?><tr>
                                        <td colspan="6">
                                            <div class="empty-state">No customers yet.</div>
                                        </td>
                                    </tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>
            <div class="<?= $page_view === 'credits' ? 'col-12' : 'col-xl-5' ?>">
                <section class="card h-100">
                    <div class="card-header"><span class="icon-heading"><i class="bi bi-credit-card" aria-hidden="true"></i>Outstanding customer credit</span></div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Customer / receipt</th>
                                    <th>Balance</th>
                                    <th>Due</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($credits as $credit): ?><tr>
                                        <td><?= e($credit['customer']) ?><small class="d-block text-muted"><?= e($credit['receipt_no']) ?></small></td>
                                        <td class="fw-semibold"><?= money($credit['balance']) ?></td>
                                        <td class="<?= $credit['due_date'] < date('Y-m-d') ? 'text-danger fw-semibold' : '' ?>"><?= e($credit['due_date']) ?></td>
                                        <td><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#pay<?= (int)$credit['id'] ?>">Receive</button>
                                            <div class="modal fade" id="pay<?= (int)$credit['id'] ?>">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                                                            <div class="modal-header">
                                                                <h5>Receive credit payment</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body"><?= csrf_field() ?><input type="hidden" name="module" value="credits"><input type="hidden" name="action" value="credit_payment"><input type="hidden" name="credit_id" value="<?= (int)$credit['id'] ?>"><input type="hidden" name="return_page" value="<?= e($creditReturnPage) ?>">
                                                                <p>Outstanding: <strong><?= money($credit['balance']) ?></strong></p><label class="form-label">Amount received</label><input class="form-control" type="number" name="amount" min=".01" max="<?= e($credit['balance']) ?>" step=".01" required>
                                                            </div>
                                                            <div class="modal-footer"><button class="btn btn-primary">Record payment</button></div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr><?php endforeach;
                                        if (!$credits): ?><tr>
                                        <td colspan="4" class="text-center text-muted py-4">No open credit balances.</td>
                                    </tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
        <?php if ($page_view === 'customers'): ?>
        <section class="card mb-3">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-bicycle" aria-hidden="true"></i>Linked motorcycles</span></div>
            <div class="table-responsive">
                <table class="table">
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
                    <tbody><?php foreach ($motorcycles as $m): ?><tr>
                                <td><?= e($m['plate_no'] ?: 'Not provided') ?></td>
                                <td><?= e($m['make'] . ' ' . $m['model']) ?></td>
                                <td><?= e($m['year'] ?: '—') ?></td>
                                <td><?= e($m['customer']) ?></td>
                                <td><?php if (in_array('jobs', $rolePages, true)): ?><a href="<?= e(BASE_URL) ?>/index.php?page=jobs&amp;motorcycle_id=<?= (int)$m['id'] ?>">View jobs</a><?php endif; ?></td>
                                <td class="table-actions"><?php if (can_manage() && (int)$m['can_delete'] === 1): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Permanently delete this motorcycle? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="module" value="customers"><input type="hidden" name="action" value="motorcycle_delete"><input type="hidden" name="motorcycle_id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="return_page" value="customers"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php elseif (can_manage()): ?><span class="mini-muted">History kept</span><?php endif; ?></td>
                            </tr><?php endforeach; ?></tbody>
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
                            <div class="col-6"><label class="form-label">Phone</label><input class="form-control" name="phone" required maxlength="40"></div>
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
        <?php endif; ?>
    <?php break;
}
