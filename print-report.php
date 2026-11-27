<?php
// Redirects legacy print URLs through the authenticated report router.
require __DIR__ . '/config/config.php';
$query = http_build_query([
    'report' => 'pdf',
    'type' => $_GET['type'] ?? '',
    'branch_id' => $_GET['branch_id'] ?? null,
]);
header('Location: ' . BASE_URL . '/index.php?' . $query);
exit;
