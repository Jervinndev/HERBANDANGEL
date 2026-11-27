<?php
// Prints the stock report; access is limited to signed-in report users.
if (!current_user()) redirect('login.php');
require_module('reports');
require_once BASE_PATH . '/reports/lib/pdf-base.php';
$branch = (int)($_GET['branch_id'] ?? 0);
if (!is_owner()) $branch = (int)current_user()['branch_id'];
$params = $branch ? [$branch] : [];
$branchClause = $branch ? ' AND t.branch_id=?' : '';
$branchClauseJobs = $branch ? ' AND j.branch_id=?' : '';
$title = 'Stock report';
$clause = $branch ? ' WHERE bi.branch_id=?' : '';
$sql = "SELECT b.name branch,p.sku,p.name part,p.category,bi.quantity,p.reorder_level,p.unit_cost,p.selling_price FROM branch_inventory bi JOIN branches b ON b.id=bi.branch_id JOIN parts p ON p.id=bi.part_id{$clause} ORDER BY b.name,p.name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
pdf_report_document($title, $rows);
