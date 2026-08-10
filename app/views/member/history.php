<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    $_SESSION['error'] = 'Access denied. Please log in.';
    header("Location: " . BASE_URL . "/");
    exit();
}

$voter_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT u.* FROM users u WHERE u.id = ?");
$stmt->execute([$voter_id]);
$user = $stmt->fetch();
$full_name = trim(($user['first_name'] ?? 'MEMBER') . ' ' . ($user['last_name'] ?? ''));

// Fetch voting history
$history = [];
try {
    $stmt = $pdo->prepare("
        SELECT v.voted_at, e.name AS election_name, p.title AS position_title, c.name AS candidate_name
        FROM votes v
        JOIN elections e ON v.election_id = e.id
        JOIN positions p ON v.position_id = p.id
        JOIN candidates c ON v.candidate_id = c.id
        WHERE v.voter_id = ?
        ORDER BY v.voted_at DESC
    ");
    $stmt->execute([$voter_id]);
    $history = $stmt->fetchAll();
} catch (PDOException $e) {}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting History - Masonry Voting</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .history-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-card);
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .history-table th, .history-table td {
            padding: 16px 24px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        .history-table th {
            background: rgba(0,0,0,0.2);
            color: var(--text-muted);
            font-size: 12px;
            font-family: var(--font-mono);
            text-transform: uppercase;
        }
        .history-table tr:last-child td { border-bottom: none; }
        .history-table td { font-size: 14px; }
        .h-time { font-family: var(--font-mono); color: var(--text-secondary); font-size: 13px; }
        .h-pill {
            background: rgba(61,243,228,0.1); color: var(--accent-cyan);
            padding: 4px 10px; border-radius: 6px; font-size: 12px;
            display: inline-flex; align-items: center; gap: 4px; border: 1px solid rgba(61,243,228,0.2);
        }
    </style>
</head>
<body class="dashboard-layout">
    
    <aside class="sidebar">
        <div class="sidebar-header"><div class="s-logo"></div><h2>Masonry</h2></div>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/member/dashboard"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/member/ballots"><i class="ph ph-check-square-offset"></i> BALLOTS</a></li>
            <li><a href="<?= BASE_URL ?>/member/candidacy"><i class="ph ph-hand-raising"></i> RUN FOR OFFICE</a></li>
            <li><a href="<?= BASE_URL ?>/member/history" class="active"><i class="ph ph-clock-counter-clockwise"></i> HISTORY</a></li>
            <li><a href="<?= BASE_URL ?>/member/forum"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="#"><i class="ph ph-gear"></i> PREFERENCES</a></li>
        </ul>
        <div class="sidebar-footer"><i class="ph ph-shield-check"></i> SECURE NODE ACTIVE</div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="connection-status"><i class="ph ph-shield-check" style="font-size:16px;"></i> ENCRYPTED CONNECTION</div>
            <div class="topbar-right">
                <i class="ph ph-bell notification-icon"></i>
                <div class="user-profile">
                    <div class="avatar"><i class="ph ph-user"></i></div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars(strtoupper($full_name)); ?></span>
                        <a href="<?= BASE_URL ?>/logout" class="logout-link">LOGOUT</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-body">
            <h1 class="page-title">Voting History</h1>
            <p class="page-desc">Your immutable ledger of cast votes.</p>

            <?php if (empty($history)): ?>
            <div style="text-align:center; padding:80px 20px; color:var(--text-muted); background:var(--bg-card); border-radius:12px; border:1px solid var(--border-color);">
                <i class="ph ph-clock-counter-clockwise" style="font-size:48px; margin-bottom:16px; opacity:0.5;"></i>
                <h3>No History</h3>
                <p>You have not cast any votes yet.</p>
            </div>
            <?php else: ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Election</th>
                        <th>Position</th>
                        <th>Voted For</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr>
                        <td class="h-time"><?= date('Y-m-d H:i:s', strtotime($h['voted_at'])) ?></td>
                        <td><?= htmlspecialchars($h['election_name']) ?></td>
                        <td><strong><?= htmlspecialchars($h['position_title']) ?></strong></td>
                        <td><?= htmlspecialchars($h['candidate_name']) ?></td>
                        <td><span class="h-pill"><i class="ph ph-check"></i> RECORDED</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
