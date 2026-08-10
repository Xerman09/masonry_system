<?php
/**
 * API: Create Election Session
 * POST /api/create_session
 * Body: name, description, start_date, end_date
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

$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$start_date  = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
$end_date    = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
$allow_filing = isset($_POST['allow_filing']) && $_POST['allow_filing'] === '1' ? 1 : 0;
$filing_start = !empty($_POST['filing_start_date']) ? $_POST['filing_start_date'] : null;
$filing_end   = !empty($_POST['filing_end_date']) ? $_POST['filing_end_date'] : null;

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Election name is required.']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO elections (name, description, start_date, end_date, allow_filing, filing_start_date, filing_end_date, status, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'draft', ?)
    ");
    $stmt->execute([$name, $description, $start_date, $end_date, $allow_filing, $filing_start, $filing_end, $_SESSION['user_id']]);
    $id = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Election session created successfully.',
        'data'    => ['id' => $id, 'name' => $name, 'status' => 'draft']
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
