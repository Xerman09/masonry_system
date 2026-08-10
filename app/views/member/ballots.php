<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    $_SESSION['error'] = 'Access denied. Please log in.';
    header("Location: " . BASE_URL . "/");
    exit();
}

// Fetch user data
$stmt = $pdo->prepare("SELECT u.* FROM users u WHERE u.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$full_name = trim(($user['first_name'] ?? 'MEMBER') . ' ' . ($user['last_name'] ?? ''));

// Fetch all OPEN positions
$openPositions = [];
$stmt = $pdo->query("SELECT * FROM positions WHERE status = 'VOTING_OPEN' ORDER BY display_order ASC, id ASC");
$positions = $stmt->fetchAll();

foreach ($positions as $pos) {
    // Check if user already voted
    $voteCheck = $pdo->prepare("SELECT 1 FROM votes WHERE position_id = ? AND voter_id = ?");
    $voteCheck->execute([$pos['id'], $_SESSION['user_id']]);
    $hasVoted = (bool) $voteCheck->fetchColumn();
    
    // Fetch candidates
    $candCheck = $pdo->prepare("SELECT * FROM candidates WHERE position_id = ? ORDER BY name ASC");
    $candCheck->execute([$pos['id']]);
    $candidates = $candCheck->fetchAll();
    
    $pos['has_voted'] = $hasVoted;
    $pos['candidates'] = $candidates;
    $openPositions[] = $pos;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballots - Masonry Voting</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .ballot-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .ballot-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }
        .ballot-header h2 { margin: 0; font-size: 20px; }
        .ballot-header p { margin: 4px 0 0; color: var(--text-secondary); font-size: 13px; }
        .voted-badge {
            background: rgba(34,197,94,0.1); color: #86efac; border: 1px solid rgba(34,197,94,0.3);
            padding: 6px 12px; border-radius: 20px; font-size: 11px; font-family: var(--font-mono); font-weight: 700;
        }
        
        .candidates-list { display: flex; flex-direction: column; gap: 12px; }
        .candidate-option {
            display: flex; align-items: center; gap: 16px;
            background: rgba(0,0,0,0.2); border: 1px solid var(--border-color);
            padding: 16px; border-radius: 8px; cursor: pointer; transition: all 0.2s;
        }
        .candidate-option:hover { border-color: var(--accent-cyan); }
        .candidate-option.selected { border-color: var(--accent-cyan); background: rgba(61,243,228,0.05); }
        
        .c-name { font-size: 16px; font-weight: 600; }
        .c-bio { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }
        
        .cast-btn { margin-top: 20px; width: 100%; padding: 14px; }
        
        /* Custom Checkbox/Radio styling */
        input[type="radio"], input[type="checkbox"] {
            appearance: none; width: 20px; height: 20px;
            border: 2px solid var(--text-muted); border-radius: 50%;
            display: grid; place-content: center; margin: 0;
        }
        input[type="checkbox"] { border-radius: 4px; }
        input[type="radio"]::before, input[type="checkbox"]::before {
            content: ""; width: 10px; height: 10px;
            border-radius: 50%; transform: scale(0); transition: 120ms transform ease-in-out;
            background-color: var(--accent-cyan);
        }
        input[type="checkbox"]::before { border-radius: 2px; }
        input[type="radio"]:checked, input[type="checkbox"]:checked { border-color: var(--accent-cyan); }
        input[type="radio"]:checked::before, input[type="checkbox"]:checked::before { transform: scale(1); }
    </style>
</head>
<body class="dashboard-layout">
    
    <aside class="sidebar">
        <div class="sidebar-header"><div class="s-logo"></div><h2>Masonry</h2></div>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/member/dashboard"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/member/ballots" class="active"><i class="ph ph-check-square-offset"></i> BALLOTS</a></li>
            <li><a href="<?= BASE_URL ?>/member/candidacy"><i class="ph ph-hand-raising"></i> RUN FOR OFFICE</a></li>
            <li><a href="<?= BASE_URL ?>/member/history"><i class="ph ph-clock-counter-clockwise"></i> HISTORY</a></li>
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
            <h1 class="page-title">Active Ballots</h1>
            <p class="page-desc">Review the open measures below and submit your vote.</p>

            <?php if (empty($openPositions)): ?>
            <div style="text-align:center; padding:80px 20px; color:var(--text-muted);">
                <i class="ph ph-envelope-simple-open" style="font-size:48px; margin-bottom:16px; opacity:0.5;"></i>
                <h3>No Active Ballots</h3>
                <p>There are no positions currently open for voting.</p>
            </div>
            <?php else: ?>
                <?php foreach ($openPositions as $pos): ?>
                <div class="ballot-card" id="ballot-<?= $pos['id'] ?>">
                    <div class="ballot-header">
                        <div>
                            <h2><?= htmlspecialchars($pos['title']) ?></h2>
                            <p><?= htmlspecialchars($pos['description']) ?></p>
                        </div>
                        <?php if ($pos['has_voted']): ?>
                        <div class="voted-badge"><i class="ph ph-check-circle"></i> VOTED</div>
                        <?php else: ?>
                        <div style="font-family:var(--font-mono); font-size:11px; color:var(--text-secondary);">
                            SELECT UP TO <?= $pos['max_votes'] ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($pos['has_voted']): ?>
                    <div style="text-align:center; padding:32px 0; color:var(--text-muted); font-family:var(--font-mono); font-size:13px;">
                        <i class="ph ph-lock-key" style="font-size:32px; display:block; margin-bottom:12px; opacity:0.5;"></i>
                        YOUR VOTE HAS BEEN SECURELY RECORDED IN THE LEDGER
                    </div>
                    <?php else: ?>
                    <form onsubmit="castVote(event, <?= $pos['id'] ?>, <?= $pos['max_votes'] ?>)">
                        <div class="candidates-list">
                            <?php foreach ($pos['candidates'] as $c): ?>
                            <label class="candidate-option">
                                <input type="<?= $pos['max_votes'] > 1 ? 'checkbox' : 'radio' ?>" 
                                       name="candidate_<?= $pos['id'] ?>[]" 
                                       value="<?= $c['id'] ?>"
                                       onchange="updateSelection(this, <?= $pos['max_votes'] ?>)">
                                <div>
                                    <div class="c-name"><?= htmlspecialchars($c['name']) ?></div>
                                    <?php if ($c['bio']): ?>
                                    <div class="c-bio"><?= htmlspecialchars($c['bio']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn-cyan cast-btn" id="btn-<?= $pos['id'] ?>">
                            CAST VOTE <i class="ph ph-paper-plane-right"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function updateSelection(input, maxVotes) {
            const form = input.closest('form');
            const checked = form.querySelectorAll('input:checked');
            
            // Highlight selected
            form.querySelectorAll('.candidate-option').forEach(opt => opt.classList.remove('selected'));
            checked.forEach(chk => chk.closest('.candidate-option').classList.add('selected'));
            
            // Limit checkboxes if max_votes is reached
            if (maxVotes > 1) {
                const unchecked = form.querySelectorAll('input:not(:checked)');
                if (checked.length >= maxVotes) {
                    unchecked.forEach(chk => chk.disabled = true);
                } else {
                    unchecked.forEach(chk => chk.disabled = false);
                }
            }
        }

        async function castVote(e, posId, maxVotes) {
            e.preventDefault();
            const form = e.target;
            const checked = form.querySelectorAll('input:checked');
            
            if (checked.length === 0) {
                alert('Please select at least one candidate.');
                return;
            }
            if (checked.length > maxVotes) {
                alert('You can only select up to ' + maxVotes + ' candidate(s).');
                return;
            }

            if (!confirm('Are you sure you want to cast your vote? This action cannot be undone.')) return;

            const btn = document.getElementById('btn-' + posId);
            btn.disabled = true;
            btn.textContent = 'RECORDING VOTE...';

            const candidateIds = Array.from(checked).map(chk => chk.value);
            const body = new FormData();
            body.append('position_id', posId);
            candidateIds.forEach(id => body.append('candidate_ids[]', id));

            try {
                const res = await fetch('<?= BASE_URL ?>/api/cast_vote', { method: 'POST', body });
                const data = await res.json();
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message);
                    btn.disabled = false;
                    btn.innerHTML = 'CAST VOTE <i class="ph ph-paper-plane-right"></i>';
                }
            } catch (err) {
                alert('Network error. Please try again.');
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>
