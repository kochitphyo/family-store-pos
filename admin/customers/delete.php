<?php
// admin/customers/delete.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($customer_id <= 0) {
    $_SESSION['error'] = 'Invalid customer ID';
    header('Location: index.php');
    exit();
}

// Get customer details for logging
$customer = getCustomer($conn, $customer_id);
if (!$customer) {
    $_SESSION['error'] = 'Customer not found';
    header('Location: index.php');
    exit();
}

// Check if customer has sales
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$sale_count = $stmt->fetch()['count'];

if ($sale_count > 0) {
    $_SESSION['error'] = "Cannot delete customer. They have $sale_count purchase(s) in history.";
    header('Location: index.php');
    exit();
}

$result = deleteCustomer($conn, $customer_id);

if ($result['success']) {
    logAction($conn, $_SESSION['user_id'], 'Delete Customer', "Deleted customer: {$customer['name']} ({$customer['phone']})");
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>