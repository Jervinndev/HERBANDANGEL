<?php
// Exports the jobs report as CSV; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$whereJobs = $branch ? ' WHERE j.branch_id = ?' : '';
$params = $branch ? [$branch] : [];
$sql = "SELECT j.id,b.name AS branch,j.status,j.created_at,j.scheduled_at,j.released_at,c.name AS customer,m.plate_no,m.make,m.model,u.name AS mechanic,j.complaint,j.labor_total,j.parts_total,j.warranty_until FROM job_orders j JOIN branches b ON b.id=j.branch_id JOIN customers c ON c.id=j.customer_id JOIN motorcycles m ON m.id=j.motorcycle_id LEFT JOIN users u ON u.id=j.mechanic_id{$whereJobs} ORDER BY j.created_at DESC";
$filename = 'ham-job-orders-' . date('Ymd') . '.csv';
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
