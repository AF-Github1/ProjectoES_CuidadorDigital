<?php

declare(strict_types=1);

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

function log_structured(string $level, string $event, array $context = []): void
{
    $entry = json_encode([
        'timestamp' => gmdate('c'),
        'level' => $level,
        'app' => env_val('APP_NAME', 'cuidador-digital-smoke'),
        'env' => env_val('APP_ENV', 'local'),
        'event' => $event,
        'context' => $context,
    ], JSON_UNESCAPED_SLASHES);

    error_log((string) $entry);
}

$appName = env_val('APP_NAME', 'Cuidador Digital — AWS Smoke Test');
$appEnv = env_val('APP_ENV', 'local');
$awsRegion = env_val('AWS_REGION', 'n/a');
$dbHost = env_val('DB_HOST');
$dbPort = env_val('DB_PORT', '3306');
$dbName = env_val('DB_DATABASE', 'cuidador_smoke');
$dbUser = env_val('DB_USERNAME', '');
$dbPass = env_val('DB_PASSWORD', '');

$dbConnected = false;
$dbVersion = null;
$dbError = null;
$recentRows = [];
$flashMessage = null;

if ($dbHost) {
    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 4,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $dbConnected = true;
        $dbVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS smoke_checks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                note VARCHAR(160) NOT NULL,
                client_ip VARCHAR(64) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'write_db') {
            $note = trim((string) ($_POST['note'] ?? 'Terraform + RDS check'));
            $note = mb_substr($note !== '' ? $note : 'Terraform + RDS check', 0, 160);
            $ip = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $stmt = $pdo->prepare('INSERT INTO smoke_checks (note, client_ip) VALUES (:note, :ip)');
            $stmt->execute(['note' => $note, 'ip' => mb_substr($ip, 0, 64)]);
            log_structured('info', 'db_write_smoke_ok', ['note' => $note]);
            $flashMessage = 'Row inserted into AWS RDS MySQL and structured log emitted.';
        }

        $recentRows = $pdo->query('SELECT id, note, client_ip, created_at FROM smoke_checks ORDER BY id DESC LIMIT 10')->fetchAll();
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
        log_structured('error', 'db_connection_failed', ['error' => $dbError]);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'emit_log') {
    log_structured('info', 'manual_cloudwatch_smoke_log', [
        'hostname' => gethostname() ?: 'unknown',
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '/',
    ]);
    $flashMessage = 'Structured JSON log written to PHP error_log (streamed to CloudWatch Logs on Elastic Beanstalk).';
}

$azoresTz = new DateTimeZone('Atlantic/Azores');
$nowAzores = (new DateTimeImmutable('now', $azoresTz))->format('Y-m-d H:i:s T');
$nowUtc = gmdate('Y-m-d H:i:s') . ' UTC';
$extensions = ['pdo_mysql', 'mbstring', 'openssl', 'json', 'curl'];
?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 24px; }
        .wrap { max-width: 820px; margin: 0 auto; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 18px 20px; margin-bottom: 16px; }
        h1 { margin: 0 0 6px; font-size: 1.5rem; }
        h2 { margin: 0 0 12px; font-size: 1.1rem; color: #93c5fd; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
        .ok { background: #065f46; color: #a7f3d0; }
        .warn { background: #78350f; color: #fde68a; }
        .err { background: #7f1d1d; color: #fecaca; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #334155; }
        code { background: #0f172a; padding: 2px 6px; border-radius: 4px; color: #7dd3fc; }
        button { background: #2563eb; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; cursor: pointer; font-weight: 600; }
        button:hover { background: #1d4ed8; }
        input[type=text] { background: #0f172a; color: #e2e8f0; border: 1px solid #475569; border-radius: 6px; padding: 8px 10px; width: 260px; }
        .flash { background: #1e3a8a; border: 1px solid #3b82f6; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        a { color: #60a5fa; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></h1>
        <p style="margin:0;color:#94a3b8;">
            Terraform + AWS Elastic Beanstalk + RDS MySQL + CloudWatch connectivity check.
            &nbsp;|&nbsp; <a href="/health.php">/health.php</a>
            &nbsp;|&nbsp; <a href="/health.php?check_db=1">/health.php?check_db=1</a>
        </p>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="flash"><?= htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>1. Runtime &amp; Hosting (Elastic Beanstalk)</h2>
        <table>
            <tr><th>Status</th><td><span class="badge ok">ONLINE</span></td></tr>
            <tr><th>Environment</th><td><code><?= htmlspecialchars($appEnv, ENT_QUOTES, 'UTF-8') ?></code> (Region: <code><?= htmlspecialchars($awsRegion, ENT_QUOTES, 'UTF-8') ?></code>)</td></tr>
            <tr><th>PHP Version</th><td><code><?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></code></td></tr>
            <tr><th>Host</th><td><code><?= htmlspecialchars(gethostname() ?: 'unknown', ENT_QUOTES, 'UTF-8') ?></code></td></tr>
            <tr><th>Time</th><td><?= htmlspecialchars($nowAzores, ENT_QUOTES, 'UTF-8') ?> &nbsp;(<?= htmlspecialchars($nowUtc, ENT_QUOTES, 'UTF-8') ?>)</td></tr>
            <tr>
                <th>PHP Extensions (Laravel reqs)</th>
                <td>
                    <?php foreach ($extensions as $ext): ?>
                        <?php $loaded = extension_loaded($ext); ?>
                        <span class="badge <?= $loaded ? 'ok' : 'err' ?>"><?= htmlspecialchars($ext, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="card">
        <h2>2. Database Persistence (AWS RDS MySQL)</h2>
        <?php if (!$dbHost): ?>
            <p><span class="badge warn">NOT CONFIGURED</span> Set <code>enable_rds = true</code> in Terraform (or <code>DB_HOST</code> locally) to test RDS MySQL.</p>
        <?php elseif ($dbConnected): ?>
            <p>
                <span class="badge ok">CONNECTED</span>
                Host: <code><?= htmlspecialchars($dbHost, ENT_QUOTES, 'UTF-8') ?></code> |
                DB: <code><?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></code> |
                MySQL: <code><?= htmlspecialchars((string) $dbVersion, ENT_QUOTES, 'UTF-8') ?></code>
            </p>
            <form method="post" style="margin: 12px 0;">
                <input type="hidden" name="action" value="write_db">
                <input type="text" name="note" value="Deploy verified from browser" maxlength="160">
                <button type="submit">Test RDS Write (INSERT)</button>
            </form>
            <?php if ($recentRows !== []): ?>
                <table>
                    <thead><tr><th>ID</th><th>Note</th><th>Client IP</th><th>Created At</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentRows as $row): ?>
                        <tr>
                            <td><?= (int) $row['id'] ?></td>
                            <td><?= htmlspecialchars((string) $row['note'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><code><?= htmlspecialchars((string) $row['client_ip'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><?= htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#94a3b8;">Table <code>smoke_checks</code> exists and is empty. Click <strong>Test RDS Write</strong> above.</p>
            <?php endif; ?>
        <?php else: ?>
            <p><span class="badge err">CONNECTION FAILED</span></p>
            <pre style="white-space:pre-wrap;color:#fecaca;"><?= htmlspecialchars((string) $dbError, ENT_QUOTES, 'UTF-8') ?></pre>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>3. Structured Logging (CloudWatch Logs)</h2>
        <p style="color:#94a3b8;margin-top:0;">Emits a JSON log line via <code>error_log()</code> so you can confirm it shows up in AWS CloudWatch Logs.</p>
        <form method="post">
            <input type="hidden" name="action" value="emit_log">
            <button type="submit">Emit Test Log Entry</button>
        </form>
    </div>
</div>
</body>
</html>
