<?php
// staff/create_customer.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

$name = isset($input['name']) ? trim($input['name']) : '';
$phone = isset($input['phone']) ? trim($input['phone']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$address = isset($input['address']) ? trim($input['address']) : '';

// Validate
if (empty($name) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Name and Phone are required']);
    exit();
}

// Check if phone already exists
$existing = getCustomerByPhone($conn, $phone);
if ($existing) {
    echo json_encode(['success' => false, 'message' => 'Phone number already registered. Please use a different number.']);
    exit();
}

// Create customer
$data = [
    'name' => $name,
    'phone' => $phone,
    'email' => $email ?: null,
    'address' => $address ?: null,
    'points' => 0,
    'total_spent' => 0,
    'is_active' => 1
];

$result = createCustomer($conn, $data);

if ($result) {
    $customer_id = $conn->lastInsertId();
    logAction($conn, $_SESSION['user_id'], 'Add Customer', "Created customer: $name ($phone)");
    echo json_encode(['success' => true, 'customer_id' => $customer_id, 'message' => 'Customer created successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create customer']);
}
?>