<?php
/**
 * Authentication Handler
 *
 * Processes login form submissions, validates credentials,
 * sets session data, and redirects to the appropriate dashboard.
 */

require_once __DIR__ . '/../config/database.php';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Please enter both username and password.';
        header('Location: ' . BASE_URL . '/');
        exit();
    }
    
    if ($pdo === null) {
        $msg = isset($_SESSION['db_error'])
            ? "Database error: " . $_SESSION['db_error']
            : 'Database connection error. Have you run setup.php?';
        $_SESSION['error'] = $msg;
        header('Location: ' . BASE_URL . '/');
        exit();
    }
    
    try {
        $stmt = $pdo->prepare(
            "SELECT id, username, password, role, first_name, last_name, member_id
             FROM users WHERE username = ?"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Successful login — store session data
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name']  = $user['last_name'];
            $_SESSION['member_id']  = $user['member_id'];
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_URL . '/admin/dashboard');
            } else {
                header('Location: ' . BASE_URL . '/member/dashboard');
            }
            exit();
        } else {
            $_SESSION['error'] = 'Invalid username or password.';
            header('Location: ' . BASE_URL . '/');
            exit();
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Login failed: ' . $e->getMessage();
        header('Location: ' . BASE_URL . '/');
        exit();
    }
} else {
    // Direct access without form — redirect to login
    header('Location: ' . BASE_URL . '/');
    exit();
}
?>
