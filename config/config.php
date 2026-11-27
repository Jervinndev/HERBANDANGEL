<?php

declare(strict_types=1);

$config = [
    'base_url' => getenv('HAM_BASE_URL') ?: 'http://localhost/HERBANDANGE%20MOTORSHOP',
    'db' => [
        'host' => getenv('HAM_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('HAM_DB_PORT') ?: '3306',
        'name' => getenv('HAM_DB_NAME') ?: 'ham_motorshop',
        'user' => getenv('HAM_DB_USER') ?: 'root',
        'pass' => getenv('HAM_DB_PASS') ?: '',
    ],
    'session_timeout' => 1800,
];

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}
if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim($config['base_url'], '/'));
}

return $config;
