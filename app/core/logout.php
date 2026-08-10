<?php
/**
 * Logout Handler
 *
 * Destroys the session and redirects to the login page.
 * Shared by both admin and member roles.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

session_unset();
session_destroy();

header("Location: ../../index.php");
exit();
?>
