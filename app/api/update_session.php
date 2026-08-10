<?php
/**
 * API: Update Election Session
 * POST /api/update_session
 * Body: id, name, description, start_date, end_date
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

$id          = intval($_POST['id'] ?? 0);
$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$start_date  = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
$end_date    = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
$allow_filing = isset($_POST['allow_filing']) && $_POST['allow_filing'] === '1' ? 1 : 0;
$filing_start = !empty($_POST['filing_start_date']) ? $_POST['filing_start_date'] : null;
$filing_end   = !empty($_POST['filing_end_date']) ? $_POST['filing_end_date'] : null;

if (!$id || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Election ID and name are required.']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        UPDATE elections 
        SET name = ?, description = ?, start_date = ?, end_date = ?, allow_filing = ?, filing_start_date = ?, filing_end_date = ?
        WHERE id = ?
    ");
    $stmt->execute([$name, $description, $start_date, $end_date, $allow_filing, $filing_start, $filing_end, $id]);

    echo json_encode([
        'success' => true,
        'message' => 'Election settings updated successfully.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
