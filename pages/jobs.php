<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the jobs page; access is checked by the index router (roles permitted to access jobs and services).
switch ($page_view) {
    case 'jobs':
        [$scope, $params] = branch_scope('j.branch_id');
        if (($user['role_key'] ?? '') === 'mechanic') {
            $scope .= ' AND j.mechanic_id=?';
            $params[] = (int)$user['id'];
        }
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $branchFilter = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        $mechanicFilter = filter_input(INPUT_GET, 'mechanic_id', FILTER_VALIDATE_INT);
        $searchFilter = trim((string)($_GET['q'] ?? ''));
        if (in_array($statusFilter, ['Pending','In Progress','Completed','Released'], true)) {
            $scope .= ' AND j.status=?';
            $params[] = $statusFilter;
        } else {
            $statusFilter = '';
        }
        if ($branchFilter && is_owner()) {
            $scope .= ' AND j.branch_id=?';
            $params[] = $branchFilter;
        }
        if ($mechanicFilter) {
            $scope .= ' AND j.mechanic_id=?';
            $params[] = $mechanicFilter;
        }
        if ($searchFilter !== '') {
            $scope .= ' AND (c.name LIKE ? OR m.plate_no LIKE ? OR m.make LIKE ? OR m.model LIKE ? OR j.complaint LIKE ? OR CAST(j.id AS CHAR) LIKE ?)';
            $needle = '%' . $searchFilter . '%';
            array_push($params, $needle, $needle, $needle, $needle, $needle, $needle);
        }
        $customerFilter = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT);
        $motorcycleFilter = filter_input(INPUT_GET, 'motorcycle_id', FILTER_VALIDATE_INT);
        if ($customerFilter) {
            $scope .= ' AND j.customer_id=?';
            $params[] = $customerFilter;
        }
        if ($motorcycleFilter) {
            $scope .= ' AND j.motorcycle_id=?';
            $params[] = $motorcycleFilter;
        }
        $stmt = $pdo->prepare("SELECT j.*,c.name customer,c.phone,m.plate_no,m.make,m.model,u.name mechanic,b.name branch,
      (SELECT GROUP_CONCAT(CONCAT(p.name,' × ',jp.quantity) ORDER BY p.name SEPARATOR ', ') FROM job_order_parts jp JOIN parts p ON p.id=jp.part_id WHERE jp.job_order_id=j.id) used_parts
      FROM job_orders j JOIN customers c ON c.id=j.customer_id JOIN motorcycles m ON m.id=j.motorcycle_id LEFT JOIN users u ON u.id=j.mechanic_id JOIN branches b ON b.id=j.branch_id WHERE 1=1{$scope} ORDER BY j.created_at DESC LIMIT 150");
        $stmt->execute($params);
        $jobs = $stmt->fetchAll();
        $filterBranches = $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll();
        $filterMechanics = $pdo->query("SELECT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.role_key='mechanic' AND u.is_active=1 ORDER BY u.name")->fetchAll();
        page_heading(
            'Job orders',
            'Create repair work orders, assign mechanics, and track customer service and warranty history.',
            can_manage() ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jobModal">＋ New job order</button>' : ''
        );
    ?>
        <section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-wrench-adjustable" aria-hidden="true"></i>Repair queue</span>
                <form method="get" class="management-filter-bar table-filter-form table-filter-form-nowrap" data-auto-filter-form>
                <input type="hidden" name="page" value="jobs">
                <div class="table-filter-group" role="group" aria-label="Filter jobs by status">
                    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'In Progress' => 'In progress', 'Completed' => 'Completed', 'Released' => 'Released'] as $statusValue => $statusLabel): ?>
                        <label class="table-filter-chip">
                            <input type="radio" name="status" value="<?= e($statusValue) ?>"<?php if ($statusFilter === $statusValue): ?> checked<?php endif; ?>>
                            <span><?= e($statusLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (is_owner()): ?>
                <div>
                    <label class="visually-hidden" for="job-branch">Branch</label>
                    <select class="form-select" id="job-branch" name="branch_id">
                        <option value="">All branches</option>
                        <?php foreach ($filterBranches as $branch): ?>
                            <option value="<?= (int)$branch['id'] ?>" <?= (int)$branchFilter === (int)$branch['id'] ? 'selected' : '' ?>><?= e($branch['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (($user['role_key'] ?? '') !== 'mechanic'): ?>
                <div>
                    <label class="visually-hidden" for="job-mechanic">Mechanic</label>
                    <select class="form-select" id="job-mechanic" name="mechanic_id">
                        <option value="">All mechanics</option>
                        <?php foreach ($filterMechanics as $mechanic): ?>
                            <option value="<?= (int)$mechanic['id'] ?>" <?= (int)$mechanicFilter === (int)$mechanic['id'] ? 'selected' : '' ?>><?= e($mechanic['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div>
                    <label class="visually-hidden" for="job-search">Search</label>
                    <input class="form-control" id="job-search" name="q" value="<?= e($searchFilter) ?>" placeholder="Job, customer, plate, or work">
                </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Customer / motorcycle</th>
                            <th>Branch</th>
                            <th>Mechanic</th>
                            <th>Work / parts</th>
                            <th>Estimate</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $job): ?><tr>
                                <td>#<?= (int)$job['id'] ?><small class="d-block text-muted"><?= e(date('M j', strtotime($job['created_at']))) ?></small></td>
                                <td><?= e($job['customer']) ?><small class="d-block text-muted"><?= e(trim(($job['plate_no'] ?? '') . ' ' . $job['make'] . ' ' . $job['model'])) ?></small></td>
                                <td><?= e($job['branch']) ?></td>
                                <td><?= e($job['mechanic'] ?? 'Unassigned') ?></td>
                                <td><?= e($job['complaint'] ?: '—') ?><?php if ($job['used_parts']): ?><small class="d-block text-muted">Parts: <?= e($job['used_parts']) ?></small><?php endif; ?><?php if ($job['warranty_until']): ?><small class="d-block text-muted">Warranty to <?= e($job['warranty_until']) ?></small><?php endif; ?></td>
                                <td><?= money((float)$job['labor_total'] + (float)$job['parts_total']) ?><small class="d-block text-muted">Labor <?= money($job['labor_total']) ?> · Parts <?= money($job['parts_total']) ?></small></td>
                                <td><?= status_badge($job['status']) ?></td>
                                <td class="table-actions"><form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="job_status"><input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>"><input type="hidden" name="return_page" value="jobs"><select class="form-select form-select-sm" name="status"><?php foreach (['Pending', 'In Progress', 'Completed', 'Released'] as $s): ?><option <?= $job['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Update</button></form></td>
                            </tr><?php endforeach;
                                if (!$jobs): ?><tr>
                                <td colspan="8">
                                    <div class="empty-state"><b>No job orders</b>New service jobs and mechanic tasks will appear here.</div>
                                </td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php if (can_manage()):
            $customers = $pdo->query('SELECT id,name FROM customers ORDER BY name')->fetchAll();
            $servicesQuery = 'SELECT id,name,price,warranty_days,branch_id FROM services WHERE is_active=1';
            if (!is_owner()) $servicesQuery .= ' AND (branch_id IS NULL OR branch_id=' . (int)$user['branch_id'] . ')';
            $servicesQuery .= ' ORDER BY name';
            $serviceOptions = $pdo->query($servicesQuery)->fetchAll();
            $mechanicsQuery = "SELECT u.id,u.name,b.name branch_name FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id WHERE r.role_key='mechanic' AND u.is_active=1";
            if (!is_owner()) $mechanicsQuery .= ' AND u.branch_id=' . (int)$user['branch_id'];
            $mechanics = $pdo->query($mechanicsQuery)->fetchAll();
            $parts = $pdo->query('SELECT id,name,sku,selling_price FROM parts WHERE is_active=1 ORDER BY name')->fetchAll();
        ?>
            <div class="modal fade" id="jobModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                            <div class="modal-header">
                                <h5>New job order</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="job_create"><input type="hidden" name="return_page" value="jobs">
                                <?php if (is_owner()): ?><div class="col-12"><label class="form-label">Branch</label><select class="form-select" name="branch_id" required><?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll() as $branch): ?><option value="<?= (int)$branch['id'] ?>"><?= e($branch['name']) ?></option><?php endforeach; ?></select></div><?php else: ?><input type="hidden" name="branch_id" value="<?= (int)$user['branch_id'] ?>"><?php endif; ?>
                                <div class="col-12"><label class="form-label">Customer</label><select class="form-select" name="customer_id" required>
                                        <option value="">Select customer</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-12"><label class="form-label">Motorcycle</label><select class="form-select" name="motorcycle_id" required>
                                        <option value="">Select motorcycle</option><?php foreach ($pdo->query('SELECT m.id,m.plate_no,m.make,m.model,c.name customer FROM motorcycles m JOIN customers c ON c.id=m.customer_id ORDER BY c.name')->fetchAll() as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['customer'] . ' · ' . ($m['plate_no'] ?: 'No plate') . ' · ' . $m['make'] . ' ' . $m['model']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-12"><label class="form-label">Service / labor</label><select class="form-select" name="service_id">
                                        <option value="">Custom labor (enter price)</option><?php foreach ($serviceOptions as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> · <?= money($s['price']) ?><?= is_owner() && $s['branch_id'] ? ' · Branch #' . (int)$s['branch_id'] : '' ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-6"><label class="form-label">Custom labor price</label><input class="form-control" type="number" min="0" step=".01" name="labor_total" value="0"></div>
                                <div class="col-6"><label class="form-label">Assign mechanic</label><select class="form-select" name="mechanic_id">
                                        <option value="">Unassigned</option><?php foreach ($mechanics as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['name'] . (is_owner() ? ' · ' . $m['branch_name'] : '')) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-12"><label class="form-label">Parts used (deducted from branch stock)</label>
                                    <div data-job-parts>
                                        <div class="job-part-row"><select class="form-select" name="job_part_id[]">
                                                <option value="">No part used</option><?php foreach ($parts as $part): ?><option value="<?= (int)$part['id'] ?>"><?= e($part['name'] . ' · ' . $part['sku'] . ' · ' . money($part['selling_price'])) ?></option><?php endforeach; ?>
                                            </select><input class="form-control" type="number" name="job_part_quantity[]" min="1" value="1" aria-label="Part quantity"><button class="btn btn-outline-danger" type="button" data-remove-row>×</button></div>
                                    </div><template data-job-part-template>
                                        <div class="job-part-row"><select class="form-select" name="job_part_id[]">
                                                <option value="">No part used</option><?php foreach ($parts as $part): ?><option value="<?= (int)$part['id'] ?>"><?= e($part['name'] . ' · ' . $part['sku'] . ' · ' . money($part['selling_price'])) ?></option><?php endforeach; ?>
                                            </select><input class="form-control" type="number" name="job_part_quantity[]" min="1" value="1" aria-label="Part quantity"><button class="btn btn-outline-danger" type="button" data-remove-row>×</button></div>
                                    </template><button class="btn btn-sm btn-outline-primary mt-1" type="button" data-add-job-part>＋ Add part</button>
                                </div>
                                <div class="col-12"><label class="form-label">Customer complaint / work requested</label><textarea class="form-control" name="complaint" rows="2" maxlength="2000"></textarea></div>
                                <div class="col-12"><label class="form-label">Scheduled at (optional)</label><input class="form-control" type="datetime-local" name="scheduled_at" id="job-scheduled-at" min="<?= date('Y-m-d\TH:i') ?>"></div>
                            </div>
                            <div class="modal-footer"><button class="btn btn-primary">Create job</button></div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php break;
    case 'services':
        $serviceDeleteCheck = 'NOT EXISTS (SELECT 1 FROM job_order_services jos WHERE jos.service_id=s.id)';
        if (is_owner()) $services = $pdo->query("SELECT s.*,b.name branch,({$serviceDeleteCheck}) can_delete FROM services s LEFT JOIN branches b ON b.id=s.branch_id ORDER BY s.name")->fetchAll();
        else {
            $stmt = $pdo->prepare("SELECT s.*,b.name branch,({$serviceDeleteCheck}) can_delete FROM services s LEFT JOIN branches b ON b.id=s.branch_id WHERE s.branch_id IS NULL OR s.branch_id=? ORDER BY s.name");
            $stmt->execute([(int)$user['branch_id']]);
            $services = $stmt->fetchAll();
        }
        page_heading('Service list & pricing', 'Maintain the labor catalog, estimated durations, and warranty coverage.', '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#serviceModal">＋ Add service</button>');
    ?>
        <section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading"><i class="bi bi-tools" aria-hidden="true"></i>Service catalog</span>
                <form class="management-filter-bar table-filter-form table-filter-form-nowrap" data-table-filter-form data-table-filter-target="#services-table">
                    <div class="table-filter-group" role="group" aria-label="Filter services by status">
                        <?php foreach (['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $statusValue => $statusLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="service_status" data-table-filter-key="status" value="<?= e($statusValue) ?>"<?= $statusValue === '' ? ' checked' : '' ?>>
                                <span><?= e($statusLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <label class="visually-hidden" for="service-table-search">Search services</label>
                        <input class="form-control" id="service-table-search" type="search" data-table-filter-search placeholder="Search service, branch, or description">
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped" id="services-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Branch</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Est. time</th>
                            <th>Warranty</th>
                            <th>State / actions</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($services as $s): ?><tr data-filter-row data-filter-text="<?= e(strtolower($s['name'] . ' ' . ($s['branch'] ?? 'All branches') . ' ' . ($s['description'] ?? ''))) ?>" data-status="<?= (int)$s['is_active'] === 1 ? 'active' : 'inactive' ?>">
                                <td class="fw-semibold"><?= e($s['name']) ?></td>
                                <td><?= e($s['branch'] ?? 'All branches') ?></td>
                                <td><?= e($s['description'] ?? '—') ?></td>
                                <td><?= money($s['price']) ?></td>
                                <td><?= (int)$s['estimated_minutes'] ?> min</td>
                                <td><?= (int)$s['warranty_days'] ?> days</td>
                                <td><?= (int)$s['is_active'] ? 'Active' : 'Inactive' ?><?php if (is_owner() || (int)$s['branch_id'] === (int)$user['branch_id']): ?><div class="d-flex flex-wrap gap-1 mt-1">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editService<?= (int)$s['id'] ?>">Edit</button>
                                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="service_toggle"><input type="hidden" name="service_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="return_page" value="services"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int)$s['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                                    <?php if ((int)$s['can_delete'] === 1): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Permanently delete this unused service?"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="service_delete"><input type="hidden" name="service_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="return_page" value="services"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php else: ?><span class="mini-muted align-self-center">History kept</span><?php endif; ?>
                                </div><?php else: ?><span class="mini-muted ms-1">Shared</span><?php endif; ?>
                                </td>
                            </tr><?php endforeach; ?>
                        <tr data-filter-empty<?= $services ? ' hidden' : '' ?>><td colspan="7" class="text-center text-muted py-4">No matching services found.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        <?php foreach ($services as $s): ?><?php if (is_owner() || (int)$s['branch_id'] === (int)$user['branch_id']): ?><div class="modal fade" id="editService<?= (int)$s['id'] ?>">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                            <div class="modal-header">
                                <h5>Edit service</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="service_update"><input type="hidden" name="service_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="return_page" value="services">
                                <div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($s['name']) ?>" maxlength="140" required></div>
                                <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= e($s['description'] ?? '') ?></textarea></div>
                                <div class="col-4"><label class="form-label">Price</label><input class="form-control" type="number" name="price" value="<?= e($s['price']) ?>" min="0" step=".01" required></div>
                                <div class="col-4"><label class="form-label">Minutes</label><input class="form-control" type="number" name="estimated_minutes" value="<?= (int)$s['estimated_minutes'] ?>" min="1" required></div>
                                <div class="col-4"><label class="form-label">Warranty days</label><input class="form-control" type="number" name="warranty_days" value="<?= (int)$s['warranty_days'] ?>" min="0" required></div>
                            </div>
                            <div class="modal-footer"><button class="btn btn-primary">Save changes</button></div>
                        </form>
                    </div>
                </div>
            </div><?php endif; ?><?php endforeach; ?>
        <div class="modal fade" id="serviceModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                        <div class="modal-header">
                            <h5>Add service</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-2"><?= csrf_field() ?><input type="hidden" name="module" value="jobs"><input type="hidden" name="action" value="service_create"><input type="hidden" name="return_page" value="services">
                            <div class="col-12"><label class="form-label">Service name</label><input class="form-control" name="name" required maxlength="140"></div>
                            <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                            <div class="col-4"><label class="form-label">Price</label><input class="form-control" type="number" name="price" min="0" step=".01" required></div>
                            <div class="col-4"><label class="form-label">Minutes</label><input class="form-control" type="number" name="estimated_minutes" min="1" value="30"></div>
                            <div class="col-4"><label class="form-label">Warranty days</label><input class="form-control" type="number" name="warranty_days" min="0" value="0"></div><?php if (is_owner()): ?><div class="col-12"><label class="form-label">Branch (optional)</label><select class="form-select" name="branch_id">
                                        <option value="">All branches</option><?php foreach ($pdo->query('SELECT id,name FROM branches')->fetchAll() as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
                                    </select></div><?php endif; ?>
                        </div>
                        <div class="modal-footer"><button class="btn btn-primary">Save service</button></div>
                    </form>
                </div>
            </div>
        </div>
    <?php break;
}
