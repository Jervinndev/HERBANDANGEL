<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the dashboard page; access is checked by the index router (all signed-in roles with dashboard access).
switch ($page_view) {
    case 'dashboard':
        [$scope, $params] = branch_scope('branch_id');
        $salesStmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transactions WHERE status = 'Completed' AND DATE(created_at)=CURDATE(){$scope}");
        $salesStmt->execute($params);
        $todaySales = (float)$salesStmt->fetchColumn();
        $lowStmt = $pdo->prepare("SELECT COUNT(*) FROM branch_inventory bi JOIN parts p ON p.id=bi.part_id WHERE bi.quantity<=p.reorder_level{$scope}");
        $lowStmt->execute($params);
        $lowStock = (int)$lowStmt->fetchColumn();
        $transferStmt = is_owner()
            ? $pdo->query("SELECT COUNT(*) FROM stock_transfers WHERE status='Pending'")
            : $pdo->prepare("SELECT COUNT(*) FROM stock_transfers WHERE status='Pending' AND (from_branch_id=? OR to_branch_id=?)");
        if (!is_owner()) $transferStmt->execute([(int)$user['branch_id'], (int)$user['branch_id']]);
        $pendingTransfers = (int)$transferStmt->fetchColumn();
        $jobStmt = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE status IN ('Pending','In Progress'){$scope}");
        $jobStmt->execute($params);
        $activeJobs = (int)$jobStmt->fetchColumn();
        $creditScope = is_owner() ? '' : ' AND c.customer_id IN (SELECT customer_id FROM transactions WHERE branch_id = ?)';
        $creditStmt = $pdo->prepare("SELECT COUNT(*) FROM credits c WHERE c.balance > 0 AND c.due_date < CURDATE(){$creditScope}");
        $creditStmt->execute(is_owner() ? [] : [(int)$user['branch_id']]);
        $overdue = (int)$creditStmt->fetchColumn();
        $salesChartStmt = $pdo->prepare("SELECT DATE(created_at) day, SUM(total) total FROM transactions WHERE status='Completed' AND created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY){$scope} GROUP BY DATE(created_at) ORDER BY day");
        $salesChartStmt->execute($params);
        $salesRows = $salesChartStmt->fetchAll();
        $salesMap = [];
        foreach ($salesRows as $row) $salesMap[$row['day']] = (float)$row['total'];
        $chartLabels = [];
        $chartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $chartLabels[] = date('D', strtotime($day));
            $chartValues[] = $salesMap[$day] ?? 0;
        }
        $topsStmt = $pdo->prepare("SELECT p.name, SUM(td.quantity) qty FROM transaction_details td JOIN transactions t ON t.id=td.transaction_id JOIN parts p ON p.id=td.part_id WHERE t.status='Completed' AND t.created_at>=DATE_SUB(CURDATE(), INTERVAL 30 DAY)" . (is_owner() && !empty($_GET['branch_id']) ? ' AND t.branch_id=?' : (!is_owner() ? ' AND t.branch_id=?' : '')) . ' GROUP BY p.id ORDER BY qty DESC LIMIT 5');
        $topsParams = (is_owner() && !empty($_GET['branch_id'])) ? [(int)$_GET['branch_id']] : (!is_owner() ? [(int)$user['branch_id']] : []);
        $topsStmt->execute($topsParams);
        $tops = $topsStmt->fetchAll();
        [$recentSalesScope, $recentSalesParams] = branch_scope('t.branch_id');
        $recentSalesStmt = $pdo->prepare("SELECT t.receipt_no,t.created_at,t.total,c.name customer FROM transactions t LEFT JOIN customers c ON c.id=t.customer_id WHERE t.status='Completed'{$recentSalesScope} ORDER BY t.created_at DESC LIMIT 5");
        $recentSalesStmt->execute($recentSalesParams);
        $recentSales = $recentSalesStmt->fetchAll();
        [$lowStockTableScope, $lowStockTableParams] = branch_scope('bi.branch_id');
        $lowStockTableStmt = $pdo->prepare("SELECT p.name,p.sku,bi.quantity,p.reorder_level,b.name branch_name FROM branch_inventory bi JOIN parts p ON p.id=bi.part_id JOIN branches b ON b.id=bi.branch_id WHERE p.is_active=1 AND bi.quantity<=p.reorder_level{$lowStockTableScope} ORDER BY bi.quantity ASC,p.name LIMIT 5");
        $lowStockTableStmt->execute($lowStockTableParams);
        $lowStockParts = $lowStockTableStmt->fetchAll();
        page_heading('Good ' . (date('G') < 12 ? 'morning' : (date('G') < 18 ? 'afternoon' : 'evening')) . ', ' . $user['name'], 'Here is what is happening across your shop today.');
        branch_filter($pdo);
?>
        <div class="row g-3 mb-4">
            <?php foreach ([['Today’s sales', money($todaySales), 'Completed sales today', 'bi-cash-stack', 'metric-card-today-sales'], ['Low-stock items', $lowStock, 'At or below reorder level', 'bi-exclamation-triangle', ''], ['Pending transfers', $pendingTransfers, 'Awaiting review', 'bi-arrow-left-right', ''], ['Active job orders', $activeJobs, 'Pending or in progress', 'bi-wrench-adjustable', ''], ['Overdue credits', $overdue, 'Past their due date', 'bi-credit-card-2-front', '']] as [$label, $value, $note, $icon, $cardClass]): ?>
                <div class="col-6 col-xl">
                    <div class="card metric-card <?= e($cardClass) ?>"><span class="metric-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span>
                        <div class="metric-label"><?= e($label) ?></div>
                        <div class="metric-value"><?= e($value) ?></div>
                        <div class="metric-note"><?= e($note) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-xl-7">
                <section class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center"><span class="icon-heading"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i>Sales overview</span><span class="mini-muted">Last 7 days</span></div>
                    <div class="card-body">
                        <div class="dashboard-chart-wrap" data-dashboard-chart="sales"
                            data-labels="<?= e(json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                            data-values="<?= e(json_encode($chartValues, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                            <canvas id="sales-chart"></canvas>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-xl-5">
                <section class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center"><span class="icon-heading"><i class="bi bi-box-seam" aria-hidden="true"></i>Top-selling parts</span><span class="mini-muted">Last 30 days</span></div>
                    <div class="card-body">
                        <div class="dashboard-chart-wrap" data-dashboard-chart="parts"
                            data-labels="<?= e(json_encode(array_column($tops, 'name'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                            data-values="<?= e(json_encode(array_map('intval', array_column($tops, 'qty')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                            <canvas id="parts-chart"></canvas>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-xl-6">
                <section class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center"><span class="icon-heading"><i class="bi bi-receipt" aria-hidden="true"></i>Recent sales</span><span class="mini-muted">Latest 5 completed</span></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Receipt</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentSales as $sale): ?>
                                    <tr>
                                        <td><?= e($sale['receipt_no']) ?></td>
                                        <td><?= e(date('M j, g:i A', strtotime($sale['created_at']))) ?></td>
                                        <td><?= e($sale['customer'] ?? 'Walk-in') ?></td>
                                        <td class="text-end"><?= money($sale['total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$recentSales): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No completed sales yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-xl-6">
                <section class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center"><span class="icon-heading"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>Low-stock parts</span><span class="mini-muted">At or below reorder level</span></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <?php if (is_owner()): ?><th>Branch</th><?php endif; ?>
                                    <th>Part</th>
                                    <th class="text-end">In stock</th>
                                    <th class="text-end">Reorder at</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockParts as $part): ?>
                                    <tr>
                                        <?php if (is_owner()): ?><td><?= e($part['branch_name']) ?></td><?php endif; ?>
                                        <td><strong><?= e($part['name']) ?></strong><small class="d-block text-muted"><?= e($part['sku']) ?></small></td>
                                        <td class="text-end"><?= (int)$part['quantity'] ?></td>
                                        <td class="text-end"><?= (int)$part['reorder_level'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$lowStockParts): ?>
                                    <tr><td colspan="<?= is_owner() ? 4 : 3 ?>" class="text-center text-muted py-4">No low-stock parts to show.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    <?php
        break;
}
