<?php

declare(strict_types=1);

$environmentBaseUrl = getenv('HAM_BASE_URL');
$baseUrl = is_string($environmentBaseUrl) && trim($environmentBaseUrl) !== ''
    ? rtrim(trim($environmentBaseUrl), '/')
    : null;

if ($baseUrl === null && isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
    $host = trim($_SERVER['HTTP_HOST']);
    if (preg_match('/\A(?:\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(?::\d{1,5})?\z/', $host) === 1) {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (
                isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
                && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
            )
        );
        $scheme = $isHttps ? 'https' : 'http';

        $scriptName = isset($_SERVER['SCRIPT_NAME']) && is_string($_SERVER['SCRIPT_NAME'])
            ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME'])
            : '/';
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        $encodedBasePath = '';
        foreach (explode('/', trim($basePath, '/')) as $segment) {
            if ($segment !== '') {
                $encodedBasePath .= '/' . rawurlencode(rawurldecode($segment));
            }
        }

        $baseUrl = $scheme . '://' . $host . $encodedBasePath;
    }
}

if ($baseUrl === null) {
    $baseUrl = 'http://localhost/HERBANDANGE%20MOTORSHOP';
}

$config = [
    'base_url' => $baseUrl,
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
