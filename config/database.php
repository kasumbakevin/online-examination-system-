<?php
/**
 * Database configuration (PDO). Edit DB_PASS if your local MySQL root has a password.
 */
date_default_timezone_set('Africa/Kampala');
define('DB_TZ', '+03:00');   // keeps PHP and MySQL clocks identical for exam timing
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_exam_system');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default is empty
// BASE_URL is detected automatically from the folder name inside htdocs (works if you rename the folder).
$__root = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
$__doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($__doc !== '' && stripos($__root, $__doc) === 0) ? rtrim(substr($__root, strlen($__doc)), '/') : '/online-exam');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec("SET time_zone = '" . DB_TZ . "'");
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Database connection failed. Check config/database.php and that MySQL is running.');
        }
    }
    return $pdo;
}
