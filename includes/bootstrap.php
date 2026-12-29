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

// Create category storage and seed categories from existing part records.
try {
    $tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='categories'");
    if ((int)$tableCheck->fetchColumn() === 0) {
        $pdo->exec("CREATE TABLE categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL UNIQUE,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        $pdo->exec("INSERT IGNORE INTO categories (name,is_active)
            SELECT DISTINCT TRIM(category),1 FROM parts
            WHERE category IS NOT NULL AND TRIM(category)<>''
            ORDER BY TRIM(category)");
    }
} catch (PDOException $exception) {
    error_log('HAM category schema migration error: ' . $exception->getMessage());
}

// Create team chat storage for databases created before chat support.
try {
    $tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chat_messages'");
    if ((int)$tableCheck->fetchColumn() === 0) {
        $pdo->exec("CREATE TABLE chat_messages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            message VARCHAR(2000) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_chat_created (created_at)
        ) ENGINE=InnoDB");
    }
} catch (PDOException $exception) {
    error_log('HAM chat schema migration error: ' . $exception->getMessage());
}

try {
    $tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chat_read_receipts'");
    if ((int)$tableCheck->fetchColumn() === 0) {
        $pdo->exec("CREATE TABLE chat_read_receipts (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            last_read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_chat_read_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }
} catch (PDOException $exception) {
    error_log('HAM chat read receipt schema migration error: ' . $exception->getMessage());
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
