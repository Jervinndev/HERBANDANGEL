<?php
// Redirects legacy receipt URLs through the authenticated report router.
require __DIR__ . '/config/config.php';
$query = http_build_query([
    'report' => 'receipt',
    'id' => $_GET['id'] ?? '',
]);
header('Location: ' . BASE_URL . '/index.php?' . $query);
exit;
