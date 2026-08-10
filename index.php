<?php
require_once __DIR__ . '/app/config/database.php';
// If already logged in, redirect to dashboard based on role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard");
        exit();
    } else {
        header("Location: " . BASE_URL . "/member/dashboard");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masonry Voting System - Login</title>
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-logo-container">
            <div class="m-logo">
                <div class="b1"></div>
                <div class="b2"></div>
                <div class="b3"></div>
                <div class="b4"></div>
                <div class="b5"></div>
            </div>
        </div>
        
        <div class="login-header">
            <h1>Masonry</h1>
            <p>Authenticate your identity to<br>enter the secure voting chamber.</p>
        </div>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #fca5a5; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?= htmlspecialchars($_SESSION['error']); ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['success'])): ?>
            <div style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.2); color: #86efac; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                <?= htmlspecialchars($_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth" method="POST">
            <div class="form-group">
                <label for="username">USERNAME OR EMAIL</label>
                <div class="input-with-icon">
                    <i class="ph ph-user-circle"></i>
                    <input type="text" id="username" name="username" placeholder="Enter your login ID" required autocomplete="off">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">SECURE PASSKEY</label>
                <a href="#" class="forgot-link">Forgot?</a>
                <div class="input-with-icon">
                    <i class="ph ph-lock-key"></i>
                    <input type="password" id="password" name="password" placeholder="••••••••••••" required>
                    <i class="ph ph-eye-slash right-icon" onclick="togglePassword()"></i>
                </div>
            </div>
            
            <button type="submit" name="login" class="btn-cyan">
                VERIFY & ENTER <i class="ph ph-arrow-right"></i>
            </button>
        </form>

        
        <div class="login-footer">
            <a href="#"><i class="ph ph-shield-check"></i> E2E Encrypted</a>
            <a href="#"><i class="ph ph-buildings"></i> Organization Login</a>
        </div>
    </div>

    <script>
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
