<?php
$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP password
$dbname = 'masonry_voting';

try {
    // Connect without specifying a database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 1. Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database `$dbname` created successfully or already exists.<br>";
    
    // Connect to the new database
    $pdo->exec("USE `$dbname`");
    
    // Create chapters table first since users table references it
    $createChaptersQuery = "
        CREATE TABLE IF NOT EXISTS chapters (
            id INT AUTO_INCREMENT PRIMARY KEY,
            chapter_name VARCHAR(100) NOT NULL,
            chapter_number VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($createChaptersQuery);
    echo "Table `chapters` created successfully.<br>";
    
    // 2. Create Users Table
    $createTableQuery = "
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) DEFAULT NULL,
            last_name VARCHAR(50) DEFAULT NULL,
            birthday DATE DEFAULT NULL,
            gender ENUM('Male', 'Female', 'Other', 'Prefer not to say') DEFAULT NULL,
            address TEXT DEFAULT NULL,
            email VARCHAR(100) DEFAULT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            member_id VARCHAR(50) DEFAULT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'voter') DEFAULT 'voter',
            chapter_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($createTableQuery);
    echo "Table `users` created successfully.<br>";
    
    // 3. Create Admin User (if not exists)
    $adminUsername = 'admin';
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$adminUsername]);
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        $insertStmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $insertStmt->execute([$adminUsername, $adminPassword]);
        echo "Default admin account created. Username: <b>admin</b> | Password: <b>admin123</b><br>";
    } else {
        echo "Admin account already exists.<br>";
    }
    
    echo "<br><br><a href='index.php'>Go to Login Page</a>";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>
