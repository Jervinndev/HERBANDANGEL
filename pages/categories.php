<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}

$categories = $pdo->query(
    "SELECT c.*,
        NOT EXISTS (SELECT 1 FROM parts p WHERE p.category=c.name) can_delete
     FROM categories c
     ORDER BY c.is_active DESC, c.name"
)->fetchAll();
$activeCount = count(array_filter($categories, fn($category) => (int)$category['is_active'] === 1));
$inactiveCount = count($categories) - $activeCount;

page_heading(
    'Category management',
    'Create and maintain the categories available in inventory and POS.',
    '<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#categoryCreateModal"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add category</button>'
);
?>
<div class="category-summary-grid">
    <section class="category-summary-card">
        <span class="category-summary-icon"><i class="bi bi-tags" aria-hidden="true"></i></span>
        <div><span>Total categories</span><strong><?= count($categories) ?></strong></div>
    </section>
    <section class="category-summary-card">
        <span class="category-summary-icon is-active"><i class="bi bi-check-circle" aria-hidden="true"></i></span>
        <div><span>Active</span><strong><?= $activeCount ?></strong></div>
    </section>
    <section class="category-summary-card">
        <span class="category-summary-icon is-inactive"><i class="bi bi-pause-circle" aria-hidden="true"></i></span>
        <div><span>Inactive</span><strong><?= $inactiveCount ?></strong></div>
    </section>
</div>

<section class="card category-management-card">
    <div class="card-header table-filter-header">
        <span class="icon-heading"><i class="bi bi-tags" aria-hidden="true"></i>Categories</span>
        <form class="management-filter-bar table-filter-form category-filter-form" data-table-filter-form data-table-filter-target="#categories-table">
            <div class="table-filter-group" role="group" aria-label="Filter categories by status">
                <?php foreach (['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'] as $statusValue => $statusLabel): ?>
                    <label class="table-filter-chip">
                        <input type="radio" name="category_status" data-table-filter-key="status" value="<?= e($statusValue) ?>"<?= $statusValue === '' ? ' checked' : '' ?>>
                        <span><?= e($statusLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div>
                <label class="visually-hidden" for="category-table-search">Search categories</label>
                <input class="form-control" id="category-table-search" type="search" data-table-filter-search placeholder="Search category name">
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-striped category-table" id="categories-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr data-filter-row data-filter-text="<?= e(mb_strtolower($category['name'])) ?>" data-status="<?= (int)$category['is_active'] === 1 ? 'active' : 'inactive' ?>">
                        <td><span class="category-name"><i class="bi bi-tag" aria-hidden="true"></i><strong><?= e($category['name']) ?></strong></span></td>
                        <td><?= (int)$category['is_active'] === 1 ? '<span class="badge badge-soft-green">Active</span>' : '<span class="badge badge-soft-red">Inactive</span>' ?></td>
                        <td><?= e(date('M j, Y', strtotime($category['created_at']))) ?></td>
                        <td>
                            <div class="category-row-actions">
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#categoryEdit<?= (int)$category['id'] ?>">Edit</button>
                                <form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="module" value="inventory">
                                    <input type="hidden" name="action" value="category_toggle">
                                    <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                                    <input type="hidden" name="return_page" value="categories">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int)$category['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                                <?php if ((int)$category['can_delete'] === 1): ?>
                                    <form method="post" action="<?= e(BASE_URL) ?>/actions.php" class="d-inline" data-confirm="Delete this unused category?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="module" value="inventory">
                                        <input type="hidden" name="action" value="category_delete">
                                        <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                                        <input type="hidden" name="return_page" value="categories">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr data-filter-empty<?= $categories ? ' hidden' : '' ?>><td colspan="4" class="text-center text-muted py-4">No matching categories.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<div class="modal fade" id="categoryCreateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                <?= csrf_field() ?>
                <input type="hidden" name="module" value="inventory">
                <input type="hidden" name="action" value="category_create">
                <input type="hidden" name="return_page" value="categories">
                <div class="modal-header"><h5 class="modal-title">Add category</h5><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><label class="form-label" for="category-create-name">Category name</label><input class="form-control" id="category-create-name" name="name" maxlength="80" required placeholder="e.g. Engine parts"></div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Create category</button></div>
            </form>
        </div>
    </div>
</div>

<?php foreach ($categories as $category): ?>
    <div class="modal fade" id="categoryEdit<?= (int)$category['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="<?= e(BASE_URL) ?>/actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="module" value="inventory">
                    <input type="hidden" name="action" value="category_update">
                    <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                    <input type="hidden" name="return_page" value="categories">
                    <div class="modal-header"><h5 class="modal-title">Edit category</h5><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body"><label class="form-label" for="category-edit-name-<?= (int)$category['id'] ?>">Category name</label><input class="form-control" id="category-edit-name-<?= (int)$category['id'] ?>" name="name" value="<?= e($category['name']) ?>" maxlength="80" required></div>
                    <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save changes</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
