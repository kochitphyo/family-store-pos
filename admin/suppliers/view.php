=<?php
// admin/suppliers/view.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

$supplier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($supplier_id <= 0) {
    $_SESSION['error'] = 'Invalid supplier ID';
    header('Location: index.php');
    exit();
}

$supplier = getSupplier($conn, $supplier_id);
if (!$supplier) {
    $_SESSION['error'] = 'Supplier not found';
    header('Location: index.php');
    exit();
}

// Get supplier stats
$stats = getSupplierStats($conn, $supplier_id);

// Get products where this is preferred supplier
$preferred_products = getProductsBySupplier($conn, $supplier_id);

// Get products purchased from this supplier
$purchased_products = getProductsPurchasedFromSupplier($conn, $supplier_id);

// Get purchase history
$purchase_history = getSupplierPurchaseHistory($conn, $supplier_id);

// Check if supplier can be deleted
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM purchases WHERE supplier_id = ?");
$stmt->execute([$supplier_id]);
$has_purchases = $stmt->fetch()['count'] > 0;

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE preferred_supplier_id = ?");
$stmt->execute([$supplier_id]);
$has_products = $stmt->fetch()['count'] > 0;

$can_delete = !$has_purchases && !$has_products;

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       SUPPLIER VIEW - MODERN DESIGN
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
    .supplier-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 16px;
        padding: 24px 30px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .supplier-header::before {
        content: '';
        position: absolute;
        right: -80px;
        top: -80px;
        width: 300px;
        height: 300px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }
    .supplier-header .supplier-avatar {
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
    .supplier-header .supplier-name {
        font-size: 22px;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }
    .supplier-header .supplier-contact {
        font-size: 14px;
        opacity: 0.8;
        position: relative;
        z-index: 1;
    }
    .supplier-header .supplier-contact a {
        color: #fff;
        opacity: 0.8;
        text-decoration: none;
    }
    .supplier-header .supplier-contact a:hover {
        opacity: 1;
        text-decoration: underline;
    }
    .supplier-header .status-badge-large {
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
    .supplier-header .status-badge-large.active {
        background: rgba(34,197,94,0.2);
        border-color: rgba(34,197,94,0.3);
        color: #4ade80;
    }
    .supplier-header .status-badge-large.inactive {
        background: rgba(148,163,184,0.2);
        border-color: rgba(148,163,184,0.3);
        color: #94a3b8;
    }
    .supplier-header .stat-badge {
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
    .supplier-header .stat-badge .number {
        font-size: 16px;
        font-weight: 700;
    }
    .supplier-header .stat-badge .label {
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
    .table-compact .product-name {
        font-weight: 500;
        color: #1e293b;
        font-size: 12px;
    }
    .table-compact .sku-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 1px 8px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 500;
    }
    .table-compact .price-amount {
        font-weight: 600;
        color: #1e293b;
    }
    .table-compact .purchase-count {
        background: #eef2ff;
        color: #4f46e5;
        padding: 1px 8px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 600;
    }

    /* Status Badge in Tables */
    .status-badge-sm {
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .status-badge-sm.completed {
        background: #dcfce7;
        color: #15803d;
    }
    .status-badge-sm.pending {
        background: #fef3c7;
        color: #92400e;
    }
    .status-badge-sm.cancelled {
        background: #fee2e2;
        color: #dc2626;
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
        .supplier-header {
            padding: 16px 20px;
        }
        .supplier-header .supplier-avatar {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }
        .supplier-header .supplier-name {
            font-size: 18px;
        }
        .supplier-header .stat-badge {
            padding: 4px 10px;
            min-width: 50px;
        }
        .supplier-header .stat-badge .number {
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
        .supplier-header .stat-badge {
            min-width: 40px;
            padding: 3px 8px;
        }
        .supplier-header .stat-badge .number {
            font-size: 12px;
        }
        .supplier-header .stat-badge .label {
            font-size: 8px;
        }
        .table-compact .hide-mobile {
            display: none;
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
            <a href="edit.php?id=<?php echo $supplier['supplier_id']; ?>" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="toggle_status.php?id=<?php echo $supplier['supplier_id']; ?>" 
               class="btn <?php echo $supplier['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                <i class="bi <?php echo $supplier['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i>
                <?php echo $supplier['is_active'] ? 'Deactivate' : 'Activate'; ?>
            </a>
            <?php if ($can_delete): ?>
                <a href="delete.php?id=<?php echo $supplier['supplier_id']; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete this?')">
                    <i class="bi bi-trash3"></i> Delete
                </a>
            <?php else: ?>
                <span class="btn btn-secondary btn-delete-disabled" 
                      title="Cannot delete - has purchase history or products assigned">
                    <i class="bi bi-lock"></i> Delete
                </span>
            <?php endif; ?>
        </div>

        <!-- Supplier Header -->
        <div class="supplier-header">
            <div class="row align-items-center g-3">
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="supplier-avatar">
                            <i class="bi bi-building"></i>
                        </div>
                        <div>
                            <div class="supplier-name"><?php echo htmlspecialchars($supplier['name']); ?></div>
                            <div class="supplier-contact">
                                <?php if ($supplier['phone']): ?>
                                    <i class="bi bi-telephone me-1"></i>
                                    <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>">
                                        <?php echo htmlspecialchars($supplier['phone']); ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ($supplier['phone'] && $supplier['email']): ?>
                                    <span class="mx-2 opacity-25">|</span>
                                <?php endif; ?>
                                <?php if ($supplier['email']): ?>
                                    <i class="bi bi-envelope me-1"></i>
                                    <a href="mailto:<?php echo htmlspecialchars($supplier['email']); ?>">
                                        <?php echo htmlspecialchars($supplier['email']); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <div class="stat-badge">
                            <div class="number"><?php echo $stats['total_purchases'] ?? 0; ?></div>
                            <div class="label">Purchases</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $currency; ?> <?php echo number_format($stats['total_spent'] ?? 0, 0); ?></div>
                            <div class="label">Spent</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo number_format($stats['total_items_purchased'] ?? 0); ?></div>
                            <div class="label">Items</div>
                        </div>
                        <span class="status-badge-large <?php echo $supplier['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php if ($supplier['is_active']): ?>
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
                <!-- Supplier Information -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-info-circle"></i> Information
                    </div>
                    <div class="info-row">
                        <span class="label">Name</span>
                        <span class="value"><?php echo htmlspecialchars($supplier['name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Contact Person</span>
                        <span class="value">
                            <?php echo htmlspecialchars($supplier['contact_person']) ?: '<span class="text-muted">—</span>'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Phone</span>
                        <span class="value">
                            <?php if ($supplier['phone']): ?>
                                <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>">
                                    <?php echo htmlspecialchars($supplier['phone']); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Email</span>
                        <span class="value">
                            <?php if ($supplier['email']): ?>
                                <a href="mailto:<?php echo htmlspecialchars($supplier['email']); ?>">
                                    <?php echo htmlspecialchars($supplier['email']); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Address</span>
                        <span class="value" style="font-weight:400;">
                            <?php echo nl2br(htmlspecialchars($supplier['address'])) ?: '<span class="text-muted">—</span>'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Member Since</span>
                        <span class="value"><?php echo date('M d, Y', strtotime($supplier['created_at'])); ?></span>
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
                                <div class="stat-icon"><i class="bi bi-receipt"></i></div>
                                <div class="stat-number"><?php echo $stats['total_purchases'] ?? 0; ?></div>
                                <div class="stat-label">Total Purchases</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card-compact">
                                <div class="stat-icon"><i class="bi bi-box"></i></div>
                                <div class="stat-number"><?php echo number_format($stats['total_items_purchased'] ?? 0); ?></div>
                                <div class="stat-label">Items Purchased</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card-compact">
                                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                                <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($stats['total_spent'] ?? 0, 0); ?></div>
                                <div class="stat-label">Total Spent</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card-compact">
                                <div class="stat-icon"><i class="bi bi-currency-exchange"></i></div>
                                <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($stats['avg_cost_price'] ?? 0, 0); ?></div>
                                <div class="stat-label">Avg Cost</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top" style="border-color:#f1f5f9;">
                        <div class="row g-2">
                            <div class="col-6">
                                <small class="text-muted" style="font-size:11px;">
                                    <i class="bi bi-calendar me-1"></i>
                                    First: <?php echo $stats['first_purchase_date'] ? date('M d, Y', strtotime($stats['first_purchase_date'])) : '—'; ?>
                                </small>
                            </div>
                            <div class="col-6 text-end">
                                <small class="text-muted" style="font-size:11px;">
                                    <i class="bi bi-clock me-1"></i>
                                    Last: <?php echo $stats['last_purchase_date'] ? date('M d, Y', strtotime($stats['last_purchase_date'])) : '—'; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Products & Purchases -->
            <div class="col-lg-8">
                <!-- Preferred Products -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-star"></i> Preferred Products
                        <span class="badge-count"><?php echo count($preferred_products); ?> products</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th class="text-end hide-mobile">Price</th>
                                    <th class="text-end hide-mobile">Stock</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($preferred_products)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            <i class="bi bi-inbox d-block mb-1"></i>
                                            No preferred products from this supplier
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($preferred_products as $product): ?>
                                        <tr>
                                            <td class="product-name"><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><span class="sku-badge"><?php echo htmlspecialchars($product['sku']); ?></span></td>
                                            <td class="text-end hide-mobile price-amount"><?php echo $currency; ?> <?php echo number_format($product['selling_price'], 0); ?></td>
                                            <td class="text-end hide-mobile">
                                                <?php if ($product['quantity'] <= 0): ?>
                                                    <span class="text-danger fw-bold"><?php echo $product['quantity']; ?></span>
                                                <?php elseif ($product['quantity'] <= $product['min_quantity']): ?>
                                                    <span class="text-warning fw-bold"><?php echo $product['quantity']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-success fw-bold"><?php echo $product['quantity']; ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($product['is_active'] == 1): ?>
                                                    <span class="badge bg-success" style="font-size:10px;">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary" style="font-size:10px;">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Purchased Products -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-clock-history"></i> Purchased Products
                        <span class="badge-count"><?php echo count($purchased_products); ?> products</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th class="text-end hide-mobile">Price</th>
                                    <th class="text-center">Purchases</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($purchased_products)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">
                                            <i class="bi bi-inbox d-block mb-1"></i>
                                            No products purchased from this supplier yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($purchased_products as $product): ?>
                                        <tr>
                                            <td class="product-name"><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><span class="sku-badge"><?php echo htmlspecialchars($product['sku']); ?></span></td>
                                            <td class="text-end hide-mobile price-amount"><?php echo $currency; ?> <?php echo number_format($product['selling_price'], 0); ?></td>
                                            <td class="text-center">
                                                <span class="purchase-count"><?php echo $product['times_purchased']; ?>x</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Purchase History -->
                <div class="info-card" style="margin-bottom:0;">
                    <div class="info-title">
                        <i class="bi bi-receipt"></i> Purchase History
                        <span class="badge-count"><?php echo count($purchase_history); ?> orders</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Order No.</th>
                                    <th class="hide-mobile">Date</th>
                                    <th class="text-center">Items</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center hide-mobile">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($purchase_history)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            <i class="bi bi-inbox d-block mb-1"></i>
                                            No purchase history from this supplier
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($purchase_history as $purchase): ?>
                                        <tr>
                                            <td>
                                                <span style="font-weight:600; font-size:12px;">
                                                    <?php echo htmlspecialchars($purchase['purchase_no']); ?>
                                                </span>
                                            </td>
                                            <td class="hide-mobile" style="font-size:11px; color:#94a3b8;">
                                                <?php echo date('M d, Y', strtotime($purchase['purchase_date'])); ?>
                                            </td>
                                            <td class="text-center"><?php echo $purchase['item_count']; ?></td>
                                            <td class="text-end price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($purchase['grand_total'], 0); ?>
                                            </td>
                                            <td class="text-center hide-mobile">
                                                <span class="status-badge-sm <?php echo $purchase['status']; ?>">
                                                    <?php echo ucfirst($purchase['status']); ?>
                                                </span>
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