<?php
require_once __DIR__ . '/../../app/config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$sort = $_GET['sort'] ?? 'new';
$search = trim($_GET['search'] ?? '');
$category_id = intval($_GET['category_id'] ?? 0);
$user_id = $_SESSION['user_id'];

$params = [$user_id];
$whereSql = "1=1";

if ($category_id > 0) {
    $whereSql .= " AND t.category_id = ?";
    $params[] = $category_id;
}

if (!empty($search)) {
    $whereSql .= " AND (t.title LIKE ? OR t.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$orderBy = "t.is_pinned DESC, t.created_at DESC";
if ($sort === 'top') {
    $orderBy = "t.is_pinned DESC, score DESC, t.created_at DESC";
} elseif ($sort === 'hot') {
    $orderBy = "t.is_pinned DESC, (score + t.views) DESC, t.created_at DESC";
}

$sql = "
    SELECT t.*, u.first_name, u.last_name, c.name as category_name, c.color as category_color,
        (SELECT COALESCE(SUM(vote), 0) FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id) as score,
        (SELECT vote FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id AND user_id = ?) as user_vote,
        (SELECT COUNT(*) FROM forum_replies WHERE topic_id = t.id) as reply_count
    FROM forum_topics t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN forum_categories c ON t.category_id = c.id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $limit OFFSET $offset
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    function timeAgo($dateString) {
        $time = strtotime($dateString);
        $diff = time() - $time;
        if ($diff < 60) return "just now";
        if ($diff < 3600) return floor($diff / 60) . " min. ago";
        if ($diff < 86400) return floor($diff / 3600) . " hr. ago";
        if ($diff < 2592000) return floor($diff / 86400) . " day(s) ago";
        if ($diff < 31536000) return floor($diff / 2592000) . " mo. ago";
        return floor($diff / 31536000) . " yr. ago";
    }

    foreach ($topics as &$t) {
        $t['author_name'] = strtolower(str_replace(' ', '', trim(($t['first_name'] ?? '') . ' ' . ($t['last_name'] ?? ''))));
        $t['time_ago'] = timeAgo($t['created_at']);
        
        // Extract thumbnail if exists
        preg_match('/!\[.*?\]\((.*?)\)/', $t['content'], $matches);
        $t['thumbnail'] = $matches[1] ?? null;
        
        // Excerpt
        $cleanContent = trim(preg_replace('/!\[.*?\]\(.*?\)/', '', $t['content']));
        $t['excerpt'] = htmlspecialchars(substr($cleanContent, 0, 150)) . (strlen($cleanContent) > 150 ? '...' : '');
        
        // Secure title
        $t['title'] = htmlspecialchars($t['title']);
    }

    echo json_encode(['success' => true, 'topics' => $topics]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
