<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only admins can perform this action.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$action = $_POST['action'] ?? '';
$target_type = $_POST['target_type'] ?? ''; // 'topic' or 'reply'
$target_id = intval($_POST['target_id'] ?? 0);

if (!$action || !$target_type || !$target_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit();
}

try {
    if ($target_type === 'topic') {
        if ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM forum_topics WHERE id = ?");
            $stmt->execute([$target_id]);
        } elseif ($action === 'pin') {
            $stmt = $pdo->prepare("UPDATE forum_topics SET is_pinned = NOT is_pinned WHERE id = ?");
            $stmt->execute([$target_id]);
        } elseif ($action === 'lock') {
            $stmt = $pdo->prepare("UPDATE forum_topics SET is_locked = NOT is_locked WHERE id = ?");
            $stmt->execute([$target_id]);
        }
    } elseif ($target_type === 'reply') {
        if ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM forum_replies WHERE id = ?");
            $stmt->execute([$target_id]);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Action ' . htmlspecialchars($action) . ' completed successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
