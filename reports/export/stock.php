<?php
// Exports the stock report as CSV; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$whereStock = $branch ? ' WHERE bi.branch_id = ?' : '';
$params = $branch ? [$branch] : [];
$sql = "SELECT b.name AS branch,p.sku,p.barcode,p.name,p.category,p.brand,bi.quantity,p.reorder_level,p.unit_cost,p.selling_price,(bi.quantity*p.unit_cost) AS stock_cost_value FROM branch_inventory bi JOIN branches b ON b.id=bi.branch_id JOIN parts p ON p.id=bi.part_id{$whereStock} ORDER BY b.name,p.name";
$filename = 'ham-stock-' . date('Ymd') . '.csv';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");
$first = true;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($first) {
        fputcsv($out, array_keys($row));
        $first = false;
    }
    $safe = array_map(static function ($value) {
        if (is_string($value) && preg_match('/^[\s]*[=+\-@]/', $value)) return "'" . $value;
        return $value;
    }, $row);
    fputcsv($out, $safe);
}
if ($first) fputcsv($out, ['No records']);
fclose($out);
