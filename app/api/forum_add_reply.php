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
$parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
$content = trim($_POST['content'] ?? '');
$user_id = $_SESSION['user_id'];

if (empty($content) || !$topic_id) {
    echo json_encode(['success' => false, 'message' => 'Content is required.']);
    exit();
}

// Handle optional image upload
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (in_array($file['type'], $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
        $uploadDir = __DIR__ . '/../../assets/uploads/forum/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('img_') . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            $url = BASE_URL . '/assets/uploads/forum/' . $filename;
            $content .= "\n\n![Image]($url)";
        }
    }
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

    $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, parent_id, user_id, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$topic_id, $parent_id, $user_id, $content]);
    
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
