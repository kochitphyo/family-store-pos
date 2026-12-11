<?php
// admin/products/toggle_status.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) {
    $_SESSION['error'] = 'Invalid product ID';
    header('Location: index.php');
    exit();
}

$product = getProduct($conn, $product_id);
if (!$product) {
    $_SESSION['error'] = 'Product not found';
    header('Location: index.php');
    exit();
}

$result = toggleProductStatus($conn, $product_id);

if ($result['success']) {
    $status_text = $product['is_active'] ? 'deactivated' : 'activated';
    logAction($conn, $_SESSION['user_id'], 'Toggle Product Status', "{$status_text} product: {$product['name']}");
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>