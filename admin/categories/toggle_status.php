<?php
// admin/categories/toggle_status.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($category_id <= 0) {
    $_SESSION['error'] = 'Invalid category ID';
    header('Location: index.php');
    exit();
}

$category = getCategory($conn, $category_id);
if (!$category) {
    $_SESSION['error'] = 'Category not found';
    header('Location: index.php');
    exit();
}

// Check if category has products before deactivating
if ($category['is_active'] == 1) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
    $stmt->execute([$category_id]);
    $product_count = $stmt->fetch()['count'];
    
    if ($product_count > 0) {
        $_SESSION['error'] = "Cannot deactivate category. It has $product_count product(s) assigned.";
        header('Location: index.php');
        exit();
    }
}

$new_status = $category['is_active'] ? 0 : 1;
$stmt = $conn->prepare("UPDATE categories SET is_active = ? WHERE category_id = ?");
$stmt->execute([$new_status, $category_id]);

$status_text = $new_status ? 'activated' : 'deactivated';
logAction($conn, $_SESSION['user_id'], 'Toggle Category Status', "{$status_text} category: {$category['category_name']}");
$_SESSION['success'] = 'Category ' . $status_text . ' successfully!';

header('Location: index.php');
exit();
?>