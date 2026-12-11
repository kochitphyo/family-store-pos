<?php
// admin/discounts/delete.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$discount_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($discount_id <= 0) {
    $_SESSION['error'] = 'Invalid discount ID';
    header('Location: index.php');
    exit();
}

$discount = getDiscount($conn, $discount_id);
if (!$discount) {
    $_SESSION['error'] = 'Discount not found';
    header('Location: index.php');
    exit();
}

$result = deleteDiscount($conn, $discount_id);

if ($result['success']) {
    logAction($conn, $_SESSION['user_id'], 'Delete Discount', "Deleted discount: {$discount['name']}");
    $_SESSION['success'] = $result['message'];
} else {
    $_SESSION['error'] = $result['message'];
}

header('Location: index.php');
exit();
?>