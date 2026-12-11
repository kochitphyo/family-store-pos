<?php
// staff/get_customer.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

header('Content-Type: application/json');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    echo json_encode(null);
    exit();
}

// Get customer with proper data including total_spent
$stmt = $conn->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
           (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
    FROM customers c
    WHERE c.customer_id = ?
");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if ($customer) {
    // Ensure numeric values are properly formatted
    $customer['total_spent'] = floatval($customer['total_spent'] ?? 0);
    $customer['points'] = intval($customer['points'] ?? 0);
    $customer['total_purchases'] = intval($customer['total_purchases'] ?? 0);
}

echo json_encode($customer);
?>