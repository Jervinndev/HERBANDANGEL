<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the inventory page; access is checked by the index router (roles permitted to access inventory).
switch ($page_view) {
    case 'inventory':
        [$scope, $params] = branch_scope('bi.branch_id');
        $stmt = $pdo->prepare("SELECT bi.branch_id, b.name branch_name, p.*, s.name supplier_name, bi.quantity FROM branch_inventory bi JOIN parts p ON p.id=bi.part_id JOIN branches b ON b.id=bi.branch_id LEFT JOIN suppliers s ON s.id=p.supplier_id WHERE p.is_active=1{$scope} ORDER BY p.name");
        $stmt->execute($params);
        $parts = $stmt->fetchAll();
        [$movementScope, $movementParams] = branch_scope('sm.branch_id');
        $movementStmt = $pdo->prepare("SELECT sm.*,p.name part_name,p.sku,b.name branch_name,u.name user_name FROM stock_movements sm JOIN parts p ON p.id=sm.part_id JOIN branches b ON b.id=sm.branch_id JOIN users u ON u.id=sm.user_id WHERE 1=1{$movementScope} ORDER BY sm.created_at DESC LIMIT 100");
        $movementStmt->execute($movementParams);
        $movements = $movementStmt->fetchAll();
        $suppliers = $pdo->query('SELECT id,name FROM suppliers WHERE is_active=1 ORDER BY name')->fetchAll();
        page_heading(
            'Inventory',
            'Monitor branch stock, record stock movement, and track reorder levels.',
            can_manage() ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#partModal">＋ Add part</button>' : ''
        );
        branch_filter($pdo);
?>
        <?php if (can_manage()): ?>
            <div class="row g-3 mb-3">
                <div class="col-xl-6">
                    <section class="card">
                        <div class="card-header">Record stock movement</div>
                        <div class="card-body">
                            <form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="row g-2">
                                <?= csrf_field() ?><input type="hidden" name="module" value="inventory"><input type="hidden" name="action" value="stock_move"><input type="hidden" name="return_page" value="inventory">
                                <?php if (is_owner()): ?><div class="col-md-4"><select class="form-select" name="branch_id" required><?php foreach ($pdo->query('SELECT id,name FROM branches WHERE is_active=1')->fetchAll() as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></div><?php else: ?><input type="hidden" name="branch_id" value="<?= (int)$user['branch_id'] ?>"><?php endif; ?>
                                <div class="col-md"><select class="form-select" name="part_id" required>
                                        <option value="">Select part</option><?php foreach ($parts as $part): ?><option value="<?= (int)$part['id'] ?>"><?= e($part['name']) ?> · <?= e($part['branch_name']) ?> (<?= (int)$part['quantity'] ?>)</option><?php endforeach; ?>
                                    </select></div>
                                <div class="col-md-3"><select class="form-select" name="movement_type" id="movement-type">
                                        <option value="IN">Stock in</option>
                                        <option value="OUT">Stock out</option>
                                    </select></div>
                                <div class="col-md-2"><input class="form-control" name="quantity" type="number" min="1" placeholder="Qty" required></div>
                                <div class="col-md-3"><input class="form-control" name="unit_cost" id="movement-unit-cost" type="number" step=".01" min="0" placeholder="Unit cost" required></div>
                                <div class="col-md"><input class="form-control" name="notes" maxlength="255" placeholder="Note / reference"></div>
                                <div class="col-md-auto"><button class="btn btn-primary">Save movement</button></div>
                            </form>
                        </div>
                    </section>
                </div>
                <div class="col-xl-6">
                    <section class="card">
                        <div class="card-header">Add or update part details</div>
                        <div class="card-body">
                            <p class="mini-muted mb-0">Use “Add part” to create a catalog item. Stock levels are managed separately per branch.</p>
                        </div>
                    </section>
                </div>
            </div>
        <?php endif; ?>
        <section class="card inventory-table-card">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Branch stock</span><input class="form-control inv-stock-search" placeholder="Search inventory…" data-table-search></div>
            <div class="table-responsive inventory-table-wrap">
                <table class="table table-striped table-hover inventory-table inventory-stock-table">
                    <thead>
                        <tr>
                            <th>Image</th>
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
                        <?php foreach ($parts as $part): ?><tr data-search-row>
                                <td>
                                    <?php if (!empty($part['image_path'])): ?>
                                        <img class="inv-part-image inv-part-image-compact" src="<?= e(BASE_URL) ?>/<?= e($part['image_path']) ?>" alt="<?= e($part['name']) ?>">
                                    <?php else: ?>
                                        <div class="inv-part-image inv-part-placeholder" title="No image">No img</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= e($part['name']) ?></strong><small class="d-block text-muted"><?= e($part['sku']) ?><?= $part['barcode'] ? ' · ' . e($part['barcode']) : '' ?></small></td>
                                <td><?= e($part['category']) ?></td>
                                <td><?= e($part['brand'] ?? '—') ?></td>
                                <td><?= e($part['supplier_name'] ?? '—') ?></td>
                                <td><?= e($part['branch_name']) ?></td>
                                <td><?= money($part['unit_cost']) ?></td>
                                <td><?= money($part['selling_price']) ?></td>
                                <td><?= (int)$part['quantity'] ?> <small class="text-muted">/ reorder <?= (int)$part['reorder_level'] ?></small></td>
                                <td><?= (int)$part['quantity'] === 0 ? '<span class="badge badge-soft-red">Out of stock</span>' : ((int)$part['quantity'] <= (int)$part['reorder_level'] ? '<span class="badge badge-soft-amber">Low stock</span>' : '<span class="badge badge-soft-green">In stock</span>') ?></td>
                                <td class="table-actions">
                                    <div class="d-flex flex-wrap gap-1">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#partDetails-<?= (int)$part['branch_id'] ?>-<?= (int)$part['id'] ?>">View</button>
                                        <?php if (can_manage()): ?>
                                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#partEdit-<?= (int)$part['branch_id'] ?>-<?= (int)$part['id'] ?>">Edit</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php if (!$parts): ?><tr>
                                <td colspan="11">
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
                                    <div class="col-md-4"><img class="inv-detail-image" src="<?= e(BASE_URL) ?>/<?= e($part['image_path']) ?>" alt="<?= e($part['name']) ?>"></div>
                                <?php endif; ?>
                                <div class="<?= !empty($part['image_path']) ? 'col-md-8' : 'col-12' ?>">
                                    <dl class="row mb-0">
                                        <dt class="col-sm-4">Part ID</dt><dd class="col-sm-8"><?= (int)$part['id'] ?></dd>
                                        <dt class="col-sm-4">Part name</dt><dd class="col-sm-8"><?= e($part['name']) ?></dd>
                                        <dt class="col-sm-4">SKU</dt><dd class="col-sm-8"><?= e($part['sku']) ?></dd>
                                        <dt class="col-sm-4">Barcode</dt><dd class="col-sm-8"><?= e($part['barcode'] ?: '—') ?></dd>
                                        <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= e($part['category']) ?></dd>
                                        <dt class="col-sm-4">Brand</dt><dd class="col-sm-8"><?= e($part['brand'] ?: '—') ?></dd>
                                        <dt class="col-sm-4">Supplier</dt><dd class="col-sm-8"><?= e($part['supplier_name'] ?: '—') ?></dd>
                                        <dt class="col-sm-4">Branch</dt><dd class="col-sm-8"><?= e($part['branch_name']) ?></dd>
                                        <dt class="col-sm-4">Unit cost</dt><dd class="col-sm-8"><?= money($part['unit_cost']) ?></dd>
                                        <dt class="col-sm-4">Selling price</dt><dd class="col-sm-8"><?= money($part['selling_price']) ?></dd>
                                        <dt class="col-sm-4">Quantity</dt><dd class="col-sm-8"><?= (int)$part['quantity'] ?></dd>
                                        <dt class="col-sm-4">Reorder level</dt><dd class="col-sm-8"><?= (int)$part['reorder_level'] ?></dd>
                                        <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= (int)$part['is_active'] === 1 ? 'Active' : 'Inactive' ?></dd>
                                        <dt class="col-sm-4">Created</dt><dd class="col-sm-8"><?= e(date('M j, Y g:i A', strtotime($part['created_at']))) ?></dd>
                                        <dt class="col-sm-4">Last updated</dt><dd class="col-sm-8"><?= e(date('M j, Y g:i A', strtotime($part['updated_at']))) ?></dd>
                                    </dl>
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
            <div class="card-header">Recent stock movement log <span class="mini-muted">(latest 100)</span></div>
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
                                <div class="col-6"><label class="form-label">Category</label><input class="form-control" name="category" required maxlength="80"></div>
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
