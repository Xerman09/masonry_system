<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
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
$bio         = trim($_POST['bio'] ?? '');
$voter_id    = $_SESSION['user_id'];

if (!$position_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid position.']);
    exit();
}

try {
    // Check if position is PENDING
    $stmt = $pdo->prepare("SELECT status FROM positions WHERE id = ?");
    $stmt->execute([$position_id]);
    $posStatus = $stmt->fetchColumn();

    if ($posStatus !== 'PENDING') {
        echo json_encode(['success' => false, 'message' => 'This position is no longer accepting applications.']);
        exit();
    }

    // Check if user already applied
    $stmt = $pdo->prepare("SELECT id FROM candidates WHERE position_id = ? AND member_id = ?");
    $stmt->execute([$position_id, $voter_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already applied for this position.']);
        exit();
    }

    // Insert as pending candidate
    $full_name = trim(($_SESSION['first_name'] ?? 'MEMBER') . ' ' . ($_SESSION['last_name'] ?? ''));
    
    $stmt = $pdo->prepare("INSERT INTO candidates (position_id, member_id, name, bio, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([$position_id, $voter_id, $full_name, $bio]);

    echo json_encode([
        'success' => true,
        'message' => 'Application submitted successfully! Awaiting review.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
