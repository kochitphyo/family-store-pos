<?php
// admin/users/delete.php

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

// Prevent deleting admin
if ($user['role'] == 'admin') {
    $_SESSION['error'] = 'Cannot delete admin user';
    header('Location: index.php');
    exit();
}

// Check if user has dependencies
$errors = [];

// Check purchases
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE user_id = ?");
$stmt->execute([$user_id]);
$purchase_count = $stmt->fetch()['count'];
if ($purchase_count > 0) {
    $errors[] = "Has $purchase_count purchase(s)";
}

// Check sales
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE user_id = ?");
$stmt->execute([$user_id]);
$sale_count = $stmt->fetch()['count'];
if ($sale_count > 0) {
    $errors[] = "Has $sale_count sale(s)";
}

// Check stock adjustments
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM stock_adjustments WHERE user_id = ?");
$stmt->execute([$user_id]);
$adjustment_count = $stmt->fetch()['count'];
if ($adjustment_count > 0) {
    $errors[] = "Has $adjustment_count stock adjustment(s)";
}

// Check audit logs
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM audit_logs WHERE user_id = ?");
$stmt->execute([$user_id]);
$log_count = $stmt->fetch()['count'];
if ($log_count > 0) {
    $errors[] = "Has $log_count audit log(s)";
}

// If there are dependencies, show error
if (!empty($errors)) {
    $_SESSION['error'] = 'Cannot delete. ' . implode(', ', $errors);
    header('Location: index.php');
    exit();
}

// Proceed with deletion
if (deleteUser($conn, $user_id)) {
    logAction($conn, $_SESSION['user_id'], 'Delete User', "Deleted user: {$user['username']}");
    $_SESSION['success'] = 'User deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete user';
}

header('Location: index.php');
exit();
?>