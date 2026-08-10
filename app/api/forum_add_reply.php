<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$topic_id = intval($_POST['topic_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$user_id = $_SESSION['user_id'];

if (!$topic_id || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Topic ID and content are required.']);
    exit();
}

try {
    // Check if topic is locked
    $stmt = $pdo->prepare("SELECT is_locked FROM forum_topics WHERE id = ?");
    $stmt->execute([$topic_id]);
    $is_locked = $stmt->fetchColumn();

    if ($is_locked) {
        echo json_encode(['success' => false, 'message' => 'This topic is locked.']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$topic_id, $user_id, $content]);
    
    // Update topic updated_at
    $stmt = $pdo->prepare("UPDATE forum_topics SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$topic_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Reply posted successfully'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
