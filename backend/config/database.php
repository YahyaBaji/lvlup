<?php
// backend/config/database.php
// PDO database connection using environment variables.

declare(strict_types=1);

// Minimal dotenv loader (no Composer dependency).
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || str_starts_with(trim($line), ';')) {
            continue;
        }
        if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', trim($line), $m)) {
            $key = $m[1];
            $raw = preg_replace('/\s+[#;].*$/', '', $m[2]);
            $value = trim($raw, "\"' ");
            if (!isset($_ENV[$key]) && !isset($_SERVER[$key])) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

function getDatabase(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $host = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? '127.0.0.1';
    $port = $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '3306';
    $dbname = $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? 'lvlup';
    $user = $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? '';

    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);

    return $pdo;
}