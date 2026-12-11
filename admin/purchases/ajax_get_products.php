<?php
// admin/purchases/ajax_get_products.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$supplier_id = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;

if ($supplier_id <= 0) {
    echo json_encode([]);
    exit();
}

// Get products that are either:
// 1. Have this supplier as preferred supplier
// 2. Have been purchased from this supplier before
$stmt = $conn->prepare("
    SELECT DISTINCT p.product_id, p.name, p.sku, p.cost_price, c.category_name 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.is_active = 1 
    AND (
        p.preferred_supplier_id = ? 
        OR p.product_id IN (
            SELECT DISTINCT pi.product_id 
            FROM purchase_items pi 
            JOIN purchases pur ON pi.purchase_id = pur.purchase_id 
            WHERE pur.supplier_id = ?
        )
    )
    ORDER BY p.name
");
$stmt->execute([$supplier_id, $supplier_id]);
$products = $stmt->fetchAll();

echo json_encode($products);
exit();
?>