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

// Fetch all PENDING positions for active/draft elections that allow filing
$pendingPositions = [];
$stmt = $pdo->query("
    SELECT p.*, e.name AS election_name, e.allow_filing, e.filing_start_date, e.filing_end_date
    FROM positions p 
    JOIN elections e ON p.election_id = e.id 
    WHERE p.status = 'PENDING' AND e.status != 'completed' AND e.allow_filing = 1
    ORDER BY e.id DESC, p.display_order ASC, p.id ASC
");
$positions = $stmt->fetchAll();

foreach ($positions as $pos) {
    // Check if user has already applied/been added as a candidate for this position
    $candCheck = $pdo->prepare("SELECT status FROM candidates WHERE position_id = ? AND member_id = ?");
    $candCheck->execute([$pos['id'], $voter_id]);
    $existing = $candCheck->fetch();
    
    $pos['application_status'] = $existing ? $existing['status'] : null; // 'pending', 'approved', 'rejected', or null
    $pendingPositions[] = $pos;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Run for Office - Masonry Voting</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .position-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .position-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }
        .position-header h2 { margin: 0; font-size: 20px; }
        .position-header p { margin: 4px 0 0; color: var(--text-secondary); font-size: 13px; }
        
        .status-badge {
            padding: 6px 12px; border-radius: 20px; font-size: 11px; font-family: var(--font-mono); font-weight: 700;
        }
        .status-pending { background: rgba(234, 179, 8, 0.1); color: #fde047; border: 1px solid rgba(234, 179, 8, 0.3); }
        .status-approved { background: rgba(34,197,94,0.1); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }
        .status-rejected { background: rgba(239, 68, 68, 0.1); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); }
        
        .apply-btn { width: auto; padding: 10px 20px; font-size: 13px; }
    </style>
</head>
<body class="dashboard-layout">
    
    <aside class="sidebar">
        <div class="sidebar-header"><div class="s-logo"></div><h2>Masonry</h2></div>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/member/dashboard"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/member/ballots"><i class="ph ph-check-square-offset"></i> BALLOTS</a></li>
            <li><a href="<?= BASE_URL ?>/member/candidacy" class="active"><i class="ph ph-hand-raising"></i> RUN FOR OFFICE</a></li>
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
            <h1 class="page-title">Run for Office</h1>
            <p class="page-desc">Submit your candidacy application for upcoming open positions.</p>

            <?php if (empty($pendingPositions)): ?>
            <div style="text-align:center; padding:80px 20px; color:var(--text-muted);">
                <i class="ph ph-hand-raising" style="font-size:48px; margin-bottom:16px; opacity:0.5;"></i>
                <h3>No Open Positions</h3>
                <p>There are no positions currently accepting applications.</p>
            </div>
            <?php else: ?>
                <?php foreach ($pendingPositions as $pos): ?>
                <div class="position-card">
                    <div class="position-header">
                        <div>
                            <div style="font-family:var(--font-mono); font-size:11px; color:var(--accent-cyan); margin-bottom:4px; text-transform:uppercase;">
                                <?= htmlspecialchars($pos['election_name']) ?>
                            </div>
                            <h2><?= htmlspecialchars($pos['title']) ?></h2>
                            <p><?= htmlspecialchars($pos['description']) ?></p>
                        </div>
                        
                        <?php if ($pos['application_status'] === 'pending'): ?>
                            <div class="status-badge status-pending"><i class="ph ph-hourglass"></i> REVIEW PENDING</div>
                        <?php elseif ($pos['application_status'] === 'approved'): ?>
                            <div class="status-badge status-approved"><i class="ph ph-check-circle"></i> APPROVED CANDIDATE</div>
                        <?php elseif ($pos['application_status'] === 'rejected'): ?>
                            <div class="status-badge status-rejected"><i class="ph ph-x-circle"></i> APPLICATION DECLINED</div>
                        <?php else: ?>
                            <?php 
                            $now = time();
                            $f_start = $pos['filing_start_date'] ? strtotime($pos['filing_start_date']) : null;
                            $f_end = $pos['filing_end_date'] ? strtotime($pos['filing_end_date']) : null;
                            
                            $is_open = true;
                            $msg = '';
                            if ($f_start && $now < $f_start) {
                                $is_open = false;
                                $msg = 'OPENS ' . date('M d', $f_start);
                            } elseif ($f_end && $now > $f_end) {
                                $is_open = false;
                                $msg = 'CLOSED';
                            }
                            ?>
                            
                            <?php if ($is_open): ?>
                                <button class="btn-cyan apply-btn" onclick="openApplicationModal(<?= $pos['id'] ?>, '<?= htmlspecialchars(addslashes($pos['title'])) ?>')">
                                    APPLY FOR CANDIDACY
                                </button>
                            <?php else: ?>
                                <div class="status-badge" style="background:rgba(255,255,255,0.05); color:var(--text-muted); border:1px solid var(--border-color);">
                                    <i class="ph ph-lock-key"></i> FILING <?= $msg ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- APPLY MODAL -->
    <div id="apply-modal" class="modal-overlay" onclick="closeModal(event, 'apply-modal')">
        <div class="modal-content" onclick="event.stopPropagation()">
            <div class="modal-header">
                <h2><i class="ph ph-hand-raising" style="vertical-align:middle; margin-right:8px;"></i> Apply for Candidacy</h2>
                <button class="modal-close" onclick="closeModal(null, 'apply-modal')"><i class="ph ph-x"></i></button>
            </div>
            <p style="color:var(--text-secondary); font-size:14px; margin-bottom:20px;">
                You are applying to run for: <strong id="apply-pos-title" style="color:var(--text-primary);"></strong>
            </p>
            <form id="apply-form">
                <input type="hidden" id="apply-pos-id">
                <div class="form-group">
                    <label>YOUR BIO / PLATFORM (Optional)</label>
                    <textarea id="apply-bio" rows="4" style="width:100%; background:var(--bg-dark); border:1px solid var(--border-color); border-radius:6px; color:var(--text-primary); padding:12px; font-family:var(--font-sans); resize:vertical;" placeholder="Why are you running?"></textarea>
                </div>
                <div style="display:flex; gap:12px; margin-top:24px;">
                    <button type="submit" class="btn-cyan" style="flex:1;" id="apply-submit-btn">
                        SUBMIT APPLICATION
                    </button>
                    <button type="button" onclick="closeModal(null, 'apply-modal')" class="btn-cyan" style="flex:1; background:transparent; border:1px solid var(--border-color); color:var(--text-primary);">CANCEL</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TOAST NOTIFICATION -->
    <div id="toast" class="toast">
        <i id="toast-icon" class="ph ph-check-circle" style="font-size:20px;"></i>
        <span id="toast-msg"></span>
    </div>

    <script>
        function openApplicationModal(posId, title) {
            document.getElementById('apply-pos-id').value = posId;
            document.getElementById('apply-pos-title').textContent = title;
            document.getElementById('apply-bio').value = '';
            document.getElementById('apply-modal').classList.add('active');
        }

        function closeModal(e, modalId) {
            if (e && e.target !== document.getElementById(modalId)) return;
            document.getElementById(modalId).classList.remove('active');
        }

        function showToast(msg, isError = false) {
            const t = document.getElementById('toast');
            document.getElementById('toast-msg').textContent = msg;
            const icon = document.getElementById('toast-icon');
            if (isError) {
                t.style.borderLeftColor = '#ef4444';
                icon.className = 'ph ph-warning-circle';
                icon.style.color = '#ef4444';
            } else {
                t.style.borderLeftColor = 'var(--accent-cyan)';
                icon.className = 'ph ph-check-circle';
                icon.style.color = 'var(--accent-cyan)';
            }
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3500);
        }

        document.getElementById('apply-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('apply-submit-btn');
            btn.disabled = true; btn.textContent = 'SUBMITTING...';

            const body = new FormData();
            body.append('position_id', document.getElementById('apply-pos-id').value);
            body.append('bio', document.getElementById('apply-bio').value);

            try {
                const res = await fetch('<?= BASE_URL ?>/api/apply_candidacy', { method: 'POST', body });
                const data = await res.json();
                
                if (data.success) {
                    showToast(data.message);
                    closeModal(null, 'apply-modal');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, true);
                    btn.disabled = false; btn.textContent = 'SUBMIT APPLICATION';
                }
            } catch (err) {
                showToast('Network error.', true);
                btn.disabled = false; btn.textContent = 'SUBMIT APPLICATION';
            }
        });
    </script>
</body>
</html>
