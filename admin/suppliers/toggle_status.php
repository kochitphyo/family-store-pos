<?php
// admin/suppliers/toggle_status.php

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

$result = toggleSupplierStatus($conn, $supplier_id);

if ($result['success']) {
    $status_text = $supplier['is_active'] ? 'deactivated' : 'activated';
    logAction($conn, $_SESSION['user_id'], 'Toggle Supplier Status', "{$status_text} supplier: {$supplier['name']}");
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>