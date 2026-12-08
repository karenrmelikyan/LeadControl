<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$env = parse_ini_file($root.'/.env.testing', false, INI_SCANNER_RAW);
if (!is_array($env) || ($env['DB_CONNECTION'] ?? null) !== 'mysql'
    || ($env['DB_DATABASE'] ?? null) !== 'leadcontrol_test'
    || ($env['DB_USERNAME'] ?? null) !== 'leadcontrol_test') {
    throw new RuntimeException('Tests require the dedicated LeadControl MySQL database.');
}
$pdo = new PDO('mysql:host='.$env['DB_HOST'].';port='.$env['DB_PORT'].';dbname='.$env['DB_DATABASE'].';charset=utf8mb4',
    $env['DB_USERNAME'], $env['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'leadcontrol_test') {
    throw new RuntimeException('Effective test database mismatch.');
}
unset($pdo);
foreach (['APP_ENV', 'DB_CONNECTION', 'DB_URL', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
    if (array_key_exists($key, $env)) {
        putenv($key.'='.$env[$key]); $_ENV[$key] = $env[$key]; $_SERVER[$key] = $env[$key];
    }
}
require $root.'/vendor/autoload.php';
