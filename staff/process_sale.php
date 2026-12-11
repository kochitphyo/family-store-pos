<?php
// staff/process_sale.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

// Set header to return JSON
header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'No items in cart']);
    exit();
}

try {
    $conn->beginTransaction();
    
    $user_id = $_SESSION['user_id'];
    $items = $input['items'];
    $subtotal = floatval($input['subtotal']);
    $discount_amount = floatval($input['discount_amount'] ?? 0);
    $discount_id = !empty($input['discount_id']) ? intval($input['discount_id']) : null;
    $total = floatval($input['total']);
    $paid = floatval($input['paid']);
    $change = floatval($input['change']);
    $payment_method = $input['payment_method'] ?? 'cash';
    $customer_id = !empty($input['customer_id']) ? intval($input['customer_id']) : null;
    $customer_phone = !empty($input['customer_phone']) ? trim($input['customer_phone']) : null;
    $redeem_points = !empty($input['redeem_points']) ? intval($input['redeem_points']) : 0;
    
    // Handle customer if phone provided but no customer_id
    if ($customer_phone && !$customer_id) {
        $customer = getCustomerByPhone($conn, $customer_phone);
        if ($customer) {
            $customer_id = $customer['customer_id'];
        } else {
            // Create new customer with guest name
            $stmt = $conn->prepare("
                INSERT INTO customers (name, phone, is_active) 
                VALUES (?, ?, 1)
            ");
            $stmt->execute(['Guest - ' . $customer_phone, $customer_phone]);
            $customer_id = $conn->lastInsertId();
        }
    }
    
    // ============================================
    // HANDLE POINTS REDEMPTION - FIXED
    // ============================================
    $points_redeemed = 0;
    $points_discount = 0;
    $remaining_points = 0;
    $customer_points_before = 0;
    
    if ($customer_id) {
        // Get current points before redemption
        $stmt = $conn->prepare("SELECT points FROM customers WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        $current = $stmt->fetch();
        $customer_points_before = $current['points'] ?? 0;
        
        if ($redeem_points > 0) {
            $redeem_result = redeemCustomerPoints($conn, $customer_id, $redeem_points, $subtotal);
            
            if ($redeem_result['success']) {
                $points_redeemed = $redeem_result['points_redeemed'];
                $points_discount = $redeem_result['discount_value'];
                $remaining_points = $redeem_result['remaining_points'];
                
                // LOG POINTS REDEMPTION HISTORY (will update sale_id later)
                $stmt = $conn->prepare("
                    INSERT INTO points_history (customer_id, sale_id, points, type, description, balance_after)
                    VALUES (?, ?, ?, 'redeemed', ?, ?)
                ");
                $stmt->execute([
                    $customer_id,
                    null,
                    -$points_redeemed,
                    "Points redeemed for discount (" . $points_discount . " MMK)",
                    $remaining_points
                ]);
                
                // ============================================
                // IMPORTANT FIX: DO NOT add points_discount again!
                // The discount_amount from POS already INCLUDES points discount
                // So we keep $discount_amount as is from the request
                // ============================================
                // $total is already calculated in POS JavaScript with points discount
                // Just use $total as is from the request
                
                // Update change if needed (but use the total from request)
                if ($paid > $total) {
                    $change = $paid - $total;
                } else {
                    $change = 0;
                }
                
            } else {
                // Redemption failed, show error
                echo json_encode(['success' => false, 'message' => $redeem_result['message']]);
                exit();
            }
        }
    }
    
    // Generate sale number
    $sale_no = generateSaleNo();
    
    // Get discount name if applicable
    $discount_name = null;
    if ($discount_id) {
        $stmt = $conn->prepare("SELECT name FROM discounts WHERE discount_id = ?");
        $stmt->execute([$discount_id]);
        $discount = $stmt->fetch();
        if ($discount) {
            $discount_name = $discount['name'];
        }
    }
    
    // Insert sale with discount and customer
    $stmt = $conn->prepare("
        INSERT INTO sales (sale_no, user_id, customer_id, discount_id, subtotal, discount_amount, tax, total_amount, paid_amount, change_amount, payment_method, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')
    ");
    $stmt->execute([
        $sale_no,
        $user_id,
        $customer_id,
        $discount_id,
        $subtotal,
        $discount_amount,  // This already includes points discount from POS
        0,
        $total,  // Use the total from POS (already includes points discount)
        $paid,
        $change,
        $payment_method
    ]);
    
    $sale_id = $conn->lastInsertId();
    
    // UPDATE POINTS HISTORY WITH SALE_ID
    if ($points_redeemed > 0) {
        $stmt = $conn->prepare("
            UPDATE points_history 
            SET sale_id = ? 
            WHERE customer_id = ? AND sale_id IS NULL AND points = ? AND type = 'redeemed'
            ORDER BY history_id DESC LIMIT 1
        ");
        $stmt->execute([$sale_id, $customer_id, -$points_redeemed]);
    }
    
    // Insert sale items and update stock
    $item_details = [];
    foreach ($items as $item) {
        // Insert sale item
        $stmt = $conn->prepare("
            INSERT INTO sale_items (sale_id, product_id, quantity, price, total)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $sale_id,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
            $item['price'] * $item['quantity']
        ]);
        
        // Get product name for receipt
        $stmt = $conn->prepare("SELECT name FROM products WHERE product_id = ?");
        $stmt->execute([$item['product_id']]);
        $product = $stmt->fetch();
        
        $item_details[] = [
            'name' => $product ? $product['name'] : $item['name'],
            'quantity' => $item['quantity'],
            'price' => $item['price']
        ];
        
        // Update stock
        $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE product_id = ?");
        $stmt->execute([$item['quantity'], $item['product_id']]);
    }
    
    // ============================================
    // UPDATE CUSTOMER & LOG POINTS EARNED
    // ============================================
    $points_earned = 0;
    $final_points_balance = 0;
    
    if ($customer_id) {
        // Add points based on the final total (after all discounts)
        $points_result = addCustomerPoints($conn, $customer_id, $total);
        $points_earned = $points_result['points'];
        
        // Get final points balance
        $stmt = $conn->prepare("SELECT points FROM customers WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        $after_earn = $stmt->fetch();
        $final_points_balance = $after_earn['points'] ?? 0;
        
        $remaining_points = $final_points_balance;
        
        // LOG POINTS EARNED HISTORY
        if ($points_earned > 0) {
            $stmt = $conn->prepare("
                INSERT INTO points_history (customer_id, sale_id, points, type, description, balance_after)
                VALUES (?, ?, ?, 'earned', ?, ?)
            ");
            $stmt->execute([
                $customer_id,
                $sale_id,
                $points_earned,
                "Points earned from purchase (" . $total . " MMK)",
                $final_points_balance
            ]);
        }
    }
    
    // ============================================
    // LOG ACTION
    // ============================================
    $log_message = "Created sale: $sale_no for $total";
    if ($discount_id) $log_message .= " with discount: $discount_name";
    if ($customer_id) $log_message .= " for customer ID: $customer_id";
    if ($points_redeemed > 0) $log_message .= " (Redeemed: $points_redeemed points)";
    if ($points_earned > 0) $log_message .= " (Earned: $points_earned points)";
    if ($final_points_balance > 0) $log_message .= " (Balance: $final_points_balance points)";
    
    logAction($conn, $user_id, 'POS Sale', $log_message);
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Sale completed successfully',
        'sale_no' => $sale_no,
        'sale_id' => $sale_id,
        'items' => $item_details,
        'subtotal' => $subtotal,
        'discount_amount' => $discount_amount,
        'discount_id' => $discount_id,
        'discount_name' => $discount_name,
        'total' => $total,
        'paid' => $paid,
        'change' => $change,
        'payment_method' => $payment_method,
        'customer_id' => $customer_id,
        'points_earned' => $points_earned,
        'points_redeemed' => $points_redeemed,
        'points_discount' => $points_discount,
        'remaining_points' => $final_points_balance,
        'points_before' => $customer_points_before
    ]);
    
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>