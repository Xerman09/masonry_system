<?php
/**
 * Logout Handler
 *
 * Destroys the session and redirects to the login page.
 * Shared by both admin and member roles.
 */
require_once __DIR__ . '/../config/database.php';

session_unset();
session_destroy();

header("Location: " . BASE_URL . "/");
exit();
?>
