<?php
require_once __DIR__ . '/../app/config/database.php';

try {
    $pdo->exec("ALTER TABLE forum_replies ADD COLUMN parent_id INT NULL DEFAULT NULL AFTER topic_id");
    $pdo->exec("ALTER TABLE forum_replies ADD CONSTRAINT fk_forum_reply_parent FOREIGN KEY (parent_id) REFERENCES forum_replies(id) ON DELETE CASCADE");
    echo "Successfully added parent_id to forum_replies.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
