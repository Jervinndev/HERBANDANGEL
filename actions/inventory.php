<?php
// Inventory mutations; manager permissions and branch scope are checked here and by the router.
$modulePermissions = ['part_create' => 'inventory', 'part_update' => 'inventory', 'part_toggle' => 'inventory', 'part_delete' => 'inventory', 'stock_move' => 'inventory', 'category_create' => 'inventory', 'category_update' => 'inventory', 'category_toggle' => 'inventory', 'category_delete' => 'inventory'];
if (!isset($modulePermissions[$action])) {
    http_response_code(400);
    exit('Unknown action.');
}
require_module($modulePermissions[$action]);

function inventory_upload_part_image(): ?string
{
    if (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_ERROR) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The part image could not be uploaded.');
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('The part image is invalid.');
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new InvalidArgumentException('The part image must be 3 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        throw new InvalidArgumentException('Only JPG, PNG, and WebP images are allowed.');
    }

    $uploadDirectory = BASE_PATH . '/uploads/parts';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The upload directory could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('The part image could not be saved.');
    }

    return 'uploads/parts/' . $filename;
}

switch ($action) {
        case 'category_create':
            if (!can_manage()) throw new RuntimeException('Only managers may create categories.');
            $name = post_string('name', 80);
            $check = $pdo->prepare('SELECT id FROM categories WHERE name=? LIMIT 1');
            $check->execute([$name]);
            if ($check->fetchColumn()) throw new InvalidArgumentException('That category already exists.');
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
            log_activity($pdo, 'category_created', 'category', (string)$pdo->lastInsertId(), $name);
            flash('success', 'Category created.');
            break;
        case 'category_update':
            if (!can_manage()) throw new RuntimeException('Only managers may update categories.');
            $categoryId = post_int('category_id', 1);
            $name = post_string('name', 80);
            $check = $pdo->prepare('SELECT id,name FROM categories WHERE id=? LIMIT 1');
            $check->execute([$categoryId]);
            $existing = $check->fetch();
            if (!$existing) throw new InvalidArgumentException('The category could not be found.');
            $duplicate = $pdo->prepare('SELECT id FROM categories WHERE id<>? AND name=? LIMIT 1');
            $duplicate->execute([$categoryId, $name]);
            if ($duplicate->fetchColumn()) throw new InvalidArgumentException('That category already exists.');
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name, $categoryId]);
            $pdo->prepare('UPDATE parts SET category=? WHERE category=?')->execute([$name, $existing['name']]);
            $pdo->commit();
            log_activity($pdo, 'category_updated', 'category', (string)$categoryId, $name);
            flash('success', 'Category updated.');
            break;
        case 'category_toggle':
            if (!can_manage()) throw new RuntimeException('Only managers may change category status.');
            $categoryId = post_int('category_id', 1);
            $check = $pdo->prepare('SELECT name,is_active FROM categories WHERE id=? LIMIT 1');
            $check->execute([$categoryId]);
            $category = $check->fetch();
            if (!$category) throw new InvalidArgumentException('The category could not be found.');
            $newStatus = (int)$category['is_active'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE categories SET is_active=? WHERE id=?')->execute([$newStatus, $categoryId]);
            log_activity($pdo, 'category_status_changed', 'category', (string)$categoryId, $category['name']);
            flash('success', $newStatus === 1 ? 'Category activated.' : 'Category deactivated.');
            break;
        case 'category_delete':
            if (!can_manage()) throw new RuntimeException('Only managers may delete categories.');
            $categoryId = post_int('category_id', 1);
            $check = $pdo->prepare('SELECT name FROM categories WHERE id=? LIMIT 1');
            $check->execute([$categoryId]);
            $category = $check->fetch();
            if (!$category) throw new InvalidArgumentException('The category could not be found.');
            $used = $pdo->prepare('SELECT 1 FROM parts WHERE category=? LIMIT 1');
            $used->execute([$category['name']]);
            if ($used->fetchColumn()) throw new InvalidArgumentException('Categories used by parts cannot be deleted.');
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$categoryId]);
            log_activity($pdo, 'category_deleted', 'category', (string)$categoryId, $category['name']);
            flash('success', 'Category deleted.');
            break;
        case 'part_create':
            if (!can_manage()) throw new RuntimeException('Only managers may add inventory parts.');
            $sku = strtoupper(post_string('sku', 60));
            $barcode = post_string('barcode', 80, false);
            $name = post_string('name', 160);
            $category = post_string('category', 80);
            $brand = post_string('brand', 80, false);
            $imagePath = inventory_upload_part_image();
            $unitCost = post_amount('unit_cost');
            $price = post_amount('selling_price');
            $reorder = post_int('reorder_level', 0);
            if (is_owner()) {
                $selectedBranch=require_branch_match(post_int('branch_id',1));
            } else {
                $selectedBranch=(int)$user['branch_id'];
            }
            $supplierId=filter_var($_POST['supplier_id']??null,FILTER_VALIDATE_INT)?:null;
            if($supplierId){$supplierCheck=$pdo->prepare('SELECT id FROM suppliers WHERE id=? AND is_active=1');$supplierCheck->execute([$supplierId]);if(!$supplierCheck->fetchColumn())throw new InvalidArgumentException('Choose an active supplier.');}
            $branchCheck=$pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');$branchCheck->execute([$selectedBranch]);
            if(!$branchCheck->fetchColumn())throw new InvalidArgumentException('Choose an active branch.');
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('INSERT INTO parts (sku,barcode,name,category,brand,image_path,supplier_id,unit_cost,selling_price,reorder_level) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$sku,$barcode !== '' ? $barcode : null,$name,$category,$brand !== '' ? $brand : null,$imagePath,$supplierId,$unitCost,$price,$reorder]);
            $partId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO branch_inventory (branch_id,part_id,quantity) SELECT id,?,0 FROM branches WHERE is_active=1')->execute([$partId]);
            $pdo->commit();
            log_activity($pdo, 'part_created', 'part', (string)$partId, $sku);
            flash('success', 'Part added to the inventory catalog.');
            break;
        case 'part_update':
            if (!can_manage()) throw new RuntimeException('Only managers may update inventory parts.');
            $partId = post_int('part_id', 1);
            $sku = strtoupper(post_string('sku', 60));
            $barcode = post_string('barcode', 80, false);
            $name = post_string('name', 160);
            $category = post_string('category', 80);
            $brand = post_string('brand', 80, false);
            $unitCost = post_amount('unit_cost');
            $price = post_amount('selling_price');
            $reorder = post_int('reorder_level', 0);
            $supplierInput = trim((string)($_POST['supplier_id'] ?? ''));
            $supplierId = $supplierInput === '' ? null : filter_var($supplierInput, FILTER_VALIDATE_INT);
            if ($supplierInput !== '' && ($supplierId === false || $supplierId < 1)) {
                throw new InvalidArgumentException('Choose a valid supplier.');
            }
            $partCheck = $pdo->prepare('SELECT image_path, supplier_id FROM parts WHERE id=? AND is_active=1');
            $partCheck->execute([$partId]);
            $existingPart = $partCheck->fetch();
            if (!$existingPart) {
                throw new InvalidArgumentException('The inventory part could not be found.');
            }
            if ($supplierId) {
                $supplierCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id=? AND is_active=1');
                $supplierCheck->execute([$supplierId]);
                if (!$supplierCheck->fetchColumn() && $supplierId !== (int)($existingPart['supplier_id'] ?? 0)) {
                    throw new InvalidArgumentException('Choose an active supplier.');
                }
            }

            $barcodeValue = $barcode !== '' ? $barcode : null;
            $skuCheck = $pdo->prepare('SELECT id FROM parts WHERE id <> ? AND sku = ? LIMIT 1');
            $skuCheck->execute([$partId, $sku]);
            $barcodeCheck = null;
            if ($barcodeValue !== null) {
                $barcodeCheck = $pdo->prepare('SELECT id FROM parts WHERE id <> ? AND barcode = ? LIMIT 1');
                $barcodeCheck->execute([$partId, $barcodeValue]);
            }
            if ($skuCheck->fetchColumn() || ($barcodeCheck && $barcodeCheck->fetchColumn())) {
                throw new InvalidArgumentException('That SKU or barcode is already assigned to another part.');
            }

            $imagePath = inventory_upload_part_image() ?? $existingPart['image_path'];
            $update = $pdo->prepare(
                'UPDATE parts
                 SET sku=?, barcode=?, name=?, category=?, brand=?, image_path=?, supplier_id=?,
                     unit_cost=?, selling_price=?, reorder_level=?
                 WHERE id=? AND is_active=1'
            );
            $update->execute([
                $sku,
                $barcodeValue,
                $name,
                $category,
                $brand !== '' ? $brand : null,
                $imagePath,
                $supplierId,
                $unitCost,
                $price,
                $reorder,
                $partId,
            ]);
            log_activity($pdo, 'part_updated', 'part', (string)$partId, $sku);
            flash('success', 'Part details updated.');
            break;
        case 'part_toggle':
            if (!can_manage()) throw new RuntimeException('Only managers may change inventory part availability.');
            $partId = post_int('part_id', 1);
            $pdo->beginTransaction();
            $partStmt = $pdo->prepare('SELECT name,is_active FROM parts WHERE id=? FOR UPDATE');
            $partStmt->execute([$partId]);
            $part = $partStmt->fetch();
            if (!$part) throw new RuntimeException('Inventory part not found.');
            $newStatus = (int)$part['is_active'] === 1 ? 0 : 1;
            if ($newStatus === 0) {
                $stockStmt = $pdo->prepare('SELECT COUNT(*) FROM branch_inventory WHERE part_id=? AND quantity<>0');
                $stockStmt->execute([$partId]);
                if ((int)$stockStmt->fetchColumn() > 0) {
                    throw new RuntimeException('Parts with stock in any branch must remain active. Move or sell the stock first.');
                }
            }
            $pdo->prepare('UPDATE parts SET is_active=? WHERE id=?')->execute([$newStatus, $partId]);
            $pdo->commit();
            log_activity($pdo, $newStatus ? 'part_activated' : 'part_deactivated', 'part', (string)$partId, $part['name']);
            flash('success', $newStatus ? 'Part activated.' : 'Part deactivated. Its history remains available.');
            break;
        case 'part_delete':
            if (!can_manage()) throw new RuntimeException('Only managers may delete inventory parts.');
            $partIds = [];
            if (isset($_POST['part_ids']) && is_array($_POST['part_ids'])) {
                foreach ($_POST['part_ids'] as $submittedId) {
                    $id = filter_var($submittedId, FILTER_VALIDATE_INT);
                    if ($id !== false && $id > 0) $partIds[(int)$id] = (int)$id;
                }
            } elseif (isset($_POST['part_id'])) {
                $partIds[(int)post_int('part_id', 1)] = (int)post_int('part_id', 1);
            }
            if (!$partIds) throw new InvalidArgumentException('Select at least one unused inventory part.');
            $pdo->beginTransaction();
            $deletedNames = [];
            foreach ($partIds as $partId) {
                $partStmt = $pdo->prepare('SELECT name FROM parts WHERE id=? FOR UPDATE');
                $partStmt->execute([$partId]);
                $partName = $partStmt->fetchColumn();
                if (!$partName) throw new RuntimeException('One of the selected inventory parts could not be found.');
                $usageStmt = $pdo->prepare(
                    'SELECT
                        (SELECT COUNT(*) FROM branch_inventory WHERE part_id=? AND quantity<>0) stock_row_count,
                        (SELECT COUNT(*) FROM inventory_batches WHERE part_id=?) batch_count,
                        (SELECT COUNT(*) FROM stock_movements WHERE part_id=?) movement_count,
                        (SELECT COUNT(*) FROM stock_transfer_items WHERE part_id=?) transfer_count,
                        (SELECT COUNT(*) FROM job_order_parts WHERE part_id=?) job_count,
                        (SELECT COUNT(*) FROM transaction_details WHERE part_id=?) sale_count'
                );
                $usageStmt->execute([$partId, $partId, $partId, $partId, $partId, $partId]);
                $usage = $usageStmt->fetch();
                if ((int)$usage['stock_row_count'] > 0
                    || (int)$usage['batch_count'] > 0
                    || (int)$usage['movement_count'] > 0
                    || (int)$usage['transfer_count'] > 0
                    || (int)$usage['job_count'] > 0
                    || (int)$usage['sale_count'] > 0) {
                    throw new RuntimeException('One of the selected parts has stock or history and cannot be deleted. Deactivate it instead when all branch stock is zero.');
                }
                $pdo->prepare('DELETE FROM parts WHERE id=?')->execute([$partId]);
                $deletedNames[] = $partName;
                log_activity($pdo, 'part_deleted', 'part', (string)$partId, $partName);
            }
            $pdo->commit();
            flash('success', count($deletedNames) === 1 ? 'Unused inventory part deleted.' : count($deletedNames) . ' unused inventory parts deleted.');
            break;
        case 'stock_move':
            if (!can_manage()) throw new RuntimeException('Only managers may record stock movements.');
            $branch = require_branch_match(post_int('branch_id', 1));
            $branchCheck = $pdo->prepare('SELECT id FROM branches WHERE id=? AND is_active=1');
            $branchCheck->execute([$branch]);
            if (!$branchCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active branch.');
            $part = post_int('part_id', 1);
            $quantity = post_int('quantity', 1);
            $partCheck = $pdo->prepare('SELECT id FROM parts WHERE id=? AND is_active=1');
            $partCheck->execute([$part]);
            if (!$partCheck->fetchColumn()) throw new InvalidArgumentException('Choose an active inventory part.');
            $type = (string)($_POST['movement_type'] ?? '');
            if (!in_array($type, ['IN', 'OUT'], true)) throw new InvalidArgumentException('Choose stock in or stock out.');
            $unitCost = $type === 'IN' ? post_amount('unit_cost') : 0.0;
            $notes = post_string('notes', 255, false);
            $pdo->beginTransaction();
            ensure_inventory_row($pdo, $branch, $part);
            if ($type === 'IN') {
                $movementCost = $unitCost;
                $pdo->prepare('UPDATE branch_inventory SET quantity=quantity+? WHERE branch_id=? AND part_id=?')->execute([$quantity, $branch, $part]);
                $pdo->prepare('INSERT INTO inventory_batches (branch_id,part_id,quantity_remaining,unit_cost) VALUES (?,?,?,?)')->execute([$branch, $part, $quantity, $unitCost]);
                $movement = 'IN';
            } else {
                $movementCost = consume_fifo($pdo, $branch, $part, $quantity);
                $pdo->prepare('UPDATE branch_inventory SET quantity=quantity-? WHERE branch_id=? AND part_id=?')->execute([$quantity,$branch,$part]);
                $movement='OUT';
            }
            $pdo->prepare('INSERT INTO stock_movements (branch_id,part_id,user_id,movement_type,quantity,unit_cost,notes) VALUES (?,?,?,?,?,?,?)')
                ->execute([$branch, $part, $user['id'], $movement, $quantity, $movementCost, $notes ?: null]);
            $pdo->commit();
            log_activity($pdo, 'stock_' . $type, 'part', (string)$part, "{$quantity} units; {$notes}");
            flash('success', 'Stock movement recorded.');
            break;
}
