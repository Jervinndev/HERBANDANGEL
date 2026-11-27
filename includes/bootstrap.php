<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set('Asia/Manila');

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['db']['host'],
        $config['db']['port'],
        $config['db']['name']
    );
    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Database connection failed. Check config/config.php and import database/schema.sql.');
}

// Add the column automatically for databases created before image support.
try {
    $columnCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $columnCheck->execute(['parts', 'image_path']);
    if ((int)$columnCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE parts ADD COLUMN image_path VARCHAR(255) NULL AFTER brand');
    }
} catch (PDOException $exception) {
    error_log('HAM schema migration error: ' . $exception->getMessage());
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
