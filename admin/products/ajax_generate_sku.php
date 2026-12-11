<?php
// admin/products/ajax_generate_sku.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : null;

// Generate new SKU
echo generateSKU($conn, $category_id);
exit();
?>