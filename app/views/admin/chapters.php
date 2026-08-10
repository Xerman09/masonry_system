<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Access denied.';
    header("Location: " . BASE_URL . "/");
    exit();
}

$message = '';
$messageType = '';

// Handle form submission
if (isset($_POST['register_chapter'])) {
    $chapter_name = trim($_POST['chapter_name']);
    $chapter_number = trim($_POST['chapter_number']);
    
    if (empty($chapter_name) || empty($chapter_number)) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } else {
        try {
            // Check if chapter exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM chapters WHERE chapter_name = ? OR chapter_number = ?");
            $stmt->execute([$chapter_name, $chapter_number]);
            if ($stmt->fetchColumn() > 0) {
                $message = 'This Chapter Name or Number already exists.';
                $messageType = 'error';
            } else {
                // Insert new chapter
                $insertStmt = $pdo->prepare("INSERT INTO chapters (chapter_name, chapter_number) VALUES (?, ?)");
                $insertStmt->execute([$chapter_name, $chapter_number]);
                
                $message = 'Chapter registered successfully!';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Registration failed: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Fetch all chapters
$chapters = [];
try {
    $stmt = $pdo->query("SELECT id, chapter_name, chapter_number, created_at FROM chapters ORDER BY created_at DESC");
    $chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Silently handle error for now
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chapter Management - Masonry Admin</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .register-form-container {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            max-width: 500px;
            margin-top: 24px;
        }
        .register-form-container .form-group label {
            color: var(--text-primary);
        }
        
        /* Table Styles */
        .member-table-container {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            margin-top: 24px;
            overflow: hidden;
        }
        .member-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .member-table th {
            background-color: rgba(255,255,255,0.02);
            color: var(--text-secondary);
            font-size: 12px;
            font-family: var(--font-mono);
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
        }
        .member-table td {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            font-size: 14px;
        }
        .member-table tr:last-child td {
            border-bottom: none;
        }
        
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
            <li><a href="<?= BASE_URL ?>/admin/dashboard"><i class="ph ph-squares-four"></i> DASHBOARD</a></li>
            <li><a href="<?= BASE_URL ?>/admin/elections"><i class="ph ph-check-square-offset"></i> ELECTIONS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/chapters" class="active"><i class="ph ph-bank"></i> CHAPTERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/members"><i class="ph ph-users"></i> MEMBERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/forum"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="#"><i class="ph ph-chart-bar"></i> RESULTS</a></li>
            <li><a href="#"><i class="ph ph-gear"></i> SETTINGS</a></li>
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
                <i class="ph ph-bank"></i> CHAPTER MANAGEMENT
            </div>
            
            <div class="action-header">
                <div>
                    <h1 class="page-title">Chapters</h1>
                    <p class="page-desc">
                        Manage local chapters and lodges within the system.
                    </p>
                </div>
                <button onclick="toggleView('form')" id="btn-show-form" class="btn-cyan" style="width: auto; padding: 12px 24px;">
                    REGISTER CHAPTER <i class="ph ph-plus-circle"></i>
                </button>
            </div>
            
            <!-- ALERTS -->
            <?php if($message): ?>
                <div style="background: <?= $messageType === 'error' ? 'rgba(239, 68, 68, 0.1)' : 'rgba(34, 197, 94, 0.1)' ?>; border: 1px solid <?= $messageType === 'error' ? 'rgba(239, 68, 68, 0.2)' : 'rgba(34, 197, 94, 0.2)' ?>; color: <?= $messageType === 'error' ? '#fca5a5' : '#86efac' ?>; padding: 12px; border-radius: 6px; margin-top: 20px; font-size: 14px; text-align: center;">
                    <?= htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- LIST SECTION -->
            <div id="list-section">
                <div class="member-table-container">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>CHAPTER NUMBER</th>
                                <th>CHAPTER NAME</th>
                                <th>REGISTERED ON</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($chapters)): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: var(--text-secondary); padding: 32px;">No chapters registered yet.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($chapters as $c): ?>
                                <tr>
                                    <td style="font-family: var(--font-mono); color: var(--accent-cyan);"><?= htmlspecialchars($c['chapter_number']) ?></td>
                                    <td><?= htmlspecialchars($c['chapter_name']) ?></td>
                                    <td style="color: var(--text-secondary);"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- MODAL OVERLAY -->
            <div id="register-modal" class="modal-overlay <?= ($message && $messageType === 'error') ? 'active' : '' ?>" onclick="closeModal(event)">
                <div class="modal-content" onclick="event.stopPropagation()">
                    <div class="modal-header">
                        <h2><i class="ph ph-bank" style="vertical-align: middle; margin-right: 8px;"></i> Register Chapter</h2>
                        <button class="modal-close" onclick="closeModal()"><i class="ph ph-x"></i></button>
                    </div>
                    <form action="<?= BASE_URL ?>/admin/chapters" method="POST">
                        <div class="form-group">
                            <label for="chapter_name">CHAPTER NAME</label>
                            <div class="input-with-icon">
                                <i class="ph ph-bank"></i>
                                <input type="text" id="chapter_name" name="chapter_name" placeholder="e.g. Grand Lodge" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="chapter_number">CHAPTER NUMBER</label>
                            <div class="input-with-icon">
                                <i class="ph ph-hash"></i>
                                <input type="text" id="chapter_number" name="chapter_number" placeholder="e.g. No. 12" required>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; margin-top: 24px;">
                            <button type="submit" name="register_chapter" class="btn-cyan" style="flex: 1;">
                                REGISTER <i class="ph ph-check"></i>
                            </button>
                            <button type="button" onclick="closeModal()" class="btn-cyan" style="flex: 1; background: transparent; border: 1px solid var(--border-color); color: var(--text-primary);">
                                CANCEL
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </main>

    <script>
        function toggleView(view) {
            const modal = document.getElementById('register-modal');
            if (view === 'form') {
                modal.classList.add('active');
            }
        }

        function closeModal(e) {
            // Close if 'X' or 'Cancel' is clicked, or if clicking outside the modal content
            if (!e || e.target.id === 'register-modal') {
                document.getElementById('register-modal').classList.remove('active');
            }
        }
    </script>
</body>
</html>
