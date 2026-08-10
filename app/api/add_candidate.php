<?php
/**
 * API: Add Candidate
 * POST /api/add_candidate
 * Body: position_id, name, bio, member_id (optional)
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

$position_id = intval($_POST['position_id'] ?? 0);
$name        = trim($_POST['name'] ?? '');
$bio         = trim($_POST['bio'] ?? '');
$member_id   = !empty($_POST['member_id']) ? intval($_POST['member_id']) : null;

if (!$position_id || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Position ID and candidate name are required.']);
    exit();
}

try {
    // Verify position exists and is still PENDING (can't add to TALLIED position)
    $check = $pdo->prepare("SELECT id, status FROM positions WHERE id = ?");
    $check->execute([$position_id]);
    $position = $check->fetch();

    if (!$position) {
        echo json_encode(['success' => false, 'message' => 'Position not found.']);
        exit();
    }

    if ($position['status'] === 'TALLIED') {
        echo json_encode(['success' => false, 'message' => 'Cannot add candidates to a tallied position.']);
        exit();
    }

    // If member_id given, auto-fill name from users table if not overridden
    if ($member_id) {
        $memberCheck = $pdo->prepare("SELECT id, CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE id = ?");
        $memberCheck->execute([$member_id]);
        $member = $memberCheck->fetch();
        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'Selected member not found.']);
            exit();
        }
        // Use member's real name if no custom name provided
        if (empty($name)) {
            $name = $member['full_name'];
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO candidates (position_id, member_id, name, bio, vote_count)
        VALUES (?, ?, ?, ?, 0)
    ");
    $stmt->execute([$position_id, $member_id, $name, $bio]);
    $id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Candidate added successfully.',
        'data'    => [
            'id'          => $id,
            'position_id' => $position_id,
            'name'        => $name,
            'bio'         => $bio,
            'member_id'   => $member_id
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
