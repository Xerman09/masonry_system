<?php
require 'app/config/database.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            color VARCHAR(20) NOT NULL DEFAULT '#3df3e4',
            display_order INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table forum_categories created.\n";

    // Insert default categories if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM forum_categories");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO forum_categories (name, color, display_order) VALUES 
            ('Announcements', '#ef4444', 1),
            ('General Discussion', '#3df3e4', 2),
            ('Q & A', '#f59e0b', 3),
            ('Off-Topic', '#8b5cf6', 4)
        ");
        echo "Default categories inserted.\n";
    }

    // Add category_id to topics
    $pdo->exec("ALTER TABLE forum_topics ADD COLUMN category_id INT DEFAULT 2 AFTER user_id");
    echo "Column category_id added to forum_topics.\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS forum_votes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            target_type ENUM('topic', 'reply') NOT NULL,
            target_id INT NOT NULL,
            vote TINYINT NOT NULL, -- 1 for upvote, -1 for downvote
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_vote (user_id, target_type, target_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "Table forum_votes created.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
