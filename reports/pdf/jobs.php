<?php
// Prints the jobs report; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
require_once BASE_PATH . '/reports/lib/pdf-base.php';
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$params = $branch ? [$branch] : [];
$branchClause = $branch ? ' AND t.branch_id=?' : '';
$branchClauseJobs = $branch ? ' AND j.branch_id=?' : '';
$title = 'Job order report';
$sql = "SELECT j.id,b.name branch,j.status,j.created_at,c.name customer,m.plate_no,m.make,m.model,u.name mechanic,j.labor_total,j.parts_total,j.warranty_until FROM job_orders j JOIN branches b ON b.id=j.branch_id JOIN customers c ON c.id=j.customer_id JOIN motorcycles m ON m.id=j.motorcycle_id LEFT JOIN users u ON u.id=j.mechanic_id WHERE 1=1{$branchClauseJobs} ORDER BY j.created_at DESC";
$params = $branch ? [$branch] : [];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
pdf_report_document($title, $rows);
