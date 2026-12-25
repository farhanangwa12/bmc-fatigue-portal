<?php
// Template Konfigurasi Database - Salin menjadi db.php dan sesuaikan kredensialnya
$serverHost = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
$docRoot    = strtolower($_SERVER['DOCUMENT_ROOT'] ?? '');

$isLocalEnvironment = (
    str_contains($serverHost, 'localhost') ||
    str_contains($serverHost, '127.0.0.1') ||
    str_contains($serverHost, '::1') ||
    str_contains($docRoot, 'xampp') ||
    str_contains($docRoot, 'wamp') ||
    str_contains($docRoot, 'laragon')
);

if ($isLocalEnvironment) {
    defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
    defined('DB_USER') || define('DB_USER', 'root');
    defined('DB_PASS') || define('DB_PASS', '');
    defined('DB_NAME') || define('DB_NAME', 'db_ohs');
} else {
    defined('DB_HOST') || define('DB_HOST', 'localhost');
    defined('DB_USER') || define('DB_USER', 'YOUR_DB_USER');
    defined('DB_PASS') || define('DB_PASS', 'YOUR_DB_PASSWORD');
    defined('DB_NAME') || define('DB_NAME', 'YOUR_DB_NAME');
}

class Database {
    private static $conn = null;

    public static function getConnection() {
        if (self::$conn === null) {
            try {
                self::$conn = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                die("Connection failed: " . $e->getMessage());
            }
        }
        return self::$conn;
    }
}
