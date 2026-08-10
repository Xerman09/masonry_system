<?php
/**
 * API: State Controller
 * POST /api/state_controller
 * Body: position_id, action (open | tally | reset)
 *
 * State machine:
 *   PENDING  --(open)-->  VOTING_OPEN  --(tally)-->  TALLIED
 *   Any state --(reset)--> PENDING  (admin safety valve)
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
$action      = trim($_POST['action'] ?? '');

if (!$position_id || !in_array($action, ['open', 'tally', 'reset'])) {
    echo json_encode(['success' => false, 'message' => 'Valid position_id and action (open|tally|reset) are required.']);
    exit();
}

try {
    // Fetch position with its election
    $stmt = $pdo->prepare("SELECT p.*, e.id AS eid FROM positions p JOIN elections e ON p.election_id = e.id WHERE p.id = ?");
    $stmt->execute([$position_id]);
    $position = $stmt->fetch();

    if (!$position) {
        echo json_encode(['success' => false, 'message' => 'Position not found.']);
        exit();
    }

    $current = $position['status'];
    $new_status = null;

    switch ($action) {
        case 'open':
            if ($current !== 'PENDING') {
                echo json_encode(['success' => false, 'message' => "Cannot open voting: position is already '$current'."]);
                exit();
            }
            // Enforce: only ONE position can be VOTING_OPEN per election at a time
            $openCheck = $pdo->prepare("SELECT COUNT(*) FROM positions WHERE election_id = ? AND status = 'VOTING_OPEN'");
            $openCheck->execute([$position['election_id']]);
            if ($openCheck->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Another position is already open for voting. Please tally it first.']);
                exit();
            }
            // Ensure at least 1 candidate exists
            $candCheck = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE position_id = ?");
            $candCheck->execute([$position_id]);
            if ($candCheck->fetchColumn() === 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot open voting: no candidates have been added to this position.']);
                exit();
            }
            $new_status = 'VOTING_OPEN';
            // Activate the parent election if still draft
            $pdo->prepare("UPDATE elections SET status = 'active' WHERE id = ? AND status = 'draft'")->execute([$position['election_id']]);
            break;

        case 'tally':
            if ($current !== 'VOTING_OPEN') {
                echo json_encode(['success' => false, 'message' => "Cannot tally: position is '$current', not VOTING_OPEN."]);
                exit();
            }
            $new_status = 'TALLIED';

            // Recount votes into candidates.vote_count for integrity
            $pdo->prepare("
                UPDATE candidates c
                SET c.vote_count = (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id)
                WHERE c.position_id = ?
            ")->execute([$position_id]);
            break;

        case 'reset':
            $new_status = 'PENDING';
            break;
    }

    // Apply state change
    $update = $pdo->prepare("UPDATE positions SET status = ? WHERE id = ?");
    $update->execute([$new_status, $position_id]);

    echo json_encode([
        'success'    => true,
        'message'    => "Position status changed from '$current' to '$new_status'.",
        'data'       => [
            'position_id' => $position_id,
            'old_status'  => $current,
            'new_status'  => $new_status
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
