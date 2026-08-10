<?php
require_once __DIR__ . '/../../../app/config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'Access denied.';
    header("Location: " . BASE_URL . "/");
    exit();
}

// Handle form submission
$message = '';
$messageType = '';

if (isset($_POST['register_voter'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $birthday = trim($_POST['birthday']);
    $gender = trim($_POST['gender']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $member_id = trim($_POST['member_id']);
    $password = trim($_POST['password']);
    
    if (empty($first_name) || empty($last_name) || empty($birthday) || empty($gender) || empty($address) || empty($email) || empty($username) || empty($member_id) || empty($password)) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } elseif (strlen($password) < 6) {
        $message = 'Passkey must be at least 6 characters.';
        $messageType = 'error';
    } else {
        try {
            // Check if username exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ? OR member_id = ?");
            $stmt->execute([$username, $email, $member_id]);
            if ($stmt->fetchColumn() > 0) {
                $message = 'This Username, Email, or Member ID is already registered.';
                $messageType = 'error';
            } else {
                $chapter_id = !empty($_POST['chapter_id']) ? $_POST['chapter_id'] : null;
                // Insert new voter
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare("INSERT INTO users (first_name, last_name, birthday, gender, address, email, username, member_id, password, role, chapter_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'voter', ?)");
                $insertStmt->execute([$first_name, $last_name, $birthday, $gender, $address, $email, $username, $member_id, $hashed_password, $chapter_id]);
                
                $message = 'Voter account created successfully!';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Registration failed: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Fetch all members with their chapter
$members = [];
try {
    $stmt = $pdo->query("
        SELECT u.member_id, u.first_name, u.last_name, u.email, u.username, u.created_at, c.chapter_name, c.chapter_number
        FROM users u 
        LEFT JOIN chapters c ON u.chapter_id = c.id
        WHERE u.role = 'voter' 
        ORDER BY u.created_at DESC
    ");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Silently handle error for now, list will just be empty
}

// Fetch all chapters for the dropdown
$all_chapters = [];
try {
    $stmt = $pdo->query("SELECT id, chapter_name, chapter_number FROM chapters ORDER BY chapter_name ASC");
    $all_chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Voter - Masonry Admin</title>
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
            <li><a href="<?= BASE_URL ?>/admin/chapters"><i class="ph ph-bank"></i> CHAPTERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/members" class="active"><i class="ph ph-users"></i> MEMBERS</a></li>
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
                <i class="ph ph-users"></i> MEMBER MANAGEMENT
            </div>
            
            <div class="action-header">
                <div>
                    <h1 class="page-title">Members List</h1>
                    <p class="page-desc">
                        Manage all participants in the secure voting chamber.
                    </p>
                </div>
                <button onclick="toggleView('form')" id="btn-show-form" class="btn-cyan" style="width: auto; padding: 12px 24px;">
                    REGISTER MEMBER <i class="ph ph-user-plus"></i>
                </button>
            </div>
            
            <!-- ALERTS -->
            <?php if($message): ?>
                <div style="background: <?= $messageType === 'error' ? 'rgba(239, 68, 68, 0.1)' : 'rgba(34, 197, 94, 0.1)' ?>; border: 1px solid <?= $messageType === 'error' ? 'rgba(239, 68, 68, 0.2)' : 'rgba(34, 197, 94, 0.2)' ?>; color: <?= $messageType === 'error' ? '#fca5a5' : '#86efac' ?>; padding: 12px; border-radius: 6px; margin-top: 20px; font-size: 14px; text-align: center;">
                    <?= htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- MEMBER LIST SECTION -->
            <div id="member-list-section">
                <div class="member-table-container">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>MEMBER ID</th>
                                <th>NAME</th>
                                <th>CHAPTER</th>
                                <th>USERNAME</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($members)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 32px;">No members registered yet.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($members as $m): ?>
                                <tr>
                                    <td style="font-family: var(--font-mono); color: var(--accent-cyan);"><?= htmlspecialchars($m['member_id']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?><br>
                                        <span style="font-size: 12px; color: var(--text-secondary);"><?= htmlspecialchars($m['email']) ?></span>
                                    </td>
                                    <td style="color: var(--text-secondary);">
                                        <?= $m['chapter_name'] ? htmlspecialchars($m['chapter_name'] . ' (' . $m['chapter_number'] . ')') : '<span style="opacity:0.5;">Unassigned</span>' ?>
                                    </td>
                                    <td><?= htmlspecialchars($m['username']) ?></td>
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
                        <h2><i class="ph ph-user-plus" style="vertical-align: middle; margin-right: 8px;"></i> Register Member</h2>
                        <button class="modal-close" onclick="closeModal()"><i class="ph ph-x"></i></button>
                    </div>
                    <form action="<?= BASE_URL ?>/admin/members" method="POST">
                        <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="first_name">FIRST NAME</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-user"></i>
                                    <input type="text" id="first_name" name="first_name" placeholder="John" required>
                                </div>
                            </div>
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="last_name">LAST NAME</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-user"></i>
                                    <input type="text" id="last_name" name="last_name" placeholder="Doe" required>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="birthday">DATE OF BIRTH</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-calendar"></i>
                                    <input type="date" id="birthday" name="birthday" required style="padding-left: 42px;">
                                </div>
                            </div>
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="gender">GENDER</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-gender-intersex"></i>
                                    <select id="gender" name="gender" required style="width: 100%; padding: 12px 12px 12px 42px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 6px; appearance: none; outline: none;">
                                        <option value="">-- Select Gender --</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                        <option value="Prefer not to say">Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label for="address">FULL ADDRESS</label>
                            <div class="input-with-icon">
                                <i class="ph ph-map-pin"></i>
                                <input type="text" id="address" name="address" placeholder="123 Masonry St, City, Country" required>
                            </div>
                        </div>

                        <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="email">EMAIL ADDRESS</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-envelope"></i>
                                    <input type="email" id="email" name="email" placeholder="john.doe@example.com" required>
                                </div>
                            </div>
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="chapter_id">CHAPTER / LODGE</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-bank"></i>
                                    <select id="chapter_id" name="chapter_id" style="width: 100%; padding: 12px 12px 12px 42px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 6px; appearance: none; outline: none;">
                                        <option value="">-- Assign a Chapter --</option>
                                        <?php foreach ($all_chapters as $chap): ?>
                                            <option value="<?= $chap['id'] ?>"><?= htmlspecialchars($chap['chapter_name'] . ' (' . $chap['chapter_number'] . ')') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="username">USERNAME</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-user-circle"></i>
                                    <input type="text" id="username" name="username" placeholder="Login name" required autocomplete="off">
                                </div>
                            </div>
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label for="member_id">MEMBER ID</label>
                                <div class="input-with-icon">
                                    <i class="ph ph-identification-card"></i>
                                    <input type="text" id="member_id" name="member_id" placeholder="ID Number" required autocomplete="off">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">ASSIGN SECURE PASSKEY</label>
                            <div class="input-with-icon">
                                <i class="ph ph-lock-key"></i>
                                <input type="password" id="password" name="password" placeholder="••••••••••••" required minlength="6">
                                <i class="ph ph-eye-slash right-icon" onclick="togglePassword()"></i>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; margin-top: 24px;">
                            <button type="submit" name="register_voter" class="btn-cyan" style="flex: 1;">
                                GENERATE <i class="ph ph-key"></i>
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

        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.querySelector('.right-icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.remove('ph-eye-slash');
                icon.classList.add('ph-eye');
            } else {
                pwd.type = 'password';
                icon.classList.remove('ph-eye');
                icon.classList.add('ph-eye-slash');
            }
        }
    </script>
</body>
</html>
