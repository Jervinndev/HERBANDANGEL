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
        page_heading('Good ' . (date('G') < 12 ? 'morning' : (date('G') < 18 ? 'afternoon' : 'evening')) . ', ' . $user['name'], 'Here is what is happening across your shop today.');
        branch_filter($pdo);
?>
        <div class="row g-3 mb-4">
            <?php foreach ([['Today’s sales', money($todaySales), 'Completed sales today', '₱'], ['Low-stock items', $lowStock, 'At or below reorder level', '▦'], ['Pending transfers', $pendingTransfers, 'Awaiting review', '⇄'], ['Active job orders', $activeJobs, 'Pending or in progress', '⚙'], ['Overdue credits', $overdue, 'Past their due date', '!']] as [$label, $value, $note, $icon]): ?>
                <div class="col-6 col-xl">
                    <div class="card metric-card"><span class="metric-icon"><?= e($icon) ?></span>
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
                    <div class="card-header d-flex justify-content-between align-items-center">Sales overview <span class="mini-muted">Last 7 days</span></div>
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
                    <div class="card-header d-flex justify-content-between align-items-center">Top-selling parts <span class="mini-muted">Last 30 days</span></div>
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
    <?php
        break;
}
