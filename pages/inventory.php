<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the inventory page; access is checked by the index router (roles permitted to access inventory).
switch ($page_view) {
    case 'inventory':
        [$scope, $params] = branch_scope('bi.branch_id');
        $showInactiveParts = can_manage() ? 1 : 0;
        $stmt = $pdo->prepare("SELECT bi.branch_id, b.name branch_name, p.*, s.name supplier_name, bi.quantity,
            COALESCE((SELECT SUM(all_stock.quantity) FROM branch_inventory all_stock WHERE all_stock.part_id=p.id),0) total_quantity,
            NOT EXISTS (SELECT 1 FROM branch_inventory nonzero_stock WHERE nonzero_stock.part_id=p.id AND nonzero_stock.quantity<>0) stock_clear,
            (NOT EXISTS (SELECT 1 FROM branch_inventory nonzero_stock WHERE nonzero_stock.part_id=p.id AND nonzero_stock.quantity<>0)
                AND NOT EXISTS (SELECT 1 FROM inventory_batches ib WHERE ib.part_id=p.id)
                AND NOT EXISTS (SELECT 1 FROM stock_movements sm WHERE sm.part_id=p.id)
                AND NOT EXISTS (SELECT 1 FROM stock_transfer_items sti WHERE sti.part_id=p.id)
                AND NOT EXISTS (SELECT 1 FROM job_order_parts jp WHERE jp.part_id=p.id)
                AND NOT EXISTS (SELECT 1 FROM transaction_details td WHERE td.part_id=p.id)) can_delete
            FROM branch_inventory bi
            JOIN parts p ON p.id=bi.part_id
            JOIN branches b ON b.id=bi.branch_id
            LEFT JOIN suppliers s ON s.id=p.supplier_id
            WHERE (p.is_active=1 OR ?=1){$scope}
            ORDER BY p.name");
        $stmt->execute(array_merge([$showInactiveParts], $params));
        $parts = $stmt->fetchAll();
        [$movementScope, $movementParams] = branch_scope('sm.branch_id');
        $movementStmt = $pdo->prepare("SELECT sm.*,p.name part_name,p.sku,b.name branch_name,u.name user_name FROM stock_movements sm JOIN parts p ON p.id=sm.part_id JOIN branches b ON b.id=sm.branch_id JOIN users u ON u.id=sm.user_id WHERE 1=1{$movementScope} ORDER BY sm.created_at DESC LIMIT 100");
        $movementStmt->execute($movementParams);
        $movements = $movementStmt->fetchAll();
        $suppliers = $pdo->query('SELECT id,name FROM suppliers WHERE is_active=1 ORDER BY name')->fetchAll();
        $inventoryCategories = $pdo->query("SELECT DISTINCT category FROM parts WHERE category IS NOT NULL AND category<>'' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
        page_heading(
            'Inventory',
            'Monitor branch stock, record stock movement, and track reorder levels.',
            can_manage()
                ? '<div class="inventory-heading-actions"><button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#stockMovementModal"><i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Record stock movement</button><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#partModal"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add part</button></div>'
                : ''
        );
        branch_filter($pdo);
?>
        <section class="card inventory-table-card">
            <div class="headingbranchstock">
                <span class="icon-heading"><i class="bi bi-boxes" aria-hidden="true"></i>Branch stock</span>
            </div>
            <div class="card-header inventory-toolbar">
                <div class="inventory-stock-filters" role="group" aria-label="Filter inventory by stock status">
                    <button class="btn btn-sm inventory-filter-btn active" type="button" data-stock-filter="all" aria-pressed="true">
                        All <span class="inventory-filter-count" data-filter-count="all"><?= count($parts) ?></span>
                    </button>
                    <button class="btn btn-sm inventory-filter-btn" type="button" data-stock-filter="low-stock" aria-pressed="false">
                        Low stock <span class="inventory-filter-count" data-filter-count="low-stock">0</span>
                    </button>
                    <button class="btn btn-sm inventory-filter-btn" type="button" data-stock-filter="out-of-stock" aria-pressed="false">
                        Out of stock <span class="inventory-filter-count" data-filter-count="out-of-stock">0</span>
                    </button>
                    <button class="btn btn-sm inventory-filter-btn" type="button" data-stock-filter="in-stock" aria-pressed="false">
                        In stock <span class="inventory-filter-count" data-filter-count="in-stock">0</span>
                    </button>
                    <?php if (can_manage()): ?>
                        <button class="btn btn-sm inventory-filter-btn" type="button" data-stock-filter="inactive" aria-pressed="false">
                            Inactive <span class="inventory-filter-count" data-filter-count="inactive">0</span>
                        </button>
                    <?php endif; ?>
                </div>
                <div class="inventory-table-actions">
                    <div class="input-group inventory-search-group dropdown">
                        <span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <input class="form-control inv-stock-search" placeholder="Search part, SKU, or barcode" aria-label="Search branch inventory by part name, SKU, or barcode" data-table-search autofocus>
                        <button class="btn btn-outline-secondary dropdown-toggle inventory-sort-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Sort inventory" title="Sort inventory">
                            <i class="bi bi-sliders2" aria-hidden="true"></i><span class="inventory-sort-label">Sort</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end inventory-sort-menu">
                            <li><h6 class="dropdown-header">Sort inventory</h6></li>
                            <li><button class="dropdown-item active" type="button" data-inventory-sort="name-asc" aria-pressed="true">Name: A to Z</button></li>
                            <li><button class="dropdown-item" type="button" data-inventory-sort="name-desc" aria-pressed="false">Name: Z to A</button></li>
                            <li><button class="dropdown-item" type="button" data-inventory-sort="stock-asc" aria-pressed="false">Lowest stock</button></li>
                            <li><button class="dropdown-item" type="button" data-inventory-sort="stock-desc" aria-pressed="false">Highest stock</button></li>
                        </ul>
                    </div>
                    <?php if (can_manage()): ?>
                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-bulk-delete-form="inventory" data-confirm="Permanently delete the selected unused parts? This cannot be undone." class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="module" value="inventory">
                        <input type="hidden" name="action" value="part_delete">
                        <input type="hidden" name="return_page" value="inventory">
                        <div data-bulk-delete-values></div>
                        <button class="btn btn-sm btn-outline-danger" type="submit" data-bulk-delete-button disabled>
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Delete selected <span data-bulk-delete-count>(0)</span>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="table-responsive inventory-table-wrap">
                <table class="table table-striped table-hover inventory-table inventory-stock-table<?= can_manage() ? ' bulk-delete-enabled' : '' ?>">
                    <thead>
                        <tr>
                            <?php if (can_manage()): ?>
                                <th class="bulk-delete-check-column">
                                    <input class="form-check-input" type="checkbox" data-bulk-delete-select-all aria-label="Select all unused inventory parts">
                                </th>
                            <?php endif; ?>
                            <th>Part / SKU</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Supplier</th>
                            <th>Branch</th>
                            <th>Cost</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($parts as $part): ?>
                            <?php $stockFilterStatus = !(int)$part['is_active'] ? 'inactive' : ((int)$part['quantity'] === 0 ? 'out-of-stock' : ((int)$part['quantity'] <= (int)$part['reorder_level'] ? 'low-stock' : 'in-stock')); ?>
                            <tr data-search-row data-stock-status="<?= e($stockFilterStatus) ?>" data-stock-quantity="<?= (int)$part['quantity'] ?>"<?= can_manage() ? ' data-bulk-delete-row="' . (int)$part['id'] . '"' : '' ?>>
                                <?php if (can_manage()): ?>
                                    <td class="bulk-delete-check-column">
                                        <?php if ((int)$part['can_delete'] === 1): ?>
                                            <input class="form-check-input" type="checkbox" value="<?= (int)$part['id'] ?>" data-bulk-delete-checkbox aria-label="Select <?= e($part['name']) ?> for deletion">
                                        <?php else: ?>
                                            <input class="form-check-input" type="checkbox" data-bulk-delete-checkbox disabled title="This part has stock or history and cannot be deleted" aria-label="<?= e($part['name']) ?> cannot be deleted">
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="inventory-part-identity"<?= can_manage() && (int)$part['can_delete'] === 1 ? ' data-bulk-delete-trigger role="button" tabindex="0" aria-label="Select ' . e($part['name']) . ' for deletion"' : '' ?>>
                                    <?php if (!empty($part['image_path'])): ?>
                                        <img class="inv-part-image inv-part-image-compact" src="<?= e(BASE_URL) ?>/<?= e($part['image_path']) ?>" alt="<?= e($part['name']) ?>">
                                    <?php else: ?>
                                        <div class="inv-part-image inv-part-placeholder" title="No image">No img</div>
                                    <?php endif; ?>
                                    <div class="inventory-part-name">
                                        <strong><?= e($part['name']) ?></strong>
                                        <small class="d-block text-muted"><?= e($part['sku']) ?><?= $part['barcode'] ? ' · ' . e($part['barcode']) : '' ?></small>
                                    </div>
                                </td>
                                <td><?= e($part['category']) ?></td>
                                <td><?= e($part['brand'] ?? '—') ?></td>
                                <td><?= e($part['supplier_name'] ?? '—') ?></td>
                                <td><?= e($part['branch_name']) ?></td>
                                <td><?= money($part['unit_cost']) ?></td>
                                <td><?= money($part['selling_price']) ?></td>
                                <td><?= (int)$part['quantity'] ?> <small class="text-muted">/ reorder <?= (int)$part['reorder_level'] ?></small></td>
                                <td><?php if (!(int)$part['is_active']): ?><span class="badge badge-soft-red">Inactive</span><?php else: ?><?= (int)$part['quantity'] === 0 ? '<span class="badge badge-soft-red">Out of stock</span>' : ((int)$part['quantity'] <= (int)$part['reorder_level'] ? '<span class="badge badge-soft-amber">Low stock</span>' : '<span class="badge badge-soft-green">In stock</span>') ?><?php endif; ?></td>
                                <td class="table-actions">
                                    <div class="inventory-row-actions">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#partDetails-<?= (int)$part['branch_id'] ?>-<?= (int)$part['id'] ?>">View</button>
                                        <?php if (can_manage() && (int)$part['is_active'] === 1): ?>
                                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#partEdit-<?= (int)$part['branch_id'] ?>-<?= (int)$part['id'] ?>">Edit</button>
                                        <?php endif; ?>
                                        <?php if (can_manage() && (int)$part['can_delete'] === 1): ?>
                                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Permanently delete this unused part? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="module" value="inventory"><input type="hidden" name="action" value="part_delete"><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><input type="hidden" name="return_page" value="inventory"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                                        <?php elseif (can_manage() && (int)$part['is_active'] === 1 && (int)$part['stock_clear'] === 1): ?>
                                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" data-confirm="Deactivate this part? Its stock and history will be kept."><?= csrf_field() ?><input type="hidden" name="module" value="inventory"><input type="hidden" name="action" value="part_toggle"><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><input type="hidden" name="return_page" value="inventory"><button class="btn btn-sm btn-outline-secondary" type="submit">Deactivate</button></form>
                                        <?php elseif (can_manage() && (int)$part['is_active'] === 0): ?>
                                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php"><?= csrf_field() ?><input type="hidden" name="module" value="inventory"><input type="hidden" name="action" value="part_toggle"><input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>"><input type="hidden" name="return_page" value="inventory"><button class="btn btn-sm btn-outline-success" type="submit">Activate</button></form>
                                        <?php elseif (can_manage()): ?>
                                            <span class="mini-muted align-self-center">Stock/history kept</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($parts): ?>
                            <tr data-no-results hidden>
                                <td colspan="<?= can_manage() ? '11' : '10' ?>"><div class="empty-state"><b>No matching parts</b>Try another search or stock filter.</div></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!$parts): ?><tr>
                                <td colspan="<?= can_manage() ? '11' : '10' ?>">
                                    <div class="empty-state"><b>No inventory records</b>Import the sample database or add parts to get started.</div>
                                </td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center"><small class="text-muted" data-page-info></small>
                <div class="d-flex gap-1"><button class="btn btn-sm btn-outline-secondary" type="button" data-page-prev>Previous</button><button class="btn btn-sm btn-outline-secondary" type="button" data-page-next>Next</button></div>
            </div>
        </section>
        <?php foreach ($parts as $part): ?>
            <?php $partModalKey = (int)$part['branch_id'] . '-' . (int)$part['id']; ?>
            <div class="modal fade" id="partDetails-<?= e($partModalKey) ?>" tabindex="-1" aria-labelledby="partDetailsTitle-<?= e($partModalKey) ?>" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="partDetailsTitle-<?= e($partModalKey) ?>">Part details</h5>
                            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <?php if (!empty($part['image_path'])): ?>
                                    <div class="col-md-4">
                                        <div class="inv-detail-visual">
                                            <img class="inv-detail-image" src="<?= e(BASE_URL) ?>/<?= e($part['image_path']) ?>" alt="<?= e($part['name']) ?>">
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="<?= !empty($part['image_path']) ? 'col-md-8' : 'col-12' ?>">
                                    <div class="inv-detail-heading">
                                        <div>
                                            <span class="inv-detail-sku"><?= e($part['sku']) ?></span>
                                            <h6><?= e($part['name']) ?></h6>
                                        </div>
                                        <?= (int)$part['is_active'] === 1
                                            ? '<span class="badge badge-soft-green">Active</span>'
                                            : '<span class="badge badge-soft-red">Inactive</span>' ?>
                                    </div>
                                    <div class="inv-detail-grid">
                                        <div><span>Barcode</span><strong><?= e($part['barcode'] ?: '—') ?></strong></div>
                                        <div><span>Category</span><strong><?= e($part['category']) ?></strong></div>
                                        <div><span>Brand</span><strong><?= e($part['brand'] ?: '—') ?></strong></div>
                                        <div><span>Supplier</span><strong><?= e($part['supplier_name'] ?: '—') ?></strong></div>
                                        <div><span>Branch</span><strong><?= e($part['branch_name']) ?></strong></div>
                                        <div><span>Quantity</span><strong><?= (int)$part['quantity'] ?></strong></div>
                                        <div><span>Unit cost</span><strong><?= money($part['unit_cost']) ?></strong></div>
                                        <div><span>Selling price</span><strong><?= money($part['selling_price']) ?></strong></div>
                                        <div><span>Reorder level</span><strong><?= (int)$part['reorder_level'] ?></strong></div>
                                        <div><span>Part ID</span><strong>#<?= (int)$part['id'] ?></strong></div>
                                    </div>
                                    <div class="inv-detail-dates">
                                        <span>Created <?= e(date('M j, Y g:i A', strtotime($part['created_at']))) ?></span>
                                        <span>Updated <?= e(date('M j, Y g:i A', strtotime($part['updated_at']))) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button></div>
                    </div>
                </div>
            </div>
            <?php if (can_manage()): ?>
                <?php
                $currentSupplierId = (int)($part['supplier_id'] ?? 0);
                $currentSupplierIsListed = false;
                foreach ($suppliers as $supplier) {
                    if ((int)$supplier['id'] === $currentSupplierId) {
                        $currentSupplierIsListed = true;
                        break;
                    }
                }
                ?>
                <div class="modal fade" id="partEdit-<?= e($partModalKey) ?>" tabindex="-1" aria-labelledby="partEditTitle-<?= e($partModalKey) ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" enctype="multipart/form-data">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="partEditTitle-<?= e($partModalKey) ?>">Edit part details</h5>
                                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body row g-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="module" value="inventory">
                                    <input type="hidden" name="action" value="part_update">
                                    <input type="hidden" name="return_page" value="inventory">
                                    <input type="hidden" name="part_id" value="<?= (int)$part['id'] ?>">
                                    <div class="col-6"><label class="form-label" for="edit-sku-<?= e($partModalKey) ?>">SKU</label><input class="form-control" id="edit-sku-<?= e($partModalKey) ?>" name="sku" value="<?= e($part['sku']) ?>" required maxlength="60"></div>
                                    <div class="col-6"><label class="form-label" for="edit-barcode-<?= e($partModalKey) ?>">Barcode</label><input class="form-control" id="edit-barcode-<?= e($partModalKey) ?>" name="barcode" value="<?= e($part['barcode'] ?? '') ?>" maxlength="80"></div>
                                    <div class="col-12"><label class="form-label" for="edit-name-<?= e($partModalKey) ?>">Part name</label><input class="form-control" id="edit-name-<?= e($partModalKey) ?>" name="name" value="<?= e($part['name']) ?>" required maxlength="160"></div>
                                    <div class="col-6"><label class="form-label" for="edit-category-<?= e($partModalKey) ?>">Category</label><input class="form-control" id="edit-category-<?= e($partModalKey) ?>" name="category" value="<?= e($part['category']) ?>" required maxlength="80"></div>
                                    <div class="col-6"><label class="form-label" for="edit-brand-<?= e($partModalKey) ?>">Brand</label><input class="form-control" id="edit-brand-<?= e($partModalKey) ?>" name="brand" value="<?= e($part['brand'] ?? '') ?>" maxlength="80"></div>
                                    <div class="col-12">
                                        <label class="form-label" for="edit-supplier-<?= e($partModalKey) ?>">Supplier</label>
                                        <select class="form-select" id="edit-supplier-<?= e($partModalKey) ?>" name="supplier_id">
                                            <option value="" <?= $currentSupplierId === 0 ? 'selected' : '' ?>>No supplier assigned</option>
                                            <?php if ($currentSupplierId > 0 && !$currentSupplierIsListed): ?><option value="<?= $currentSupplierId ?>" selected><?= e($part['supplier_name'] ?? 'Current supplier') ?> (inactive)</option><?php endif; ?>
                                            <?php foreach ($suppliers as $supplier): ?>
                                                <option value="<?= (int)$supplier['id'] ?>" <?= (int)$supplier['id'] === $currentSupplierId ? 'selected' : '' ?>><?= e($supplier['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6"><label class="form-label" for="edit-unit-cost-<?= e($partModalKey) ?>">Unit cost</label><input class="form-control" id="edit-unit-cost-<?= e($partModalKey) ?>" type="number" step=".01" min="0" name="unit_cost" value="<?= e($part['unit_cost']) ?>" required></div>
                                    <div class="col-6"><label class="form-label" for="edit-selling-price-<?= e($partModalKey) ?>">Selling price</label><input class="form-control" id="edit-selling-price-<?= e($partModalKey) ?>" type="number" step=".01" min="0" name="selling_price" value="<?= e($part['selling_price']) ?>" required></div>
                                    <div class="col-6"><label class="form-label" for="edit-reorder-level-<?= e($partModalKey) ?>">Reorder level</label><input class="form-control" id="edit-reorder-level-<?= e($partModalKey) ?>" type="number" min="0" name="reorder_level" value="<?= (int)$part['reorder_level'] ?>" required></div>
                                    <div class="col-12">
                                        <label class="form-label" for="edit-image-<?= e($partModalKey) ?>">Replace part image</label>
                                        <input class="form-control" id="edit-image-<?= e($partModalKey) ?>" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                                        <small class="text-muted">Optional. JPG, PNG, or WebP; maximum 3 MB. Leave empty to keep the current image.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn btn-primary" type="submit">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <section class="card mt-3 inventory-table-card">
            <div class="card-header"><span class="icon-heading"><i class="bi bi-clock-history" aria-hidden="true"></i>Recent stock movement log</span> <span class="mini-muted">(latest 100 · retained for audit)</span></div>
            <div class="table-responsive inventory-table-wrap">
                <table class="table table-striped table-hover inventory-table inventory-movement-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Branch</th>
                            <th>Part</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reference / note</th>
                            <th>Recorded by</th>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($movements as $movement): ?><tr>
                                <td><?= e(date('M j, Y g:i A', strtotime($movement['created_at']))) ?></td>
                                <td><?= e($movement['branch_name']) ?></td>
                                <td><?= e($movement['part_name'] . ' · ' . $movement['sku']) ?></td>
                                <td><?= e(str_replace('_', ' ', $movement['movement_type'])) ?></td>
                                <td><?= (int)$movement['quantity'] ?></td>
                                <td><?= e(trim(($movement['reference'] ?? '') . ' ' . ($movement['notes'] ?? '')) ?: '—') ?></td>
                                <td><?= e($movement['user_name']) ?></td>
                            </tr><?php endforeach;
                                if (!$movements): ?><tr>
                                <td colspan="7" class="text-center text-muted py-4">No stock movements yet.</td>
                            </tr><?php endif; ?></tbody>
                </table>
            </div>
        </section>
        <?php if (can_manage()): ?>
            <div class="modal fade" id="stockMovementModal" tabindex="-1" aria-labelledby="stockMovementModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title" id="stockMovementModalTitle">Record stock movement</h5>
                                    <p class="mini-muted mb-0">Add stock or record stock used by this branch.</p>
                                </div>
                                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body row g-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="module" value="inventory">
                                <input type="hidden" name="action" value="stock_move">
                                <input type="hidden" name="return_page" value="inventory">
                                <?php if (is_owner()): ?>
                                    <div class="col-md-4">
                                        <label class="form-label" for="movement-branch">Branch</label>
                                        <select class="form-select" name="branch_id" id="movement-branch" required>
                                            <?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1')->fetchAll() as $b): ?>
                                                <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <input type="hidden" name="branch_id" value="<?= (int)$user['branch_id'] ?>">
                                <?php endif; ?>
                                <div class="<?= is_owner() ? 'col-md-8' : 'col-12' ?>">
                                    <label class="form-label" for="movement-part">Part</label>
                                    <select class="form-select" name="part_id" id="movement-part" required>
                                        <option value="">Select part</option>
                                        <?php foreach ($parts as $part): ?>
                                            <?php if ((int)$part['is_active'] === 1): ?>
                                                <option value="<?= (int)$part['id'] ?>"><?= e($part['name']) ?> · <?= e($part['branch_name']) ?> (<?= (int)$part['quantity'] ?>)</option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="movement-type">Movement type</label>
                                    <select class="form-select" name="movement_type" id="movement-type">
                                        <option value="IN">Stock in</option>
                                        <option value="OUT">Stock out</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="movement-quantity">Quantity</label>
                                    <input class="form-control" name="quantity" id="movement-quantity" type="number" min="1" placeholder="Enter quantity" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="movement-unit-cost">Unit cost</label>
                                    <input class="form-control" name="unit_cost" id="movement-unit-cost" type="number" step=".01" min="0" placeholder="0.00" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="movement-notes">Note / reference <span class="text-muted">(optional)</span></label>
                                    <input class="form-control" name="notes" id="movement-notes" maxlength="255" placeholder="Add a note or reference">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Save movement</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="partModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php" enctype="multipart/form-data">
                            <div class="modal-header">
                                <h5 class="modal-title">Add inventory part</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-2">
                                <?= csrf_field() ?><input type="hidden" name="module" value="inventory"><input type="hidden" name="action" value="part_create"><input type="hidden" name="return_page" value="inventory">
                                <div class="col-6"><label class="form-label">SKU</label><input class="form-control" name="sku" required maxlength="60"></div>
                                <div class="col-6"><label class="form-label">Barcode</label><input class="form-control" name="barcode" maxlength="80"></div>
                                <div class="col-12"><label class="form-label">Part name</label><input class="form-control" name="name" required maxlength="160"></div>
                                <div class="col-6">
                                    <label class="form-label" for="part-category">Category</label>
                                    <select class="form-select" id="part-category" name="category" required>
                                        <option value="">Select category</option>
                                        <?php foreach ($inventoryCategories as $inventoryCategory): ?>
                                            <?php if (trim((string)$inventoryCategory) !== ''): ?>
                                                <option value="<?= e($inventoryCategory) ?>"><?= e($inventoryCategory) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6"><label class="form-label">Brand</label><input class="form-control" name="brand" maxlength="80"></div>
                                <div class="col-12"><label class="form-label">Part image</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG, or WebP; maximum 3 MB.</small></div>
                                <div class="col-12"><label class="form-label">Supplier</label><select class="form-select" name="supplier_id">
                                        <option value="">No supplier assigned</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>"><?= e($supplier['name']) ?></option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-4"><label class="form-label">Unit cost</label><input class="form-control" type="number" step=".01" min="0" name="unit_cost" required></div>
                                <div class="col-4"><label class="form-label">Selling price</label><input class="form-control" type="number" step=".01" min="0" name="selling_price" required></div>
                                <div class="col-4"><label class="form-label">Reorder level</label><input class="form-control" type="number" min="0" name="reorder_level" value="5"></div>
                                <?php if (is_owner()): ?><div class="col-12"><label class="form-label">Initial branch</label><select class="form-select" name="branch_id"><?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1')->fetchAll() as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                            </div>
                            <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save part</button></div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
<?php
        break;
}
