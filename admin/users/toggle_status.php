<?php
// admin/users/toggle_status.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($user_id <= 0) {
    $_SESSION['error'] = 'Invalid user ID';
    header('Location: index.php');
    exit();
}

$user = getUser($conn, $user_id);
if (!$user) {
    $_SESSION['error'] = 'User not found';
    header('Location: index.php');
    exit();
}

// Prevent toggling admin
if ($user['role'] == 'admin') {
    $_SESSION['error'] = 'Cannot modify admin user';
    header('Location: index.php');
    exit();
}

if (toggleUserStatus($conn, $user_id)) {
    $status = $user['is_active'] ? 'deactivated' : 'activated';
    logAction($conn, $_SESSION['user_id'], 'Toggle User Status', "{$status} user: {$user['username']}");
    $_SESSION['success'] = 'User ' . $status . ' successfully!';
} else {
    $_SESSION['error'] = 'Failed to toggle user status';
}

header('Location: index.php');
exit();
?>