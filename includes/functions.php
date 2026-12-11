<?php
// includes/functions.php

// ============================================
// AUTHENTICATION FUNCTIONS
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isStaff() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'staff';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: staff/dashboard.php');
        exit();
    }
}

function getSetting($conn, $key) {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : null;
}

// ============================================
// GENERATION FUNCTIONS
// ============================================

function generatePurchaseNo() {
    return 'PO-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateSaleNo() {
    return 'SALE-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateReceiptNo() {
    return 'REC-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateSKU($conn, $category_id = null) {
    $prefix = 'PRD';
    if ($category_id) {
        $stmt = $conn->prepare("SELECT category_name FROM categories WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $category = $stmt->fetch();
        if ($category) {
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $category['category_name']), 0, 3));
            if (strlen($prefix) < 3) {
                $prefix = str_pad($prefix, 3, 'X');
            }
        }
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE sku LIKE ?");
    $stmt->execute([$prefix . '-%']);
    $count = $stmt->fetch()['count'] + 1;
    
    return $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// ============================================
// AUDIT LOG FUNCTIONS
// ============================================

function getDeviceInfo() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Detect Browser
    $browser = 'Unknown';
    if (strpos($user_agent, 'Chrome') !== false && strpos($user_agent, 'Edg') === false) {
        $browser = 'Chrome';
    } elseif (strpos($user_agent, 'Firefox') !== false) {
        $browser = 'Firefox';
    } elseif (strpos($user_agent, 'Safari') !== false && strpos($user_agent, 'Chrome') === false) {
        $browser = 'Safari';
    } elseif (strpos($user_agent, 'Edg') !== false) {
        $browser = 'Edge';
    } elseif (strpos($user_agent, 'Opera') !== false || strpos($user_agent, 'OPR') !== false) {
        $browser = 'Opera';
    } elseif (strpos($user_agent, 'MSIE') !== false || strpos($user_agent, 'Trident') !== false) {
        $browser = 'Internet Explorer';
    }
    
    // Detect OS
    $os = 'Unknown';
    if (strpos($user_agent, 'Windows') !== false) {
        $os = 'Windows';
    } elseif (strpos($user_agent, 'Macintosh') !== false || strpos($user_agent, 'Mac OS X') !== false) {
        $os = 'macOS';
    } elseif (strpos($user_agent, 'Linux') !== false && strpos($user_agent, 'Android') === false) {
        $os = 'Linux';
    } elseif (strpos($user_agent, 'Android') !== false) {
        $os = 'Android';
    } elseif (strpos($user_agent, 'iPhone') !== false || strpos($user_agent, 'iPad') !== false) {
        $os = 'iOS';
    }
    
    // Detect Device Type
    $device = 'Desktop';
    if (strpos($user_agent, 'Mobile') !== false || strpos($user_agent, 'Android') !== false || 
        strpos($user_agent, 'iPhone') !== false || strpos($user_agent, 'iPad') !== false) {
        $device = 'Mobile';
    }
    
    // Detect if Admin or Staff (from session)
    $role = isset($_SESSION['role']) ? ucfirst($_SESSION['role']) : 'User';
    
    return $browser . ' on ' . $os . ' (' . $device . ') - ' . $role;
}

function logAction($conn, $user_id, $action, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $device = getDeviceInfo();
    $stmt = $conn->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$user_id, $action, $details, $ip, $device]);
}

// ============================================
// USER MANAGEMENT FUNCTIONS
// ============================================

function getUsers($conn) {
    $stmt = $conn->prepare("SELECT * FROM users ORDER BY user_id DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getUser($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createUser($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO users (username, password, full_name, email, phone, role, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['username'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['full_name'],
        $data['email'],
        $data['phone'],
        $data['role'],
        $data['is_active'] ?? 1
    ]);
}

function updateUser($conn, $id, $data) {
    $sql = "UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, is_active = ?";
    $params = [
        $data['username'],
        $data['full_name'],
        $data['email'],
        $data['phone'],
        $data['role'],
        $data['is_active'] ?? 1
    ];
    
    if (!empty($data['password'])) {
        $sql .= ", password = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    
    $sql .= " WHERE user_id = ?";
    $params[] = $id;
    
    $stmt = $conn->prepare($sql);
    return $stmt->execute($params);
}

function deleteUser($conn, $id) {
    // Check if user has any purchases
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE user_id = ?");
    $stmt->execute([$id]);
    $purchase_count = $stmt->fetch()['count'];
    
    if ($purchase_count > 0) {
        return false;
    }
    
    // Check if user has any sales
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE user_id = ?");
    $stmt->execute([$id]);
    $sale_count = $stmt->fetch()['count'];
    
    if ($sale_count > 0) {
        return false;
    }
    
    // Check if user has any stock adjustments
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM stock_adjustments WHERE user_id = ?");
    $stmt->execute([$id]);
    $adjustment_count = $stmt->fetch()['count'];
    
    if ($adjustment_count > 0) {
        return false;
    }
    
    // Check if user has any audit logs
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM audit_logs WHERE user_id = ?");
    $stmt->execute([$id]);
    $log_count = $stmt->fetch()['count'];
    
    if ($log_count > 0) {
        return false;
    }
    
    // If no dependencies, delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role != 'admin'");
    return $stmt->execute([$id]);
}

function toggleUserStatus($conn, $id) {
    $stmt = $conn->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = ? AND role != 'admin'");
    return $stmt->execute([$id]);
}

// ============================================
// CATEGORY MANAGEMENT FUNCTIONS
// ============================================

function getCategories($conn) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY category_name");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllCategories($conn) {
    $stmt = $conn->prepare("SELECT * FROM categories ORDER BY category_id DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getCategory($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createCategory($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO categories (category_name, description, is_active)
        VALUES (?, ?, ?)
    ");
    return $stmt->execute([
        $data['category_name'],
        $data['description'] ?? null,
        $data['is_active'] ?? 1
    ]);
}

function updateCategory($conn, $id, $data) {
    $stmt = $conn->prepare("
        UPDATE categories 
        SET category_name = ?, description = ?, is_active = ?
        WHERE category_id = ?
    ");
    return $stmt->execute([
        $data['category_name'],
        $data['description'] ?? null,
        $data['is_active'] ?? 1,
        $id
    ]);
}

function deleteCategory($conn, $id) {
    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
    return $stmt->execute([$id]);
}

function getCategoryCount($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM categories WHERE is_active = 1");
    $stmt->execute();
    return $stmt->fetch()['total'];
}

// ============================================
// SUPPLIER MANAGEMENT FUNCTIONS
// ============================================

function getSuppliers($conn) {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllSuppliers($conn) {
    $stmt = $conn->prepare("SELECT * FROM suppliers ORDER BY supplier_id DESC");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getSupplier($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createSupplier($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO suppliers (name, contact_person, phone, email, address, is_active)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['name'],
        $data['contact_person'] ?? null,
        $data['phone'] ?? null,
        $data['email'] ?? null,
        $data['address'] ?? null,
        $data['is_active'] ?? 1
    ]);
}

function updateSupplier($conn, $id, $data) {
    $stmt = $conn->prepare("
        UPDATE suppliers 
        SET name = ?, contact_person = ?, phone = ?, email = ?, address = ?, is_active = ?
        WHERE supplier_id = ?
    ");
    return $stmt->execute([
        $data['name'],
        $data['contact_person'] ?? null,
        $data['phone'] ?? null,
        $data['email'] ?? null,
        $data['address'] ?? null,
        $data['is_active'] ?? 1,
        $id
    ]);
}

function deleteSupplier($conn, $id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE supplier_id = ?");
    $stmt->execute([$id]);
    $purchase_count = $stmt->fetch()['count'];
    
    if ($purchase_count > 0) {
        return ['success' => false, 'message' => "Cannot delete supplier. They have $purchase_count purchase order(s) in history."];
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE preferred_supplier_id = ?");
    $stmt->execute([$id]);
    $product_count = $stmt->fetch()['count'];
    
    if ($product_count > 0) {
        return ['success' => false, 'message' => "Cannot delete supplier. They are set as preferred supplier for $product_count product(s)."];
    }
    
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
    $result = $stmt->execute([$id]);
    return ['success' => $result, 'message' => $result ? 'Supplier deleted successfully' : 'Failed to delete supplier'];
}

function toggleSupplierStatus($conn, $id) {
    $stmt = $conn->prepare("SELECT is_active FROM suppliers WHERE supplier_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if (!$current) {
        return ['success' => false, 'message' => 'Supplier not found'];
    }
    
    if ($current['is_active'] == 1) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE supplier_id = ?");
        $stmt->execute([$id]);
        $purchase_count = $stmt->fetch()['count'];
        
        if ($purchase_count > 0) {
            return ['success' => false, 'message' => "Cannot deactivate supplier. They have $purchase_count purchase order(s) in history."];
        }
    }
    
    $new_status = $current['is_active'] ? 0 : 1;
    $stmt = $conn->prepare("UPDATE suppliers SET is_active = ? WHERE supplier_id = ?");
    $result = $stmt->execute([$new_status, $id]);
    
    $status_text = $new_status ? 'activated' : 'deactivated';
    return ['success' => $result, 'message' => "Supplier $status_text successfully"];
}

function getSupplierCount($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM suppliers WHERE is_active = 1");
    $stmt->execute();
    return $stmt->fetch()['total'];
}

// ============================================
// SUPPLIER PRODUCT RELATIONSHIP FUNCTIONS
// ============================================

function getSupplierPurchaseHistory($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT p.*, u.full_name as created_by,
               (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.purchase_id) as item_count
        FROM purchases p
        LEFT JOIN users u ON p.user_id = u.user_id
        WHERE p.supplier_id = ?
        ORDER BY p.purchase_date DESC
    ");
    $stmt->execute([$supplier_id]);
    return $stmt->fetchAll();
}

function getProductsBySupplier($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.preferred_supplier_id = ? AND p.is_active = 1
        ORDER BY p.name
    ");
    $stmt->execute([$supplier_id]);
    return $stmt->fetchAll();
}

function getProductsPurchasedFromSupplier($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT DISTINCT p.product_id, p.name, p.sku, p.selling_price,
               (SELECT COUNT(*) FROM purchase_items WHERE product_id = p.product_id AND purchase_id IN 
                    (SELECT purchase_id FROM purchases WHERE supplier_id = ?)) as times_purchased
        FROM products p
        JOIN purchase_items pi ON p.product_id = pi.product_id
        JOIN purchases pur ON pi.purchase_id = pur.purchase_id
        WHERE pur.supplier_id = ?
        GROUP BY p.product_id
        ORDER BY times_purchased DESC
    ");
    $stmt->execute([$supplier_id, $supplier_id]);
    return $stmt->fetchAll();
}

function getSupplierStats($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT pur.purchase_id) as total_purchases,
            SUM(pi.quantity) as total_items_purchased,
            SUM(pur.grand_total) as total_spent,
            AVG(pi.cost_price) as avg_cost_price,
            MAX(pur.purchase_date) as last_purchase_date,
            MIN(pur.purchase_date) as first_purchase_date
        FROM purchases pur
        JOIN purchase_items pi ON pur.purchase_id = pi.purchase_id
        WHERE pur.supplier_id = ?
    ");
    $stmt->execute([$supplier_id]);
    return $stmt->fetch();
}

// ============================================
// PRODUCT MANAGEMENT FUNCTIONS
// ============================================

function getProducts($conn) {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name, s.name as supplier_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN suppliers s ON p.preferred_supplier_id = s.supplier_id
        WHERE p.is_active = 1
        ORDER BY p.product_id DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllProducts($conn) {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name, s.name as supplier_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN suppliers s ON p.preferred_supplier_id = s.supplier_id
        ORDER BY p.product_id DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getProduct($conn, $id) {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name, s.name as supplier_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN suppliers s ON p.preferred_supplier_id = s.supplier_id
        WHERE p.product_id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getProductBySKU($conn, $sku) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE sku = ?");
    $stmt->execute([$sku]);
    return $stmt->fetch();
}

function createProduct($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO products (name, sku, category_id, preferred_supplier_id, cost_price, selling_price, 
                             quantity, min_quantity, max_quantity, expiry_date, image, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['name'],
        $data['sku'],
        $data['category_id'] ?: null,
        $data['preferred_supplier_id'] ?: null,
        $data['cost_price'],
        $data['selling_price'],
        $data['quantity'] ?? 0,
        $data['min_quantity'] ?? 5,
        $data['max_quantity'] ?? 100,
        $data['expiry_date'] ?: null,
        $data['image'] ?? null,
        $data['is_active'] ?? 1
    ]);
}

function updateProduct($conn, $id, $data) {
    $stmt = $conn->prepare("
        UPDATE products 
        SET name = ?, sku = ?, category_id = ?, preferred_supplier_id = ?, 
            cost_price = ?, selling_price = ?, quantity = ?, min_quantity = ?, 
            max_quantity = ?, expiry_date = ?, image = ?, is_active = ?
        WHERE product_id = ?
    ");
    return $stmt->execute([
        $data['name'],
        $data['sku'],
        $data['category_id'] ?: null,
        $data['preferred_supplier_id'] ?: null,
        $data['cost_price'],
        $data['selling_price'],
        $data['quantity'],
        $data['min_quantity'] ?? 5,
        $data['max_quantity'] ?? 100,
        $data['expiry_date'] ?: null,
        $data['image'] ?? null,
        $data['is_active'] ?? 1,
        $id
    ]);
}

function deleteProduct($conn, $id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchase_items WHERE product_id = ?");
    $stmt->execute([$id]);
    $purchase_count = $stmt->fetch()['count'];
    
    if ($purchase_count > 0) {
        return ['success' => false, 'message' => "Cannot delete product. It has $purchase_count purchase record(s)."];
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sale_items WHERE product_id = ?");
    $stmt->execute([$id]);
    $sale_count = $stmt->fetch()['count'];
    
    if ($sale_count > 0) {
        return ['success' => false, 'message' => "Cannot delete product. It has $sale_count sale record(s)."];
    }
    
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $result = $stmt->execute([$id]);
    return ['success' => $result, 'message' => $result ? 'Product deleted successfully' : 'Failed to delete product'];
}

function toggleProductStatus($conn, $id) {
    $stmt = $conn->prepare("SELECT is_active FROM products WHERE product_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if (!$current) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    $new_status = $current['is_active'] ? 0 : 1;
    $stmt = $conn->prepare("UPDATE products SET is_active = ? WHERE product_id = ?");
    $result = $stmt->execute([$new_status, $id]);
    
    $status_text = $new_status ? 'activated' : 'deactivated';
    return ['success' => $result, 'message' => "Product $status_text successfully"];
}

function getProductCount($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
    $stmt->execute();
    return $stmt->fetch()['total'];
}

// ============================================
// STOCK / INVENTORY FUNCTIONS
// ============================================

function getLowStockProducts($conn) {
    $stmt = $conn->prepare("
        SELECT * FROM products 
        WHERE quantity <= min_quantity AND quantity > 0 AND is_active = 1
        ORDER BY quantity ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getOutOfStockProducts($conn) {
    $stmt = $conn->prepare("
        SELECT * FROM products 
        WHERE quantity <= 0 AND is_active = 1
        ORDER BY name ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getExpiringProducts($conn, $days = 30) {
    $stmt = $conn->prepare("
        SELECT * FROM products 
        WHERE expiry_date IS NOT NULL 
        AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
        AND expiry_date >= CURDATE()
        AND is_active = 1
        ORDER BY expiry_date ASC
    ");
    $stmt->execute([$days]);
    return $stmt->fetchAll();
}

function updateStock($conn, $product_id, $quantity, $operation = 'add') {
    if ($operation == 'add') {
        $sql = "UPDATE products SET quantity = quantity + ? WHERE product_id = ?";
    } else {
        $sql = "UPDATE products SET quantity = quantity - ? WHERE product_id = ?";
    }
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$quantity, $product_id]);
}

// ============================================
// PURCHASE MANAGEMENT FUNCTIONS
// ============================================

function getPurchases($conn) {
    $stmt = $conn->prepare("
        SELECT p.*, s.name as supplier_name, u.full_name as created_by,
               (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.purchase_id) as item_count
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
        LEFT JOIN users u ON p.user_id = u.user_id
        ORDER BY p.purchase_id DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getPurchase($conn, $id) {
    $stmt = $conn->prepare("
        SELECT p.*, s.name as supplier_name, u.full_name as created_by
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
        LEFT JOIN users u ON p.user_id = u.user_id
        WHERE p.purchase_id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getPurchaseItems($conn, $purchase_id) {
    $stmt = $conn->prepare("
        SELECT pi.*, pr.name, pr.sku, pr.selling_price
        FROM purchase_items pi
        LEFT JOIN products pr ON pi.product_id = pr.product_id
        WHERE pi.purchase_id = ?
    ");
    $stmt->execute([$purchase_id]);
    return $stmt->fetchAll();
}

function createPurchase($conn, $data) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("
            INSERT INTO purchases (purchase_no, supplier_id, user_id, subtotal, discount, tax, shipping_cost, grand_total, notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['purchase_no'],
            $data['supplier_id'],
            $data['user_id'],
            $data['subtotal'],
            $data['discount'] ?? 0,
            $data['tax'] ?? 0,
            $data['shipping_cost'] ?? 0,
            $data['grand_total'],
            $data['notes'] ?? null,
            $data['status'] ?? 'completed'
        ]);
        
        $purchase_id = $conn->lastInsertId();
        
        foreach ($data['items'] as $item) {
            $stmt = $conn->prepare("
                INSERT INTO purchase_items (purchase_id, product_id, quantity, cost_price, total)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $purchase_id,
                $item['product_id'],
                $item['quantity'],
                $item['cost_price'],
                $item['quantity'] * $item['cost_price']
            ]);
            
            updateStock($conn, $item['product_id'], $item['quantity'], 'add');
        }
        
        $conn->commit();
        return ['success' => true, 'purchase_id' => $purchase_id];
    } catch(Exception $e) {
        $conn->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function updatePurchaseStatus($conn, $id, $status) {
    $stmt = $conn->prepare("UPDATE purchases SET status = ? WHERE purchase_id = ?");
    return $stmt->execute([$status, $id]);
}

function getPurchaseCount($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM purchases");
    $stmt->execute();
    return $stmt->fetch()['total'];
}

function getPurchaseTotal($conn) {
    $stmt = $conn->prepare("SELECT SUM(grand_total) as total FROM purchases WHERE status = 'completed'");
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// ============================================
// PRODUCT - SUPPLIER RELATIONSHIP FUNCTIONS
// ============================================

function getProductsBySupplierId($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.preferred_supplier_id = ? AND p.is_active = 1
        ORDER BY p.name
    ");
    $stmt->execute([$supplier_id]);
    return $stmt->fetchAll();
}

function getProductsPurchasedFromSupplierId($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT DISTINCT p.*, c.category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        JOIN purchase_items pi ON p.product_id = pi.product_id
        JOIN purchases pur ON pi.purchase_id = pur.purchase_id
        WHERE pur.supplier_id = ? AND p.is_active = 1
        ORDER BY p.name
    ");
    $stmt->execute([$supplier_id]);
    return $stmt->fetchAll();
}

function getAvailableProductsForSupplier($conn, $supplier_id) {
    $stmt = $conn->prepare("
        SELECT DISTINCT p.*, c.category_name 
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
    return $stmt->fetchAll();
}

// ============================================
// CURRENCY HELPER FUNCTIONS
// ============================================

function formatCurrency($amount, $conn = null) {
    if ($conn) {
        $currency = getSetting($conn, 'currency') ?? 'Ks';
    } else {
        $currency = 'Ks';
    }
    $formatted = number_format($amount, 0, '.', ',');
    return $currency . ' ' . $formatted;
}

function formatCurrencyDecimal($amount, $conn = null) {
    if ($conn) {
        $currency = getSetting($conn, 'currency') ?? 'Ks';
    } else {
        $currency = 'Ks';
    }
    $formatted = number_format($amount, 2, '.', ',');
    return $currency . ' ' . $formatted;
}

// ============================================
// STOCK MANAGEMENT FUNCTIONS
// ============================================

function getStockAdjustments($conn) {
    $stmt = $conn->prepare("
        SELECT sa.*, p.name as product_name, p.sku, u.full_name as adjusted_by
        FROM stock_adjustments sa
        LEFT JOIN products p ON sa.product_id = p.product_id
        LEFT JOIN users u ON sa.user_id = u.user_id
        ORDER BY sa.adjustment_id DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getStockAdjustment($conn, $id) {
    $stmt = $conn->prepare("
        SELECT sa.*, p.name as product_name, p.sku, u.full_name as adjusted_by
        FROM stock_adjustments sa
        LEFT JOIN products p ON sa.product_id = p.product_id
        LEFT JOIN users u ON sa.user_id = u.user_id
        WHERE sa.adjustment_id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createStockAdjustment($conn, $data) {
    try {
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("SELECT quantity FROM products WHERE product_id = ?");
        $stmt->execute([$data['product_id']]);
        $current = $stmt->fetch();
        $old_qty = $current['quantity'];
        
        if ($data['type'] == 'increase') {
            $new_qty = $old_qty + $data['quantity'];
        } else {
            $new_qty = $old_qty - $data['quantity'];
            if ($new_qty < 0) $new_qty = 0;
        }
        
        $stmt = $conn->prepare("
            INSERT INTO stock_adjustments (product_id, user_id, old_quantity, new_quantity, reason, type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['product_id'],
            $data['user_id'],
            $old_qty,
            $new_qty,
            $data['reason'],
            $data['type']
        ]);
        
        $stmt = $conn->prepare("UPDATE products SET quantity = ? WHERE product_id = ?");
        $stmt->execute([$new_qty, $data['product_id']]);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Stock adjusted successfully'];
    } catch(Exception $e) {
        $conn->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getTotalStockValue($conn) {
    $stmt = $conn->prepare("SELECT SUM(quantity * cost_price) as total FROM products WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

function getStockValueByCategory($conn) {
    $stmt = $conn->prepare("
        SELECT c.category_name, 
               SUM(p.quantity * p.cost_price) as total_value,
               SUM(p.quantity) as total_quantity
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1
        GROUP BY p.category_id
        ORDER BY total_value DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

// ============================================
// POS (POINT OF SALE) FUNCTIONS
// ============================================

function getPOSProducts($conn, $limit = null) {
    $sql = "
        SELECT p.*, c.category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1 AND p.quantity > 0
        ORDER BY p.name ASC
    ";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

function searchPOSProducts($conn, $search) {
    $search = '%' . $search . '%';
    $stmt = $conn->prepare("
        SELECT p.*, c.category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1 
        AND p.quantity > 0
        AND (p.name LIKE ? OR p.sku LIKE ?)
        ORDER BY p.name ASC
        LIMIT 20
    ");
    $stmt->execute([$search, $search]);
    return $stmt->fetchAll();
}

function getProductPrice($conn, $id) {
    $stmt = $conn->prepare("SELECT product_id, name, sku, selling_price, quantity FROM products WHERE product_id = ? AND is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getTodaySalesCount($conn, $user_id = null) {
    $sql = "SELECT COUNT(*) as count, SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = CURDATE()";
    if ($user_id) {
        $sql .= " AND user_id = " . intval($user_id);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetch();
}

// ============================================
// SALES HISTORY FUNCTIONS
// ============================================

function getAllSales($conn, $limit = null, $offset = null) {
    $sql = "
        SELECT s.*, u.full_name as cashier,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.status = 'completed'
        ORDER BY s.sale_id DESC
    ";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    if ($offset !== null && $limit) {
        $sql .= " OFFSET " . intval($offset);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getSalesByUser($conn, $user_id, $limit = null, $offset = null) {
    $sql = "
        SELECT s.*, u.full_name as cashier,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.user_id = ? AND s.status = 'completed'
        ORDER BY s.sale_id DESC
    ";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    if ($offset !== null && $limit) {
        $sql .= " OFFSET " . intval($offset);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getSaleDetails($conn, $sale_id) {
    $stmt = $conn->prepare("
        SELECT s.*, u.full_name as cashier
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.sale_id = ? AND s.status = 'completed'
    ");
    $stmt->execute([$sale_id]);
    return $stmt->fetch();
}

function getSaleItemsDetails($conn, $sale_id) {
    $stmt = $conn->prepare("
        SELECT si.*, p.name, p.sku
        FROM sale_items si
        LEFT JOIN products p ON si.product_id = p.product_id
        WHERE si.sale_id = ?
    ");
    $stmt->execute([$sale_id]);
    return $stmt->fetchAll();
}

function getSalesCount($conn, $user_id = null) {
    $sql = "SELECT COUNT(*) as total FROM sales WHERE status = 'completed'";
    if ($user_id) {
        $sql .= " AND user_id = " . intval($user_id);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetch()['total'];
}

function getSalesTotal($conn, $user_id = null) {
    $sql = "SELECT SUM(total_amount) as total FROM sales WHERE status = 'completed'";
    if ($user_id) {
        $sql .= " AND user_id = " . intval($user_id);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// ============================================
// PROFILE FUNCTIONS
// ============================================

function updateProfile($conn, $user_id, $data) {
    $sql = "UPDATE users SET phone = ?";
    $params = [$data['phone']];
    
    if (!empty($data['password'])) {
        $sql .= ", password = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    
    $sql .= " WHERE user_id = ?";
    $params[] = $user_id;
    
    $stmt = $conn->prepare($sql);
    return $stmt->execute($params);
}

function updateProfileAdmin($conn, $user_id, $data) {
    $sql = "UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, is_active = ?";
    $params = [
        $data['username'],
        $data['full_name'],
        $data['email'],
        $data['phone'],
        $data['role'],
        $data['is_active'] ?? 1
    ];
    
    if (!empty($data['password'])) {
        $sql .= ", password = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    
    $sql .= " WHERE user_id = ?";
    $params[] = $user_id;
    
    $stmt = $conn->prepare($sql);
    return $stmt->execute($params);
}

function getStaffSalesStats($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_sales,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as average_sale,
            MAX(total_amount) as max_sale,
            MIN(total_amount) as min_sale,
            SUM(CASE WHEN DATE(sale_date) = CURDATE() THEN total_amount ELSE 0 END) as today_revenue,
            COUNT(CASE WHEN DATE(sale_date) = CURDATE() THEN 1 END) as today_sales
        FROM sales 
        WHERE user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function getStaffRecentSales($conn, $user_id, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT s.*,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        WHERE s.user_id = ? AND s.status = 'completed'
        ORDER BY s.sale_id DESC
        LIMIT " . intval($limit) . "
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getStaffMonthlySales($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(sale_date, '%Y-%m') as month,
            COUNT(*) as sales_count,
            SUM(total_amount) as revenue
        FROM sales 
        WHERE user_id = ? AND status = 'completed'
        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// ============================================
// REPORT FUNCTIONS
// ============================================

function getSalesReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            DATE(s.sale_date) as date,
            COUNT(*) as transactions,
            SUM(s.total_amount) as revenue,
            AVG(s.total_amount) as average,
            SUM(CASE WHEN LOWER(s.payment_method) = 'cash' THEN s.total_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN LOWER(s.payment_method) = 'card' THEN s.total_amount ELSE 0 END) as card_total,
            SUM(CASE WHEN LOWER(s.payment_method) = 'mobile' THEN s.total_amount ELSE 0 END) as mobile_total,
            SUM(CASE WHEN LOWER(s.payment_method) = 'credit' THEN s.total_amount ELSE 0 END) as credit_total
        FROM sales s
        WHERE s.status = 'completed' 
        AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY DATE(s.sale_date)
        ORDER BY date DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

function getProductSalesReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            p.product_id,
            p.name,
            p.sku,
            c.category_name,
            SUM(si.quantity) as total_quantity,
            SUM(si.total) as total_revenue,
            COUNT(DISTINCT s.sale_id) as times_sold,
            AVG(si.price) as avg_price
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.sale_id
        JOIN products p ON si.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE s.status = 'completed'
        AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY si.product_id
        ORDER BY total_revenue DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

function getCategorySalesReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            c.category_name,
            COUNT(DISTINCT s.sale_id) as transactions,
            SUM(si.quantity) as items_sold,
            SUM(si.total) as revenue
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.sale_id
        JOIN products p ON si.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE s.status = 'completed'
        AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY p.category_id
        ORDER BY revenue DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

function getStaffPerformanceReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            u.user_id,
            u.full_name,
            u.username,
            COUNT(s.sale_id) as transactions,
            SUM(s.total_amount) as revenue,
            AVG(s.total_amount) as average_sale,
            COUNT(DISTINCT DATE(s.sale_date)) as active_days,
            MAX(s.total_amount) as max_sale,
            MIN(s.total_amount) as min_sale
        FROM sales s
        JOIN users u ON s.user_id = u.user_id
        WHERE s.status = 'completed'
        AND DATE(s.sale_date) BETWEEN ? AND ?
        GROUP BY s.user_id
        ORDER BY revenue DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

function getHourlySalesReport($conn, $date) {
    $stmt = $conn->prepare("
        SELECT 
            HOUR(s.sale_date) as hour,
            COUNT(*) as transactions,
            SUM(s.total_amount) as revenue
        FROM sales s
        WHERE s.status = 'completed'
        AND DATE(s.sale_date) = ?
        GROUP BY HOUR(s.sale_date)
        ORDER BY hour ASC
    ");
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}

function getInventoryReport($conn) {
    $stmt = $conn->prepare("
        SELECT 
            p.product_id,
            p.name,
            p.sku,
            c.category_name,
            p.quantity,
            p.min_quantity,
            p.cost_price,
            p.selling_price,
            (p.quantity * p.cost_price) as stock_value,
            (p.quantity * p.selling_price) as potential_revenue,
            CASE 
                WHEN p.quantity <= 0 THEN 'Out of Stock'
                WHEN p.quantity <= p.min_quantity THEN 'Low Stock'
                ELSE 'In Stock'
            END as stock_status
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1
        ORDER BY stock_status ASC, p.name ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getSalesSummary($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as average_sale,
            MAX(total_amount) as max_sale,
            MIN(total_amount) as min_sale,
            SUM(CASE WHEN LOWER(payment_method) = 'cash' THEN total_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN LOWER(payment_method) = 'card' THEN total_amount ELSE 0 END) as card_total,
            SUM(CASE WHEN LOWER(payment_method) = 'mobile' THEN total_amount ELSE 0 END) as mobile_total,
            SUM(CASE WHEN LOWER(payment_method) = 'credit' THEN total_amount ELSE 0 END) as credit_total,
            COUNT(DISTINCT DATE(sale_date)) as active_days
        FROM sales s
        WHERE s.status = 'completed'
        AND DATE(s.sale_date) BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetch();
}

function getReportTotals($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM sales WHERE status = 'completed' AND DATE(sale_date) BETWEEN ? AND ?) as total_sales,
            (SELECT COUNT(*) FROM products WHERE is_active = 1) as total_products,
            (SELECT COUNT(*) FROM users WHERE role = 'staff' AND is_active = 1) as total_staff,
            (SELECT COUNT(*) FROM suppliers WHERE is_active = 1) as total_suppliers
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetch();
}

// ============================================
// ALERT FUNCTIONS
// ============================================

function checkAndCreateAlerts($conn) {
    // Check for new alerts only - don't delete existing ones
    
    // Check low stock (only if not already alerted)
    $low_stock = getLowStockProducts($conn);
    foreach ($low_stock as $product) {
        // Check if alert already exists for this product
        $stmt = $conn->prepare("SELECT * FROM alerts WHERE product_id = ? AND type = 'low_stock'");
        $stmt->execute([$product['product_id']]);
        if (!$stmt->fetch()) {
            $stmt = $conn->prepare("
                INSERT INTO alerts (type, product_id, message, is_read)
                VALUES ('low_stock', ?, ?, 0)
            ");
            $stmt->execute([
                $product['product_id'],
                "Product '{$product['name']}' has low stock ({$product['quantity']} remaining, min: {$product['min_quantity']})"
            ]);
        }
    }
    
    // Check out of stock (only if not already alerted)
    $out_of_stock = getOutOfStockProducts($conn);
    foreach ($out_of_stock as $product) {
        $stmt = $conn->prepare("SELECT * FROM alerts WHERE product_id = ? AND type = 'out_of_stock'");
        $stmt->execute([$product['product_id']]);
        if (!$stmt->fetch()) {
            $stmt = $conn->prepare("
                INSERT INTO alerts (type, product_id, message, is_read)
                VALUES ('out_of_stock', ?, ?, 0)
            ");
            $stmt->execute([
                $product['product_id'],
                "Product '{$product['name']}' is out of stock!"
            ]);
        }
    }
    
    // Check expiring products (only if not already alerted)
    $expiring = getExpiringProducts($conn, 30);
    foreach ($expiring as $product) {
        $stmt = $conn->prepare("SELECT * FROM alerts WHERE product_id = ? AND type = 'expiry'");
        $stmt->execute([$product['product_id']]);
        if (!$stmt->fetch()) {
            $days_left = (strtotime($product['expiry_date']) - time()) / (60 * 60 * 24);
            $stmt = $conn->prepare("
                INSERT INTO alerts (type, product_id, message, is_read)
                VALUES ('expiry', ?, ?, 0)
            ");
            $stmt->execute([
                $product['product_id'],
                "Product '{$product['name']}' expires in " . floor($days_left) . " days on " . date('Y-m-d', strtotime($product['expiry_date']))
            ]);
        }
    }
    
    return true;
}

function getAlerts($conn, $limit = null, $type = null) {
    $sql = "
        SELECT a.*, p.name as product_name, p.sku
        FROM alerts a
        LEFT JOIN products p ON a.product_id = p.product_id
        WHERE 1=1
    ";
    
    if ($type) {
        $sql .= " AND a.type = ?";
    }
    
    $sql .= " ORDER BY a.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $stmt = $conn->prepare($sql);
    if ($type) {
        $stmt->execute([$type]);
    } else {
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

function getUnreadAlerts($conn) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM alerts WHERE is_read = 0");
    $stmt->execute();
    return $stmt->fetch()['count'];
}

function getAlertCounts($conn) {
    $stmt = $conn->prepare("
        SELECT type, COUNT(*) as count 
        FROM alerts 
        WHERE is_read = 0 
        GROUP BY type
    ");
    $stmt->execute();
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['type']] = $row['count'];
    }
    return $result;
}

function markAlertRead($conn, $alert_id) {
    $stmt = $conn->prepare("UPDATE alerts SET is_read = 1 WHERE alert_id = ?");
    return $stmt->execute([$alert_id]);
}

function markAllAlertsRead($conn) {
    $stmt = $conn->prepare("UPDATE alerts SET is_read = 1");
    return $stmt->execute();
}

function deleteAlert($conn, $alert_id) {
    $stmt = $conn->prepare("DELETE FROM alerts WHERE alert_id = ?");
    return $stmt->execute([$alert_id]);
}

function cleanResolvedAlerts($conn) {
    // Remove alerts for products that are no longer in alert state
    
    // Check low stock alerts - remove if product is now stocked
    $stmt = $conn->prepare("
        SELECT a.alert_id, a.product_id 
        FROM alerts a
        WHERE a.type = 'low_stock'
        AND NOT EXISTS (
            SELECT 1 FROM products p 
            WHERE p.product_id = a.product_id 
            AND p.quantity <= p.min_quantity 
            AND p.quantity > 0
            AND p.is_active = 1
        )
    ");
    $stmt->execute();
    $alerts_to_remove = $stmt->fetchAll();
    foreach ($alerts_to_remove as $alert) {
        $stmt = $conn->prepare("DELETE FROM alerts WHERE alert_id = ?");
        $stmt->execute([$alert['alert_id']]);
    }
    
    // Check out of stock alerts - remove if product is now in stock
    $stmt = $conn->prepare("
        SELECT a.alert_id, a.product_id 
        FROM alerts a
        WHERE a.type = 'out_of_stock'
        AND NOT EXISTS (
            SELECT 1 FROM products p 
            WHERE p.product_id = a.product_id 
            AND p.quantity <= 0
            AND p.is_active = 1
        )
    ");
    $stmt->execute();
    $alerts_to_remove = $stmt->fetchAll();
    foreach ($alerts_to_remove as $alert) {
        $stmt = $conn->prepare("DELETE FROM alerts WHERE alert_id = ?");
        $stmt->execute([$alert['alert_id']]);
    }
    
    // Check expiry alerts - remove if product is expired or no longer active
    $stmt = $conn->prepare("
        SELECT a.alert_id, a.product_id 
        FROM alerts a
        WHERE a.type = 'expiry'
        AND NOT EXISTS (
            SELECT 1 FROM products p 
            WHERE p.product_id = a.product_id 
            AND p.expiry_date IS NOT NULL 
            AND p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            AND p.expiry_date >= CURDATE()
            AND p.is_active = 1
        )
    ");
    $stmt->execute();
    $alerts_to_remove = $stmt->fetchAll();
    foreach ($alerts_to_remove as $alert) {
        $stmt = $conn->prepare("DELETE FROM alerts WHERE alert_id = ?");
        $stmt->execute([$alert['alert_id']]);
    }
}

// ============================================
// SETTINGS FUNCTIONS
// ============================================

function getAllSettings($conn) {
    $stmt = $conn->prepare("SELECT * FROM settings ORDER BY setting_id");
    $stmt->execute();
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['setting_key']] = $row['setting_value'];
    }
    return $result;
}

function updateSettings($conn, $data) {
    try {
        $conn->beginTransaction();
        
        foreach ($data as $key => $value) {
            $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }
        
        $conn->commit();
        return ['success' => true, 'message' => 'Settings updated successfully'];
    } catch(Exception $e) {
        $conn->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getStoreInfo($conn) {
    $settings = getAllSettings($conn);
    return [
        'store_name' => $settings['store_name'] ?? 'Family Store',
        'store_phone' => $settings['store_phone'] ?? '',
        'store_email' => $settings['store_email'] ?? '',
        'store_address' => $settings['store_address'] ?? '',
        'currency' => $settings['currency'] ?? 'Ks',
        'currency_code' => $settings['currency_code'] ?? 'MMK',
        'tax_rate' => $settings['tax_rate'] ?? '0',
        'receipt_header' => $settings['receipt_header'] ?? 'FAMILY STORE',
        'receipt_footer' => $settings['receipt_footer'] ?? 'Thank you for shopping!',
        'low_stock_alert' => $settings['low_stock_alert'] ?? '5',
        'business_type' => $settings['business_type'] ?? 'retail',
        'timezone' => $settings['timezone'] ?? 'Asia/Yangon',
        'loyalty_enabled' => $settings['loyalty_enabled'] ?? 1,
        'loyalty_points_rate' => $settings['loyalty_points_rate'] ?? 10,
        'loyalty_redemption_rate' => $settings['loyalty_redemption_rate'] ?? 1,
        'loyalty_min_redemption' => $settings['loyalty_min_redemption'] ?? 100,
        'loyalty_max_redemption_percent' => $settings['loyalty_max_redemption_percent'] ?? 50,
        'loyalty_earn_period' => $settings['loyalty_earn_period'] ?? 365
    ];
}

// ============================================
// AUDIT LOG FUNCTIONS (Additional)
// ============================================

function getAuditLogs($conn, $limit = null, $offset = null, $filters = []) {
    $sql = "
        SELECT al.*, u.full_name, u.username, u.role
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.user_id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply filters
    if (!empty($filters['user_id'])) {
        $sql .= " AND al.user_id = ?";
        $params[] = $filters['user_id'];
    }
    
    if (!empty($filters['action'])) {
        $sql .= " AND al.action LIKE ?";
        $params[] = '%' . $filters['action'] . '%';
    }
    
    if (!empty($filters['start_date'])) {
        $sql .= " AND DATE(al.created_at) >= ?";
        $params[] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $sql .= " AND DATE(al.created_at) <= ?";
        $params[] = $filters['end_date'];
    }
    
    $sql .= " ORDER BY al.log_id DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    if ($offset !== null && $limit) {
        $sql .= " OFFSET " . intval($offset);
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getAuditLogCount($conn, $filters = []) {
    $sql = "SELECT COUNT(*) as total FROM audit_logs al WHERE 1=1";
    $params = [];
    
    if (!empty($filters['user_id'])) {
        $sql .= " AND al.user_id = ?";
        $params[] = $filters['user_id'];
    }
    
    if (!empty($filters['action'])) {
        $sql .= " AND al.action LIKE ?";
        $params[] = '%' . $filters['action'] . '%';
    }
    
    if (!empty($filters['start_date'])) {
        $sql .= " AND DATE(al.created_at) >= ?";
        $params[] = $filters['start_date'];
    }
    
    if (!empty($filters['end_date'])) {
        $sql .= " AND DATE(al.created_at) <= ?";
        $params[] = $filters['end_date'];
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch()['total'];
}

function getAuditLogSummary($conn) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_logs,
            COUNT(DISTINCT user_id) as total_users,
            COUNT(DISTINCT action) as total_actions,
            MAX(created_at) as last_activity,
            MIN(created_at) as first_activity
        FROM audit_logs
    ");
    $stmt->execute();
    return $stmt->fetch();
}

function getAuditLogActions($conn) {
    $stmt = $conn->prepare("
        SELECT DISTINCT action 
        FROM audit_logs 
        ORDER BY action ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAuditLogActivityByHour($conn, $date = null) {
    if (!$date) {
        $date = date('Y-m-d');
    }
    $stmt = $conn->prepare("
        SELECT 
            HOUR(created_at) as hour,
            COUNT(*) as count
        FROM audit_logs
        WHERE DATE(created_at) = ?
        GROUP BY HOUR(created_at)
        ORDER BY hour ASC
    ");
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}

// ============================================
// DISCOUNT MANAGEMENT FUNCTIONS
// ============================================

function getDiscounts($conn) {
    $stmt = $conn->prepare("
        SELECT * FROM discounts 
        WHERE is_active = 1 
        ORDER BY name ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllDiscounts($conn) {
    $stmt = $conn->prepare("
        SELECT * FROM discounts 
        ORDER BY discount_id DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getDiscount($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM discounts WHERE discount_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createDiscount($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO discounts (name, type, value, min_purchase, max_discount, start_date, end_date, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['name'],
        $data['type'],
        $data['value'],
        $data['min_purchase'] ?? 0,
        $data['max_discount'] ?? null,
        $data['start_date'] ?? null,
        $data['end_date'] ?? null,
        $data['is_active'] ?? 1
    ]);
}

function updateDiscount($conn, $id, $data) {
    $stmt = $conn->prepare("
        UPDATE discounts 
        SET name = ?, type = ?, value = ?, min_purchase = ?, 
            max_discount = ?, start_date = ?, end_date = ?, is_active = ?
        WHERE discount_id = ?
    ");
    return $stmt->execute([
        $data['name'],
        $data['type'],
        $data['value'],
        $data['min_purchase'] ?? 0,
        $data['max_discount'] ?? null,
        $data['start_date'] ?? null,
        $data['end_date'] ?? null,
        $data['is_active'] ?? 1,
        $id
    ]);
}

function deleteDiscount($conn, $id) {
    // Check if discount is used in sales
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE discount_id = ?");
    $stmt->execute([$id]);
    $sale_count = $stmt->fetch()['count'];
    
    if ($sale_count > 0) {
        return ['success' => false, 'message' => "Cannot delete discount. It has been used in $sale_count sale(s)."];
    }
    
    $stmt = $conn->prepare("DELETE FROM discounts WHERE discount_id = ?");
    $result = $stmt->execute([$id]);
    return ['success' => $result, 'message' => $result ? 'Discount deleted successfully' : 'Failed to delete discount'];
}

function toggleDiscountStatus($conn, $id) {
    $stmt = $conn->prepare("SELECT is_active FROM discounts WHERE discount_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if (!$current) {
        return ['success' => false, 'message' => 'Discount not found'];
    }
    
    $new_status = $current['is_active'] ? 0 : 1;
    $stmt = $conn->prepare("UPDATE discounts SET is_active = ? WHERE discount_id = ?");
    $result = $stmt->execute([$new_status, $id]);
    
    $status_text = $new_status ? 'activated' : 'deactivated';
    return ['success' => $result, 'message' => "Discount $status_text successfully"];
}

function getActiveDiscounts($conn) {
    $stmt = $conn->prepare("
        SELECT * FROM discounts 
        WHERE is_active = 1 
        AND (start_date IS NULL OR start_date <= CURDATE())
        AND (end_date IS NULL OR end_date >= CURDATE())
        ORDER BY name ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function calculateDiscount($amount, $discount) {
    if ($discount['type'] == 'percentage') {
        $discount_amount = ($amount * $discount['value']) / 100;
        // Apply max discount limit if set
        if ($discount['max_discount'] && $discount_amount > $discount['max_discount']) {
            $discount_amount = $discount['max_discount'];
        }
    } else {
        // Fixed amount
        $discount_amount = $discount['value'];
    }
    
    // Ensure discount doesn't exceed total
    if ($discount_amount > $amount) {
        $discount_amount = $amount;
    }
    
    return $discount_amount;
}

// ============================================
// LOYALTY PROGRAM FUNCTIONS - REAL WORLD
// ============================================

function getLoyaltySettings($conn) {
    $settings = [
        'loyalty_enabled' => getSetting($conn, 'loyalty_enabled') ?? 1,
        'loyalty_points_rate' => getSetting($conn, 'loyalty_points_rate') ?? 10,
        'loyalty_redemption_rate' => getSetting($conn, 'loyalty_redemption_rate') ?? 1,
        'loyalty_min_redemption' => getSetting($conn, 'loyalty_min_redemption') ?? 100,
        'loyalty_max_redemption_percent' => getSetting($conn, 'loyalty_max_redemption_percent') ?? 50,
        'loyalty_earn_period' => getSetting($conn, 'loyalty_earn_period') ?? 365,
    ];
    return $settings;
}

function calculatePointsEarned($conn, $amount) {
    $settings = getLoyaltySettings($conn);
    
    if (!$settings['loyalty_enabled']) {
        return 0;
    }
    
    // Points per 1,000 MMK
    $points_per_thousand = $settings['loyalty_points_rate'];
    $points = floor(($amount / 1000) * $points_per_thousand);
    
    return $points;
}

function calculatePointsValue($conn, $points) {
    $settings = getLoyaltySettings($conn);
    $redemption_rate = $settings['loyalty_redemption_rate'];
    
    // 1 point = X MMK
    return $points * $redemption_rate;
}

function getMaximumRedeemablePoints($conn, $subtotal) {
    $settings = getLoyaltySettings($conn);
    $max_percent = $settings['loyalty_max_redemption_percent'] / 100;
    $max_value = $subtotal * $max_percent;
    
    return floor($max_value / $settings['loyalty_redemption_rate']);
}

function getCustomerPointsSummary($conn, $customer_id) {
    $stmt = $conn->prepare("
        SELECT 
            c.points,
            c.total_spent,
            c.last_purchase_date,
            (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
            (SELECT AVG(total_amount) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as average_purchase
        FROM customers c
        WHERE c.customer_id = ?
    ");
    $stmt->execute([$customer_id]);
    $data = $stmt->fetch();
    
    if ($data) {
        $settings = getLoyaltySettings($conn);
        $data['points_value'] = calculatePointsValue($conn, $data['points']);
        $data['max_redeemable'] = getMaximumRedeemablePoints($conn, $data['average_purchase'] ?? 0);
        $data['points_earn_rate'] = $settings['loyalty_points_rate'] . ' points per 1,000 MMK';
    }
    
    return $data;
}

function getLoyaltySettingsDisplay($conn) {
    $settings = getLoyaltySettings($conn);
    $currency = getSetting($conn, 'currency') ?? 'Ks';
    
    return [
        'enabled' => $settings['loyalty_enabled'],
        'points_rate' => $settings['loyalty_points_rate'],
        'redemption_rate' => $settings['loyalty_redemption_rate'],
        'min_redemption' => $settings['loyalty_min_redemption'],
        'max_percent' => $settings['loyalty_max_redemption_percent'],
        'earn_text' => $settings['loyalty_points_rate'] . ' points per 1,000 ' . $currency,
        'redeem_text' => '1 point = ' . $settings['loyalty_redemption_rate'] . ' ' . $currency,
        'status_text' => $settings['loyalty_enabled'] ? 'Active' : 'Disabled',
        'status_class' => $settings['loyalty_enabled'] ? 'success' : 'danger'
    ];
}

// ============================================
// CUSTOMER MANAGEMENT FUNCTIONS
// ============================================

function getCustomers($conn, $limit = null, $offset = null, $search = null, $status = null) {
    $sql = "
        SELECT c.*, 
               (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
               (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
        FROM customers c
        WHERE 1=1
    ";
    $params = [];
    
    if ($search) {
        $sql .= " AND (c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";
        $search_term = '%' . $search . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($status !== null) {
        $sql .= " AND c.is_active = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY c.customer_id DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    if ($offset !== null && $limit) {
        $sql .= " OFFSET " . intval($offset);
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCustomerCount($conn, $search = null, $status = null) {
    $sql = "SELECT COUNT(*) as total FROM customers WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)";
        $search_term = '%' . $search . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($status !== null) {
        $sql .= " AND is_active = ?";
        $params[] = $status;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch()['total'];
}

function getCustomer($conn, $id) {
    $stmt = $conn->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
               (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
        FROM customers c
        WHERE c.customer_id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getCustomerByPhone($conn, $phone) {
    $stmt = $conn->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
               (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
        FROM customers c
        WHERE c.phone = ? AND c.is_active = 1
    ");
    $stmt->execute([$phone]);
    return $stmt->fetch();
}

function getCustomerByEmail($conn, $email) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function createCustomer($conn, $data) {
    $stmt = $conn->prepare("
        INSERT INTO customers (name, phone, email, address, points, total_spent, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['name'],
        $data['phone'],
        $data['email'] ?? null,
        $data['address'] ?? null,
        $data['points'] ?? 0,
        $data['total_spent'] ?? 0,
        $data['is_active'] ?? 1
    ]);
}

function updateCustomer($conn, $id, $data) {
    $stmt = $conn->prepare("
        UPDATE customers 
        SET name = ?, phone = ?, email = ?, address = ?, is_active = ?
        WHERE customer_id = ?
    ");
    return $stmt->execute([
        $data['name'],
        $data['phone'],
        $data['email'] ?? null,
        $data['address'] ?? null,
        $data['is_active'] ?? 1,
        $id
    ]);
}

function deleteCustomer($conn, $id) {
    // Check if customer has sales
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE customer_id = ?");
    $stmt->execute([$id]);
    $sale_count = $stmt->fetch()['count'];
    
    if ($sale_count > 0) {
        return ['success' => false, 'message' => "Cannot delete customer. They have $sale_count sale(s) in history."];
    }
    
    $stmt = $conn->prepare("DELETE FROM customers WHERE customer_id = ?");
    $result = $stmt->execute([$id]);
    return ['success' => $result, 'message' => $result ? 'Customer deleted successfully' : 'Failed to delete customer'];
}

function toggleCustomerStatus($conn, $id) {
    $stmt = $conn->prepare("SELECT is_active FROM customers WHERE customer_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if (!$current) {
        return ['success' => false, 'message' => 'Customer not found'];
    }
    
    $new_status = $current['is_active'] ? 0 : 1;
    $stmt = $conn->prepare("UPDATE customers SET is_active = ? WHERE customer_id = ?");
    $result = $stmt->execute([$new_status, $id]);
    
    $status_text = $new_status ? 'activated' : 'deactivated';
    return ['success' => $result, 'message' => "Customer $status_text successfully"];
}

function addCustomerPoints($conn, $customer_id, $amount_spent) {
    $settings = getLoyaltySettings($conn);
    
    if (!$settings['loyalty_enabled']) {
        return ['success' => true, 'points' => 0];
    }
    
    $points_earned = calculatePointsEarned($conn, $amount_spent);
    
    if ($points_earned > 0) {
        $stmt = $conn->prepare("
            UPDATE customers 
            SET points = points + ?, 
                total_spent = total_spent + ?,
                last_purchase_date = NOW()
            WHERE customer_id = ?
        ");
        $stmt->execute([$points_earned, $amount_spent, $customer_id]);
        
        return ['success' => true, 'points' => $points_earned];
    }
    
    return ['success' => true, 'points' => 0];
}

function redeemCustomerPoints($conn, $customer_id, $points_to_redeem, $subtotal) {
    $settings = getLoyaltySettings($conn);
    
    if (!$settings['loyalty_enabled']) {
        return ['success' => false, 'message' => 'Loyalty program is disabled'];
    }
    
    // Check minimum redemption
    if ($points_to_redeem < $settings['loyalty_min_redemption']) {
        return ['success' => false, 'message' => 'Minimum ' . $settings['loyalty_min_redemption'] . ' points required to redeem'];
    }
    
    // Check if customer has enough points
    $stmt = $conn->prepare("SELECT points FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        return ['success' => false, 'message' => 'Customer not found'];
    }
    
    if ($customer['points'] < $points_to_redeem) {
        return ['success' => false, 'message' => 'Insufficient points. You have ' . $customer['points'] . ' points'];
    }
    
    // ============================================
    // FIX: Calculate discount value based on redemption rate
    // 1 point = redemption_rate MMK
    // ============================================
    $redemption_rate = $settings['loyalty_redemption_rate'];
    $discount_value = $points_to_redeem * $redemption_rate;
    
    // Check maximum redemption
    $max_percent = $settings['loyalty_max_redemption_percent'] / 100;
    $max_discount_allowed = $subtotal * $max_percent;
    
    if ($discount_value > $max_discount_allowed) {
        // Reduce points to match max discount
        $max_points = floor($max_discount_allowed / $redemption_rate);
        $discount_value = $max_points * $redemption_rate;
        
        return [
            'success' => false,
            'message' => 'Maximum redemption is ' . $max_points . ' points (' . number_format($discount_value) . ' MMK) for this purchase'
        ];
    }
    
    // Deduct points from customer
    $new_points = $customer['points'] - $points_to_redeem;
    $stmt = $conn->prepare("UPDATE customers SET points = ? WHERE customer_id = ?");
    $stmt->execute([$new_points, $customer_id]);
    
    return [
        'success' => true,
        'discount_value' => $discount_value,
        'points_redeemed' => $points_to_redeem,
        'remaining_points' => $new_points
    ];
}

function getCustomerSales($conn, $customer_id, $limit = null) {
    $sql = "
        SELECT s.*, u.full_name as cashier,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.customer_id = ? AND s.status = 'completed'
        ORDER BY s.sale_id DESC
    ";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute([$customer_id]);
    return $stmt->fetchAll();
}

function searchCustomers($conn, $query) {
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
    return $stmt->fetchAll();
}

function getCustomerStats($conn) {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_customers,
            SUM(points) as total_points,
            SUM(total_spent) as total_spent,
            AVG(total_spent) as avg_spent,
            COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_customers,
            COUNT(CASE WHEN points > 0 THEN 1 END) as customers_with_points
        FROM customers
    ");
    $stmt->execute();
    return $stmt->fetch();
}

function getTopCustomers($conn, $limit = 10) {
    $stmt = $conn->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
               (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
        FROM customers c
        WHERE c.is_active = 1 AND c.total_spent > 0
        ORDER BY c.total_spent DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

?>