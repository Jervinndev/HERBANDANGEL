<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the schedule page; access is checked by the index router (roles permitted to access the schedule).
switch ($page_view) {
    case 'schedule':
        [$scope, $params] = branch_scope('a.branch_id');
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $branchFilter = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        $mechanicFilter = filter_input(INPUT_GET, 'mechanic_id', FILTER_VALIDATE_INT);
        $dateFilter = trim((string)($_GET['date'] ?? ''));
        $searchFilter = trim((string)($_GET['q'] ?? ''));
        if (in_array($statusFilter, ['Scheduled','Confirmed','Completed','Cancelled','No Show'], true)) {
            $scope .= ' AND a.status=?';
            $params[] = $statusFilter;
        } else {
            $statusFilter = '';
        }
        if ($branchFilter && is_owner()) {
            $scope .= ' AND a.branch_id=?';
            $params[] = $branchFilter;
        }
        if ($mechanicFilter) {
            $scope .= ' AND a.mechanic_id=?';
            $params[] = $mechanicFilter;
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFilter) === 1) {
            $scope .= ' AND DATE(a.scheduled_at)=?';
            $params[] = $dateFilter;
        } else {
            $dateFilter = '';
        }
        if ($searchFilter !== '') {
            $scope .= ' AND (c.name LIKE ? OR m.plate_no LIKE ? OR m.make LIKE ? OR m.model LIKE ? OR a.notes LIKE ?)';
            $needle = '%' . $searchFilter . '%';
            array_push($params, $needle, $needle, $needle, $needle, $needle);
        }
        $stmt = $pdo->prepare("SELECT a.*,c.name customer,m.plate_no,m.make,m.model,u.name mechanic,b.name branch FROM appointments a JOIN customers c ON c.id=a.customer_id JOIN motorcycles m ON m.id=a.motorcycle_id LEFT JOIN users u ON u.id=a.mechanic_id JOIN branches b ON b.id=a.branch_id WHERE 1=1{$scope} ORDER BY a.scheduled_at LIMIT 150");
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();
        $filterBranches = $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll();
        $filterMechanics = $pdo->query("SELECT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.role_key='mechanic' AND u.is_active=1 ORDER BY u.name")->fetchAll();
        page_heading('Mechanic schedule', 'Review upcoming appointments and update their status.', can_manage() ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#appointmentModal">＋ New appointment</button>' : '');
    ?>
        <section class="card">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-calendar-check" aria-hidden="true"></i>Appointments</span></div>
            <form method="get" class="management-filter-bar">
                <input type="hidden" name="page" value="schedule">
                <div>
                    <label class="form-label" for="schedule-status">Status</label>
                    <select class="form-select" id="schedule-status" name="status">
                        <option value="">All statuses</option>
                        <?php foreach (['Scheduled','Confirmed','Completed','Cancelled','No Show'] as $status): ?>
                            <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (is_owner()): ?>
                <div>
                    <label class="form-label" for="schedule-branch">Branch</label>
                    <select class="form-select" id="schedule-branch" name="branch_id">
                        <option value="">All branches</option>
                        <?php foreach ($filterBranches as $branch): ?>
                            <option value="<?= (int)$branch['id'] ?>" <?= (int)$branchFilter === (int)$branch['id'] ? 'selected' : '' ?>><?= e($branch['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (($user['role_key'] ?? '') !== 'mechanic'): ?>
                <div>
                    <label class="form-label" for="schedule-mechanic">Mechanic</label>
                    <select class="form-select" id="schedule-mechanic" name="mechanic_id">
                        <option value="">All mechanics</option>
                        <?php foreach ($filterMechanics as $mechanic): ?>
                            <option value="<?= (int)$mechanic['id'] ?>" <?= (int)$mechanicFilter === (int)$mechanic['id'] ? 'selected' : '' ?>><?= e($mechanic['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div>
                    <label class="form-label" for="schedule-date">Date</label>
                    <input class="form-control" id="schedule-date" type="date" name="date" value="<?= e($dateFilter) ?>">
                </div>
                <div>
                    <label class="form-label" for="schedule-search">Search</label>
                    <input class="form-control" id="schedule-search" name="q" value="<?= e($searchFilter) ?>" placeholder="Customer, plate, or notes">
                </div>
                <div class="management-filter-actions">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=schedule">Reset</a>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date &amp; time</th>
                            <th>Customer</th>
                            <th>Motorcycle</th>
                            <th>Branch</th>
                            <th>Mechanic</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($appointments as $a): ?><tr>
                                <td><?= e(date('M j, Y g:i A', strtotime($a['scheduled_at']))) ?></td>
                                <td><?= e($a['customer']) ?></td>
                                <td><?= e(trim(($a['plate_no'] ?: '') . ' ' . $a['make'] . ' ' . $a['model'])) ?></td>
                                <td><?= e($a['branch']) ?></td>
                                <td><?= e($a['mechanic'] ?? 'Unassigned') ?></td>
                                <td><?= e($a['notes'] ?? '—') ?></td>
                                <td><?= status_badge($a['status']) ?></td>
                                <td class="table-actions"><div class="d-flex flex-wrap gap-1">
                                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="module" value="schedule"><input type="hidden" name="action" value="appointment_status"><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="return_page" value="schedule"><select class="form-select form-select-sm" name="status"><?php foreach (['Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show'] as $s): ?><option <?= $a['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Update</button></form>
                                    <?php if (can_manage() && $a['job_order_id'] === null && in_array($a['status'], ['Scheduled', 'Confirmed'], true) && strtotime($a['scheduled_at']) >= time()): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Delete this future appointment?"><?= csrf_field() ?><input type="hidden" name="module" value="schedule"><input type="hidden" name="action" value="appointment_delete"><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="return_page" value="schedule"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php endif; ?>
                                </div></td>
                            </tr><?php endforeach;
                                if (!$appointments): ?><tr>
                                <td colspan="8">
                                    <div class="empty-state"><b>No appointments scheduled</b>Create an appointment to add it to the mechanic calendar.</div>
                                </td>
                            </tr><?php endif; ?></tbody>
                </table>
            </div>
        </section>
        <?php if (can_manage()): ?><div class="modal fade" id="appointmentModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                            <div class="modal-header">
                                <h5>Schedule appointment</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="schedule"><input type="hidden" name="action" value="appointment_create"><input type="hidden" name="return_page" value="schedule">
                                <?php if (is_owner()): ?><div class="col-12"><label class="form-label">Branch</label><select class="form-select" name="branch_id" required><?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll() as $branch): ?><option value="<?= (int)$branch['id'] ?>"><?= e($branch['name']) ?></option><?php endforeach; ?></select></div><?php else: ?><input type="hidden" name="branch_id" value="<?= (int)$user['branch_id'] ?>"><?php endif; ?>
                                <div class="col-12"><label class="form-label">Customer</label><select class="form-select" name="customer_id" required>
                                        <option value="">Select</option><?php foreach ($pdo->query('SELECT id,name FROM customers ORDER BY name')->fetchAll() as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-12"><label class="form-label">Motorcycle</label><select class="form-select" name="motorcycle_id" required><?php foreach ($pdo->query('SELECT m.id,m.plate_no,m.make,m.model,c.name customer FROM motorcycles m JOIN customers c ON c.id=m.customer_id ORDER BY c.name')->fetchAll() as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['customer'] . ' · ' . ($m['plate_no'] ?: 'No plate') . ' · ' . $m['make'] . ' ' . $m['model']) ?></option><?php endforeach; ?></select></div>
                                <div class="col-12"><label class="form-label">Date and time</label><input class="form-control" type="datetime-local" name="scheduled_at" required></div>
                                <div class="col-6"><label class="form-label">Mechanic</label><select class="form-select" name="mechanic_id">
                                        <option value="">Any available</option><?php $mechStmt = $pdo->prepare("SELECT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.role_key='mechanic' AND u.is_active=1" . (!is_owner() ? ' AND u.branch_id=?' : ''));
                                                                                $mechStmt->execute(is_owner() ? [] : [(int)$user['branch_id']]);
                                                                                foreach ($mechStmt->fetchAll() as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-6"><label class="form-label">Duration (min)</label><input class="form-control" type="number" name="duration_minutes" min="15" value="60"></div>
                                <div class="col-12"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="255"></div>
                            </div>
                            <div class="modal-footer"><button class="btn btn-primary">Save appointment</button></div>
                        </form>
                    </div>
                </div>
            </div><?php endif; ?>
    <?php break;
}
