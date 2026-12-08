<?php
// The project demo uses Bangladesh local time for appointment workflows.
date_default_timezone_set('Asia/Dhaka');

// Local XAMPP defaults are provided for development. Keep config/local.php out of Git.
$localConfigPath = __DIR__ . '/local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) {
    $localConfig = [];
}

$host = $localConfig['db_host'] ?? getenv('DB_HOST') ?: 'localhost';
$dbname = $localConfig['db_name'] ?? getenv('DB_NAME') ?: 'student_advising_db';
$dbuser = $localConfig['db_user'] ?? getenv('DB_USER') ?: 'root';
$dbpass = $localConfig['db_pass'] ?? getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config/local.php and make sure MySQL is running.');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
