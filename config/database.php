<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

$configPath = __DIR__ . '/local.php';

if (!file_exists($configPath)) {
    http_response_code(500);
    exit('Database configuration is missing.');
}

$config = require $configPath;

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $config['host'],
    $config['port'],
    $config['database']
);

try {
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    $pdo->exec("SET time_zone = '+05:30'");

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Database connection failed.');
}
