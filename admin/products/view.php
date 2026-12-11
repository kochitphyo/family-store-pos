<?php
// admin/products/view.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) {
    $_SESSION['error'] = 'Invalid product ID';
    header('Location: index.php');
    exit();
}

$product = getProduct($conn, $product_id);
if (!$product) {
    $_SESSION['error'] = 'Product not found';
    header('Location: index.php');
    exit();
}

$currency = getSetting($conn, 'currency') ?? 'Ks';

// Get purchase history for this product
$stmt = $conn->prepare("
    SELECT pur.*, s.name as supplier_name, u.full_name as created_by,
           pi.quantity, pi.cost_price, pi.total
    FROM purchase_items pi
    JOIN purchases pur ON pi.purchase_id = pur.purchase_id
    JOIN suppliers s ON pur.supplier_id = s.supplier_id
    JOIN users u ON pur.user_id = u.user_id
    WHERE pi.product_id = ?
    ORDER BY pur.purchase_date DESC
    LIMIT 10
");
$stmt->execute([$product_id]);
$purchase_history = $stmt->fetchAll();

// Get sale history for this product
$stmt = $conn->prepare("
    SELECT s.*, u.full_name as cashier,
           si.quantity, si.price, si.total
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN users u ON s.user_id = u.user_id
    WHERE si.product_id = ?
    ORDER BY s.sale_date DESC
    LIMIT 10
");
$stmt->execute([$product_id]);
$sale_history = $stmt->fetchAll();

// Check if product can be deleted
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchase_items WHERE product_id = ?");
$stmt->execute([$product_id]);
$has_purchases = $stmt->fetch()['count'] > 0;

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM sale_items WHERE product_id = ?");
$stmt->execute([$product_id]);
$has_sales = $stmt->fetch()['count'] > 0;

$can_delete = !$has_purchases && !$has_sales;

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PRODUCT VIEW - MODERN DESIGN
       ============================================ */
    
    /* Fix for white gap on scroll */
    .main-content {
        overflow-x: hidden !important;
    }
    
    /* Top Action Buttons */
    .top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 16px;
    }
    .top-actions .btn {
        border-radius: 8px;
        padding: 6px 14px;
        font-weight: 500;
        font-size: 13px;
        white-space: nowrap;
    }
    .top-actions .btn i {
        margin-right: 4px;
    }
    .btn-delete-disabled {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }
    
    /* Header */
    .product-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 16px;
        padding: 24px 30px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .product-header::before {
        content: '';
        position: absolute;
        right: -80px;
        top: -80px;
        width: 300px;
        height: 300px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }
    .product-header .product-avatar {
        width: 64px;
        height: 64px;
        border-radius: 12px;
        background: rgba(255,255,255,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        font-weight: 700;
        border: 2px solid rgba(255,255,255,0.15);
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .product-header .product-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10px;
    }
    .product-header .product-name {
        font-size: 22px;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }
    .product-header .product-sku {
        font-size: 13px;
        opacity: 0.7;
        position: relative;
        z-index: 1;
    }
    .product-header .product-sku span {
        background: rgba(255,255,255,0.12);
        padding: 2px 12px;
        border-radius: 12px;
    }
    .product-header .status-badge-large {
        background: rgba(255,255,255,0.12);
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        backdrop-filter: blur(4px);
        border: 1px solid rgba(255,255,255,0.06);
        position: relative;
        z-index: 1;
    }
    .product-header .status-badge-large.active {
        background: rgba(34,197,94,0.2);
        border-color: rgba(34,197,94,0.3);
        color: #4ade80;
    }
    .product-header .status-badge-large.inactive {
        background: rgba(148,163,184,0.2);
        border-color: rgba(148,163,184,0.3);
        color: #94a3b8;
    }
    .product-header .stat-badge {
        background: rgba(255,255,255,0.08);
        padding: 6px 14px;
        border-radius: 10px;
        text-align: center;
        backdrop-filter: blur(4px);
        border: 1px solid rgba(255,255,255,0.05);
        min-width: 70px;
        position: relative;
        z-index: 1;
    }
    .product-header .stat-badge .number {
        font-size: 16px;
        font-weight: 700;
    }
    .product-header .stat-badge .label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.6;
    }

    /* Info Cards */
    .info-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 16px 20px;
        margin-bottom: 16px;
        transition: all 0.2s ease;
    }
    .info-card:hover {
        box-shadow: 0 2px 12px rgba(0,0,0,0.04);
    }
    .info-card .info-title {
        font-weight: 600;
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 2px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-card .info-title i {
        color: #4f46e5;
        font-size: 16px;
    }
    .info-card .info-title .badge-count {
        font-size: 11px;
        padding: 2px 10px;
        background: #f1f5f9;
        color: #64748b;
        border-radius: 12px;
        font-weight: 500;
        margin-left: auto;
    }

    /* Info Rows - Compact */
    .info-row {
        display: flex;
        padding: 5px 0;
        border-bottom: 1px solid #f8f9fa;
        font-size: 13px;
    }
    .info-row:last-child {
        border-bottom: none;
    }
    .info-row .label {
        width: 120px;
        font-weight: 500;
        color: #94a3b8;
        flex-shrink: 0;
        font-size: 12px;
    }
    .info-row .value {
        flex: 1;
        color: #1e293b;
        font-weight: 500;
    }
    .info-row .value a {
        color: #4f46e5;
        text-decoration: none;
    }
    .info-row .value a:hover {
        text-decoration: underline;
    }
    .info-row .value .stock-indicator {
        font-weight: 700;
    }
    .info-row .value .stock-indicator.in-stock { color: #15803d; }
    .info-row .value .stock-indicator.low-stock { color: #b45309; }
    .info-row .value .stock-indicator.out-of-stock { color: #b91c1c; }

    /* Stat Cards - Compact */
    .stat-card-compact {
        background: #f8fafc;
        border-radius: 8px;
        padding: 10px 14px;
        text-align: center;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
        height: 100%;
    }
    .stat-card-compact:hover {
        background: #f1f5f9;
    }
    .stat-card-compact .stat-number {
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .stat-card-compact .stat-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        margin-top: 2px;
        font-weight: 600;
    }
    .stat-card-compact .stat-icon {
        font-size: 18px;
        opacity: 0.2;
        margin-bottom: 2px;
    }

    /* Scrollable Tables */
    .table-scroll {
        max-height: 280px;
        overflow-y: auto;
    }
    .table-scroll::-webkit-scrollbar {
        width: 4px;
        height: 4px;
    }
    .table-scroll::-webkit-scrollbar-thumb {
        background: #d1d5db;
        border-radius: 4px;
    }
    .table-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    /* Tables - Compact */
    .table-compact {
        font-size: 12px;
        margin-bottom: 0;
    }
    .table-compact thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 6px 10px;
        border-bottom: 2px solid #e9ecef;
        position: sticky;
        top: 0;
        z-index: 10;
        white-space: nowrap;
    }
    .table-compact tbody td {
        padding: 5px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-compact tbody tr:hover {
        background: #f8fafc;
    }
    .table-compact .transaction-no {
        font-weight: 600;
        font-size: 12px;
        color: #1e293b;
    }
    .table-compact .qty-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 1px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
    }
    .table-compact .price-amount {
        font-weight: 600;
        color: #1e293b;
    }
    .table-compact .date-text {
        font-size: 11px;
        color: #94a3b8;
        white-space: nowrap;
    }
    .table-compact .product-name {
        font-weight: 500;
        color: #1e293b;
        font-size: 12px;
    }
    .table-compact .supplier-name {
        font-size: 11px;
        color: #64748b;
    }
    .table-compact .cashier-name {
        font-size: 11px;
        color: #64748b;
    }

    .profit-badge {
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
    }
    .profit-badge.positive {
        background: #dcfce7;
        color: #15803d;
    }
    .profit-badge.negative {
        background: #fee2e2;
        color: #b91c1c;
    }
    .profit-badge.zero {
        background: #f1f5f9;
        color: #64748b;
    }

    .product-image-display {
        width: 100%;
        max-height: 200px;
        object-fit: contain;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e9ecef;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .top-actions {
            gap: 4px;
        }
        .top-actions .btn {
            font-size: 12px;
            padding: 4px 10px;
        }
        .top-actions .btn i {
            margin-right: 2px;
        }
        .product-header {
            padding: 16px 20px;
        }
        .product-header .product-avatar {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }
        .product-header .product-name {
            font-size: 18px;
        }
        .product-header .stat-badge {
            padding: 4px 10px;
            min-width: 50px;
        }
        .product-header .stat-badge .number {
            font-size: 14px;
        }
        .info-row {
            flex-direction: column;
            padding: 4px 0;
        }
        .info-row .label {
            width: 100%;
            font-size: 11px;
        }
        .info-row .value {
            font-size: 13px;
        }
        .stat-card-compact .stat-number {
            font-size: 17px;
        }
        .table-compact {
            font-size: 11px;
        }
        .table-compact thead th,
        .table-compact tbody td {
            padding: 4px 6px;
        }
        .table-scroll {
            max-height: 200px;
        }
        .product-image-display {
            max-height: 150px;
        }
    }
    @media (max-width: 576px) {
        .top-actions {
            gap: 3px;
        }
        .top-actions .btn {
            font-size: 11px;
            padding: 3px 8px;
        }
        .top-actions .btn i {
            font-size: 12px;
        }
        .product-header .stat-badge {
            min-width: 40px;
            padding: 3px 8px;
        }
        .product-header .stat-badge .number {
            font-size: 12px;
        }
        .product-header .stat-badge .label {
            font-size: 8px;
        }
        .table-compact .hide-mobile {
            display: none;
        }
        .product-image-display {
            max-height: 120px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Top Action Buttons -->
        <div class="top-actions">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
            <a href="edit.php?id=<?php echo $product['product_id']; ?>" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="toggle_status.php?id=<?php echo $product['product_id']; ?>" 
               class="btn <?php echo $product['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                <i class="bi <?php echo $product['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i>
                <?php echo $product['is_active'] ? 'Deactivate' : 'Activate'; ?>
            </a>
            <?php if ($can_delete): ?>
                <a href="delete.php?id=<?php echo $product['product_id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete this?')">
                    <i class="bi bi-trash3"></i> Delete
                </a>
            <?php else: ?>
                <span class="btn btn-secondary btn-delete-disabled" 
                      title="Cannot delete - has purchase or sale history">
                    <i class="bi bi-lock"></i> Delete
                </span>
            <?php endif; ?>
        </div>

        <!-- Product Header -->
        <div class="product-header">
            <div class="row align-items-center g-3">
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="product-avatar">
                            <?php if ($product['image']): ?>
                                <img src="/family-store/<?php echo $product['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <i class="bi bi-box"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-sku">
                                <span>SKU: <?php echo htmlspecialchars($product['sku']); ?></span>
                                <?php if ($product['category_name']): ?>
                                    <span class="ms-2 opacity-50">|</span>
                                    <span class="ms-2"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <div class="stat-badge">
                            <div class="number"><?php echo $product['quantity']; ?></div>
                            <div class="label">Stock</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $currency; ?> <?php echo number_format($product['selling_price'], 0); ?></div>
                            <div class="label">Price</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $currency; ?> <?php echo number_format($product['cost_price'], 0); ?></div>
                            <div class="label">Cost</div>
                        </div>
                        <span class="status-badge-large <?php echo $product['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php if ($product['is_active']): ?>
                                <i class="bi bi-check-circle me-1"></i> Active
                            <?php else: ?>
                                <i class="bi bi-x-circle me-1"></i> Inactive
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="row g-3">
            <!-- Left Column: Info & Stats -->
            <div class="col-lg-4">
                <!-- Product Image -->
                <?php if ($product['image']): ?>
                    <div class="info-card">
                        <div class="info-title">
                            <i class="bi bi-image"></i> Product Image
                        </div>
                        <img src="/family-store/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="product-image-display">
                    </div>
                <?php endif; ?>

                <!-- Product Information -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-info-circle"></i> Information
                    </div>
                    <div class="info-row">
                        <span class="label">Name</span>
                        <span class="value"><?php echo htmlspecialchars($product['name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">SKU</span>
                        <span class="value">
                            <span style="background:#f1f5f9; padding:2px 10px; border-radius:10px; font-size:12px;">
                                <?php echo htmlspecialchars($product['sku']); ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Category</span>
                        <span class="value"><?php echo htmlspecialchars($product['category_name']) ?: '<span class="text-muted">—</span>'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Supplier</span>
                        <span class="value"><?php echo htmlspecialchars($product['supplier_name']) ?: '<span class="text-muted">—</span>'; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Cost Price</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($product['cost_price'], 0); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Selling Price</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($product['selling_price'], 0); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Profit Margin</span>
                        <span class="value">
                            <?php 
                            $profit = $product['selling_price'] - $product['cost_price'];
                            $margin = $product['cost_price'] > 0 ? ($profit / $product['cost_price']) * 100 : 0;
                            ?>
                            <span class="profit-badge <?php echo $profit > 0 ? 'positive' : ($profit < 0 ? 'negative' : 'zero'); ?>">
                                <?php echo $currency; ?> <?php echo number_format($profit, 0); ?> (<?php echo number_format($margin, 1); ?>%)
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Stock Level</span>
                        <span class="value">
                            <?php if ($product['quantity'] <= 0): ?>
                                <span class="stock-indicator out-of-stock">
                                    <i class="bi bi-x-circle me-1"></i> <?php echo $product['quantity']; ?> (Out of Stock)
                                </span>
                            <?php elseif ($product['quantity'] <= $product['min_quantity']): ?>
                                <span class="stock-indicator low-stock">
                                    <i class="bi bi-exclamation-triangle me-1"></i> <?php echo $product['quantity']; ?> (Low Stock)
                                </span>
                            <?php else: ?>
                                <span class="stock-indicator in-stock">
                                    <i class="bi bi-check-circle me-1"></i> <?php echo $product['quantity']; ?> (In Stock)
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Min / Max Stock</span>
                        <span class="value"><?php echo $product['min_quantity']; ?> / <?php echo $product['max_quantity']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Expiry Date</span>
                        <span class="value">
                            <?php if ($product['expiry_date']): ?>
                                <?php 
                                $days_until = (strtotime($product['expiry_date']) - time()) / (60 * 60 * 24);
                                if ($days_until < 0): ?>
                                    <span class="text-danger">
                                        <i class="bi bi-exclamation-circle me-1"></i>
                                        Expired on <?php echo date('M d, Y', strtotime($product['expiry_date'])); ?>
                                    </span>
                                <?php elseif ($days_until < 30): ?>
                                    <span class="text-warning">
                                        <i class="bi bi-clock me-1"></i>
                                        <?php echo date('M d, Y', strtotime($product['expiry_date'])); ?>
                                        (<?php echo floor($days_until); ?> days left)
                                    </span>
                                <?php else: ?>
                                    <?php echo date('M d, Y', strtotime($product['expiry_date'])); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Created</span>
                        <span class="value" style="font-size:12px; color:#94a3b8;">
                            <?php echo date('M d, Y H:i', strtotime($product['created_at'])); ?>
                        </span>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-graph-up"></i> Statistics
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="stat-card-compact">
                                <div class="stat-icon"><i class="bi bi-arrow-down-circle"></i></div>
                                <div class="stat-number"><?php echo count($purchase_history); ?></div>
                                <div class="stat-label">Purchases</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card-compact">
                                <div class="stat-icon"><i class="bi bi-arrow-up-circle"></i></div>
                                <div class="stat-number"><?php echo count($sale_history); ?></div>
                                <div class="stat-label">Sales</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top" style="border-color:#f1f5f9;">
                        <div class="row g-2">
                            <div class="col-6">
                                <small class="text-muted" style="font-size:11px;">
                                    <i class="bi bi-arrow-down me-1"></i>
                                    Total Purchased: 
                                    <?php 
                                    $total_purchased = array_sum(array_column($purchase_history, 'quantity'));
                                    echo $total_purchased;
                                    ?>
                                </small>
                            </div>
                            <div class="col-6 text-end">
                                <small class="text-muted" style="font-size:11px;">
                                    <i class="bi bi-arrow-up me-1"></i>
                                    Total Sold: 
                                    <?php 
                                    $total_sold = array_sum(array_column($sale_history, 'quantity'));
                                    echo $total_sold;
                                    ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Purchase & Sale History -->
            <div class="col-lg-8">
                <!-- Purchase History -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-arrow-down-circle"></i> Purchase History
                        <span class="badge-count"><?php echo count($purchase_history); ?> records</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Order No.</th>
                                    <th class="hide-mobile">Supplier</th>
                                    <th class="text-center" style="min-width:50px;">Qty</th>
                                    <th class="text-end">Cost</th>
                                    <th class="text-end hide-mobile">Total</th>
                                    <th class="hide-mobile" style="min-width:80px;">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($purchase_history)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">
                                            <i class="bi bi-inbox d-block mb-1"></i>
                                            No purchase history
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($purchase_history as $purchase): ?>
                                        <tr>
                                            <td>
                                                <span class="transaction-no"><?php echo htmlspecialchars($purchase['purchase_no']); ?></span>
                                            </td>
                                            <td class="hide-mobile supplier-name">
                                                <?php echo htmlspecialchars($purchase['supplier_name']); ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="qty-badge"><?php echo $purchase['quantity']; ?></span>
                                            </td>
                                            <td class="text-end price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($purchase['cost_price'], 0); ?>
                                            </td>
                                            <td class="text-end hide-mobile price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($purchase['total'], 0); ?>
                                            </td>
                                            <td class="hide-mobile date-text">
                                                <?php echo date('M d, Y', strtotime($purchase['purchase_date'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sale History -->
                <div class="info-card" style="margin-bottom:0;">
                    <div class="info-title">
                        <i class="bi bi-arrow-up-circle"></i> Sale History
                        <span class="badge-count"><?php echo count($sale_history); ?> records</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Sale No.</th>
                                    <th class="hide-mobile">Cashier</th>
                                    <th class="text-center" style="min-width:50px;">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end hide-mobile">Total</th>
                                    <th class="hide-mobile" style="min-width:80px;">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sale_history)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">
                                            <i class="bi bi-inbox d-block mb-1"></i>
                                            No sale history
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sale_history as $sale): ?>
                                        <tr>
                                            <td>
                                                <span class="transaction-no"><?php echo htmlspecialchars($sale['sale_no']); ?></span>
                                            </td>
                                            <td class="hide-mobile cashier-name">
                                                <?php echo htmlspecialchars($sale['cashier']); ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="qty-badge"><?php echo $sale['quantity']; ?></span>
                                            </td>
                                            <td class="text-end price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($sale['price'], 0); ?>
                                            </td>
                                            <td class="text-end hide-mobile price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($sale['total'], 0); ?>
                                            </td>
                                            <td class="hide-mobile date-text">
                                                <?php echo date('M d, Y', strtotime($sale['sale_date'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>