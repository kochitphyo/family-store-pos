<?php
// admin/suppliers/delete.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$supplier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($supplier_id <= 0) {
    $_SESSION['error'] = 'Invalid supplier ID';
    header('Location: index.php');
    exit();
}

$supplier = getSupplier($conn, $supplier_id);
if (!$supplier) {
    $_SESSION['error'] = 'Supplier not found';
    header('Location: index.php');
    exit();
}

// ============================================
// CHECK DEPENDENCIES BEFORE DELETING
// ============================================
$error_messages = [];

// 1. Check for purchase history
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE supplier_id = ?");
$stmt->execute([$supplier_id]);
$purchase_count = $stmt->fetch()['count'];

if ($purchase_count > 0) {
    $error_messages[] = "This supplier has $purchase_count purchase order(s) in history.";
}

// 2. Check if used as preferred supplier
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE preferred_supplier_id = ?");
$stmt->execute([$supplier_id]);
$product_count = $stmt->fetch()['count'];

if ($product_count > 0) {
    $error_messages[] = "This supplier is set as preferred supplier for $product_count product(s).";
}

// If there are dependencies, show detailed error
if (!empty($error_messages)) {
    $_SESSION['error'] = 'Cannot delete supplier. ' . implode(' ', $error_messages);
    header('Location: index.php');
    exit();
}

// ============================================
// PROCEED WITH DELETION
// ============================================
$result = deleteSupplier($conn, $supplier_id);

if ($result['success']) {
    logAction($conn, $_SESSION['user_id'], 'Delete Supplier', "Deleted supplier: {$supplier['name']}");
    $_SESSION['success'] = "Supplier '{$supplier['name']}' deleted successfully!";
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>