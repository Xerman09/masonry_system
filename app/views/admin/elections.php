<?php
require_once __DIR__ . '/../../../app/config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/");
    exit();
}

// Fetch all elections with position and candidate counts
$elections = [];
try {
    $stmt = $pdo->query("
        SELECT e.*,
               u.username AS created_by_name,
               COUNT(DISTINCT p.id) AS position_count,
               COUNT(DISTINCT c.id) AS candidate_count
        FROM elections e
        LEFT JOIN users u ON e.created_by = u.id
        LEFT JOIN positions p ON p.election_id = e.id
        LEFT JOIN candidates c ON c.position_id = p.id
        GROUP BY e.id
        ORDER BY e.created_at DESC
    ");
    $elections = $stmt->fetchAll();
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elections - Masonry Admin</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .elections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }
        .election-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: border-color 0.2s, transform 0.2s;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
        }
        .election-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
        }
        .election-card.draft::before   { background: var(--text-muted); }
        .election-card.active::before  { background: var(--accent-cyan); }
        .election-card.completed::before { background: #3b82f6; }
        .election-card:hover {
            border-color: var(--accent-cyan);
            transform: translateY(-2px);
        }
        .election-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .election-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
            flex: 1;
        }
        .status-badge {
            font-size: 10px;
            font-family: var(--font-mono);
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
            letter-spacing: 1px;
            white-space: nowrap;
        }
        .status-badge.draft     { background: rgba(82,82,91,0.3); color: var(--text-secondary); border: 1px solid var(--border-color); }
        .status-badge.active    { background: rgba(61,243,228,0.1); color: var(--accent-cyan); border: 1px solid rgba(61,243,228,0.3); }
        .status-badge.completed { background: rgba(59,130,246,0.1); color: #93c5fd; border: 1px solid rgba(59,130,246,0.3); }

        .election-card p {
            color: var(--text-secondary);
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
            flex: 1;
        }
        .election-meta {
            display: flex;
            gap: 20px;
        }
        .election-meta-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .election-meta-item .meta-val {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }
        .election-meta-item .meta-lbl {
            font-size: 10px;
            font-family: var(--font-mono);
            color: var(--text-muted);
            text-transform: uppercase;
        }
        .election-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid var(--border-color);
        }
        .election-card-footer .date {
            font-size: 12px;
            font-family: var(--font-mono);
            color: var(--text-muted);
        }
        .btn-manage {
            background: transparent;
            border: 1px solid var(--accent-cyan);
            color: var(--accent-cyan);
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-family: var(--font-mono);
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-manage:hover {
            background: var(--accent-cyan);
            color: var(--bg-dark);
        }
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            color: var(--text-secondary);
            grid-column: 1 / -1;
        }
        .empty-state i { font-size: 64px; opacity: 0.3; margin-bottom: 16px; display: block; }
        .empty-state h3 { font-size: 20px; margin-bottom: 8px; color: var(--text-primary); }
        .empty-state p { font-size: 14px; }
        .action-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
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
            <li><a href="<?= BASE_URL ?>/admin/dashboard"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/admin/elections" class="active"><i class="ph ph-check-square-offset"></i> ELECTIONS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/members"><i class="ph ph-users"></i> MEMBERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/chapters"><i class="ph ph-bank"></i> CHAPTERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/forum"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="<?= BASE_URL ?>/admin/settings"><i class="ph ph-gear"></i> SETTINGS</a></li>
        </ul>
        <div class="sidebar-footer">
            <i class="ph ph-shield-check"></i> SECURE NODE ACTIVE
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <header class="topbar">
            <div class="connection-status">
                <i class="ph ph-shield-check" style="font-size:16px;"></i> ENCRYPTED CONNECTION
            </div>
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
            <div class="section-tag"><i class="ph ph-check-square-offset"></i> ELECTION MANAGEMENT</div>
            <div class="action-header">
                <div>
                    <h1 class="page-title">Elections</h1>
                    <p class="page-desc">Create and manage election sessions, positions, and candidates.</p>
                </div>
                <button onclick="openCreateModal()" class="btn-cyan" style="width:auto; padding:12px 24px; margin-top:0;">
                    <i class="ph ph-plus"></i> NEW ELECTION
                </button>
            </div>

            <!-- ELECTIONS GRID -->
            <div class="elections-grid">
                <?php if (empty($elections)): ?>
                <div class="empty-state">
                    <i class="ph ph-check-square-offset"></i>
                    <h3>No Elections Yet</h3>
                    <p>Create your first election session to get started.</p>
                </div>
                <?php else: ?>
                    <?php foreach ($elections as $e): ?>
                    <div class="election-card <?= $e['status'] ?>">
                        <div class="election-card-header">
                            <h3><?= htmlspecialchars($e['name']) ?></h3>
                            <span class="status-badge <?= $e['status'] ?>"><?= strtoupper($e['status']) ?></span>
                        </div>
                        <?php if ($e['description']): ?>
                        <p><?= htmlspecialchars($e['description']) ?></p>
                        <?php endif; ?>
                        
                        <div style="font-family: var(--font-mono); font-size: 11px; color: var(--text-muted); margin-bottom: 12px; display: flex; flex-direction: column; gap: 4px;">
                            <div>
                                <i class="ph ph-calendar-plus"></i> 
                                Start: <?= ($e['start_date'] ?? null) ? date('M d, Y h:i A', strtotime($e['start_date'])) : '<span style="opacity:0.5;">Not set</span>' ?>
                            </div>
                            <div>
                                <i class="ph ph-calendar-x"></i> 
                                End: <?= ($e['end_date'] ?? null) ? date('M d, Y h:i A', strtotime($e['end_date'])) : '<span style="opacity:0.5;">Not set</span>' ?>
                            </div>
                        </div>

                        <div class="election-meta">
                            <div class="election-meta-item">
                                <span class="meta-val"><?= $e['position_count'] ?></span>
                                <span class="meta-lbl">Positions</span>
                            </div>
                            <div class="election-meta-item">
                                <span class="meta-val"><?= $e['candidate_count'] ?></span>
                                <span class="meta-lbl">Candidates</span>
                            </div>
                        </div>
                        <div class="election-card-footer">
                            <span class="date"><?= date('M d, Y', strtotime($e['created_at'])) ?></span>
                            <a href="<?= BASE_URL ?>/admin/election/<?= $e['id'] ?>" class="btn-manage">
                                MANAGE <i class="ph ph-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- CREATE ELECTION MODAL -->
    <div id="create-modal" class="modal-overlay" onclick="closeModal(event)">
        <div class="modal-content" onclick="event.stopPropagation()" style="max-width:580px;">
            <div class="modal-header">
                <h2><i class="ph ph-check-square-offset" style="vertical-align:middle; margin-right:8px;"></i> New Election Session</h2>
                <button class="modal-close" onclick="closeModal()"><i class="ph ph-x"></i></button>
            </div>
            <div id="modal-alert" style="display:none; padding:12px; border-radius:6px; margin-bottom:16px; font-size:14px;"></div>
            <form id="create-form">
                <div class="form-group">
                    <label for="election-name">ELECTION NAME</label>
                    <div class="input-with-icon">
                        <i class="ph ph-check-square-offset"></i>
                        <input type="text" id="election-name" placeholder="e.g. 2026 Grand Lodge Officers Election" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="election-desc">DESCRIPTION (Optional)</label>
                    <div class="input-with-icon">
                        <i class="ph ph-text-align-left"></i>
                        <input type="text" id="election-desc" placeholder="Brief description of this election">
                    </div>
                </div>
                <div style="display:flex; gap:16px;">
                    <div class="form-group" style="flex:1;">
                        <label for="start-date">START DATE (Optional)</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-plus"></i>
                            <input type="datetime-local" id="start-date">
                        </div>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="end-date">END DATE (Optional)</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-x"></i>
                            <input type="datetime-local" id="end-date">
                        </div>
                    </div>
                </div>
                <div style="margin-top:24px; padding-top:16px; border-top:1px solid var(--border-color);">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" id="allow-filing" onchange="document.getElementById('filing-dates').style.display = this.checked ? 'flex' : 'none'">
                        <span style="font-size:14px; color:var(--text-primary); font-weight:500;">Allow Members to Apply for Candidacy?</span>
                    </label>
                </div>
                <div id="filing-dates" style="display:none; gap:16px; margin-top:16px;">
                    <div class="form-group" style="flex:1;">
                        <label for="filing-start-date">FILING START</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-plus"></i>
                            <input type="datetime-local" id="filing-start-date">
                        </div>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label for="filing-end-date">FILING END</label>
                        <div class="input-with-icon">
                            <i class="ph ph-calendar-x"></i>
                            <input type="datetime-local" id="filing-end-date">
                        </div>
                    </div>
                </div>
                <div style="display:flex; gap:12px; margin-top:24px;">
                    <button type="submit" class="btn-cyan" style="flex:1;" id="submit-btn">
                        CREATE SESSION <i class="ph ph-check"></i>
                    </button>
                    <button type="button" onclick="closeModal()" class="btn-cyan" style="flex:1; background:transparent; border:1px solid var(--border-color); color:var(--text-primary);">
                        CANCEL
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('create-modal').classList.add('active');
        }
        function closeModal(e) {
            if (!e || e.target.id === 'create-modal') {
                document.getElementById('create-modal').classList.remove('active');
                document.getElementById('modal-alert').style.display = 'none';
                document.getElementById('create-form').reset();
            }
        }

        document.getElementById('create-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('submit-btn');
            const alert = document.getElementById('modal-alert');
            btn.disabled = true;
            btn.textContent = 'CREATING...';

            const body = new FormData();
            body.append('name', document.getElementById('election-name').value);
            body.append('description', document.getElementById('election-desc').value);
            body.append('start_date', document.getElementById('start-date').value);
            body.append('end_date', document.getElementById('end-date').value);
            body.append('allow_filing', document.getElementById('allow-filing').checked ? '1' : '0');
            body.append('filing_start_date', document.getElementById('filing-start-date').value);
            body.append('filing_end_date', document.getElementById('filing-end-date').value);

            try {
                const res = await fetch('<?= BASE_URL ?>/api/create_session', { method: 'POST', body });
                const data = await res.json();

                if (data.success) {
                    alert.style.display = 'block';
                    alert.style.background = 'rgba(34,197,94,0.1)';
                    alert.style.border = '1px solid rgba(34,197,94,0.3)';
                    alert.style.color = '#86efac';
                    alert.textContent = data.message + ' Redirecting...';
                    setTimeout(() => { window.location.href = '<?= BASE_URL ?>/admin/election/' + data.data.id; }, 1200);
                } else {
                    alert.style.display = 'block';
                    alert.style.background = 'rgba(239,68,68,0.1)';
                    alert.style.border = '1px solid rgba(239,68,68,0.2)';
                    alert.style.color = '#fca5a5';
                    alert.textContent = data.message;
                    btn.disabled = false;
                    btn.innerHTML = 'CREATE SESSION <i class="ph ph-check"></i>';
                }
            } catch {
                alert.textContent = 'Network error. Please try again.';
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
