<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function env_val(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return $v;
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string) $_SERVER[$key];
    }
    return $default;
}

$checkDb = ($_GET['check_db'] ?? '0') === '1';
$dbHost = env_val('DB_HOST');
$dbStatus = $dbHost ? 'not_checked' : 'disabled';
$dbError = null;
$httpCode = 200;

if ($checkDb && $dbHost) {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $dbHost,
            env_val('DB_PORT', '3306'),
            env_val('DB_DATABASE', 'cuidador_smoke')
        );
        $pdo = new PDO($dsn, env_val('DB_USERNAME', ''), env_val('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ]);
        $pdo->query('SELECT 1');
        $dbStatus = 'ok';
    } catch (Throwable $e) {
        $dbStatus = 'error';
        $dbError = $e->getMessage();
        $httpCode = 503;
    }
}

http_response_code($httpCode);

$payload = [
    'status' => $httpCode === 200 ? 'ok' : 'degraded',
    'app' => env_val('APP_NAME', 'Cuidador Digital AWS Smoke Test'),
    'env' => env_val('APP_ENV', 'local'),
    'php' => PHP_VERSION,
    'hostname' => gethostname() ?: 'unknown',
    'database' => $dbStatus,
    'timestamp_utc' => gmdate('c'),
];

if ($dbError !== null) {
    $payload['database_error'] = $dbError;
}

echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
