<?php
// admin/products/delete.php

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

$result = deleteProduct($conn, $product_id);

if ($result['success']) {
    // Delete image if exists
    if ($product['image'] && file_exists($_SERVER['DOCUMENT_ROOT'] . '/family-store/' . $product['image'])) {
        unlink($_SERVER['DOCUMENT_ROOT'] . '/family-store/' . $product['image']);
    }
    
    logAction($conn, $_SESSION['user_id'], 'Delete Product', "Deleted product: {$product['name']} (SKU: {$product['sku']})");
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>