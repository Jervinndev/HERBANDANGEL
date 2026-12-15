<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the reports page; access is checked by the index router (roles permitted to access reports).
switch ($page_view) {
    case 'reports':
        [$scope, $params] = branch_scope('t.branch_id');
        $summary = $pdo->prepare("SELECT
            COALESCE(SUM(CASE WHEN DATE(t.created_at)=CURDATE() THEN t.total ELSE 0 END),0) today,
            COALESCE(SUM(CASE WHEN t.created_at>=DATE_SUB(CURDATE(),INTERVAL WEEKDAY(CURDATE()) DAY) THEN t.total ELSE 0 END),0) week,
            COALESCE(SUM(CASE WHEN YEAR(t.created_at)=YEAR(CURDATE()) AND MONTH(t.created_at)=MONTH(CURDATE()) THEN t.total ELSE 0 END),0) month
            FROM transactions t WHERE t.status='Completed'{$scope}");
        $summary->execute($params);
        $salesSummary = $summary->fetch();
        $totals = $pdo->prepare("SELECT DATE(t.created_at) day,COUNT(*) orders,SUM(t.total) sales FROM transactions t WHERE t.status='Completed' AND t.created_at>=DATE_SUB(CURDATE(),INTERVAL 30 DAY){$scope} GROUP BY DATE(t.created_at) ORDER BY day DESC");
        $totals->execute($params);
        $daily = $totals->fetchAll();
        $stock = $pdo->prepare("SELECT b.name branch,p.sku,p.name,p.category,bi.quantity,p.reorder_level,p.unit_cost,p.selling_price FROM branch_inventory bi JOIN branches b ON b.id=bi.branch_id JOIN parts p ON p.id=bi.part_id WHERE 1=1" . (is_owner() && !empty($_GET['branch_id']) ? ' AND bi.branch_id=?' : (!is_owner() ? ' AND bi.branch_id=?' : '')) . ' ORDER BY b.name,p.name');
        $stockParams = (is_owner() && !empty($_GET['branch_id'])) ? [(int)$_GET['branch_id']] : (!is_owner() ? [(int)$user['branch_id']] : []);
        $stock->execute($stockParams);
        $stockRows = $stock->fetchAll();
        page_heading('Reports', 'Review branch performance, inventory levels, and repair workload. Export as Excel CSV or print to PDF.');
        branch_filter($pdo);
    ?>    <div class="row g-3 mb-3"><?php foreach ([['Today', money($salesSummary['today']), 'bi-calendar-day'], ['This week', money($salesSummary['week']), 'bi-calendar-week'], ['This month', money($salesSummary['month']), 'bi-calendar-month']] as [$label, $value, $icon]): ?><div class="col-md-4"><section class="card metric-card"><span class="metric-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span><div class="metric-label"><?= e($label) ?> sales</div><div class="metric-value"><?= e($value) ?></div></section></div><?php endforeach; ?></div>
    <div class="row g-3 mb-3"><?php foreach (['sales' => ['Sales by day', 'bi-graph-up-arrow'], 'stock' => ['Stock report', 'bi-box-seam'], 'jobs' => ['Job order report', 'bi-wrench-adjustable']] as $key => [$label, $icon]): ?><div class="col-md-4">
                    <section class="card">
                        <div class="card-body">
                        <div class="section-title icon-heading"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><?= e($label) ?></div>
                            <p class="mini-muted">Includes your permitted branch scope.</p><a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?report=export&amp;type=<?= e($key) ?><?= !empty($_GET['branch_id']) ? '&branch_id=' . (int)$_GET['branch_id'] : '' ?>">Download Excel CSV</a> <a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= e(BASE_URL) ?>/index.php?report=pdf&amp;type=<?= e($key) ?><?= !empty($_GET['branch_id']) ? '&branch_id=' . (int)$_GET['branch_id'] : '' ?>">Print / PDF</a>
                        </div>
                    </section>
                </div><?php endforeach; ?></div>
        <div class="row g-3">
            <div class="col-xl-6">
                <section class="card">
                    <div class="card-header"><span class="icon-heading"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i>Sales · last 30 days</span></div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transactions</th>
                                    <th>Sales</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach ($daily as $d): ?><tr>
                                        <td><?= e(date('M j, Y', strtotime($d['day']))) ?></td>
                                        <td><?= (int)$d['orders'] ?></td>
                                        <td><?= money($d['sales']) ?></td>
                                    </tr><?php endforeach;
                                        if (!$daily): ?><tr>
                                        <td colspan="3" class="text-center text-muted py-4">No sales data in this period.</td>
                                    </tr><?php endif; ?></tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-xl-6">
                <section class="card">
                    <div class="card-header"><span class="icon-heading"><i class="bi bi-boxes" aria-hidden="true"></i>Inventory snapshot</span></div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Branch</th>
                                    <th>SKU / part</th>
                                    <th>Qty</th>
                                    <th>Stock value</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach (array_slice($stockRows, 0, 50) as $s): ?><tr>
                                        <td><?= e($s['branch']) ?></td>
                                        <td><?= e($s['sku'] . ' · ' . $s['name']) ?></td>
                                        <td><?= (int)$s['quantity'] ?><?php if ((int)$s['quantity'] <= (int)$s['reorder_level']): ?> <span class="badge badge-soft-amber">Low</span><?php endif; ?></td>
                                        <td><?= money((int)$s['quantity'] * (float)$s['unit_cost']) ?></td>
                                    </tr><?php endforeach; ?></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    <?php break;
}
