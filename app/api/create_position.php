<?php
/**
 * API: Create Position
 * POST /api/create_position
 * Body: election_id, title, description, max_votes, display_order
 */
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

$election_id   = intval($_POST['election_id'] ?? 0);
$title         = trim($_POST['title'] ?? '');
$description   = trim($_POST['description'] ?? '');
$max_votes     = max(1, intval($_POST['max_votes'] ?? 1));

if (!$election_id || empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Election ID and position title are required.']);
    exit();
}

try {
    // Verify election belongs to this system
    $check = $pdo->prepare("SELECT id FROM elections WHERE id = ?");
    $check->execute([$election_id]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Election not found.']);
        exit();
    }

    // Get next display order
    $orderStmt = $pdo->prepare("SELECT COALESCE(MAX(display_order), 0) + 1 FROM positions WHERE election_id = ?");
    $orderStmt->execute([$election_id]);
    $order = $orderStmt->fetchColumn();

    $stmt = $pdo->prepare("
        INSERT INTO positions (election_id, title, description, max_votes, status, display_order)
        VALUES (?, ?, ?, ?, 'PENDING', ?)
    ");
    $stmt->execute([$election_id, $title, $description, $max_votes, $order]);
    $id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Position created successfully.',
        'data'    => [
            'id'          => $id,
            'title'       => $title,
            'max_votes'   => $max_votes,
            'status'      => 'PENDING',
            'order'       => $order
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
