<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    $_SESSION['error'] = 'Access denied. Please log in.';
    header("Location: " . BASE_URL . "/");
    exit();
}

// Fetch user and chapter data
$stmt = $pdo->prepare("
    SELECT u.*, c.chapter_name, c.chapter_number
    FROM users u 
    LEFT JOIN chapters c ON u.chapter_id = c.id 
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$first_name = !empty($user['first_name']) ? $user['first_name'] : 'MEMBER';
$last_name = !empty($user['last_name']) ? $user['last_name'] : '';
$full_name = trim($first_name . ' ' . $last_name);
$member_id = !empty($user['member_id']) ? $user['member_id'] : $user['username'];
$chapter_str = $user['chapter_name'] ? ($user['chapter_name'] . ' No. ' . $user['chapter_number']) : 'UNASSIGNED CHAPTER';

// Fetch pending votes count (open positions where this user hasn't voted)
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM positions p
    WHERE p.status = 'VOTING_OPEN'
    AND NOT EXISTS (
        SELECT 1 FROM votes v WHERE v.position_id = p.id AND v.voter_id = ?
    )
");
$stmt->execute([$_SESSION['user_id']]);
$pending_votes = $stmt->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Masonry Voting</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .id-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.05) 0%, rgba(255,255,255,0.01) 100%);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 32px;
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 32px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            position: relative;
            overflow: hidden;
        }
        .id-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 4px;
            background: var(--accent-cyan);
        }
        .id-avatar {
            width: 80px;
            height: 80px;
            background-color: rgba(34, 211, 238, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-cyan);
            font-size: 40px;
            border: 2px solid rgba(34, 211, 238, 0.3);
        }
        .id-details h2 {
            margin: 0;
            font-size: 24px;
            color: var(--text-primary);
        }
        .id-details p {
            margin: 4px 0 0 0;
            color: var(--text-secondary);
            font-family: var(--font-mono);
            font-size: 14px;
            letter-spacing: 1px;
        }
        .id-badge {
            position: absolute;
            top: 24px;
            right: 24px;
            background-color: rgba(34, 211, 238, 0.1);
            color: var(--accent-cyan);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body class="dashboard-layout">
    
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="s-logo"></div>
            <h2>Masonry</h2>
        </div>
        
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/member/dashboard" class="active"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li>
                <a href="<?= BASE_URL ?>/member/ballots">
                    <i class="ph ph-check-square-offset"></i> BALLOTS
                    <?php if ($pending_votes > 0): ?>
                    <span style="background:var(--accent-cyan); color:var(--bg-dark); padding:2px 6px; border-radius:10px; font-size:10px; margin-left:auto; font-weight:bold;"><?= $pending_votes ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="<?= BASE_URL ?>/member/history"><i class="ph ph-clock-counter-clockwise"></i> HISTORY</a></li>
            <li><a href="<?= BASE_URL ?>/member/forum"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="#"><i class="ph ph-gear"></i> PREFERENCES</a></li>
        </ul>
        
        <div class="sidebar-footer">
            <i class="ph ph-shield-check"></i> SECURE NODE ACTIVE
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="connection-status">
                <i class="ph ph-shield-check" style="font-size: 16px;"></i> ENCRYPTED CONNECTION
            </div>
            
            <div class="topbar-right">
                <i class="ph ph-bell notification-icon"></i>
                <div class="user-profile">
                    <div class="avatar">
                        <i class="ph ph-user"></i>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars(strtoupper($full_name)); ?></span>
                        <a href="<?= BASE_URL ?>/logout" class="logout-link">LOGOUT</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- DASHBOARD BODY -->
        <div class="dashboard-body">
            
            <div class="section-tag">
                <i class="ph ph-identification-card"></i> DIGITAL CREDENTIAL
            </div>
            
            <h1 class="page-title">Welcome back, <?= htmlspecialchars($first_name); ?></h1>
            <p class="page-desc">
                Your cryptographic identity is confirmed. Please review the open measures below and submit your ledger entries before the stipulated deadlines.
            </p>
            
            <!-- Digital ID Card -->
            <div class="id-card">
                <div class="id-badge">
                    <i class="ph ph-check-circle"></i> VERIFIED
                <div class="id-avatar">
                    <i class="ph ph-user"></i>
                </div>
                <div class="id-details">
                    <h2><?= htmlspecialchars(strtoupper($full_name)); ?></h2>
                    <div class="id-meta">
                        <span><i class="ph ph-identification-card"></i> ID: <?= htmlspecialchars($member_id); ?></span>
                        <span><i class="ph ph-bank"></i> <?= htmlspecialchars(strtoupper($chapter_str)); ?></span>
                    </div>
                </div>
                <div class="id-status">
                    <i class="ph ph-check-circle"></i> VERIFIED VOTER
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="ph ph-file-text"></i></div>
                    <div class="stat-value"><?= $pending_votes ?></div>
                    <div class="stat-label">Pending Votes</div>
                </div>
            </div>
            
            <div class="ballot-card">
                 <div class="card-content">
                    <div class="card-tag">NO ACTIVE BALLOTS</div>
                    <h3 class="card-title">You are up to date!</h3>
                    <p class="card-desc">There are no pending elections requiring your vote at this time. We will notify you when a new ballot is cast to the ledger.</p>
                 </div>
            </div>

        </div>
    </main>
</body>
</html>
