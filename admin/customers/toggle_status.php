<?php
// admin/customers/toggle_status.php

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

$result = toggleCustomerStatus($conn, $customer_id);

if ($result['success']) {
    logAction($conn, $_SESSION['user_id'], 'Toggle Customer Status', $result['message']);
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>