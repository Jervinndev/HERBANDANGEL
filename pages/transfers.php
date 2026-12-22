<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the transfers page; access is checked by the index router (roles permitted to access transfers).
switch ($page_view) {
    case 'transfers':
        $statusFilter = trim((string)($_GET['status'] ?? ''));
        $branchFilter = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        $searchFilter = trim((string)($_GET['q'] ?? ''));
        $where = [];
        $params = [];
        if (is_owner()) {
            $sql = "SELECT t.*, f.name from_name, x.name to_name, u.name requester FROM stock_transfers t JOIN branches f ON f.id=t.from_branch_id JOIN branches x ON x.id=t.to_branch_id JOIN users u ON u.id=t.requested_by";
        } else {
            $sql = "SELECT t.*, f.name from_name, x.name to_name, u.name requester FROM stock_transfers t JOIN branches f ON f.id=t.from_branch_id JOIN branches x ON x.id=t.to_branch_id JOIN users u ON u.id=t.requested_by";
            $where[] = '(t.from_branch_id=? OR t.to_branch_id=?)';
            $params[] = (int)$user['branch_id'];
            $params[] = (int)$user['branch_id'];
        }
        if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected'], true)) {
            $where[] = 't.status=?';
            $params[] = $statusFilter;
        } else {
            $statusFilter = '';
        }
        if ($branchFilter) {
            $where[] = '(t.from_branch_id=? OR t.to_branch_id=?)';
            $params[] = $branchFilter;
            $params[] = $branchFilter;
        }
        if ($searchFilter !== '') {
            $where[] = '(f.name LIKE ? OR x.name LIKE ? OR u.name LIKE ? OR CAST(t.id AS CHAR) LIKE ?)';
            $needle = '%' . $searchFilter . '%';
            array_push($params, $needle, $needle, $needle, $needle);
        }
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY t.created_at DESC LIMIT 100';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $transfers = $stmt->fetchAll();
        $parts = $pdo->query('SELECT id,name,sku,image_path FROM parts WHERE is_active=1 ORDER BY name')->fetchAll();
        $branches = $pdo->query('SELECT id,name FROM branches WHERE is_active=1 ORDER BY name')->fetchAll();
        page_heading(
            'Stock transfers',
            'Request inter-branch stock movements and follow every approval stage.',
            !is_owner() ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transferModal">＋ New transfer request</button>' : ''
        );
?>
        <section class="card">
            <div class="card-header table-filter-header">
                <span class="icon-heading">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    Transfer history</span>
                <form method="get" class="management-filter-bar table-filter-form table-filter-form-nowrap" data-auto-filter-form>
                    <input type="hidden" name="page" value="transfers">
                    <div class="table-filter-group" role="group" aria-label="Filter transfers by status">
                        <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected'] as $statusValue => $statusLabel): ?>
                            <label class="table-filter-chip">
                                <input type="radio" name="status" value="<?= e($statusValue) ?>"<?php if ($statusFilter === $statusValue): ?> checked<?php endif; ?>>
                                <span><?= e($statusLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <select class="form-select" id="transfer-branch" name="branch_id">
                            <option value="">All branches</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= (int)$branch['id'] ?>" <?= (int)$branchFilter === (int)$branch['id'] ? 'selected' : '' ?>><?= e($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <input class="form-control" id="transfer-search" name="q" value="<?= e($searchFilter) ?>" placeholder="Request, branch, or staff">
                    </div>
                    <div class="management-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=transfers">Reset</a>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>From branch</th>
                            <th>To branch</th>
                            <th>Requested by</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transfers as $transfer):
                            $itemStmt = $pdo->prepare('SELECT sti.quantity,p.name,p.image_path FROM stock_transfer_items sti JOIN parts p ON p.id=sti.part_id WHERE sti.transfer_id=?');
                            $itemStmt->execute([$transfer['id']]);
                            $items = $itemStmt->fetchAll(); ?>
                            <?php $historyStmt = $pdo->prepare('SELECT h.status,h.notes,h.created_at,u.name user_name FROM stock_transfer_history h JOIN users u ON u.id=h.user_id WHERE h.transfer_id=? ORDER BY h.created_at,h.id');
                            $historyStmt->execute([$transfer['id']]);
                            $history = $historyStmt->fetchAll(); ?>
                            <tr>
                                <td>#<?= (int)$transfer['id'] ?></td>
                                <td><?= e($transfer['from_name']) ?></td>
                                <td><?= e($transfer['to_name']) ?></td>
                                <td><?= e($transfer['requester']) ?></td>
                                <td><?php foreach ($items as $item): ?><span class="transfer-history-item"><?php if (!empty($item['image_path'])): ?><img src="<?= e(BASE_URL . '/' . ltrim($item['image_path'], '/')) ?>" alt="<?= e($item['name']) ?>"><?php else: ?><span class="transfer-history-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></span><?php endif; ?><span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?></span></span><?php endforeach; ?></td>
                                <td><?= status_badge($transfer['status']) ?><?php if ($transfer['review_notes']): ?><small class="d-block text-muted"><?= e($transfer['review_notes']) ?></small><?php endif; ?><?php foreach ($history as $event): ?><small class="d-block text-muted"><?= e($event['status']) ?> · <?= e($event['user_name']) ?> · <?= e(date('M j g:i A', strtotime($event['created_at']))) ?><?= $event['notes'] ? ' · ' . e($event['notes']) : '' ?></small><?php endforeach; ?></td>
                                <td><?= e(date('M j, Y', strtotime($transfer['created_at']))) ?></td>
                                <td class="table-actions transfer-actions"><?php if (is_owner() && $transfer['status'] === 'Pending'): ?><form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="module" value="transfers"><input type="hidden" name="transfer_id" value="<?= (int)$transfer['id'] ?>"><input type="hidden" name="return_page" value="transfers"><input class="form-control form-control-sm transfer-review-note" name="review_notes" placeholder="Note" maxlength="255"><button class="btn btn-sm btn-success" name="action" value="transfer_approve">Approve</button><button class="btn btn-sm btn-outline-danger" name="action" value="transfer_reject">Reject</button></form><?php else: ?>—<?php endif; ?></td>
                            </tr>
                        <?php endforeach;
                        if (!$transfers): ?><tr>
                                <td colspan="8">
                                    <div class="empty-state"><b>No stock transfers yet</b>Requests and their status history appear here.</div>
                                </td>
                            </tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php if (!is_owner()): $branches = $pdo->prepare('SELECT id,name FROM branches WHERE is_active=1 AND id<>?');
            $branches->execute([(int)$user['branch_id']]); ?>
            <div class="modal fade" id="transferModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                            <div class="modal-header">
                                <h5 class="modal-title">New transfer request</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <?= csrf_field() ?><input type="hidden" name="module" value="transfers"><input type="hidden" name="action" value="transfer_request"><input type="hidden" name="from_branch_id" value="<?= (int)$user['branch_id'] ?>"><input type="hidden" name="return_page" value="transfers">
                                <label class="form-label">Destination branch</label><select class="form-select mb-3" name="to_branch_id" required><?php foreach ($branches->fetchAll() as $branch): ?><option value="<?= (int)$branch['id'] ?>"><?= e($branch['name']) ?></option><?php endforeach; ?></select>
                                <div data-transfer-items>
                                    <div class="transfer-item-row">
                                        <div class="transfer-part-preview" data-transfer-part-preview><span class="transfer-part-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></span></div>
                                        <select class="form-select" name="part_id[]" data-transfer-part-select required>
                                            <option value="">Select a part</option><?php foreach ($parts as $part): ?><option value="<?= (int)$part['id'] ?>" data-image="<?= !empty($part['image_path']) ? e(BASE_URL . '/' . ltrim($part['image_path'], '/')) : '' ?>"><?= e($part['name']) ?> · <?= e($part['sku']) ?></option><?php endforeach; ?>
                                        </select><input class="form-control" type="number" name="item_quantity[]" min="1" placeholder="Quantity" required><button class="btn btn-outline-danger" type="button" data-remove-row>×</button>
                                    </div>
                                </div>
                                <template data-transfer-template>
                                    <div class="transfer-item-row">
                                        <div class="transfer-part-preview" data-transfer-part-preview><span class="transfer-part-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></span></div>
                                        <select class="form-select" name="part_id[]" data-transfer-part-select required>
                                            <option value="">Select a part</option><?php foreach ($parts as $part): ?><option value="<?= (int)$part['id'] ?>" data-image="<?= !empty($part['image_path']) ? e(BASE_URL . '/' . ltrim($part['image_path'], '/')) : '' ?>"><?= e($part['name']) ?> · <?= e($part['sku']) ?></option><?php endforeach; ?>
                                        </select><input class="form-control" type="number" name="item_quantity[]" min="1" placeholder="Quantity" required><button class="btn btn-outline-danger" type="button" data-remove-row>×</button>
                                    </div>
                                </template>
                                <button class="btn btn-sm btn-outline-primary" type="button" data-add-transfer-row>＋ Add item</button><label class="form-label d-block mt-3">Request note</label><input class="form-control" name="request_notes" maxlength="255">
                            </div>
                            <div class="modal-footer"><button class="btn btn-primary">Send request</button></div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
<?php
        break;
}
