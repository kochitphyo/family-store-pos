<?php
// logout.php

require_once 'config/database.php';
require_once 'includes/functions.php';

// ============================================
// GET USER ID BEFORE DESTROYING SESSION
// ============================================
$user_id = $_SESSION['user_id'] ?? null;

// Log logout action
if ($user_id) {
    logAction($conn, $user_id, 'Logout', 'User logged out');
}

// Destroy session completely
session_start();
session_unset();
session_destroy();

// ============================================
// SET SUCCESS MESSAGE AND REDIRECT
// ============================================
session_start(); // Start session again to store message
$_SESSION['logout_success'] = 'You have been logged out.';
session_write_close();

// Redirect to login page
header('Location: login.php');
exit();
?>