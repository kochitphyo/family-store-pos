<?php
// admin/categories/delete.php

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

// Check if category has products
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
$stmt->execute([$category_id]);
$product_count = $stmt->fetch()['count'];

if ($product_count > 0) {
    $_SESSION['error'] = "Cannot delete category. It has $product_count product(s) assigned.";
    header('Location: index.php');
    exit();
}

if (deleteCategory($conn, $category_id)) {
    logAction($conn, $_SESSION['user_id'], 'Delete Category', "Deleted category: {$category['category_name']}");
    $_SESSION['success'] = 'Category deleted successfully!';
} else {
    $_SESSION['error'] = 'Failed to delete category';
}

header('Location: index.php');
exit();
?>