<?php
declare(strict_types=1);

// Shared formatting and page-heading output helpers.
function money(mixed $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function page_heading(string $heading, string $description, string $action = ''): void
{
    global $pdo;
    $alerts = page_heading_alerts($pdo);
    $alertCount = count($alerts);

    echo '<div class="page-heading"><div><h1>' . e($heading) . '</h1><p>' . e($description) . '</p></div>';
    echo '<div class="page-heading-actions">' . $action . '<div class="page-heading-tools">';
    echo '<div class="dropdown page-heading-notifications">';
    echo '<button class="page-heading-tool notification-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">';
    echo '<i class="bi bi-bell" aria-hidden="true"></i>';
    if ($alertCount > 0) {
        echo '<span class="notification-count">' . $alertCount . '</span>';
    }
    echo '</button><div class="dropdown-menu dropdown-menu-end notification-menu">';
    echo '<div class="notification-menu-heading"><strong>Notifications</strong><span>' . $alertCount . ' active</span></div>';
    if (!$alerts) {
        echo '<div class="notification-empty"><i class="bi bi-check-circle" aria-hidden="true"></i><span>You are all caught up.</span></div>';
    } else {
        foreach ($alerts as $alert) {
            $url = BASE_URL . '/index.php?page=' . rawurlencode($alert['page']);
            echo '<a class="notification-item" href="' . e($url) . '">';
            echo '<span class="notification-icon"><i class="bi ' . e($alert['icon']) . '" aria-hidden="true"></i></span>';
            echo '<span><strong>' . e($alert['title']) . '</strong><small>' . e($alert['message']) . '</small></span>';
            echo '<i class="bi bi-chevron-right notification-chevron" aria-hidden="true"></i></a>';
        }
    }
    echo '</div></div>';

    if (can_manage()) {
        $settingsUrl = BASE_URL . '/index.php?page=settings';
        echo '<a class="page-heading-tool" href="' . e($settingsUrl) . '" aria-label="Settings and access controls" title="Settings">';
        echo '<i class="bi bi-gear" aria-hidden="true"></i></a>';
    } else {
        echo '<button class="page-heading-tool" type="button" data-bs-toggle="modal" data-bs-target="#settingsPermissionModal" aria-label="Settings are private" title="Settings">';
        echo '<i class="bi bi-gear" aria-hidden="true"></i></button>';
    }
    echo '</div></div></div>';

    if (!can_manage()) {
        echo '<div class="modal fade" id="settingsPermissionModal" tabindex="-1" aria-labelledby="settingsPermissionModalLabel" aria-hidden="true">';
        echo '<div class="modal-dialog modal-dialog-centered settings-permission-dialog"><div class="modal-content settings-permission-modal">';
        echo '<div class="modal-header border-0 pb-0"><button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button></div>';
        echo '<div class="modal-body text-center pt-0"><span class="private-settings-icon"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>';
        echo '<h2 class="h5 mt-3" id="settingsPermissionModalLabel">Private settings</h2>';
        echo '<p class="text-muted mb-0">You need permission to open access controls. Please ask an Admin or Super Admin.</p></div>';
        echo '<div class="modal-footer border-0 justify-content-center pt-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Got it</button></div>';
        echo '</div></div></div>';
    }
}

function page_heading_alerts(PDO $pdo): array
{
    $role = (string)(current_user()['role_key'] ?? '');
    $alerts = [];

    $stockPage = can_manage() && can_use('inventory')
        ? 'inventory'
        : (can_use('pos') ? 'pos' : '');
    if ($role !== 'mechanic' && $stockPage !== '') {
        [$scope, $params] = branch_scope('bi.branch_id');
        $lowStockStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM branch_inventory bi
             JOIN parts p ON p.id=bi.part_id
             WHERE p.is_active=1 AND bi.quantity<=p.reorder_level{$scope}"
        );
        $lowStockStmt->execute($params);
        $lowStock = (int)$lowStockStmt->fetchColumn();
        if ($lowStock > 0) {
            $alerts[] = [
                'title' => 'Low stock',
                'message' => $lowStock . ' branch stock record' . ($lowStock === 1 ? ' is' : 's are') . ' at or below reorder level.',
                'icon' => 'bi-box-seam',
                'page' => $stockPage,
            ];
        }
    }

    if (in_array($role, ['super_admin', 'admin', 'cashier'], true) && can_use('customers')) {
        [$scope, $params] = branch_scope('t.branch_id');
        $overdueStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM credits c
             JOIN transactions t ON t.id=c.transaction_id
             WHERE c.balance>0 AND c.due_date<CURDATE() AND t.status='Completed'{$scope}"
        );
        $overdueStmt->execute($params);
        $overdueCredits = (int)$overdueStmt->fetchColumn();
        if ($overdueCredits > 0) {
            $alerts[] = [
                'title' => 'Overdue credits',
                'message' => $overdueCredits . ' customer credit balance' . ($overdueCredits === 1 ? ' needs' : 's need') . ' follow-up.',
                'icon' => 'bi-credit-card-2-front',
                'page' => $role === 'cashier' ? 'credits' : 'customers',
            ];
        }
    }

    if (in_array($role, ['super_admin', 'admin'], true) && can_use('transfers')) {
        $transferWhere = "WHERE status='Pending'";
        $transferParams = [];
        if (is_owner()) {
            $selectedBranch = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
            if ($selectedBranch) {
                $transferWhere .= ' AND (from_branch_id=? OR to_branch_id=?)';
                $transferParams = [$selectedBranch, $selectedBranch];
            }
        } else {
            $branchId = (int)(current_user()['branch_id'] ?? 0);
            $transferWhere .= ' AND (from_branch_id=? OR to_branch_id=?)';
            $transferParams = [$branchId, $branchId];
        }
        $transferStmt = $pdo->prepare("SELECT COUNT(*) FROM stock_transfers {$transferWhere}");
        $transferStmt->execute($transferParams);
        $pendingTransfers = (int)$transferStmt->fetchColumn();
        if ($pendingTransfers > 0) {
            $alerts[] = [
                'title' => 'Pending transfers',
                'message' => $pendingTransfers . ' stock transfer' . ($pendingTransfers === 1 ? ' is' : 's are') . ' waiting for review.',
                'icon' => 'bi-arrow-left-right',
                'page' => 'transfers',
            ];
        }
    }

    if (in_array($role, ['super_admin', 'admin'], true) && can_use('jobs')) {
        [$scope, $params] = branch_scope('branch_id');
        $jobsStmt = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE status IN ('Pending','In Progress'){$scope}");
        $jobsStmt->execute($params);
        $activeJobs = (int)$jobsStmt->fetchColumn();
        if ($activeJobs > 0) {
            $alerts[] = [
                'title' => 'Active job orders',
                'message' => $activeJobs . ' job order' . ($activeJobs === 1 ? ' needs' : 's need') . ' attention.',
                'icon' => 'bi-wrench-adjustable',
                'page' => 'jobs',
            ];
        }
    } elseif ($role === 'mechanic' && can_use('jobs')) {
        $jobsStmt = $pdo->prepare("SELECT COUNT(*) FROM job_orders WHERE mechanic_id=? AND status IN ('Pending','In Progress')");
        $jobsStmt->execute([(int)(current_user()['id'] ?? 0)]);
        $activeJobs = (int)$jobsStmt->fetchColumn();
        if ($activeJobs > 0) {
            $alerts[] = [
                'title' => 'My active jobs',
                'message' => $activeJobs . ' assigned job order' . ($activeJobs === 1 ? ' needs' : 's need') . ' attention.',
                'icon' => 'bi-wrench-adjustable',
                'page' => 'jobs',
            ];
        }
    }

    if (in_array($role, ['super_admin', 'admin', 'mechanic'], true) && can_use('schedule')) {
        $appointmentWhere = "WHERE status IN ('Scheduled','Confirmed') AND scheduled_at>=NOW() AND scheduled_at<DATE_ADD(NOW(), INTERVAL 1 DAY)";
        $appointmentParams = [];
        if ($role === 'mechanic') {
            $appointmentWhere .= ' AND mechanic_id=?';
            $appointmentParams[] = (int)(current_user()['id'] ?? 0);
        } else {
            [$scope, $scopeParams] = branch_scope('branch_id');
            $appointmentWhere .= $scope;
            $appointmentParams = $scopeParams;
        }
        $appointmentsStmt = $pdo->prepare("SELECT COUNT(*) FROM appointments {$appointmentWhere}");
        $appointmentsStmt->execute($appointmentParams);
        $upcomingAppointments = (int)$appointmentsStmt->fetchColumn();
        if ($upcomingAppointments > 0) {
            $alerts[] = [
                'title' => 'Upcoming appointments',
                'message' => $upcomingAppointments . ' appointment' . ($upcomingAppointments === 1 ? ' is' : 's are') . ' scheduled in the next 24 hours.',
                'icon' => 'bi-calendar3',
                'page' => 'schedule',
            ];
        }
    }

    return $alerts;
}

function status_badge(string $status): string
{
    $class = match (strtolower($status)) {
        'pending', 'scheduled', 'open', 'partially paid', 'in progress' => 'badge-soft-amber',
        'rejected', 'overdue', 'cancelled', 'voided', 'no show' => 'badge-soft-red',
        'approved', 'completed', 'released', 'paid', 'confirmed' => 'badge-soft-green',
        default => 'badge-soft-blue',
    };
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}
