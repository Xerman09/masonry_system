<?php
/**
 * Database Configuration
 * 
 * Handles database credentials and the PDO connection.
 * Session is started here safely using session_status() check.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL for all redirects and links
define('BASE_URL', '/masonry_voting_system');

define('DB_HOST', 'localhost');
define('DB_NAME', 'masonry_voting');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pdo = null;
    $_SESSION['db_error'] = $e->getMessage();
}
?>
