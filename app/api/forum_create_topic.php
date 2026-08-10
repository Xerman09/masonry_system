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

$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$category_id = intval($_POST['category_id'] ?? 2);
$user_id = $_SESSION['user_id'];

if (empty($title) || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Title and content are required.']);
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
    $stmt = $pdo->prepare("INSERT INTO forum_topics (user_id, category_id, title, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $category_id, $title, $content]);
    $topic_id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Topic created successfully',
        'topic_id' => $topic_id
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
