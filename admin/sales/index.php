<?php
// admin/sales/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

// Redirect to staff sales history (which shows all sales for admin)
header('Location: /family-store/staff/sales_history.php');
exit();
?>