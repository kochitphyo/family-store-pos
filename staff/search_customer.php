<?php
// staff/search_customer.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

// Search customers with proper data
$search = '%' . $query . '%';
$stmt = $conn->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
           (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
    FROM customers c
    WHERE c.is_active = 1 
    AND (c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)
    ORDER BY c.name ASC
    LIMIT 10
");
$stmt->execute([$search, $search, $search]);
$customers = $stmt->fetchAll();

// Ensure numeric values are properly formatted
foreach ($customers as &$customer) {
    $customer['total_spent'] = floatval($customer['total_spent'] ?? 0);
    $customer['points'] = intval($customer['points'] ?? 0);
    $customer['total_purchases'] = intval($customer['total_purchases'] ?? 0);
}

echo json_encode($customers);
?>