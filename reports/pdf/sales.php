<?php
// Prints the sales report; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
require_once BASE_PATH . '/reports/lib/pdf-base.php';
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$params = $branch ? [$branch] : [];
$branchClause = $branch ? ' AND t.branch_id=?' : '';
$branchClauseJobs = $branch ? ' AND j.branch_id=?' : '';
$title = 'Sales report';
$sql = "SELECT t.receipt_no,b.name branch,t.created_at,t.status,c.name customer,t.total,t.payment_method FROM transactions t JOIN branches b ON b.id=t.branch_id LEFT JOIN customers c ON c.id=t.customer_id WHERE t.status='Completed' AND t.created_at>=DATE_SUB(CURDATE(),INTERVAL 30 DAY){$branchClause} ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
pdf_report_document($title, $rows);
