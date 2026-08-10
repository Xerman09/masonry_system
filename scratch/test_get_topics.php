<?php
require __DIR__ . '/../app/config/database.php';
try {
    $sql = "
    SELECT t.*, u.first_name, u.last_name, c.name as category_name, c.color as category_color,
        (SELECT COALESCE(SUM(vote), 0) FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id) as score,
        (SELECT vote FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id AND user_id = ?) as user_vote,
        (SELECT COUNT(*) FROM forum_replies WHERE topic_id = t.id) as reply_count
    FROM forum_topics t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN forum_categories c ON t.category_id = c.id
    WHERE 1=1
    ORDER BY t.is_pinned DESC, t.created_at DESC
    LIMIT 10 OFFSET 0
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([1]);
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
