<?php
/**
 * API: Cast Vote
 * POST /api/cast_vote
 * Body: position_id, candidate_ids[]
 */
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
$candidate_ids = $_POST['candidate_ids'] ?? [];

if (!$position_id || empty($candidate_ids) || !is_array($candidate_ids)) {
    echo json_encode(['success' => false, 'message' => 'Invalid vote data.']);
    exit();
}

$voter_id = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // 1. Verify position is VOTING_OPEN and fetch max_votes and election_id
    $stmt = $pdo->prepare("SELECT election_id, status, max_votes FROM positions WHERE id = ? FOR UPDATE");
    $stmt->execute([$position_id]);
    $pos = $stmt->fetch();

    if (!$pos) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Position not found.']);
        exit();
    }
    if ($pos['status'] !== 'VOTING_OPEN') {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Voting is closed for this position.']);
        exit();
    }
    if (count($candidate_ids) > $pos['max_votes']) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Too many candidates selected.']);
        exit();
    }

    // 2. Verify user hasn't already voted (double safety, DB unique constraint will also catch it)
    $checkVote = $pdo->prepare("SELECT 1 FROM votes WHERE position_id = ? AND voter_id = ?");
    $checkVote->execute([$position_id, $voter_id]);
    if ($checkVote->fetch()) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'You have already voted for this position.']);
        exit();
    }

    // 3. Verify all selected candidates actually belong to this position
    $candPlaceholders = str_repeat('?,', count($candidate_ids) - 1) . '?';
    $candCheck = $pdo->prepare("SELECT id FROM candidates WHERE position_id = ? AND id IN ($candPlaceholders)");
    $candCheck->execute(array_merge([$position_id], $candidate_ids));
    $validCands = $candCheck->fetchAll(PDO::FETCH_COLUMN);

    if (count($validCands) !== count($candidate_ids)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Invalid candidate selection.']);
        exit();
    }

    // 4. Insert vote(s) into immutable ledger
    $insertVote = $pdo->prepare("INSERT INTO votes (election_id, position_id, candidate_id, voter_id) VALUES (?, ?, ?, ?)");
    foreach ($candidate_ids as $cid) {
        $insertVote->execute([$pos['election_id'], $position_id, $cid, $voter_id]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Your vote has been securely recorded.'
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() == 23000) { // Integrity constraint violation (duplicate entry)
        echo json_encode(['success' => false, 'message' => 'You have already voted for this position.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
