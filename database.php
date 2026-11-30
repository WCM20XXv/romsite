<?php
// Opens the connection to MySQL and puts it in $pdo.
// The settings come from config.php (your private copy, not in git).
// If you don't have one yet, config.example.php is used instead.

$config = file_exists(__DIR__ . '/config.php')
    ? require __DIR__ . '/config.php'
    : require __DIR__ . '/config.example.php';

// Environment variables win over the file, if they are set.
$host    = getenv('DB_HOST') ?: $config['host'];
$db      = getenv('DB_NAME') ?: $config['name'];
$user    = getenv('DB_USER') ?: $config['user'];
$pass    = getenv('DB_PASS') !== false ? getenv('DB_PASS') : $config['pass'];
$port    = getenv('DB_PORT') ?: $config['port'];
$charset = $config['charset'] ?? 'utf8mb4';
$dbDebug = !empty($config['debug']);

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Write the real reason to the server's error log, but don't show it
    // to visitors: it can reveal the server name, user name, etc.
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo $dbDebug
        ? 'Database connection failed: ' . htmlspecialchars($e->getMessage())
        : 'Sorry, the site cannot reach its database right now. Please try again later.';
    exit;
}
