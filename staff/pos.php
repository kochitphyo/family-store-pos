<?php
// staff/pos.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

$currency = getSetting($conn, 'currency') ?? 'Ks';
$store_name = getSetting($conn, 'store_name') ?? 'Family Store';
$store_phone = getSetting($conn, 'store_phone') ?? '';
$store_address = getSetting($conn, 'store_address') ?? '';

// Get today's sales for this staff
$today_sales = getTodaySalesCount($conn, $_SESSION['user_id']);

// Get active discounts for POS
$active_discounts = getActiveDiscounts($conn);

// Get loyalty settings for display
$loyalty_settings = getLoyaltySettingsDisplay($conn);

// Get all products (no pagination - we'll handle pagination in JavaScript)
$stmt = $conn->prepare("
    SELECT p.*, c.category_name 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.is_active = 1 AND p.quantity > 0
    ORDER BY p.name ASC
");
$stmt->execute();
$all_products = $stmt->fetchAll();
$total_products = count($all_products);

// Pagination settings
$per_page = 20;
$total_pages = ceil($total_products / $per_page);

// Get categories for filter
$cat_stmt = $conn->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY category_name");
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll();

// Include header
include __DIR__ . '/../includes/header.php';
?>

<!-- ============================================ -->
<!-- CSS STYLES -->
<!-- ============================================ -->
<style>
    :root {
        --pos-primary: #4f46e5;
        --pos-primary-dark: #4338ca;
        --pos-primary-light: #818cf8;
        --pos-success: #22c55e;
        --pos-warning: #f59e0b;
        --pos-danger: #ef4444;
        --pos-gray-50: #f8fafc;
        --pos-gray-100: #f1f5f9;
        --pos-gray-200: #e2e8f0;
        --pos-gray-300: #cbd5e1;
        --pos-gray-400: #94a3b8;
        --pos-gray-500: #64748b;
        --pos-gray-600: #475569;
        --pos-gray-700: #334155;
        --pos-gray-800: #1e293b;
        --pos-gray-900: #0f172a;
        --pos-shadow: 0 4px 24px rgba(0,0,0,0.06);
        --pos-shadow-lg: 0 8px 40px rgba(0,0,0,0.12);
        --pos-radius: 16px;
        --pos-radius-sm: 10px;
        --pos-radius-xs: 8px;
    }

    .pos-wrapper {
        background: var(--pos-gray-50);
        min-height: calc(100vh - 70px);
        padding: 20px 25px;
        margin: -25px -25px 0 -25px;
    }
    
    .pos-stats-bar {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: var(--pos-radius);
        padding: 16px 24px;
        margin-bottom: 24px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        box-shadow: var(--pos-shadow-lg);
    }
    .pos-stats-bar .stat-item {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #fff;
    }
    .pos-stats-bar .stat-item .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        background: rgba(255,255,255,0.1);
    }
    .pos-stats-bar .stat-item .stat-info .stat-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.7;
    }
    .pos-stats-bar .stat-item .stat-info .stat-value {
        font-size: 18px;
        font-weight: 700;
    }
    .pos-stats-bar .stat-divider {
        width: 1px;
        height: 40px;
        background: rgba(255,255,255,0.1);
    }

    .pos-customer-card {
        background: #fff;
        border-radius: var(--pos-radius);
        padding: 12px 20px;
        margin-bottom: 20px;
        box-shadow: var(--pos-shadow);
        border: 1px solid var(--pos-gray-200);
    }
    .pos-customer-card .customer-label {
        font-weight: 600;
        font-size: 13px;
        color: var(--pos-gray-700);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .pos-customer-card .customer-label i {
        color: var(--pos-primary);
    }
    .pos-customer-card .customer-search-input {
        position: relative;
    }
    .pos-customer-card .customer-search-input input {
        border-radius: var(--pos-radius-sm);
        border: 2px solid var(--pos-gray-200);
        padding: 8px 16px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: var(--pos-gray-50);
        height: 40px;
        width: 100%;
    }
    .pos-customer-card .customer-search-input input:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
        background: #fff;
    }
    .pos-customer-card .customer-search-input input:disabled {
        background: var(--pos-gray-100);
        cursor: not-allowed;
        color: var(--pos-gray-600);
    }
    .pos-customer-card .customer-search-input .search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--pos-gray-400);
        pointer-events: none;
    }
    .pos-customer-card .customer-search-input input.has-value {
        padding-left: 36px;
    }
    
    .pos-customer-card .customer-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        background: #f0fdf4;
        color: #166534;
        border: 1px solid #bbf7d0;
        white-space: nowrap;
    }
    .pos-customer-card .customer-badge i {
        font-size: 14px;
    }
    .pos-customer-card .customer-badge.customer-points {
        background: #fef3c7;
        color: #92400e;
        border-color: #fde68a;
    }
    .pos-customer-card .customer-badge.customer-spent {
        background: #e0e7ff;
        color: #3730a3;
        border-color: #a5b4fc;
    }
    .pos-customer-card .customer-badge.customer-value {
        background: #fce7f3;
        color: #9d174d;
        border-color: #f9a8d4;
    }
    .pos-customer-card .customer-info-wrapper {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    
    .pos-customer-card .btn-add-customer {
        border-radius: 20px;
        padding: 5px 16px;
        font-size: 13px;
        font-weight: 500;
        background: var(--pos-primary);
        color: #fff;
        border: none;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        white-space: nowrap;
    }
    .pos-customer-card .btn-add-customer:hover {
        background: var(--pos-primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 15px rgba(79,70,229,0.3);
    }
    .pos-customer-card .btn-clear-customer {
        border-radius: 20px;
        padding: 2px 12px;
        font-size: 13px;
        background: transparent;
        color: var(--pos-gray-500);
        border: 1px solid var(--pos-gray-300);
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        height: 30px;
    }
    .pos-customer-card .btn-clear-customer:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        color: var(--pos-danger);
    }

    .pos-product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 12px;
    }
    @media (min-width: 768px) {
        .pos-product-grid {
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        }
    }

    .pos-product-card {
        background: #fff;
        border-radius: var(--pos-radius-sm);
        border: 2px solid var(--pos-gray-200);
        cursor: pointer;
        transition: all 0.2s ease;
        overflow: hidden;
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .pos-product-card:hover {
        border-color: var(--pos-primary);
        transform: translateY(-4px);
        box-shadow: 0 8px 30px rgba(79,70,229,0.15);
    }
    .pos-product-card:active {
        transform: scale(0.97);
    }
    .pos-product-card .product-image {
        height: 80px;
        background: var(--pos-gray-100);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        color: var(--pos-gray-400);
        padding: 8px;
    }
    .pos-product-card .product-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .pos-product-card .product-body {
        padding: 10px 12px 12px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    .pos-product-card .product-name {
        font-weight: 600;
        font-size: 13px;
        color: var(--pos-gray-800);
        line-height: 1.3;
        margin-bottom: 4px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 34px;
    }
    .pos-product-card .product-price {
        font-weight: 700;
        font-size: 16px;
        color: var(--pos-primary);
        margin: 2px 0;
    }
    .pos-product-card .product-stock {
        font-size: 11px;
        color: var(--pos-gray-500);
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: auto;
    }
    .pos-product-card .product-stock.low {
        color: var(--pos-warning);
    }
    .pos-product-card .product-stock.out {
        color: var(--pos-danger);
        font-weight: 600;
    }
    .pos-product-card .product-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 2px 10px;
        border-radius: 12px;
        background: rgba(0,0,0,0.6);
        color: #fff;
        letter-spacing: 0.5px;
    }

    .pos-cart-card {
        background: #fff;
        border-radius: var(--pos-radius);
        box-shadow: var(--pos-shadow);
        border: 1px solid var(--pos-gray-200);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .pos-cart-card .cart-header {
        padding: 16px 20px;
        border-bottom: 2px solid var(--pos-gray-100);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
        flex-wrap: wrap;
        gap: 8px;
    }
    .pos-cart-card .cart-header .cart-title {
        font-weight: 700;
        font-size: 16px;
        color: var(--pos-gray-800);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .pos-cart-card .cart-header .cart-title i {
        color: var(--pos-primary);
    }
    .pos-cart-card .cart-header .cart-count {
        background: var(--pos-primary);
        color: #fff;
        padding: 2px 14px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: 600;
    }
    .pos-cart-card .cart-body {
        flex: 1;
        padding: 12px 16px;
        overflow-y: auto;
        min-height: 300px;
        max-height: 400px;
    }
    .pos-cart-card .cart-body::-webkit-scrollbar {
        width: 4px;
    }
    .pos-cart-card .cart-body::-webkit-scrollbar-thumb {
        background: var(--pos-gray-300);
        border-radius: 4px;
    }
    .pos-cart-card .cart-body::-webkit-scrollbar-track {
        background: transparent;
    }

    .pos-cart-item {
        display: flex;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid var(--pos-gray-100);
        gap: 10px;
    }
    .pos-cart-item:last-child {
        border-bottom: none;
    }
    .pos-cart-item .item-info {
        flex: 1;
        min-width: 0;
    }
    .pos-cart-item .item-info .item-name {
        font-weight: 500;
        font-size: 14px;
        color: var(--pos-gray-800);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pos-cart-item .item-info .item-sku {
        font-size: 11px;
        color: var(--pos-gray-400);
    }
    .pos-cart-item .item-price {
        font-weight: 600;
        font-size: 14px;
        color: var(--pos-gray-800);
        white-space: nowrap;
    }
    .pos-cart-item .item-qty {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .pos-cart-item .item-qty .qty-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 2px solid var(--pos-gray-200);
        background: #fff;
        color: var(--pos-gray-700);
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .pos-cart-item .item-qty .qty-btn:hover {
        background: var(--pos-primary);
        border-color: var(--pos-primary);
        color: #fff;
    }
    .pos-cart-item .item-qty .qty-btn.danger:hover {
        background: var(--pos-danger);
        border-color: var(--pos-danger);
    }
    .pos-cart-item .item-qty .qty-value {
        font-weight: 700;
        font-size: 15px;
        min-width: 24px;
        text-align: center;
    }
    .pos-cart-item .item-remove {
        background: none;
        border: none;
        color: var(--pos-gray-400);
        cursor: pointer;
        transition: color 0.2s ease;
        padding: 4px;
    }
    .pos-cart-item .item-remove:hover {
        color: var(--pos-danger);
    }

    .cart-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: var(--pos-gray-400);
        text-align: center;
        padding: 30px 0;
    }
    .cart-empty i {
        font-size: 48px;
        margin-bottom: 12px;
        opacity: 0.5;
    }
    .cart-empty h6 {
        color: var(--pos-gray-600);
        margin-bottom: 4px;
    }
    .cart-empty p {
        font-size: 13px;
        margin: 0;
    }

    .pos-cart-card .cart-footer {
        padding: 16px 20px;
        border-top: 2px solid var(--pos-gray-100);
        background: var(--pos-gray-50);
        border-radius: 0 0 var(--pos-radius) var(--pos-radius);
        flex-shrink: 0;
    }

    .pos-totals {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px 16px;
        margin-bottom: 12px;
    }
    .pos-totals .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 2px 0;
        font-size: 14px;
    }
    .pos-totals .total-row .label {
        color: var(--pos-gray-500);
    }
    .pos-totals .total-row .value {
        font-weight: 600;
        color: var(--pos-gray-800);
    }
    .pos-totals .total-row.discount .value {
        color: var(--pos-danger);
    }
    .pos-totals .total-row.points-discount .value {
        color: #d97706;
    }
    .pos-totals .total-row.grand-total {
        border-top: 2px solid var(--pos-gray-300);
        padding-top: 8px;
        margin-top: 4px;
    }
    .pos-totals .total-row.grand-total .label {
        font-weight: 700;
        font-size: 16px;
        color: var(--pos-gray-800);
    }
    .pos-totals .total-row.grand-total .value {
        font-weight: 700;
        font-size: 18px;
        color: var(--pos-primary);
    }

    .pos-payment {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 10px;
    }
    .pos-payment .payment-field label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--pos-gray-500);
        display: block;
        margin-bottom: 4px;
    }
    .pos-payment .payment-field select,
    .pos-payment .payment-field input {
        border-radius: var(--pos-radius-xs);
        border: 2px solid var(--pos-gray-200);
        padding: 8px 12px;
        font-size: 14px;
        width: 100%;
        transition: all 0.3s ease;
        background: #fff;
    }
    .pos-payment .payment-field select:focus,
    .pos-payment .payment-field input:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
        outline: none;
    }
    .pos-payment .payment-field .change-display {
        font-size: 20px;
        font-weight: 700;
        padding: 6px 0;
    }
    .pos-payment .payment-field .change-display.positive {
        color: var(--pos-success);
    }
    .pos-payment .payment-field .change-display.negative {
        color: var(--pos-danger);
    }

    .pos-actions {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 10px;
        margin-top: 12px;
    }
    .pos-actions .btn-checkout {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        border: none;
        color: #fff;
        font-weight: 700;
        font-size: 16px;
        padding: 12px;
        border-radius: var(--pos-radius-xs);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .pos-actions .btn-checkout:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(34,197,94,0.4);
    }
    .pos-actions .btn-checkout:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
    }
    .pos-actions .btn-clear {
        background: var(--pos-gray-100);
        border: 2px solid var(--pos-gray-200);
        color: var(--pos-gray-600);
        font-weight: 600;
        padding: 12px;
        border-radius: var(--pos-radius-xs);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .pos-actions .btn-clear:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        color: var(--pos-danger);
    }

    .discount-applied {
        background: #f0fdf4;
        border: 1px solid #86efac;
        border-radius: var(--pos-radius-xs);
        padding: 8px 14px;
        margin-bottom: 12px;
        display: none;
        align-items: center;
        justify-content: space-between;
    }
    .discount-applied.show {
        display: flex;
    }
    .discount-applied .discount-label {
        font-size: 13px;
        color: #166534;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .discount-applied .discount-amount {
        font-weight: 700;
        font-size: 15px;
        color: var(--pos-danger);
    }

    .points-redemption {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: var(--pos-radius-xs);
        padding: 10px 14px;
        margin-bottom: 12px;
        display: none;
    }
    .points-redemption.show {
        display: block;
    }
    .points-redemption .points-row {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    .points-redemption .points-row input {
        flex: 1;
        border-radius: var(--pos-radius-xs);
        border: 2px solid #fde68a;
        padding: 6px 12px;
        font-size: 14px;
        background: #fff;
    }
    .points-redemption .points-row input:focus {
        border-color: var(--pos-warning);
        box-shadow: 0 0 0 4px rgba(245,158,11,0.1);
        outline: none;
    }
    .points-redemption .points-row input:disabled {
        background: #f3f4f6;
        cursor: not-allowed;
    }
    .points-redemption .points-row .btn-redeem {
        background: var(--pos-warning);
        border: none;
        color: #fff;
        font-weight: 600;
        padding: 6px 16px;
        border-radius: var(--pos-radius-xs);
        white-space: nowrap;
        transition: all 0.3s ease;
    }
    .points-redemption .points-row .btn-redeem:hover:not(:disabled) {
        background: #d97706;
    }
    .points-redemption .points-row .btn-redeem:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .points-redemption .points-info {
        font-size: 12px;
        color: #92400e;
        margin-top: 6px;
    }

    .pos-search-filter {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
        flex: 1;
    }
    .pos-search-filter .search-box {
        position: relative;
        flex: 1;
        min-width: 150px;
    }
    .pos-search-filter .search-box input {
        padding-left: 36px;
        border-radius: 20px;
        border: 2px solid var(--pos-gray-200);
        font-size: 13px;
        background: var(--pos-gray-50);
        transition: all 0.3s ease;
        height: 38px;
    }
    .pos-search-filter .search-box input:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
        background: #fff;
    }
    .pos-search-filter .search-box i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--pos-gray-400);
    }
    .pos-search-filter select {
        border-radius: 20px;
        border: 2px solid var(--pos-gray-200);
        font-size: 13px;
        padding: 6px 16px;
        background: var(--pos-gray-50);
        transition: all 0.3s ease;
        min-width: 120px;
        height: 38px;
    }
    .pos-search-filter select:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
        outline: none;
    }

    .receipt-print {
        max-width: 320px;
        margin: 0 auto;
        padding: 20px;
        font-family: 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.5;
        background: #fff;
    }
    .receipt-print .receipt-header {
        text-align: center;
        border-bottom: 1px dashed #ccc;
        padding-bottom: 10px;
        margin-bottom: 10px;
    }
    .receipt-print .receipt-header h5 {
        font-weight: 700;
        font-size: 16px;
        margin: 0;
        text-transform: uppercase;
    }
    .receipt-print .receipt-header small {
        font-size: 11px;
        color: #666;
        display: block;
    }
    .receipt-print .receipt-divider {
        border-top: 1px dashed #ccc;
        margin: 8px 0;
    }
    .receipt-print .receipt-footer {
        text-align: center;
        border-top: 1px dashed #ccc;
        padding-top: 10px;
        margin-top: 10px;
    }
    .receipt-print .receipt-footer strong {
        font-size: 14px;
    }
    .receipt-print table {
        width: 100%;
        font-size: 12px;
    }
    .receipt-print table td {
        padding: 2px 0;
    }

    .pos-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .pos-pagination .page-link {
        border-radius: 8px;
        padding: 6px 12px;
        border: 1px solid var(--pos-gray-200);
        color: var(--pos-gray-700);
        background: #fff;
        cursor: pointer;
        text-decoration: none;
        font-size: 13px;
        min-width: 36px;
        text-align: center;
        transition: all 0.2s ease;
    }
    .pos-pagination .page-link:hover {
        background: var(--pos-gray-100);
        border-color: var(--pos-gray-300);
    }
    .pos-pagination .page-link.active {
        background: var(--pos-primary);
        border-color: var(--pos-primary);
        color: #fff;
    }
    .pos-pagination .page-link.disabled {
        opacity: 0.4;
        cursor: not-allowed;
        pointer-events: none;
    }
    .pos-pagination .page-info {
        font-size: 12px;
        color: var(--pos-gray-400);
        margin-left: 8px;
    }

    .pos-success-message {
        position: fixed;
        top: 80px;
        right: 20px;
        z-index: 9999;
        animation: slideInRight 0.4s ease forwards;
        max-width: 450px;
        min-width: 320px;
    }
    @keyframes slideInRight {
        0% { transform: translateX(100px); opacity: 0; }
        100% { transform: translateX(0); opacity: 1; }
    }
    .pos-success-message .alert {
        padding: 14px 20px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        gap: 12px;
        border: none;
        background: #f0fdf4;
        border-left: 4px solid #22c55e;
    }
    .pos-success-message .alert i {
        font-size: 24px;
        color: #22c55e;
        flex-shrink: 0;
    }
    .pos-success-message .alert .msg-content {
        flex: 1;
        min-width: 0;
    }
    .pos-success-message .alert .msg-content strong {
        display: block;
        font-size: 14px;
        color: #166534;
    }
    .pos-success-message .alert .msg-content span {
        font-size: 13px;
        color: #166534;
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .pos-success-message .alert .btn-close {
        flex-shrink: 0;
    }

    .modal-content-custom {
        border-radius: var(--pos-radius);
        border: none;
        overflow: hidden;
    }
    .modal-content-custom .modal-header {
        border-bottom: 2px solid var(--pos-gray-100);
        padding: 16px 24px;
        background: var(--pos-gray-50);
    }
    .modal-content-custom .modal-header .modal-title {
        font-weight: 700;
        font-size: 18px;
    }
    .modal-content-custom .modal-body {
        padding: 24px;
    }
    .modal-content-custom .modal-footer {
        border-top: 2px solid var(--pos-gray-100);
        padding: 16px 24px;
        background: var(--pos-gray-50);
    }
    .modal-content-custom .form-control {
        border-radius: var(--pos-radius-xs);
        border: 2px solid var(--pos-gray-200);
        padding: 10px 14px;
        transition: all 0.3s ease;
    }
    .modal-content-custom .form-control:focus {
        border-color: var(--pos-primary);
        box-shadow: 0 0 0 4px rgba(79,70,229,0.1);
    }
    .modal-content-custom .form-label {
        font-weight: 600;
        font-size: 13px;
        color: var(--pos-gray-700);
    }

    .customer-results-dropdown {
        display: none;
        position: absolute;
        width: 100%;
        top: 100%;
        left: 0;
        z-index: 1050;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        max-height: 200px;
        overflow-y: auto;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        margin-top: 4px;
    }
    .customer-results-dropdown .list-group-item {
        padding: 10px 14px;
        border: none;
        border-bottom: 1px solid var(--pos-gray-100);
        cursor: pointer;
        transition: background 0.2s ease;
    }
    .customer-results-dropdown .list-group-item:last-child {
        border-bottom: none;
    }
    .customer-results-dropdown .list-group-item:hover {
        background: var(--pos-gray-50);
    }
    .customer-results-dropdown .list-group-item .customer-name {
        font-weight: 600;
        color: var(--pos-gray-800);
    }
    .customer-results-dropdown .list-group-item .customer-phone {
        font-size: 12px;
        color: var(--pos-gray-500);
    }
    .customer-results-dropdown .list-group-item .customer-points-badge {
        background: var(--pos-warning);
        color: #fff;
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    .customer-results-dropdown .list-group-item .customer-purchases {
        font-size: 11px;
        color: var(--pos-gray-400);
    }

    @media (max-width: 992px) {
        .pos-stats-bar .stat-divider { display: none; }
        .pos-stats-bar .stat-item { flex: 1; min-width: 120px; }
        .pos-product-grid { grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); }
    }
    @media (max-width: 768px) {
        .pos-wrapper { padding: 12px 15px; margin: -15px -15px 0 -15px; }
        .pos-stats-bar { flex-direction: column; gap: 8px; padding: 12px 16px; }
        .pos-stats-bar .stat-item { width: 100%; }
        .pos-product-grid { grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; }
        .pos-product-card .product-image { height: 60px; }
        .pos-product-card .product-body { padding: 8px 10px; }
        .pos-product-card .product-name { font-size: 12px; min-height: 28px; }
        .pos-product-card .product-price { font-size: 14px; }
        .pos-cart-card .cart-body { min-height: 200px; max-height: 300px; }
        .pos-payment { grid-template-columns: 1fr; }
        .pos-actions { grid-template-columns: 1fr; }
        .pos-customer-card .customer-info-wrapper { margin-top: 8px; }
        .pos-search-filter { flex-direction: column; width: 100%; }
        .pos-search-filter .search-box { width: 100%; }
        .pos-search-filter select { width: 100%; }
        .pos-success-message { top: 70px; right: 10px; left: 10px; min-width: auto; max-width: none; }
        .pos-success-message .alert .msg-content span { white-space: normal; }
    }
    @media (max-width: 576px) {
        .pos-customer-card .customer-badge { font-size: 11px; padding: 4px 10px; }
        .pos-customer-card .customer-badge i { font-size: 12px; }
        .pos-customer-card .btn-add-customer { font-size: 12px; padding: 4px 12px; height: 30px; }
    }
</style>

<!-- ============================================ -->
<!-- POS WRAPPER -->
<!-- ============================================ -->
<div class="pos-wrapper">

    <!-- Stats Bar -->
    <div class="pos-stats-bar">
        <div class="stat-item">
            <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
            <div class="stat-info">
                <span class="stat-label">Today's Sales</span>
                <span class="stat-value"><?php echo $currency; ?> <?php echo number_format($today_sales['total'] ?? 0, 0); ?></span>
            </div>
        </div>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            <div class="stat-info">
                <span class="stat-label">Transactions</span>
                <span class="stat-value"><?php echo $today_sales['count'] ?? 0; ?></span>
            </div>
        </div>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
            <div class="stat-info">
                <span class="stat-label">Available Products</span>
                <span class="stat-value"><?php echo $total_products; ?></span>
            </div>
        </div>
        <?php if ($loyalty_settings['enabled']): ?>
        <div class="stat-divider"></div>
        <div class="stat-item">
            <div class="stat-icon" style="background: rgba(251,191,36,0.2);"><i class="bi bi-gift" style="color: #fbbf24;"></i></div>
            <div class="stat-info">
                <span class="stat-label">Loyalty</span>
                <span class="stat-value" style="font-size:14px;"><?php echo $loyalty_settings['earn_text']; ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Customer Section -->
    <div class="pos-customer-card">
        <div class="row align-items-center g-2">
            <div class="col-md-2">
                <div class="customer-label">
                    <i class="bi bi-person-circle"></i> Customer
                </div>
            </div>
            <div class="col-md-5">
                <div class="customer-search-input position-relative">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" id="customerSearch" class="form-control has-value" 
                           placeholder="Search by phone or name..." autocomplete="off">
                    <div id="customerResults" class="customer-results-dropdown"></div>
                </div>
            </div>
            <div class="col-md-5">
                <div id="customerInfo" style="display:none;">
                    <div class="customer-info-wrapper">
                        <span class="customer-badge"><i class="bi bi-person-check-fill"></i> <span id="customerNameDisplay">Guest</span></span>
                        <span class="customer-badge customer-points"><i class="bi bi-star-fill"></i> <span id="customerPointsDisplay">Points: 0</span></span>
                        <span class="customer-badge customer-spent"><i class="bi bi-currency-exchange"></i> <span id="customerSpentDisplay">Spent: <?php echo $currency; ?> 0</span></span>
                        <?php if ($loyalty_settings['enabled']): ?>
                            <span class="customer-badge customer-value"><i class="bi bi-gift-fill"></i> <span id="customerPointsValueDisplay">Value: <?php echo $currency; ?> 0</span></span>
                        <?php endif; ?>
                        <button class="btn-clear-customer" onclick="clearCustomer()"><i class="bi bi-x"></i> Clear</button>
                    </div>
                </div>
                <div id="noCustomerInfo">
                    <button class="btn-add-customer" onclick="openAddCustomerModal()"><i class="bi bi-person-plus"></i> Add Customer</button>
                </div>
            </div>
        </div>
        <?php if ($loyalty_settings['enabled']): ?>
            <div class="row mt-2">
                <div class="col-12">
                    <small style="color: var(--pos-gray-400);">
                        <i class="bi bi-info-circle me-1"></i>
                        Loyalty: <?php echo $loyalty_settings['earn_text']; ?> | 
                        Redeem: <?php echo $loyalty_settings['redeem_text']; ?> | 
                        Min: <?php echo $loyalty_settings['min_redemption']; ?> points
                    </small>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MAIN POS AREA -->
    <div class="row g-3">
        <!-- Left: Products -->
        <div class="col-lg-7">
            <div class="pos-cart-card" style="border-radius: var(--pos-radius);">
                <div class="cart-header">
                    <div class="pos-search-filter">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="productSearch" class="form-control" placeholder="Search products..." onkeyup="filterProducts()">
                        </div>
                        <select id="categoryFilter" class="form-select" onchange="filterProducts()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>">
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <span style="font-size:12px; color:var(--pos-gray-400); white-space:nowrap;">
                        <i class="bi bi-box-seam me-1"></i> <span id="totalProductCount"><?php echo $total_products; ?></span>
                    </span>
                </div>
                <div class="cart-body" style="min-height:400px; max-height:500px; overflow-y:auto;">
                    <div class="pos-product-grid" id="productGrid">
                        <!-- Products will be rendered by JavaScript -->
                    </div>
                </div>
                <!-- Pagination -->
                <div style="padding:12px 20px; border-top:2px solid var(--pos-gray-100); display:flex; justify-content:center; align-items:center; gap:8px; flex-wrap:wrap;">
                    <div class="pos-pagination" id="paginationControls">
                        <!-- Pagination will be rendered by JavaScript -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Cart -->
        <div class="col-lg-5">
            <div class="pos-cart-card">
                <div class="cart-header">
                    <span class="cart-title"><i class="bi bi-cart3"></i> Cart</span>
                    <span class="cart-count" id="cartCount">0</span>
                </div>
                <div class="cart-body" id="cartBody">
                    <div id="emptyCart">
                        <div class="cart-empty">
                            <i class="bi bi-cart-plus"></i>
                            <h6>Your cart is empty</h6>
                            <p>Click on products to add them</p>
                        </div>
                    </div>
                    <div id="cartItems" style="display:none;">
                        <div id="cartList"></div>
                    </div>
                </div>
                <div class="cart-footer">
                    <div class="discount-applied" id="discountApplied">
                        <span class="discount-label"><i class="bi bi-tag-fill"></i> <span id="discountNameDisplay">Discount</span></span>
                        <span class="discount-amount" id="discountAmountDisplay">-<?php echo $currency; ?> 0</span>
                    </div>

                    <?php if ($loyalty_settings['enabled']): ?>
                        <div class="points-redemption" id="pointsRedemptionSection">
                            <div class="points-row">
                                <input type="number" id="redeemPointsInput" placeholder="Enter points" min="<?php echo $loyalty_settings['min_redemption']; ?>">
                                <button class="btn-redeem" onclick="applyPointsRedemption()"><i class="bi bi-gift"></i> Redeem</button>
                            </div>
                            <div class="points-info">
                                Available: <strong id="availablePointsDisplay">0</strong> points 
                                (<?php echo $currency; ?> <span id="pointsValueDisplay">0</span>)
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="pos-totals">
                        <div class="total-row"><span class="label">Subtotal</span><span class="value" id="subtotalDisplay"><?php echo $currency; ?> 0</span></div>
                        <div class="total-row discount"><span class="label">Store Discount</span><span class="value" id="discountDisplay">-<?php echo $currency; ?> 0</span></div>
                        <div class="total-row points-discount" id="pointsDiscountRow" style="display:none;">
                            <span class="label">Points Discount</span>
                            <span class="value" id="pointsDiscountDisplay">-<?php echo $currency; ?> 0</span>
                        </div>
                        <div class="total-row" style="grid-column:1/-1;">
                            <span style="color:var(--pos-gray-400); font-size:12px;">Items</span>
                            <span style="font-weight:600; font-size:14px;" id="itemCountDisplay">0</span>
                        </div>
                        <div class="total-row grand-total" style="grid-column:1/-1;">
                            <span class="label">Total</span>
                            <span class="value" id="totalDisplay"><?php echo $currency; ?> 0</span>
                        </div>
                    </div>

                    <div class="pos-payment">
                        <div class="payment-field">
                            <label>Payment Method</label>
                            <select id="paymentMethod">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="mobile">Mobile Payment</option>
                                <option value="credit">Credit</option>
                            </select>
                        </div>
                        <div class="payment-field">
                            <label>Amount Paid</label>
                            <input type="number" step="0.01" id="amountPaid" placeholder="0.00" oninput="calculateChange()">
                        </div>
                        <div class="payment-field" style="grid-column:1/-1;">
                            <label>Change</label>
                            <div class="change-display positive" id="changeDisplay"><?php echo $currency; ?> 0</div>
                        </div>
                    </div>

                    <div class="pos-actions">
                        <button class="btn-checkout" id="checkoutBtn" disabled onclick="processSale()">
                            <i class="bi bi-check-circle"></i> Complete Sale
                        </button>
                        <button class="btn-clear" onclick="clearCart()">
                            <i class="bi bi-trash3"></i> Clear
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-custom">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus" style="color:var(--pos-primary);"></i> Add New Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addCustomerForm" onsubmit="submitNewCustomer(event)">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="newCustomerName" class="form-control" placeholder="Enter customer name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" id="newCustomerPhone" class="form-control" placeholder="Enter phone number" required>
                        <small class="text-muted">e.g., 09-768773445</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email (Optional)</label>
                        <input type="email" id="newCustomerEmail" class="form-control" placeholder="Enter email address">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Address (Optional)</label>
                        <textarea id="newCustomerAddress" class="form-control" rows="2" placeholder="Enter address"></textarea>
                    </div>
                    <div id="addCustomerError" class="alert alert-danger mt-3" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitCustomerBtn" style="background:var(--pos-primary); border:none;">
                        <i class="bi bi-save"></i> Save Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content" style="border-radius:var(--pos-radius); border:none; overflow:hidden;">
            <div class="modal-header" style="border-bottom:2px solid var(--pos-gray-100); padding:16px 20px;">
                <h5 class="modal-title" style="font-weight:700;">
                    <i class="bi bi-receipt" style="color:var(--pos-primary);"></i> Receipt
                </h5>
                <button type="button" class="btn-close" id="closeReceiptBtn" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="receiptBody"></div>
            <div class="modal-footer" style="border-top:2px solid var(--pos-gray-100); padding:12px 20px; gap:8px;">
                <button class="btn btn-outline-secondary" onclick="window.print()" style="border-radius:var(--pos-radius-xs); font-weight:600;">
                    <i class="bi bi-printer"></i> Print
                </button>
                <button class="btn btn-primary" id="closeReceiptAndRefresh" data-bs-dismiss="modal" 
                        style="border-radius:var(--pos-radius-xs); font-weight:600; background:var(--pos-primary); border:none;">
                    <i class="bi bi-check-circle"></i> Done
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// CONFIGURATION
// ============================================
let cart = [];
let selectedDiscount = null;
let selectedCustomer = null;
let customerSearchTimeout = null;
let pointsRedeemed = 0;
let pointsDiscount = 0;
let currentPage = 1;
const perPage = 20;

// Get all products from PHP
const allProducts = <?php echo json_encode($all_products); ?>;
const activeDiscounts = <?php echo json_encode($active_discounts); ?>;
const currency = '<?php echo $currency; ?>';
const storeName = '<?php echo $store_name; ?>';
const storePhone = '<?php echo $store_phone; ?>';
const storeAddress = '<?php echo $store_address; ?>';
const loyaltyEnabled = <?php echo $loyalty_settings['enabled'] ? 'true' : 'false'; ?>;
const loyaltyMinRedemption = <?php echo $loyalty_settings['min_redemption']; ?>;
const loyaltyMaxPercent = <?php echo $loyalty_settings['max_percent']; ?>;

// ============================================
// PRODUCT DISPLAY WITH PAGINATION AND SEARCH
// ============================================

function getFilteredProducts() {
    const search = document.getElementById('productSearch').value.toLowerCase().trim();
    const category = document.getElementById('categoryFilter').value;
    
    return allProducts.filter(product => {
        // Search filter
        if (search) {
            const nameMatch = product.name.toLowerCase().includes(search);
            const skuMatch = product.sku.toLowerCase().includes(search);
            if (!nameMatch && !skuMatch) return false;
        }
        // Category filter
        if (category && product.category_id != category) return false;
        return true;
    });
}

function renderProducts() {
    const filtered = getFilteredProducts();
    const totalFiltered = filtered.length;
    const totalPages = Math.ceil(totalFiltered / perPage);
    
    // Ensure current page is valid
    if (currentPage > totalPages) currentPage = Math.max(1, totalPages);
    if (currentPage < 1) currentPage = 1;
    
    const start = (currentPage - 1) * perPage;
    const end = Math.min(start + perPage, totalFiltered);
    const pageProducts = filtered.slice(start, end);
    
    const grid = document.getElementById('productGrid');
    
    if (pageProducts.length === 0) {
        grid.innerHTML = `
            <div class="col-12 text-center text-muted py-5" style="grid-column:1/-1;">
                <i class="bi bi-search fs-1 d-block mb-2"></i>
                <p>No products found matching your search</p>
                <small>Try adjusting your filters</small>
            </div>
        `;
    } else {
        let html = '';
        pageProducts.forEach(product => {
            const stockClass = product.quantity <= 5 ? 'low' : '';
            const outClass = product.quantity <= 0 ? 'out' : '';
            const badge = product.quantity <= 0 ? 'Out' : (product.quantity <= 5 ? 'Low' : '');
            const badgeColor = product.quantity <= 0 ? 'var(--pos-danger)' : 'var(--pos-warning)';
            
            html += `
                <div class="product-item" 
                     data-id="${product.product_id}"
                     data-name="${product.name}"
                     data-price="${product.selling_price}"
                     data-stock="${product.quantity}"
                     data-category="${product.category_id}"
                     onclick="addToCart(${product.product_id})">
                    <div class="pos-product-card">
                        ${badge ? `<span class="product-badge" style="background:${badgeColor};">${badge}</span>` : ''}
                        <div class="product-image">
                            ${product.image ? `<img src="/family-store/${product.image}" alt="${product.name}">` : '<i class="bi bi-box"></i>'}
                        </div>
                        <div class="product-body">
                            <div class="product-name" title="${product.name}">${product.name.substring(0, 22)}</div>
                            <div class="product-price">${currency} ${Number(product.selling_price).toFixed(0)}</div>
                            <div class="product-stock ${stockClass} ${outClass}">
                                <i class="bi bi-box-seam"></i> ${product.quantity} left
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        grid.innerHTML = html;
    }
    
    // Update product count
    document.getElementById('totalProductCount').textContent = totalFiltered;
    
    // Render pagination
    renderPagination(totalPages, totalFiltered);
}

function renderPagination(totalPages, totalItems) {
    const container = document.getElementById('paginationControls');
    
    if (totalPages <= 1) {
        container.innerHTML = `<span class="page-info">${totalItems} products</span>`;
        return;
    }
    
    let html = '<div class="pos-pagination">';
    
    // Previous button
    if (currentPage > 1) {
        html += `<button class="page-link" onclick="goToPage(${currentPage - 1})"><i class="bi bi-chevron-left"></i></button>`;
    } else {
        html += `<span class="page-link disabled"><i class="bi bi-chevron-left"></i></span>`;
    }
    
    // Page numbers
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, currentPage + 2);
    
    if (startPage > 1) {
        html += `<button class="page-link" onclick="goToPage(1)">1</button>`;
        if (startPage > 2) html += `<span class="page-link disabled">...</span>`;
    }
    
    for (let i = startPage; i <= endPage; i++) {
        html += `<button class="page-link ${i === currentPage ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
    }
    
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += `<span class="page-link disabled">...</span>`;
        html += `<button class="page-link" onclick="goToPage(${totalPages})">${totalPages}</button>`;
    }
    
    // Next button
    if (currentPage < totalPages) {
        html += `<button class="page-link" onclick="goToPage(${currentPage + 1})"><i class="bi bi-chevron-right"></i></button>`;
    } else {
        html += `<span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>`;
    }
    
    html += `<span class="page-info">${totalItems} products</span>`;
    html += '</div>';
    
    container.innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    renderProducts();
}

function filterProducts() {
    currentPage = 1;
    renderProducts();
}

// ============================================
// CART FUNCTIONS
// ============================================

function addToCart(productId) {
    const product = allProducts.find(p => p.product_id == productId);
    if (!product) { alert('Product not found!'); return; }
    if (product.quantity <= 0) { alert('This product is out of stock!'); return; }
    
    const existing = cart.find(item => item.product_id == productId);
    if (existing) {
        if (existing.quantity >= product.quantity) {
            alert('Not enough stock available!');
            return;
        }
        existing.quantity++;
    } else {
        cart.push({
            product_id: product.product_id,
            name: product.name,
            sku: product.sku,
            price: parseFloat(product.selling_price),
            quantity: 1,
            max_stock: product.quantity
        });
    }
    updateCart();
}

function updateCart() {
    const cartList = document.getElementById('cartList');
    const cartCount = document.getElementById('cartCount');
    const emptyCart = document.getElementById('emptyCart');
    const cartItems = document.getElementById('cartItems');
    const checkoutBtn = document.getElementById('checkoutBtn');
    const subtotalDisplay = document.getElementById('subtotalDisplay');
    const totalDisplay = document.getElementById('totalDisplay');
    const discountDisplay = document.getElementById('discountDisplay');
    const changeDisplay = document.getElementById('changeDisplay');
    const itemCountDisplay = document.getElementById('itemCountDisplay');
    const discountApplied = document.getElementById('discountApplied');
    const discountNameDisplay = document.getElementById('discountNameDisplay');
    const discountAmountDisplay = document.getElementById('discountAmountDisplay');
    const pointsDiscountDisplay = document.getElementById('pointsDiscountDisplay');
    const pointsDiscountRow = document.getElementById('pointsDiscountRow');
    
    let subtotal = 0;
    let totalItems = 0;
    
    if (cart.length === 0) {
        emptyCart.style.display = 'block';
        cartItems.style.display = 'none';
        cartCount.textContent = '0';
        checkoutBtn.disabled = true;
        subtotalDisplay.textContent = currency + ' 0';
        discountDisplay.textContent = '-' + currency + ' 0';
        totalDisplay.textContent = currency + ' 0';
        itemCountDisplay.textContent = '0';
        discountApplied.classList.remove('show');
        pointsDiscountRow.style.display = 'none';
        document.getElementById('amountPaid').value = '';
        changeDisplay.textContent = currency + ' 0';
        changeDisplay.className = 'change-display positive';
        selectedDiscount = null;
        pointsRedeemed = 0;
        pointsDiscount = 0;
        return;
    }
    
    emptyCart.style.display = 'none';
    cartItems.style.display = 'block';
    checkoutBtn.disabled = false;
    
    let html = '';
    cart.forEach((item, index) => {
        const total = item.price * item.quantity;
        subtotal += total;
        totalItems += item.quantity;
        
        html += `
            <div class="pos-cart-item">
                <div class="item-info">
                    <div class="item-name">${item.name}</div>
                    <div class="item-sku">${item.sku}</div>
                </div>
                <div class="item-price">${currency} ${total.toFixed(0)}</div>
                <div class="item-qty">
                    <button class="qty-btn danger" onclick="changeQty(${index}, -1)">−</button>
                    <span class="qty-value">${item.quantity}</span>
                    <button class="qty-btn" onclick="changeQty(${index}, 1)">+</button>
                </div>
                <button class="item-remove" onclick="removeFromCart(${index})"><i class="bi bi-x-lg"></i></button>
            </div>
        `;
    });
    
    cartList.innerHTML = html;
    cartCount.textContent = totalItems;
    subtotalDisplay.textContent = currency + ' ' + subtotal.toFixed(0);
    itemCountDisplay.textContent = totalItems;
    
    // ============================================
    // CALCULATE DISCOUNTS - FIXED
    // ============================================
    let totalDiscount = 0;
    let discountName = '';
    let discountNames = [];
    let storeDiscountAmount = 0;
    let pointsDiscountAmount = 0;
    
    // 1. Auto-apply best store discount
    let bestDiscount = null;
    let bestSavings = 0;
    
    activeDiscounts.forEach(discount => {
        const type = discount.type;
        const value = parseFloat(discount.value);
        const minPurchase = parseFloat(discount.min_purchase) || 0;
        const maxDiscount = parseFloat(discount.max_discount) || null;
        
        if (subtotal < minPurchase) return;
        if (discount.is_active == 0) return;
        
        let savings = 0;
        if (type === 'percentage') {
            savings = (subtotal * value) / 100;
            if (maxDiscount && savings > maxDiscount) savings = maxDiscount;
        } else {
            savings = value;
            if (savings > subtotal) savings = subtotal;
        }
        
        if (savings > bestSavings) {
            bestSavings = savings;
            bestDiscount = { id: discount.discount_id, amount: savings, name: discount.name };
        }
    });
    
    if (bestDiscount && bestSavings > 0) {
        storeDiscountAmount = bestDiscount.amount;
        totalDiscount += bestDiscount.amount;
        discountNames.push(bestDiscount.name);
        selectedDiscount = bestDiscount;
    } else {
        selectedDiscount = null;
    }
    
    // ============================================
    // 2. Points Discount - FIXED
    // Use pointsDiscount value directly
    // ============================================
    if (pointsDiscount > 0) {
        pointsDiscountAmount = pointsDiscount;
        totalDiscount += pointsDiscountAmount;
        discountNames.push(pointsRedeemed + ' pts');
    }
    
    discountName = discountNames.join(' + ');
    const total = subtotal - totalDiscount;
    
    // Display store discount
    discountDisplay.textContent = '-' + currency + ' ' + storeDiscountAmount.toFixed(0);
    totalDisplay.textContent = currency + ' ' + total.toFixed(0);
    
    // Display points discount row
    if (pointsDiscountAmount > 0) {
        pointsDiscountRow.style.display = 'flex';
        pointsDiscountDisplay.textContent = '-' + currency + ' ' + pointsDiscountAmount.toFixed(0);
    } else {
        pointsDiscountRow.style.display = 'none';
    }
    
    // Display combined discount badge
    if (totalDiscount > 0) {
        discountApplied.classList.add('show');
        discountNameDisplay.textContent = discountName;
        discountAmountDisplay.textContent = '-' + currency + ' ' + totalDiscount.toFixed(0);
    } else {
        discountApplied.classList.remove('show');
    }
    
    calculateChange();
}

function changeQty(index, delta) {
    const item = cart[index];
    const product = allProducts.find(p => p.product_id == item.product_id);
    const newQty = item.quantity + delta;
    if (newQty < 1) { removeFromCart(index); return; }
    if (product && newQty > product.quantity) {
        alert('Not enough stock available!');
        return;
    }
    item.quantity = newQty;
    updateCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

function clearCart() {
    if (cart.length === 0) return;
    if (confirm('Clear all items from cart?')) {
        cart = [];
        pointsRedeemed = 0;
        pointsDiscount = 0;
        document.getElementById('redeemPointsInput').value = '';
        document.getElementById('redeemPointsInput').disabled = false;
        document.querySelector('.btn-redeem').disabled = false;
        updateCart();
    }
}

function calculateChange() {
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    let subtotal = 0;
    cart.forEach(item => { subtotal += item.price * item.quantity; });
    
    let totalDiscount = 0;
    if (selectedDiscount && selectedDiscount.amount > 0) totalDiscount += selectedDiscount.amount;
    if (pointsDiscount > 0) totalDiscount += pointsDiscount;
    
    const total = subtotal - totalDiscount;
    const change = amountPaid - total;
    const changeDisplay = document.getElementById('changeDisplay');
    
    if (change >= 0) {
        changeDisplay.textContent = currency + ' ' + change.toFixed(0);
        changeDisplay.className = 'change-display positive';
    } else {
        changeDisplay.textContent = '-' + currency + ' ' + Math.abs(change).toFixed(0);
        changeDisplay.className = 'change-display negative';
    }
}

// ============================================
// CUSTOMER FUNCTIONS
// ============================================

function searchCustomer(query) {
    if (!query || query.length < 2) {
        document.getElementById('customerResults').style.display = 'none';
        return;
    }
    
    fetch('search_customer.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            const results = document.getElementById('customerResults');
            if (data.length === 0) {
                results.innerHTML = `
                    <div class="list-group-item">
                        <div class="text-muted small">
                            <i class="bi bi-exclamation-circle me-1"></i> No customers found.
                            <a href="#" onclick="document.getElementById('customerSearch').value=''; document.getElementById('customerResults').style.display='none'; openAddCustomerModal();" 
                               style="color:var(--pos-primary); text-decoration:underline; cursor:pointer;">
                                <i class="bi bi-person-plus"></i> Register new customer
                            </a>
                        </div>
                    </div>
                `;
            } else {
                let html = '';
                data.forEach(customer => {
                    html += `
                        <div class="list-group-item" onclick="selectCustomer(${customer.customer_id})">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="customer-name">${escapeHtml(customer.name)}</div>
                                    <div class="customer-phone">${escapeHtml(customer.phone)}</div>
                                </div>
                                <div class="text-end">
                                    <span class="customer-points-badge">${customer.points || 0} pts</span>
                                    <div class="customer-purchases">${customer.total_purchases || 0} purchases</div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                results.innerHTML = html;
            }
            results.style.display = 'block';
        })
        .catch(error => console.error('Error searching customers:', error));
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function selectCustomer(customerId) {
    fetch('get_customer.php?id=' + customerId)
        .then(response => response.json())
        .then(customer => {
            selectedCustomer = customer;
            document.getElementById('customerInfo').style.display = 'block';
            document.getElementById('noCustomerInfo').style.display = 'none';
            document.getElementById('customerNameDisplay').textContent = customer.name;
            
            const points = customer.points || 0;
            const pointsValue = points * 1;
            document.getElementById('customerPointsDisplay').textContent = 'Points: ' + points;
            if (document.getElementById('customerPointsValueDisplay')) {
                document.getElementById('customerPointsValueDisplay').textContent = 'Value: ' + currency + ' ' + pointsValue.toFixed(0);
            }
            
            const totalSpent = customer.total_spent || 0;
            document.getElementById('customerSpentDisplay').textContent = 'Spent: ' + currency + ' ' + totalSpent.toFixed(0);
            
            document.getElementById('customerSearch').value = customer.name + ' (' + customer.phone + ')';
            document.getElementById('customerSearch').disabled = true;
            document.getElementById('customerResults').style.display = 'none';
            
            const pointsSection = document.getElementById('pointsRedemptionSection');
            const pointsInput = document.getElementById('redeemPointsInput');
            const redeemBtn = document.querySelector('.btn-redeem');
            const availableDisplay = document.getElementById('availablePointsDisplay');
            const valueDisplay = document.getElementById('pointsValueDisplay');
            
            if (loyaltyEnabled) {
                pointsSection.style.display = 'block';
                pointsSection.classList.add('show');
                
                availableDisplay.textContent = points;
                valueDisplay.textContent = (points * 1).toFixed(0);
                
                if (points >= loyaltyMinRedemption) {
                    pointsInput.disabled = false;
                    pointsInput.max = points;
                    pointsInput.min = loyaltyMinRedemption;
                    pointsInput.placeholder = 'Enter points (min ' + loyaltyMinRedemption + ')';
                    redeemBtn.disabled = false;
                } else if (points > 0 && points < loyaltyMinRedemption) {
                    pointsInput.disabled = true;
                    pointsInput.placeholder = 'Need ' + (loyaltyMinRedemption - points) + ' more points';
                    redeemBtn.disabled = true;
                } else {
                    pointsInput.disabled = true;
                    pointsInput.placeholder = 'No points available';
                    redeemBtn.disabled = true;
                }
            } else {
                pointsSection.style.display = 'none';
                pointsSection.classList.remove('show');
            }
        })
        .catch(error => {
            console.error('Error selecting customer:', error);
            alert('Error loading customer data. Please try again.');
        });
}

function clearCustomer() {
    selectedCustomer = null;
    pointsRedeemed = 0;
    pointsDiscount = 0;
    document.getElementById('customerInfo').style.display = 'none';
    document.getElementById('noCustomerInfo').style.display = 'block';
    document.getElementById('customerSearch').value = '';
    document.getElementById('customerSearch').disabled = false;
    document.getElementById('customerResults').style.display = 'none';
    
    const pointsSection = document.getElementById('pointsRedemptionSection');
    pointsSection.style.display = 'none';
    pointsSection.classList.remove('show');
    
    document.getElementById('redeemPointsInput').value = '';
    document.getElementById('redeemPointsInput').disabled = false;
    document.querySelector('.btn-redeem').disabled = false;
    document.getElementById('customerSearch').focus();
    updateCart();
}

// ============================================
// CUSTOMER SEARCH EVENTS
// ============================================

document.getElementById('customerSearch').addEventListener('keyup', function(e) {
    if (this.disabled) return;
    clearTimeout(customerSearchTimeout);
    if (e.key === 'Escape') { document.getElementById('customerResults').style.display = 'none'; return; }
    const query = this.value.trim();
    if (e.key === 'Enter' && query.length >= 2) { searchCustomer(query); return; }
    customerSearchTimeout = setTimeout(() => {
        if (query.length >= 2) { searchCustomer(query); } 
        else { document.getElementById('customerResults').style.display = 'none'; }
    }, 300);
});

document.getElementById('customerSearch').addEventListener('focus', function() {
    if (this.disabled) return;
    const query = this.value.trim();
    if (query.length >= 2) { searchCustomer(query); }
});

document.addEventListener('click', function(event) {
    const searchBox = document.getElementById('customerSearch');
    const results = document.getElementById('customerResults');
    if (searchBox && results && !searchBox.contains(event.target) && !results.contains(event.target)) {
        results.style.display = 'none';
    }
});

// ============================================
// ADD NEW CUSTOMER
// ============================================

function openAddCustomerModal() {
    document.getElementById('addCustomerForm').reset();
    document.getElementById('addCustomerError').style.display = 'none';
    document.getElementById('addCustomerError').textContent = '';
    document.getElementById('submitCustomerBtn').disabled = false;
    document.getElementById('submitCustomerBtn').innerHTML = '<i class="bi bi-save"></i> Save Customer';
    
    const searchValue = document.getElementById('customerSearch').value.trim();
    if (searchValue && /^[0-9]+$/.test(searchValue.replace(/\s/g, ''))) {
        document.getElementById('newCustomerPhone').value = searchValue.replace(/\s/g, '');
    }
    
    const modal = new bootstrap.Modal(document.getElementById('addCustomerModal'));
    modal.show();
}

function submitNewCustomer(event) {
    event.preventDefault();
    
    const name = document.getElementById('newCustomerName').value.trim();
    const phone = document.getElementById('newCustomerPhone').value.trim();
    const email = document.getElementById('newCustomerEmail').value.trim();
    const address = document.getElementById('newCustomerAddress').value.trim();
    
    if (!name || !phone) {
        document.getElementById('addCustomerError').textContent = 'Name and Phone are required!';
        document.getElementById('addCustomerError').style.display = 'block';
        return;
    }
    
    document.getElementById('submitCustomerBtn').disabled = true;
    document.getElementById('submitCustomerBtn').innerHTML = '<i class="bi bi-spinner bi-spin"></i> Saving...';
    
    fetch('create_customer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: name, phone: phone, email: email, address: address })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('addCustomerModal'));
            modal.hide();
            selectCustomer(result.customer_id);
        } else {
            document.getElementById('addCustomerError').textContent = result.message || 'Error creating customer. Please try again.';
            document.getElementById('addCustomerError').style.display = 'block';
            document.getElementById('submitCustomerBtn').disabled = false;
            document.getElementById('submitCustomerBtn').innerHTML = '<i class="bi bi-save"></i> Save Customer';
        }
    })
    .catch(error => {
        document.getElementById('addCustomerError').textContent = 'Network error. Please try again.';
        document.getElementById('addCustomerError').style.display = 'block';
        document.getElementById('submitCustomerBtn').disabled = false;
        document.getElementById('submitCustomerBtn').innerHTML = '<i class="bi bi-save"></i> Save Customer';
        console.error('Error creating customer:', error);
    });
}

// ============================================
// POINTS REDEMPTION - FIXED
// ============================================

function applyPointsRedemption() {
    const input = document.getElementById('redeemPointsInput');
    const points = parseInt(input.value);
    
    if (!points || points < loyaltyMinRedemption) {
        alert('Minimum ' + loyaltyMinRedemption + ' points required to redeem');
        return;
    }
    if (!selectedCustomer) {
        alert('Please select a customer first');
        return;
    }
    if (points > selectedCustomer.points) {
        alert('You only have ' + selectedCustomer.points + ' points available');
        return;
    }
    
    // Calculate subtotal from cart
    let subtotal = 0;
    cart.forEach(item => { subtotal += item.price * item.quantity; });
    
    if (subtotal === 0) {
        alert('Please add items to cart first');
        return;
    }
    
    // Calculate maximum points that can be redeemed
    const maxPoints = Math.floor((subtotal * loyaltyMaxPercent / 100));
    if (points > maxPoints) {
        alert('Maximum redemption for this purchase is ' + maxPoints + ' points');
        return;
    }
    
    // ============================================
    // FIX: pointsDiscount = points (1 point = 1 Ks)
    // ============================================
    pointsRedeemed = points;
    pointsDiscount = points;  // 1 point = 1 Ks
    
    input.value = points;
    input.disabled = true;
    document.querySelector('.btn-redeem').disabled = true;
    
    updateCart();
}

// ============================================
// PROCESS SALE
// ============================================

function processSale() {
    if (cart.length === 0) { alert('Cart is empty!'); return; }
    
    let subtotal = 0;
    cart.forEach(item => { subtotal += item.price * item.quantity; });
    
    let discountAmount = 0;
    let discountId = null;
    if (selectedDiscount && selectedDiscount.amount > 0) {
        discountAmount += selectedDiscount.amount;
        discountId = selectedDiscount.id;
    }
    if (pointsDiscount > 0) discountAmount += pointsDiscount;
    
    const total = subtotal - discountAmount;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    
    if (amountPaid < total) {
        alert('Amount paid is less than total!');
        return;
    }
    if (!confirm('Complete sale for ' + currency + ' ' + total.toFixed(0) + '?')) return;
    
    const paymentMethod = document.getElementById('paymentMethod').value;
    
    const data = {
        items: cart,
        subtotal: subtotal,
        discount_amount: discountAmount,
        discount_id: discountId,
        total: total,
        paid: amountPaid,
        change: amountPaid - total,
        payment_method: paymentMethod,
        customer_id: selectedCustomer ? selectedCustomer.customer_id : null,
        customer_phone: selectedCustomer ? selectedCustomer.phone : null,
        redeem_points: pointsRedeemed
    };
    
    fetch('process_sale.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showReceipt(result);
            cart = [];
            selectedDiscount = null;
            pointsRedeemed = 0;
            pointsDiscount = 0;
            document.getElementById('redeemPointsInput').value = '';
            updateCart();
            document.getElementById('amountPaid').value = '';
            
            let msg = 'Sale completed! #' + result.sale_no;
            if (result.points_earned > 0) msg += ' | Earned: ' + result.points_earned + ' points';
            if (result.points_redeemed > 0) msg += ' | Redeemed: ' + result.points_redeemed + ' points';
            showSuccessMessage(msg);
            
            document.getElementById('closeReceiptAndRefresh').onclick = function() {
                location.reload();
            };
        } else {
            alert('Error: ' + result.message);
        }
    })
    .catch(error => { alert('Error processing sale: ' + error); });
}

function showSuccessMessage(message) {
    const existing = document.querySelector('.pos-success-message');
    if (existing) existing.remove();
    
    const div = document.createElement('div');
    div.className = 'pos-success-message';
    div.innerHTML = `
        <div class="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div class="msg-content">
                <strong>Sale Completed!</strong>
                <span>${message}</span>
            </div>
            <button type="button" class="btn-close" onclick="this.closest('.pos-success-message').remove()"></button>
        </div>
    `;
    document.body.appendChild(div);
    
    setTimeout(() => {
        const el = document.querySelector('.pos-success-message');
        if (el) {
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateX(50px)';
            setTimeout(() => el.remove(), 500);
        }
    }, 5000);
}

// ============================================
// RECEIPT
// ============================================

function showReceipt(data) {
    const receiptBody = document.getElementById('receiptBody');
    const saleNo = data.sale_no || 'SALE-' + Date.now();
    const date = new Date();
    const dateStr = date.toLocaleDateString('en-US', { year:'numeric', month:'2-digit', day:'2-digit' });
    const timeStr = date.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit' });
    const cashier = '<?php echo $_SESSION['full_name']; ?>';
    
    let itemsHtml = '';
    if (data.items && data.items.length > 0) {
        data.items.forEach(item => {
            const total = item.price * item.quantity;
            const nameStr = item.name.length > 20 ? item.name.substring(0, 18) + '..' : item.name;
            itemsHtml += `
                <tr>
                    <td style="width:50%;">${nameStr}</td>
                    <td style="width:20%;text-align:center;">${item.quantity}</td>
                    <td style="width:30%;text-align:right;">${currency} ${total.toFixed(0)}</td>
                </tr>
            `;
        });
    }
    
    const discountAmount = data.discount_amount || 0;
    const discountName = data.discount_name || '';
    let discountHtml = '';
    if (discountAmount > 0) {
        discountHtml = `
            <div style="display:flex;justify-content:space-between;color:#dc3545;border-bottom:1px dashed #eee;padding-bottom:3px;margin-bottom:3px;">
                <span>Discount (${discountName || 'Applied'})</span>
                <span>-${currency} ${discountAmount.toFixed(0)}</span>
            </div>
        `;
    }
    
    const subtotal = data.subtotal || 0;
    const total = data.total || 0;
    const paid = data.paid || 0;
    const change = data.change || 0;
    const paymentMethod = data.payment_method || 'cash';
    
    let pointsHtml = '';
    if (data.points_earned > 0 || data.points_redeemed > 0) {
        const pointsBefore = data.points_before || 0;
        const finalBalance = data.remaining_points || 0;
        
        pointsHtml = `
            <div style="border-top:1px dashed #ccc;padding-top:8px;margin-top:8px;">
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#6c757d;">
                    <span>Points Before</span>
                    <span>${pointsBefore}</span>
                </div>
                ${data.points_redeemed > 0 ? `
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#dc3545;">
                    <span>Points Redeemed</span>
                    <span>-${data.points_redeemed}</span>
                </div>` : ''}
                ${data.points_earned > 0 ? `
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#059669;">
                    <span>Points Earned</span>
                    <span>+${data.points_earned}</span>
                </div>` : ''}
                <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:bold;border-top:1px solid #000;padding-top:5px;margin-top:5px;">
                    <span>Points Balance</span>
                    <span>${finalBalance}</span>
                </div>
            </div>
        `;
    }
    
    receiptBody.innerHTML = `
        <div class="receipt-print">
            <div class="receipt-header">
                <h5>${storeName}</h5>
                <small>${storeAddress || ''}</small>
                <small>Tel: ${storePhone || ''}</small>
                <small>${saleNo}</small>
                <small>${dateStr} ${timeStr}</small>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th style="text-align:left;">Item</th>
                        <th style="text-align:center;">Qty</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${itemsHtml}
                </tbody>
            </table>
            
            <div class="receipt-divider"></div>
            
            <div style="padding:5px 0;">
                <div style="display:flex;justify-content:space-between;">
                    <span>Subtotal</span>
                    <span>${currency} ${subtotal.toFixed(0)}</span>
                </div>
                ${discountHtml}
                ${pointsHtml}
                <div style="display:flex;justify-content:space-between;font-weight:bold;border-top:2px solid #000;padding-top:5px;margin-top:5px;">
                    <span>TOTAL</span>
                    <span>${currency} ${total.toFixed(0)}</span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:3px;">
                    <span>Paid</span>
                    <span>${currency} ${paid.toFixed(0)}</span>
                </div>
                <div style="display:flex;justify-content:space-between;">
                    <span>Change</span>
                    <span>${currency} ${change.toFixed(0)}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#666;border-top:1px dashed #ccc;padding-top:5px;margin-top:5px;">
                    <span>Payment</span>
                    <span>${paymentMethod.charAt(0).toUpperCase() + paymentMethod.slice(1)}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#666;">
                    <span>Cashier</span>
                    <span>${cashier}</span>
                </div>
                ${selectedCustomer ? `
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#666;">
                    <span>Customer</span>
                    <span>${selectedCustomer.name}</span>
                </div>` : `
                <div style="display:flex;justify-content:space-between;font-size:11px;color:#666;">
                    <span>Customer</span>
                    <span>Walk-in</span>
                </div>`}
            </div>
            
            <div class="receipt-divider"></div>
            
            <div class="receipt-footer">
                <strong>Thank You!</strong>
                <small>Visit us again at ${storeName}</small>
            </div>
        </div>
    `;
    
    const modal = new bootstrap.Modal(document.getElementById('receiptModal'), {
        backdrop: 'static',
        keyboard: false
    });
    modal.show();
}

// ============================================
// INITIALIZE
// ============================================

// Render products on page load
renderProducts();

// Auto-submit on Enter key for amount paid
document.getElementById('amountPaid').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') processSale();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>