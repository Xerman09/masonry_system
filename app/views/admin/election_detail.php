<?php
require_once __DIR__ . '/../../../app/config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/");
    exit();
}

// Get election ID from URL: /admin/election/{id}
$uri_parts = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$election_id = intval(end($uri_parts));

if (!$election_id) {
    header("Location: " . BASE_URL . "/admin/elections");
    exit();
}

// Fetch election
$election = null;
try {
    $stmt = $pdo->prepare("SELECT e.*, u.username AS created_by_name FROM elections e LEFT JOIN users u ON e.created_by = u.id WHERE e.id = ?");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch();
} catch (PDOException $e) {}

if (!$election) {
    header("Location: " . BASE_URL . "/admin/elections");
    exit();
}

// Fetch positions with their candidates
$positions = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY display_order ASC, id ASC");
    $stmt->execute([$election_id]);
    $positions = $stmt->fetchAll();

    foreach ($positions as &$pos) {
        $cStmt = $pdo->prepare("
            SELECT c.*, u.member_id AS member_code
            FROM candidates c
            LEFT JOIN users u ON c.member_id = u.id
            WHERE c.position_id = ?
            ORDER BY c.vote_count DESC, c.name ASC
        ");
        $cStmt->execute([$pos['id']]);
        $pos['candidates'] = $cStmt->fetchAll();
    }
    unset($pos);
} catch (PDOException $e) {}

// Fetch members for candidate dropdown
$members = [];
try {
    $stmt = $pdo->query("SELECT id, first_name, last_name, member_id FROM users WHERE role = 'voter' ORDER BY first_name");
    $members = $stmt->fetchAll();
} catch (PDOException $e) {}

$statusColors = [
    'PENDING'     => ['bg' => 'rgba(82,82,91,0.3)',    'color' => '#a1a1aa', 'border' => 'var(--border-color)'],
    'VOTING_OPEN' => ['bg' => 'rgba(61,243,228,0.1)',  'color' => '#3df3e4', 'border' => 'rgba(61,243,228,0.4)'],
    'TALLIED'     => ['bg' => 'rgba(59,130,246,0.1)',  'color' => '#93c5fd', 'border' => 'rgba(59,130,246,0.4)'],
];
$statusIcons = ['PENDING' => 'ph-clock', 'VOTING_OPEN' => 'ph-check-circle', 'TALLIED' => 'ph-trophy'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($election['name']) ?> - Masonry Admin</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .back-link {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text-secondary); font-size: 13px;
            font-family: var(--font-mono); text-decoration: none;
            margin-bottom: 20px; transition: color 0.2s;
        }
        .back-link:hover { color: var(--accent-cyan); }

        .election-header-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 28px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            margin-bottom: 32px;
        }
        .election-header-card h1 { font-size: 28px; margin-bottom: 6px; }
        .election-header-card p { color: var(--text-secondary); font-size: 14px; margin: 0; }
        .election-actions { display: flex; gap: 10px; }

        .positions-list { display: flex; flex-direction: column; gap: 16px; }

        .position-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
            transition: border-color 0.2s;
        }
        .position-card.VOTING_OPEN { border-color: rgba(61,243,228,0.4); }
        .position-card.TALLIED     { border-color: rgba(59,130,246,0.3); }

        .position-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            cursor: pointer;
            user-select: none;
        }
        .position-header-left { display: flex; align-items: center; gap: 14px; }
        .position-order {
            width: 32px; height: 32px;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-family: var(--font-mono); font-size: 13px;
            color: var(--text-secondary);
        }
        .position-title { font-size: 16px; font-weight: 600; }
        .position-subtitle { font-size: 12px; color: var(--text-secondary); margin-top: 2px; font-family: var(--font-mono); }

        .position-header-right { display: flex; align-items: center; gap: 12px; }

        .state-badge {
            font-size: 11px; font-family: var(--font-mono); font-weight: 700;
            padding: 5px 12px; border-radius: 20px; letter-spacing: 1px;
            display: flex; align-items: center; gap: 6px; white-space: nowrap;
        }

        .state-btn {
            font-family: var(--font-mono); font-size: 11px; font-weight: 700;
            padding: 7px 14px; border-radius: 6px; cursor: pointer;
            border: none; text-transform: uppercase; letter-spacing: 0.5px;
            display: inline-flex; align-items: center; gap: 6px;
            transition: all 0.2s;
        }
        .state-btn.open-btn   { background: var(--accent-cyan); color: var(--bg-dark); }
        .state-btn.open-btn:hover { background: var(--accent-cyan-hover); }
        .state-btn.tally-btn  { background: #3b82f6; color: #fff; }
        .state-btn.tally-btn:hover { background: #2563eb; }
        .state-btn.reset-btn  { background: transparent; border: 1px solid var(--border-color); color: var(--text-secondary); }
        .state-btn.reset-btn:hover { border-color: #ef4444; color: #ef4444; }

        .chevron { transition: transform 0.25s; font-size: 18px; color: var(--text-muted); }
        .position-card.open .chevron { transform: rotate(180deg); }

        .position-body {
            border-top: 1px solid var(--border-color);
            padding: 24px;
            display: none;
        }
        .position-card.open .position-body { display: block; }

        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .candidate-chip {
            background: var(--bg-card-light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 14px 16px;
            display: flex; flex-direction: column; gap: 4px;
        }
        .candidate-chip .cname { font-size: 14px; font-weight: 600; }
        .candidate-chip .cmeta { font-size: 11px; color: var(--text-secondary); font-family: var(--font-mono); }
        .candidate-chip .votes-pill {
            margin-top: 8px;
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(61,243,228,0.1); color: var(--accent-cyan);
            padding: 3px 8px; border-radius: 12px;
            font-size: 12px; font-family: var(--font-mono); font-weight: 700;
        }

        .position-body-footer {
            display: flex; gap: 10px; padding-top: 16px;
            border-top: 1px solid var(--border-color);
        }

        .add-position-btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            background: transparent; border: 1px dashed var(--border-color);
            border-radius: 12px; padding: 20px;
            color: var(--text-muted); font-family: var(--font-mono); font-size: 13px;
            cursor: pointer; transition: all 0.2s; width: 100%;
        }
        .add-position-btn:hover { border-color: var(--accent-cyan); color: var(--accent-cyan); }

        .section-divider {
            display: flex; align-items: center; gap: 16px;
            margin: 32px 0 20px;
        }
        .section-divider h2 { font-size: 16px; white-space: nowrap; }
        .section-divider hr { flex: 1; border: none; border-top: 1px solid var(--border-color); }

        .toast {
            position: fixed; bottom: 32px; right: 32px;
            background: var(--bg-card); border: 1px solid var(--border-color);
            border-radius: 10px; padding: 16px 20px;
            font-size: 14px; display: flex; align-items: center; gap: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transform: translateY(80px); opacity: 0;
            transition: all 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 9999;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { border-left: 4px solid var(--accent-cyan); }
        .toast.error   { border-left: 4px solid #ef4444; }
        .action-header { display: flex; justify-content: space-between; align-items: flex-end; }
    </style>
</head>
<body class="dashboard-layout">

    <aside class="sidebar">
        <div class="sidebar-header"><div class="s-logo"></div><h2>Masonry</h2></div>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/admin/dashboard"><i class="ph ph-squares-four"></i> DASHBOARD</a></li>
            <li><a href="<?= BASE_URL ?>/admin/elections" class="active"><i class="ph ph-check-square-offset"></i> ELECTIONS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/chapters"><i class="ph ph-bank"></i> CHAPTERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/members"><i class="ph ph-users"></i> MEMBERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/forum"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="#"><i class="ph ph-chart-bar"></i> RESULTS</a></li>
            <li><a href="#"><i class="ph ph-gear"></i> SETTINGS</a></li>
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
                        <span class="user-name"><?= htmlspecialchars(strtoupper($_SESSION['username'])) ?>_USER</span>
                        <a href="<?= BASE_URL ?>/logout" class="logout-link">LOGOUT</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-body">
            <a href="<?= BASE_URL ?>/admin/elections" class="back-link">
                <i class="ph ph-arrow-left"></i> All Elections
            </a>

            <!-- Election Header Card -->
            <div class="election-header-card">
                <div>
                    <div class="section-tag" style="margin-bottom:8px;">
                        <i class="ph ph-check-square-offset"></i> ELECTION SESSION
                        <span class="status-badge <?= $election['status'] ?>" style="margin-left:8px;">
                            <?= strtoupper($election['status']) ?>
                        </span>
                    </div>
                    <h1>
                        <?= htmlspecialchars($election['name']) ?>
                        <button onclick="openModal('edit-election-modal')" style="background:transparent; border:none; color:var(--text-muted); cursor:pointer; margin-left:8px; font-size:20px; transition:color 0.2s;" title="Edit Election Settings"><i class="ph ph-pencil-simple"></i></button>
                    </h1>
                    <?php if ($election['description']): ?>
                    <p style="margin-bottom: 12px;"><?= htmlspecialchars($election['description']) ?></p>
                    <?php endif; ?>
                    
                    <div style="font-family: var(--font-mono); font-size: 12px; color: var(--text-muted); display: flex; gap: 16px;">
                        <div>
                            <i class="ph ph-calendar-plus" style="vertical-align: middle;"></i> 
                            Start: <?= ($election['start_date'] ?? null) ? date('M d, Y h:i A', strtotime($election['start_date'])) : '<span style="opacity:0.5;">Not set</span>' ?>
                        </div>
                        <div>
                            <i class="ph ph-calendar-x" style="vertical-align: middle;"></i> 
                            End: <?= ($election['end_date'] ?? null) ? date('M d, Y h:i A', strtotime($election['end_date'])) : '<span style="opacity:0.5;">Not set</span>' ?>
                        </div>
                    </div>
                    <?php if ($election['allow_filing']): ?>
                    <div style="font-family: var(--font-mono); font-size: 11px; color: var(--accent-cyan); display: flex; gap: 16px; margin-top: 8px;">
                        <div>
                            <i class="ph ph-hand-raising" style="vertical-align: middle;"></i> 
                            Candidacy Filing: 
                            <?= ($election['filing_start_date'] ?? null) ? date('M d h:i A', strtotime($election['filing_start_date'])) : 'Anytime' ?> 
                            — 
                            <?= ($election['filing_end_date'] ?? null) ? date('M d h:i A', strtotime($election['filing_end_date'])) : 'Anytime' ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="election-actions">
                    <div style="text-align:right; font-family:var(--font-mono); font-size:11px; color:var(--text-muted);">
                        <?= count($positions) ?> POSITIONS &bull; <?= array_sum(array_column($positions, 'candidates')) ?> CANDIDATES
                        <br><span style="font-size:10px;">Created <?= date('M d, Y', strtotime($election['created_at'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Positions Section -->
            <div class="section-divider">
                <h2><i class="ph ph-list-numbers" style="vertical-align:middle;"></i> Positions & Candidates</h2>
                <hr>
                <button onclick="openModal('position-modal')" class="btn-cyan" style="width:auto; padding:10px 20px; white-space:nowrap;">
                    <i class="ph ph-plus"></i> ADD POSITION
                </button>
            </div>

            <div class="positions-list" id="positions-list">
                <?php if (empty($positions)): ?>
                <div style="text-align:center; padding:60px; color:var(--text-muted); border: 1px dashed var(--border-color); border-radius:12px;">
                    <i class="ph ph-list-numbers" style="font-size:48px; display:block; margin-bottom:12px; opacity:0.4;"></i>
                    No positions yet. Add the first one above.
                </div>
                <?php else: ?>
                    <?php foreach ($positions as $i => $pos): ?>
                    <?php
                        $sc = $statusColors[$pos['status']];
                        $si = $statusIcons[$pos['status']];
                    ?>
                    <div class="position-card <?= $pos['status'] ?>" id="pos-card-<?= $pos['id'] ?>">
                        <div class="position-header" onclick="togglePosition(<?= $pos['id'] ?>)">
                            <div class="position-header-left">
                                <div class="position-order"><?= $pos['display_order'] ?></div>
                                <div>
                                    <div class="position-title"><?= htmlspecialchars($pos['title']) ?></div>
                                    <div class="position-subtitle">
                                        <?= count($pos['candidates']) ?> candidate<?= count($pos['candidates']) !== 1 ? 's' : '' ?> &bull;
                                        Max votes: <?= $pos['max_votes'] ?>
                                    </div>
                                </div>
                            </div>
                            <div class="position-header-right">
                                <!-- STATE BADGE -->
                                <div class="state-badge" id="badge-<?= $pos['id'] ?>"
                                     style="background:<?= $sc['bg'] ?>; color:<?= $sc['color'] ?>; border:1px solid <?= $sc['border'] ?>;">
                                    <i class="ph <?= $si ?>"></i>
                                    <?= $pos['status'] === 'VOTING_OPEN' ? 'VOTING OPEN' : $pos['status'] ?>
                                </div>
                                <!-- STATE CONTROL BUTTONS -->
                                <?php if ($pos['status'] === 'PENDING'): ?>
                                <button class="state-btn open-btn" onclick="event.stopPropagation(); changeState(<?= $pos['id'] ?>, 'open')">
                                    <i class="ph ph-play"></i> OPEN VOTING
                                </button>
                                <?php elseif ($pos['status'] === 'VOTING_OPEN'): ?>
                                <button class="state-btn tally-btn" onclick="event.stopPropagation(); changeState(<?= $pos['id'] ?>, 'tally')">
                                    <i class="ph ph-flag-checkered"></i> TALLY
                                </button>
                                <?php elseif ($pos['status'] === 'TALLIED'): ?>
                                <button class="state-btn reset-btn" onclick="event.stopPropagation(); changeState(<?= $pos['id'] ?>, 'reset')" title="Reset to PENDING">
                                    <i class="ph ph-arrow-counter-clockwise"></i> RESET
                                </button>
                                <?php endif; ?>
                                <i class="ph ph-caret-down chevron" id="chevron-<?= $pos['id'] ?>"></i>
                            </div>
                        </div>

                        <div class="position-body" id="body-<?= $pos['id'] ?>">
                            <!-- Candidates Grid -->
                            <div class="candidates-grid" id="cands-<?= $pos['id'] ?>">
                                <?php if (empty($pos['candidates'])): ?>
                                <div style="color:var(--text-muted); font-size:13px; font-family:var(--font-mono); grid-column:1/-1; padding:8px 0;">
                                    No candidates added yet.
                                </div>
                                <?php else: ?>
                                    <?php foreach ($pos['candidates'] as $c): ?>
                                    <?php if ($c['status'] === 'rejected') continue; ?>
                                    <div class="candidate-chip" style="<?= $c['status'] === 'pending' ? 'border-color:#eab308; background:rgba(234,179,8,0.05);' : '' ?>">
                                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                            <div>
                                                <span class="cname"><?= htmlspecialchars($c['name']) ?></span>
                                                <?php if ($c['user_uid']): ?>
                                                <span class="cmeta">ID: <?= htmlspecialchars($c['user_uid']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($c['status'] === 'pending'): ?>
                                                <span class="votes-pill" style="background:rgba(234,179,8,0.2); color:#fde047; border:none;"><i class="ph ph-hourglass"></i> PENDING</span>
                                            <?php elseif ($pos['status'] === 'TALLIED'): ?>
                                                <span class="votes-pill"><i class="ph ph-check"></i> <?= $c['vote_count'] ?> votes</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($c['bio']): ?>
                                        <span class="cmeta" style="<?= $c['status'] === 'pending' ? 'white-space:normal; margin-top:8px; line-height:1.4;' : '' ?>">
                                            <?= $c['status'] === 'pending' ? htmlspecialchars($c['bio']) : (htmlspecialchars(substr($c['bio'], 0, 60)) . (strlen($c['bio']) > 60 ? '…' : '')) ?>
                                        </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($c['status'] === 'pending' && $pos['status'] === 'PENDING'): ?>
                                        <div style="margin-top:12px; display:flex; gap:8px;">
                                            <button onclick="reviewApplication(<?= $c['id'] ?>, 'approve')" style="background:rgba(34,197,94,0.1); color:#86efac; border:1px solid rgba(34,197,94,0.3); padding:4px 12px; border-radius:4px; font-size:11px; cursor:pointer; flex:1; font-family:var(--font-mono); font-weight:bold;">APPROVE</button>
                                            <button onclick="reviewApplication(<?= $c['id'] ?>, 'reject')" style="background:rgba(239,68,68,0.1); color:#fca5a5; border:1px solid rgba(239,68,68,0.3); padding:4px 12px; border-radius:4px; font-size:11px; cursor:pointer; flex:1; font-family:var(--font-mono); font-weight:bold;">REJECT</button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="position-body-footer">
                                <?php if ($pos['status'] !== 'TALLIED'): ?>
                                <button onclick="openAddCandidate(<?= $pos['id'] ?>, <?= htmlspecialchars(json_encode($pos['title'])) ?>)"
                                        class="btn-cyan" style="width:auto; padding:9px 18px; font-size:12px;">
                                    <i class="ph ph-user-plus"></i> ADD CANDIDATE
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Add Position Button -->
            <div style="margin-top:16px;">
                <button class="add-position-btn" onclick="openModal('position-modal')">
                    <i class="ph ph-plus-circle"></i> ADD ANOTHER POSITION
                </button>
            </div>
        </div>
    </main>

    <!-- ADD POSITION MODAL -->
    <div id="position-modal" class="modal-overlay" onclick="closeModal(event, 'position-modal')">
        <div class="modal-content" onclick="event.stopPropagation()" style="max-width:500px;">
            <div class="modal-header">
                <h2><i class="ph ph-list-numbers" style="vertical-align:middle; margin-right:8px;"></i> Add Position</h2>
                <button class="modal-close" onclick="closeModal(null,'position-modal')"><i class="ph ph-x"></i></button>
            </div>
            <div id="pos-alert" style="display:none; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;"></div>
            <form id="position-form">
                <div class="form-group">
                    <label>POSITION TITLE</label>
                    <div class="input-with-icon">
                        <i class="ph ph-user-circle-gear"></i>
                        <input type="text" id="pos-title" placeholder="e.g. Worshipful Master" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>DESCRIPTION (Optional)</label>
                    <div class="input-with-icon">
                        <i class="ph ph-text-align-left"></i>
                        <input type="text" id="pos-desc" placeholder="Short description of duties">
                    </div>
                </div>
                <div class="form-group">
                    <label>MAX VOTES ALLOWED</label>
                    <div class="input-with-icon">
                        <i class="ph ph-hash"></i>
                        <input type="number" id="pos-maxvotes" value="1" min="1" max="10">
                    </div>
                </div>
                <div style="display:flex; gap:12px; margin-top:24px;">
                    <button type="submit" class="btn-cyan" style="flex:1;" id="pos-submit-btn">
                        ADD POSITION <i class="ph ph-check"></i>
                    </button>
                    <button type="button" onclick="closeModal(null,'position-modal')" class="btn-cyan" style="flex:1; background:transparent; border:1px solid var(--border-color); color:var(--text-primary);">CANCEL</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD CANDIDATE MODAL -->
    <div id="candidate-modal" class="modal-overlay" onclick="closeModal(event, 'candidate-modal')">
        <div class="modal-content" onclick="event.stopPropagation()" style="max-width:520px;">
            <div class="modal-header">
                <h2><i class="ph ph-user-plus" style="vertical-align:middle; margin-right:8px;"></i> Add Candidate</h2>
                <button class="modal-close" onclick="closeModal(null,'candidate-modal')"><i class="ph ph-x"></i></button>
            </div>
            <p id="cand-position-title" style="color:var(--accent-cyan); font-family:var(--font-mono); font-size:12px; margin-bottom:20px; letter-spacing:1px;"></p>
            <div id="cand-alert" style="display:none; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;"></div>
            <form id="candidate-form">
                <input type="hidden" id="cand-pos-id">
                <div class="form-group">
                    <label>PICK FROM REGISTERED MEMBERS (Optional)</label>
                    <div class="input-with-icon">
                        <i class="ph ph-users"></i>
                        <select id="cand-member-id" onchange="fillFromMember(this)"
                                style="width:100%; padding:12px 12px 12px 42px; background:rgba(0,0,0,0.2); border:1px solid var(--border-color); color:var(--text-primary); border-radius:6px; appearance:none; outline:none;">
                            <option value="">-- Select a registered member --</option>
                            <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>" data-name="<?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?>">
                                <?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?> (<?= htmlspecialchars($m['member_id'] ?? 'N/A') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>CANDIDATE NAME</label>
                    <div class="input-with-icon">
                        <i class="ph ph-user"></i>
                        <input type="text" id="cand-name" placeholder="Full name (auto-filled from member or type freely)" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>BIO / PLATFORM (Optional)</label>
                    <div class="input-with-icon">
                        <i class="ph ph-text-align-left"></i>
                        <input type="text" id="cand-bio" placeholder="Brief background or platform statement">
                    </div>
                </div>
                <div style="display:flex; gap:12px; margin-top:24px;">
                    <button type="submit" class="btn-cyan" style="flex:1;" id="cand-submit-btn">
                        ADD CANDIDATE <i class="ph ph-check"></i>
                    </button>
                    <button type="button" onclick="closeModal(null,'candidate-modal')" class="btn-cyan" style="flex:1; background:transparent; border:1px solid var(--border-color); color:var(--text-primary);">CANCEL</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT ELECTION MODAL -->
    <div id="edit-election-modal" class="modal-overlay" onclick="closeModal(event, 'edit-election-modal')">
        <div class="modal-content" onclick="event.stopPropagation()" style="max-width: 580px;">
            <div class="modal-header">
                <h2><i class="ph ph-gear" style="vertical-align:middle; margin-right:8px;"></i> Election Settings</h2>
                <button class="modal-close" onclick="closeModal(null,'edit-election-modal')"><i class="ph ph-x"></i></button>
            </div>
            <div id="edit-alert" style="display:none; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;"></div>
            <form id="edit-election-form">
                <div class="form-group">
                    <label>ELECTION NAME</label>
                    <div class="input-with-icon">
                        <i class="ph ph-check-square-offset"></i>
                        <input type="text" id="edit-name" value="<?= htmlspecialchars($election['name']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>DESCRIPTION</label>
                    <div class="input-with-icon">
                        <i class="ph ph-text-align-left"></i>
                        <input type="text" id="edit-desc" value="<?= htmlspecialchars($election['description'] ?? '') ?>">
                    </div>
                </div>
                <div style="display:flex; gap:16px;">
                    <div class="form-group" style="flex:1;">
                        <label>START DATE</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-plus"></i>
                            <input type="datetime-local" id="edit-start" value="<?= $election['start_date'] ? date('Y-m-d\TH:i', strtotime($election['start_date'])) : '' ?>">
                        </div>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>END DATE</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-x"></i>
                            <input type="datetime-local" id="edit-end" value="<?= $election['end_date'] ? date('Y-m-d\TH:i', strtotime($election['end_date'])) : '' ?>">
                        </div>
                    </div>
                </div>
                <div style="margin-top:24px; padding-top:16px; border-top:1px solid var(--border-color);">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" id="edit-allow-filing" <?= $election['allow_filing'] ? 'checked' : '' ?> onchange="document.getElementById('edit-filing-dates').style.display = this.checked ? 'flex' : 'none'">
                        <span style="font-size:14px; color:var(--text-primary); font-weight:500;">Allow Members to Apply for Candidacy?</span>
                    </label>
                </div>
                <div id="edit-filing-dates" style="display:<?= $election['allow_filing'] ? 'flex' : 'none' ?>; gap:16px; margin-top:16px;">
                    <div class="form-group" style="flex:1;">
                        <label>FILING START</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-plus"></i>
                            <input type="datetime-local" id="edit-filing-start" value="<?= $election['filing_start_date'] ? date('Y-m-d\TH:i', strtotime($election['filing_start_date'])) : '' ?>">
                        </div>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>FILING END</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-x"></i>
                            <input type="datetime-local" id="edit-filing-end" value="<?= $election['filing_end_date'] ? date('Y-m-d\TH:i', strtotime($election['filing_end_date'])) : '' ?>">
                        </div>
                    </div>
                </div>
                <div style="display:flex; gap:12px; margin-top:24px;">
                    <button type="submit" class="btn-cyan" style="flex:1;" id="edit-submit-btn">
                        SAVE SETTINGS <i class="ph ph-check"></i>
                    </button>
                    <button type="button" onclick="closeModal(null,'edit-election-modal')" class="btn-cyan" style="flex:1; background:transparent; border:1px solid var(--border-color); color:var(--text-primary);">CANCEL</button>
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
        const BASE_URL = '<?= BASE_URL ?>';
        const ELECTION_ID = <?= $election_id ?>;

        // ── Toggle position accordion ──
        function togglePosition(id) {
            const card = document.getElementById('pos-card-' + id);
            card.classList.toggle('open');
        }

        // ── Modal helpers ──
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        function closeModal(e, id) {
            if (!e || e.target === document.getElementById(id)) {
                document.getElementById(id).classList.remove('active');
            }
        }

        // ── Fill candidate name from member dropdown ──
        function fillFromMember(sel) {
            const opt = sel.options[sel.selectedIndex];
            if (opt.dataset.name) {
                document.getElementById('cand-name').value = opt.dataset.name;
            }
        }

        // ── Open Add Candidate modal for specific position ──
        function openAddCandidate(posId, posTitle) {
            document.getElementById('cand-pos-id').value = posId;
            document.getElementById('cand-position-title').textContent = 'POSITION: ' + posTitle;
            document.getElementById('cand-alert').style.display = 'none';
            document.getElementById('candidate-form').reset();
            document.getElementById('cand-pos-id').value = posId; // re-set after reset
            openModal('candidate-modal');
        }

        // ── Toast helper ──
        function showToast(msg, type = 'success') {
            const t = document.getElementById('toast');
            const icon = document.getElementById('toast-icon');
            document.getElementById('toast-msg').textContent = msg;
            t.className = 'toast ' + type;
            icon.className = 'ph ' + (type === 'success' ? 'ph-check-circle' : 'ph-x-circle');
            icon.style.color = type === 'success' ? 'var(--accent-cyan)' : '#ef4444';
            void t.offsetWidth;
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3500);
        }

        // ── EDIT ELECTION ──
        document.getElementById('edit-election-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('edit-submit-btn');
            btn.disabled = true; btn.textContent = 'SAVING...';
            
            const body = new FormData();
            body.append('id', ELECTION_ID);
            body.append('name', document.getElementById('edit-name').value);
            body.append('description', document.getElementById('edit-desc').value);
            body.append('start_date', document.getElementById('edit-start').value);
            body.append('end_date', document.getElementById('edit-end').value);
            body.append('allow_filing', document.getElementById('edit-allow-filing').checked ? '1' : '0');
            body.append('filing_start_date', document.getElementById('edit-filing-start').value);
            body.append('filing_end_date', document.getElementById('edit-filing-end').value);

            const res = await fetch(BASE_URL + '/api/update_session', { method: 'POST', body });
            const data = await res.json();

            if (data.success) {
                showToast(data.message);
                closeModal(null, 'edit-election-modal');
                setTimeout(() => location.reload(), 800);
            } else {
                const al = document.getElementById('edit-alert');
                al.style.cssText = 'display:block; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#fca5a5; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;';
                al.textContent = data.message;
                btn.disabled = false;
                btn.innerHTML = 'SAVE SETTINGS <i class="ph ph-check"></i>';
            }
        });

        // ── ADD POSITION ──
        document.getElementById('position-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('pos-submit-btn');
            btn.disabled = true; btn.textContent = 'ADDING...';
            const body = new FormData();
            body.append('election_id', ELECTION_ID);
            body.append('title', document.getElementById('pos-title').value);
            body.append('description', document.getElementById('pos-desc').value);
            body.append('max_votes', document.getElementById('pos-maxvotes').value);

            const res = await fetch(BASE_URL + '/api/create_position', { method: 'POST', body });
            const data = await res.json();

            if (data.success) {
                showToast(data.message);
                closeModal(null, 'position-modal');
                setTimeout(() => location.reload(), 800);
            } else {
                const al = document.getElementById('pos-alert');
                al.style.display = 'block';
                al.style.cssText = 'display:block; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#fca5a5; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;';
                al.textContent = data.message;
                btn.disabled = false;
                btn.innerHTML = 'ADD POSITION <i class="ph ph-check"></i>';
            }
        });

        // ── REVIEW APPLICATION ──
        async function reviewApplication(candidateId, action) {
            if (!confirm('Are you sure you want to ' + action + ' this candidacy application?')) return;
            
            const body = new FormData();
            body.append('candidate_id', candidateId);
            body.append('action', action);
            
            try {
                const res = await fetch(BASE_URL + '/api/review_application', { method: 'POST', body });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    setTimeout(() => location.reload(), 800);
                } else {
                    showToast(data.message, true);
                }
            } catch (err) {
                showToast('Network error', true);
            }
        }

        // ── ADD CANDIDATE ──
        document.getElementById('candidate-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('cand-submit-btn');
            btn.disabled = true; btn.textContent = 'ADDING...';
            const body = new FormData();
            body.append('position_id', document.getElementById('cand-pos-id').value);
            body.append('name', document.getElementById('cand-name').value);
            body.append('bio', document.getElementById('cand-bio').value);
            body.append('member_id', document.getElementById('cand-member-id').value);

            const res = await fetch(BASE_URL + '/api/add_candidate', { method: 'POST', body });
            const data = await res.json();

            if (data.success) {
                showToast(data.message);
                closeModal(null, 'candidate-modal');
                setTimeout(() => location.reload(), 800);
            } else {
                const al = document.getElementById('cand-alert');
                al.style.cssText = 'display:block; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); color:#fca5a5; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;';
                al.textContent = data.message;
                btn.disabled = false;
                btn.innerHTML = 'ADD CANDIDATE <i class="ph ph-check"></i>';
            }
        });

        // ── STATE CONTROLLER ──
        async function changeState(positionId, action) {
            const labels = { open: 'Open Voting', tally: 'Tally Votes', reset: 'Reset to Pending' };
            if (!confirm('Are you sure you want to ' + labels[action] + ' for this position?')) return;

            const body = new FormData();
            body.append('position_id', positionId);
            body.append('action', action);

            const res = await fetch(BASE_URL + '/api/state_controller', { method: 'POST', body });
            const data = await res.json();

            if (data.success) {
                showToast(data.message);
                setTimeout(() => location.reload(), 900);
            } else {
                showToast(data.message, 'error');
            }
        }
    </script>
</body>
</html>
