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
        $dashboardCanOpenPage = static function (string $targetPage) use ($page_routes, $page_access, $roleKey): bool {
            $route = $page_routes[$targetPage] ?? null;
            return $route !== null
                && in_array($targetPage, $page_access[$roleKey] ?? [], true)
                && can_use($route['module']);
        };
        $goalBranchId = is_owner() ? filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT) : null;
        $dailyGoalUrl = static function (string $targetPage) use ($goalBranchId): string {
            $query = ['page' => $targetPage];
            if ($goalBranchId) {
                $query['branch_id'] = (int)$goalBranchId;
            }
            return BASE_URL . '/index.php?' . http_build_query($query);
        };
        $dailyGoals = [];
        if ($dashboardCanOpenPage('jobs')) {
            $goalActiveJobs = $activeJobs;
            if (($user['role_key'] ?? '') === 'mechanic') {
                [$goalJobScope, $goalJobParams] = branch_scope('branch_id');
                $goalJobParams[] = (int)$user['id'];
                $goalJobStmt = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE status IN ('Pending','In Progress'){$goalJobScope} AND mechanic_id=?");
                $goalJobStmt->execute($goalJobParams);
                $goalActiveJobs = (int)$goalJobStmt->fetchColumn();
            }
            $dailyGoals[] = [
                'title' => 'Active job orders',
                'value' => $goalActiveJobs,
                'note' => $goalActiveJobs > 0 ? 'Pending or in progress' : 'No active work',
                'icon' => 'bi-wrench-adjustable',
                'page' => 'jobs',
            ];
        }
        if ($dashboardCanOpenPage('schedule')) {
            [$goalScheduleScope, $goalScheduleParams] = branch_scope('a.branch_id');
            $goalMechanicScope = '';
            if (($user['role_key'] ?? '') === 'mechanic') {
                $goalMechanicScope = ' AND a.mechanic_id=?';
                $goalScheduleParams[] = (int)$user['id'];
            }
            $goalScheduleStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM appointments a
                 WHERE a.status IN ('Scheduled','Confirmed')
                   AND a.scheduled_at>=CURDATE()
                   AND a.scheduled_at<DATE_ADD(CURDATE(), INTERVAL 1 DAY){$goalScheduleScope}{$goalMechanicScope}"
            );
            $goalScheduleStmt->execute($goalScheduleParams);
            $todayAppointments = (int)$goalScheduleStmt->fetchColumn();
            $dailyGoals[] = [
                'title' => 'Appointments today',
                'value' => $todayAppointments,
                'note' => $todayAppointments > 0 ? 'Scheduled or confirmed' : 'No appointments today',
                'icon' => 'bi-calendar-check',
                'page' => 'schedule',
            ];
        }
        if ($dashboardCanOpenPage('inventory')) {
            $dailyGoals[] = [
                'title' => 'Low-stock items',
                'value' => $lowStock,
                'note' => $lowStock > 0 ? 'At or below reorder level' : 'Stock levels are healthy',
                'icon' => 'bi-box-seam',
                'page' => 'inventory',
            ];
        }
        if ($dashboardCanOpenPage('transfers')) {
            $dailyGoals[] = [
                'title' => 'Pending transfers',
                'value' => $pendingTransfers,
                'note' => $pendingTransfers > 0 ? 'Waiting for review' : 'No pending requests',
                'icon' => 'bi-arrow-left-right',
                'page' => 'transfers',
            ];
        }
        if ($dashboardCanOpenPage('pos')) {
            $dailyGoals[] = [
                'title' => 'Sales today',
                'value' => money($todaySales),
                'note' => 'Completed sales today',
                'icon' => 'bi-cash-stack',
                'page' => 'pos',
            ];
        }
        if ($dashboardCanOpenPage('credits')) {
            $dailyGoals[] = [
                'title' => 'Overdue credits',
                'value' => $overdue,
                'note' => $overdue > 0 ? 'Past their due date' : 'No overdue balances',
                'icon' => 'bi-credit-card-2-front',
                'page' => 'credits',
            ];
        }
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
        $calendarMonthValue = $_GET['calendar_month'] ?? date('Y-m');
        if (!is_string($calendarMonthValue) || !preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $calendarMonthValue)) {
            $calendarMonthValue = date('Y-m');
        }
        $calendarMonthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $calendarMonthValue . '-01');
        if (!$calendarMonthStart || $calendarMonthStart->format('Y-m') !== $calendarMonthValue) {
            $calendarMonthStart = new DateTimeImmutable('first day of this month');
            $calendarMonthValue = $calendarMonthStart->format('Y-m');
        }
        $calendarNextMonth = $calendarMonthStart->modify('+1 month');
        $calendarToday = new DateTimeImmutable('today');
        $calendarSelectedDate = $calendarMonthValue === $calendarToday->format('Y-m')
            ? $calendarToday
            : $calendarMonthStart;
        $calendarSelectedValue = $_GET['calendar_day'] ?? '';
        if (is_string($calendarSelectedValue) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $calendarSelectedValue)) {
            $requestedCalendarDate = DateTimeImmutable::createFromFormat('!Y-m-d', $calendarSelectedValue);
            if (
                $requestedCalendarDate
                && $requestedCalendarDate->format('Y-m-d') === $calendarSelectedValue
                && $requestedCalendarDate->format('Y-m') === $calendarMonthValue
            ) {
                $calendarSelectedDate = $requestedCalendarDate;
            }
        }
        $calendarBranchId = is_owner() ? filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT) : null;
        $calendarLink = static function (string $month, ?string $day = null) use ($calendarBranchId): string {
            $query = ['page' => 'dashboard', 'calendar_month' => $month];
            if ($day !== null) {
                $query['calendar_day'] = $day;
            }
            if ($calendarBranchId) {
                $query['branch_id'] = (int)$calendarBranchId;
            }
            return BASE_URL . '/index.php?' . http_build_query($query);
        };
        $calendarAppointmentCounts = [];
        $calendarSelectedAppointments = [];
        $calendarCanShowAppointments = can_use('schedule');
        if ($calendarCanShowAppointments) {
            [$calendarScope, $calendarParams] = branch_scope('a.branch_id');
            $calendarMechanicScope = '';
            if (($user['role_key'] ?? '') === 'mechanic') {
                $calendarMechanicScope = ' AND a.mechanic_id=?';
                $calendarParams[] = (int)$user['id'];
            }
            $calendarCountsStmt = $pdo->prepare(
                "SELECT DATE(a.scheduled_at) appointment_day,COUNT(*) appointment_count
                 FROM appointments a
                 WHERE a.scheduled_at>=? AND a.scheduled_at<?
                   AND a.status IN ('Scheduled','Confirmed'){$calendarScope}{$calendarMechanicScope}
                 GROUP BY DATE(a.scheduled_at)"
            );
            $calendarCountsStmt->execute(array_merge(
                [$calendarMonthStart->format('Y-m-d 00:00:00'), $calendarNextMonth->format('Y-m-d 00:00:00')],
                $calendarParams
            ));
            foreach ($calendarCountsStmt->fetchAll() as $appointmentCountRow) {
                $calendarAppointmentCounts[$appointmentCountRow['appointment_day']] = (int)$appointmentCountRow['appointment_count'];
            }

            $calendarSelectedEnd = $calendarSelectedDate->modify('+1 day');
            $calendarAppointmentsStmt = $pdo->prepare(
                "SELECT a.scheduled_at,c.name customer,m.make,m.model
                 FROM appointments a
                 JOIN customers c ON c.id=a.customer_id
                 JOIN motorcycles m ON m.id=a.motorcycle_id
                 WHERE a.scheduled_at>=? AND a.scheduled_at<?
                   AND a.status IN ('Scheduled','Confirmed'){$calendarScope}{$calendarMechanicScope}
                 ORDER BY a.scheduled_at LIMIT 3"
            );
            $calendarAppointmentsStmt->execute(array_merge(
                [$calendarSelectedDate->format('Y-m-d 00:00:00'), $calendarSelectedEnd->format('Y-m-d 00:00:00')],
                $calendarParams
            ));
            $calendarSelectedAppointments = $calendarAppointmentsStmt->fetchAll();
        }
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
        <h2 class="section-title">Dashboard overview</h2>
        <section class="dashboard-goals-card mb-4" aria-labelledby="dashboard-goals-title">
            <div class="dashboard-goals-main">
                <div class="dashboard-goals-copy">
                    <span class="dashboard-goals-kicker"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> DAILY SHOP FOCUS</span>
                    <h2 id="dashboard-goals-title">Daily shop goals</h2>
                    <p>Today’s priorities, based on live shop activity.</p>
                    <?php if ($dailyGoals): ?>
                        <a class="dashboard-goals-cta" href="<?= e($dailyGoalUrl($dailyGoals[0]['page'])) ?>">
                            Open <?= e($dailyGoals[0]['title']) ?><i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="dashboard-goals-art" aria-hidden="true">
                    <i class="bi bi-gear-wide-connected"></i>
                    <span><i class="bi bi-check-lg"></i></span>
                </div>
            </div>
            <?php if ($dailyGoals): ?>
                <div class="dashboard-goals-stats">
                    <?php foreach ($dailyGoals as $goal): ?>
                        <a class="dashboard-goal-item" href="<?= e($dailyGoalUrl($goal['page'])) ?>">
                            <span class="dashboard-goal-icon"><i class="bi <?= e($goal['icon']) ?>" aria-hidden="true"></i></span>
                            <span class="dashboard-goal-copy">
                                <span class="dashboard-goal-title"><?= e($goal['title']) ?></span>
                                <span class="dashboard-goal-note"><?= e($goal['note']) ?></span>
                            </span>
                            <strong class="dashboard-goal-value"><?= e($goal['value']) ?></strong>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="dashboard-goals-empty">No operational goals are available for this account.</p>
            <?php endif; ?>
        </section>
        <h2 class="section-title">Operational snapshot</h2>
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
        <h2 class="section-title">Sales &amp; shop activity</h2>
        <div class="row g-3 mb-4">
            <div class="col-xl-5">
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
            <div class="col-xl-4">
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
            <div class="col-xl-3">
                <section class="card dashboard-calendar-card h-100" aria-label="Shop appointment calendar">
                    <div class="card-header"><span class="icon-heading"><i class="bi bi-calendar3" aria-hidden="true"></i>Shop calendar</span></div>
                    <div class="card-body">
                        <div class="dashboard-calendar-month">
                            <a class="dashboard-calendar-nav" href="<?= e($calendarLink($calendarMonthStart->modify('-1 month')->format('Y-m'))) ?>" aria-label="Previous month"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                            <strong><?= e($calendarMonthStart->format('F Y')) ?></strong>
                            <a class="dashboard-calendar-nav" href="<?= e($calendarLink($calendarNextMonth->format('Y-m'))) ?>" aria-label="Next month"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                        </div>
                        <div class="dashboard-calendar-grid dashboard-calendar-weekdays" aria-hidden="true">
                            <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?><span><?= e($weekday) ?></span><?php endforeach; ?>
                        </div>
                        <div class="dashboard-calendar-grid dashboard-calendar-days" aria-label="<?= e($calendarMonthStart->format('F Y')) ?>">
                            <?php for ($blankDay = 1; $blankDay < (int)$calendarMonthStart->format('N'); $blankDay++): ?><span class="dashboard-calendar-blank" aria-hidden="true"></span><?php endfor; ?>
                            <?php for ($dayNumber = 1; $dayNumber <= (int)$calendarMonthStart->format('t'); $dayNumber++):
                                $calendarDate = $calendarMonthStart->setDate(
                                    (int)$calendarMonthStart->format('Y'),
                                    (int)$calendarMonthStart->format('n'),
                                    $dayNumber
                                );
                                $calendarDateValue = $calendarDate->format('Y-m-d');
                                $appointmentCount = $calendarAppointmentCounts[$calendarDateValue] ?? 0;
                                $dayClasses = ['dashboard-calendar-day'];
                                if ($calendarDateValue === $calendarSelectedDate->format('Y-m-d')) $dayClasses[] = 'is-selected';
                                if ($calendarDateValue === $calendarToday->format('Y-m-d')) $dayClasses[] = 'is-today';
                                if ($appointmentCount > 0) $dayClasses[] = 'has-appointments';
                                $dayLabel = $calendarDate->format('F j, Y');
                                if ($appointmentCount > 0) $dayLabel .= ', ' . $appointmentCount . ' appointment' . ($appointmentCount === 1 ? '' : 's');
                            ?>
                                <a class="<?= e(implode(' ', $dayClasses)) ?>" href="<?= e($calendarLink($calendarMonthValue, $calendarDateValue)) ?>" aria-label="<?= e($dayLabel) ?>" <?= $calendarDateValue === $calendarSelectedDate->format('Y-m-d') ? 'aria-current="date"' : '' ?>>
                                    <span><?= $dayNumber ?></span><?php if ($appointmentCount > 0): ?><i aria-hidden="true"></i><?php endif; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                        <div class="dashboard-calendar-agenda">
                            <div class="dashboard-calendar-agenda-heading">
                                <strong><?= e($calendarSelectedDate->format('D, M j')) ?></strong>
                                <?php if ($calendarCanShowAppointments): ?><span><?= count($calendarSelectedAppointments) ?> shown</span><?php endif; ?>
                            </div>
                            <?php if (!$calendarCanShowAppointments): ?>
                                <p class="dashboard-calendar-empty">Appointment details are limited to managers and mechanics.</p>
                            <?php elseif (!$calendarSelectedAppointments): ?>
                                <p class="dashboard-calendar-empty">No appointments scheduled.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($calendarSelectedAppointments as $appointment): ?>
                                        <li><time><?= e(date('g:i A', strtotime($appointment['scheduled_at']))) ?></time><span><strong><?= e($appointment['customer']) ?></strong><small><?= e($appointment['make'] . ' ' . $appointment['model']) ?></small></span></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (($calendarAppointmentCounts[$calendarSelectedDate->format('Y-m-d')] ?? 0) > count($calendarSelectedAppointments)): ?><small class="dashboard-calendar-more">More appointments on this day</small><?php endif; ?>
                            <?php endif; ?>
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
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No completed sales yet.</td>
                                    </tr>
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
                                    <tr>
                                        <td colspan="<?= is_owner() ? 4 : 3 ?>" class="text-center text-muted py-4">No low-stock parts to show.</td>
                                    </tr>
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
