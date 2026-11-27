<?php
// Exports the sales report as CSV; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$where = $branch ? ' WHERE t.branch_id = ?' : '';
$params = $branch ? [$branch] : [];
$sql = "SELECT t.receipt_no,b.name AS branch,t.created_at,t.status,c.name AS customer,u.name AS cashier,t.subtotal,t.discount,t.total,t.amount_paid,t.change_due,t.payment_method FROM transactions t JOIN branches b ON b.id=t.branch_id JOIN users u ON u.id=t.cashier_id LEFT JOIN customers c ON c.id=t.customer_id{$where} ORDER BY t.created_at DESC";
$filename = 'ham-sales-' . date('Ymd') . '.csv';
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
