<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Access denied. Please log in.';
    header("Location: " . BASE_URL . "/");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Masonry Voting</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="dashboard-layout">
    
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="s-logo"></div>
            <h2>Masonry</h2>
        </div>
        
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/admin/dashboard" class="active"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/admin/elections"><i class="ph ph-check-square-offset"></i> ELECTIONS</a></li>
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
                        <span class="user-name"><?= htmlspecialchars(strtoupper($_SESSION['username'])); ?>_USER</span>
                        <a href="<?= BASE_URL ?>/logout" class="logout-link">LOGOUT</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- DASHBOARD BODY -->
        <div class="dashboard-body">
            
            <div class="section-tag">
                <i class="ph ph-check-circle"></i> ACTIVE CIVIC DUTY
            </div>
            
            <h1 class="page-title">Live Ballots</h1>
            <p class="page-desc">
                Secure, encrypted, and verifiable voting channels. Your cryptographic identity is confirmed. Please review the open measures below and submit your ledger entries before the stipulated deadlines.
            </p>
            
            <div class="status-bar">
                <div class="status-item">
                    <span class="status-label">Node Status</span>
                    <span class="status-val"><div class="dot"></div> SYNCED</span>
                </div>
                <div class="status-item">
                    <span class="status-label">Pending Votes</span>
                    <span class="status-val">3</span>
                </div>
            </div>
            
            <div class="filters-bar">
                <div class="search-box">
                    <i class="ph ph-magnifying-glass"></i>
                    <input type="text" placeholder="Search propositions, candidates, or IDs...">
                </div>
                <div class="filter-tabs">
                    <button class="filter-tab active">ALL MEASURES</button>
                    <button class="filter-tab">LOCAL</button>
                    <button class="filter-tab">NATIONAL</button>
                    <button class="filter-tab">BOND ISSUES</button>
                </div>
            </div>
            
            <!-- BALLOT CARDS -->
            
            <!-- Card 1 -->
            <div class="ballot-card">
                <div class="card-image" style="background-image: url('https://images.unsplash.com/photo-1519046904884-53103b34b206?q=80&w=2070&auto=format&fit=crop');">
                    <div class="card-image-overlay"></div>
                    <div class="card-time"><i class="ph ph-clock"></i> 02:14:59</div>
                </div>
                <div class="card-content">
                    <div class="card-tag">PROP 42A • LOCAL</div>
                    <h3 class="card-title">City Park Renovation Bond</h3>
                    <p class="card-desc">Authorization of $12M in municipal bonds for the revitalization of Centennial Park, including new sustainable drainage systems, community gardens, and upgraded recreational facilities.</p>
                    
                    <div class="card-footer">
                        <div class="card-avatars">
                            <div class="avatar-sm"></div>
                            <div class="avatar-sm"></div>
                            <div class="avatar-sm"></div>
                        </div>
                        <button class="btn-cyan-sm">CAST VOTE</button>
                    </div>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="ballot-card">
                <div class="card-content">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="card-tag">DISTRICT 4 • BOARD</div>
                        <div class="card-time" style="position: static; background: var(--bg-card-light); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-family: var(--font-mono);">Ends in 3d</div>
                    </div>
                    
                    <h3 class="card-title">School Board Election</h3>
                    <p class="card-desc">Select up to two (2) candidates for the Board of Education, District 4. Term duration is four years commencing next academic cycle.</p>
                    
                    <div class="candidate-list">
                        <div class="candidate-item">
                            <span>Candidate A</span>
                            <span class="candidate-id">id:x7z9</span>
                        </div>
                        <div class="candidate-item">
                            <span>Candidate B</span>
                            <span class="candidate-id">id:m4p2</span>
                        </div>
                        <div class="candidate-item">
                            <span>Candidate C</span>
                            <span class="candidate-id">id:v9k1</span>
                        </div>
                    </div>
                    
                    <button class="btn-outline">REVIEW CANDIDATES</button>
                </div>
            </div>
            
            <!-- Card 3 -->
            <div class="ballot-card">
                <div class="card-content">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="card-tag">STATEWIDE • INITIATIVE</div>
                        <div class="card-time" style="position: static; background: var(--bg-card-light); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-family: var(--font-mono);">Ends in 12h</div>
                    </div>
                    
                    <h3 class="card-title">Transit Expansion Levy</h3>
                    <p class="card-desc">Proposed 0.5% sales tax increase to fund high-speed rail development between major metropolitan hubs. Requires 60% supermajority.</p>
                    
                    <div style="display: flex; justify-content: center; margin: 30px 0;">
                        <!-- Turnout Circle Placeholder -->
                        <div style="width: 120px; height: 120px; border-radius: 50%; border: 8px solid var(--border-color); border-top-color: var(--accent-cyan); display: flex; flex-direction: column; justify-content: center; align-items: center; transform: rotate(-45deg);">
                            <div style="transform: rotate(45deg); text-align: center;">
                                <div style="font-size: 10px; font-family: var(--font-mono); color: var(--text-secondary);">TURNOUT</div>
                                <div style="font-size: 24px; font-weight: 700;">42%</div>
                            </div>
                        </div>
                    </div>
                    
                    <button class="btn-cyan-sm" style="width: 100%; padding: 14px;">CAST VOTE</button>
                </div>
            </div>
            
            <!-- Card 4 -->
            <div class="ballot-card">
                <div class="card-image" style="background-image: url('https://images.unsplash.com/photo-1541888087611-37d45ba1a88b?q=80&w=2070&auto=format&fit=crop');">
                    <div class="card-image-overlay"></div>
                    <div class="card-time"><i class="ph ph-clock"></i> Ends in 5d</div>
                </div>
                <div class="card-content">
                    <div class="card-tag">NATIONAL • CHARTER</div>
                    <h3 class="card-title">Amendment 104</h3>
                    <p class="card-desc">Ratification of digital privacy protocols for federal communication infrastructure.</p>
                    
                    <button class="btn-outline">VIEW DETAILS</button>
                </div>
            </div>

        </div>
    </main>

    <!-- SESSION LEDGER WIDGET -->
    <div class="session-ledger">
        <div class="ledger-header">
            <div class="ledger-title"><i class="ph ph-receipt"></i> SESSION LEDGER</div>
            <div class="ledger-count">0/3 SELECTED</div>
        </div>
        <div class="ledger-body">
            <div class="ledger-text">Awaiting cryptographically signed selections...</div>
            <button class="btn-dark">SUBMIT LEDGER BATCH</button>
        </div>
    </div>

</body>
</html>
