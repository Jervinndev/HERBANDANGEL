<?php
if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
// Renders the help page; access is checked by the index router (all signed-in roles with help access).
switch ($page_view) {
                case 'help':
                    page_heading('Help & FAQ', 'Quick guidance for staff using the Herb & Angel Motorshop workspace.');
                    ?><section class="card">
            <div class="card-body">
                <?php foreach (
                        [
                            ['How do I record new stock?', 'Open Inventory and use Record stock movement → Stock in. Enter the item, quantity, unit cost, and supplier or delivery reference. Each stock-in creates a FIFO cost batch.'],
                            ['How are sales and receipts handled?', 'Open Point of sale, search or scan an item, add it to the cart, select payment, and complete checkout. A receipt is created automatically and can be printed from Sales history.'],
                            ['How do I request stock from another branch?', 'Branch managers open Stock transfers, create a request, select the receiving branch and item quantities, and send it to the owner for approval. Approval moves stock out/in automatically.'],
                            ['How does customer credit work?', 'Select Customer credit at checkout, choose a customer, record any amount paid and set a due date. Customer credit shows the remaining balance; receive full or partial payments there.'],
                            ['How do mechanics update a repair?', 'Mechanics use Job orders to view their assigned queue and change status to In Progress, Completed, or Released. Appointments are available under Mechanic schedule.'],
                            ['How do I reset my password?', 'Use Forgot your password on the sign-in page. The reset email must be deliverable from the XAMPP PHP mail configuration. Reset links expire after one hour.'],
                            ['Who can view cross-branch data?', 'Only Super Admin accounts can view all branch records. Admin, cashier, and mechanic accounts are restricted to their assigned branch and role permissions.'],
                            ['How do I export reports?', 'Open Reports and choose a CSV download. CSV files can be opened in Microsoft Excel. Print receipts using the receipt page print button.'],
                        ] as [$q, $a]
                    ): ?><div class="faq-item">
                        <div class="fw-semibold mb-1"><?= e($q) ?></div>
                        <div class="text-muted"><?= e($a) ?></div>
                    </div><?php endforeach; ?>
            </div>
        </section><?php break;
}
