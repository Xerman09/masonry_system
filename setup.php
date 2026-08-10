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
    
    // 7. Forum Categories
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            color VARCHAR(20) NOT NULL DEFAULT '#3df3e4',
            display_order INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $stmt = $pdo->query("SELECT COUNT(*) FROM forum_categories");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO forum_categories (name, color, display_order) VALUES 
            ('Announcements', '#ef4444', 1),
            ('General Discussion', '#3df3e4', 2),
            ('Q & A', '#f59e0b', 3),
            ('Off-Topic', '#8b5cf6', 4)
        ");
    }
    echo "Table `forum_categories` created successfully.<br>";

    // 8. Forum Topics
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            category_id INT DEFAULT 2,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            views INT DEFAULT 0,
            is_pinned TINYINT(1) DEFAULT 0,
            is_locked TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `forum_topics` created successfully.<br>";

    // 9. Forum Replies
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_replies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            topic_id INT NOT NULL,
            user_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `forum_replies` created successfully.<br>";

    // 10. Forum Votes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_votes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            target_type ENUM('topic', 'reply') NOT NULL,
            target_id INT NOT NULL,
            vote TINYINT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_vote (user_id, target_type, target_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `forum_votes` created successfully.<br>";

    // Set up default admin user (if not exists)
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

    // 4. Elections table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS elections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            start_date DATETIME NULL,
            end_date DATETIME NULL,
            allow_filing TINYINT(1) DEFAULT 0,
            filing_start_date DATETIME NULL,
            filing_end_date DATETIME NULL,
            status ENUM('draft','active','completed') DEFAULT 'draft',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `elections` created successfully.<br>";

    // 5. Positions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            max_votes INT DEFAULT 1,
            status ENUM('PENDING','VOTING_OPEN','TALLIED') DEFAULT 'PENDING',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `positions` created successfully.<br>";

    // 6. Candidates table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS candidates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            position_id INT NOT NULL,
            member_id INT NULL,
            name VARCHAR(255) NOT NULL,
            bio TEXT,
            photo_url VARCHAR(500) NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
            vote_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
            FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `candidates` created successfully.<br>";

    // 7. Votes table (immutable ledger)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS votes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            candidate_id INT NOT NULL,
            voter_id INT NOT NULL,
            voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE,
            FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
            FOREIGN KEY (voter_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_vote (position_id, voter_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table `votes` created successfully.<br>";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>
