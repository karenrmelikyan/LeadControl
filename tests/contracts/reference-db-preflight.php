<?php

declare(strict_types=1);

[$script, $envFile, $expectedDatabase, $expectedUser] = $argv;
$env = parse_ini_file($envFile, false, INI_SCANNER_RAW);
if (!is_array($env) || ($env['DB_DATABASE'] ?? null) !== $expectedDatabase || ($env['DB_USERNAME'] ?? null) !== $expectedUser || ($env['DB_CONNECTION'] ?? null) !== 'mysql') {
    throw new RuntimeException('Environment target does not match the expected dedicated MySQL connection.');
}
$pdo = new PDO('mysql:host='.($env['DB_HOST'] ?? '').';port='.($env['DB_PORT'] ?? '').';dbname='.$expectedDatabase.';charset=utf8mb4', $expectedUser, $env['DB_PASSWORD'] ?? '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_TIMEOUT => 3,
]);
$actual = $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($actual !== $expectedDatabase) {
    throw new RuntimeException('Effective database mismatch.');
}
$grantText = implode(' ', array_map(static fn ($row) => (string) array_values($row)[0], $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_NUM)));
if (!str_contains($grantText, 'ON `'.$expectedDatabase.'`.*') || preg_match('/ON \*\.\* TO .* WITH GRANT OPTION/', $grantText)) {
    throw new RuntimeException('Database-scoped grant not confirmed.');
}
echo "VERIFIED {$expectedDatabase}: MySQL connection and database-scoped grant".PHP_EOL;
