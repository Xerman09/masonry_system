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

$user_id = $_SESSION['user_id'];
$target_type = $_POST['target_type'] ?? '';
$target_id = intval($_POST['target_id'] ?? 0);
$vote = intval($_POST['vote'] ?? 0);

if (!in_array($target_type, ['topic', 'reply']) || !$target_id || !in_array($vote, [1, -1, 0])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit();
}

try {
    if ($vote === 0) {
        // Remove vote
        $stmt = $pdo->prepare("DELETE FROM forum_votes WHERE user_id = ? AND target_type = ? AND target_id = ?");
        $stmt->execute([$user_id, $target_type, $target_id]);
    } else {
        // Upsert vote
        $stmt = $pdo->prepare("
            INSERT INTO forum_votes (user_id, target_type, target_id, vote) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE vote = VALUES(vote)
        ");
        $stmt->execute([$user_id, $target_type, $target_id, $vote]);
    }
    
    // Get new score
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(vote), 0) FROM forum_votes WHERE target_type = ? AND target_id = ?");
    $stmt->execute([$target_type, $target_id]);
    $new_score = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'new_score' => (int)$new_score
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
