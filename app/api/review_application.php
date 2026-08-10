<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

$candidate_id = intval($_POST['candidate_id'] ?? 0);
$action = $_POST['action'] ?? ''; // 'approve' or 'reject'

if (!$candidate_id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit();
}

$status = ($action === 'approve') ? 'approved' : 'rejected';

try {
    $stmt = $pdo->prepare("UPDATE candidates SET status = ? WHERE id = ?");
    $stmt->execute([$status, $candidate_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Application has been ' . $status . '.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
