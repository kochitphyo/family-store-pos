<?php
// admin/purchases/details.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$purchase_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($purchase_id <= 0) {
    $_SESSION['error'] = 'Invalid purchase ID';
    header('Location: index.php');
    exit();
}

$purchase = getPurchase($conn, $purchase_id);
if (!$purchase) {
    $_SESSION['error'] = 'Purchase not found';
    header('Location: index.php');
    exit();
}

$items = getPurchaseItems($conn, $purchase_id);
$currency = getSetting($conn, 'currency') ?? 'Ks';

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PURCHASE DETAILS - MODERN DESIGN
       ============================================ */
    
    /* Header */
    .purchase-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 16px;
        padding: 20px 28px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .purchase-header::before {
        content: '';
        position: absolute;
        right: -80px;
        top: -80px;
        width: 300px;
        height: 300px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }
    .purchase-header .purchase-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        background: rgba(255,255,255,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        border: 2px solid rgba(255,255,255,0.1);
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .purchase-header .purchase-number {
        font-size: 20px;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }
    .purchase-header .purchase-meta {
        font-size: 13px;
        opacity: 0.8;
        position: relative;
        z-index: 1;
    }
    .purchase-header .purchase-meta a {
        color: #fff;
        opacity: 0.8;
        text-decoration: none;
    }
    .purchase-header .purchase-meta a:hover {
        opacity: 1;
        text-decoration: underline;
    }
    .purchase-header .status-badge-large {
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        backdrop-filter: blur(4px);
        border: 1px solid rgba(255,255,255,0.06);
        position: relative;
        z-index: 1;
    }
    .purchase-header .status-badge-large.completed {
        background: rgba(34,197,94,0.2);
        border-color: rgba(34,197,94,0.3);
        color: #4ade80;
    }
    .purchase-header .status-badge-large.pending {
        background: rgba(245,158,11,0.2);
        border-color: rgba(245,158,11,0.3);
        color: #fbbf24;
    }
    .purchase-header .status-badge-large.cancelled {
        background: rgba(239,68,68,0.2);
        border-color: rgba(239,68,68,0.3);
        color: #f87171;
    }
    .purchase-header .stat-badge {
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
    .purchase-header .stat-badge .number {
        font-size: 16px;
        font-weight: 700;
    }
    .purchase-header .stat-badge .label {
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
    .info-row .value .notes-text {
        font-weight: 400;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    /* Summary Rows */
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 4px 0;
        font-size: 14px;
    }
    .summary-row .label {
        color: #64748b;
    }
    .summary-row .value {
        font-weight: 500;
        color: #1e293b;
    }
    .summary-row.discount .value {
        color: #dc2626;
    }
    .summary-row.grand-total {
        border-top: 2px solid #e9ecef;
        padding-top: 8px;
        margin-top: 4px;
    }
    .summary-row.grand-total .label {
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
    }
    .summary-row.grand-total .value {
        font-weight: 700;
        font-size: 18px;
        color: #4f46e5;
    }

    /* Items Table */
    .items-table {
        font-size: 13px;
    }
    .items-table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 10px 12px;
        border-bottom: 2px solid #e9ecef;
    }
    .items-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .items-table tbody tr:hover {
        background: #f8fafc;
    }
    .items-table .product-name {
        font-weight: 500;
        color: #1e293b;
    }
    .items-table .sku-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 500;
    }
    .items-table .qty-badge {
        background: #eef2ff;
        color: #4f46e5;
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .items-table .price-amount {
        font-weight: 600;
        color: #1e293b;
    }
    .items-table .total-amount {
        font-weight: 700;
        color: #1e293b;
        font-size: 14px;
    }

    /* Action Buttons */
    .action-btn-group {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .action-btn-group .btn {
        border-radius: 8px;
        padding: 6px 16px;
        font-weight: 500;
        font-size: 13px;
    }
    .action-btn-group .btn i {
        margin-right: 4px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .purchase-header {
            padding: 16px 20px;
        }
        .purchase-header .purchase-icon {
            width: 44px;
            height: 44px;
            font-size: 18px;
        }
        .purchase-header .purchase-number {
            font-size: 17px;
        }
        .purchase-header .stat-badge {
            padding: 4px 10px;
            min-width: 50px;
        }
        .purchase-header .stat-badge .number {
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
        .items-table {
            font-size: 12px;
        }
        .items-table thead th,
        .items-table tbody td {
            padding: 6px 8px;
        }
        .action-btn-group .btn {
            font-size: 12px;
            padding: 4px 12px;
        }
        .summary-row.grand-total .value {
            font-size: 16px;
        }
    }
    @media (max-width: 576px) {
        .purchase-header .stat-badge {
            min-width: 40px;
            padding: 3px 8px;
        }
        .purchase-header .stat-badge .number {
            font-size: 12px;
        }
        .purchase-header .stat-badge .label {
            font-size: 8px;
        }
        .items-table .hide-mobile {
            display: none;
        }
        .summary-row {
            font-size: 13px;
        }
        .summary-row.grand-total .value {
            font-size: 15px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Back Button -->
        <div class="mb-3">
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Purchases
            </a>
            <a href="#" class="btn btn-outline-primary btn-sm ms-2" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print
            </a>
        </div>

        <!-- Purchase Header -->
        <div class="purchase-header">
            <div class="row align-items-center g-3">
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="purchase-icon">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <div>
                            <div class="purchase-number"><?php echo htmlspecialchars($purchase['purchase_no']); ?></div>
                            <div class="purchase-meta">
                                <i class="bi bi-building me-1"></i>
                                <a href="/family-store/admin/suppliers/view.php?id=<?php echo $purchase['supplier_id']; ?>">
                                    <?php echo htmlspecialchars($purchase['supplier_name']); ?>
                                </a>
                                <span class="mx-2 opacity-50">|</span>
                                <i class="bi bi-person me-1"></i>
                                <?php echo htmlspecialchars($purchase['created_by']); ?>
                                <span class="mx-2 opacity-50">|</span>
                                <i class="bi bi-calendar me-1"></i>
                                <?php echo date('M d, Y H:i', strtotime($purchase['purchase_date'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <div class="stat-badge">
                            <div class="number"><?php echo count($items); ?></div>
                            <div class="label">Items</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $currency; ?> <?php echo number_format($purchase['grand_total'], 0); ?></div>
                            <div class="label">Total</div>
                        </div>
                        <span class="status-badge-large <?php echo $purchase['status']; ?>">
                            <?php if ($purchase['status'] == 'completed'): ?>
                                <i class="bi bi-check-circle me-1"></i> Completed
                            <?php elseif ($purchase['status'] == 'pending'): ?>
                                <i class="bi bi-clock me-1"></i> Pending
                            <?php else: ?>
                                <i class="bi bi-x-circle me-1"></i> Cancelled
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="row g-3">
            <!-- Left Column: Order Information & Summary -->
            <div class="col-lg-4">
                <!-- Order Information -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-info-circle"></i> Order Information
                    </div>
                    <div class="info-row">
                        <span class="label">Purchase No.</span>
                        <span class="value"><?php echo htmlspecialchars($purchase['purchase_no']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Supplier</span>
                        <span class="value">
                            <a href="/family-store/admin/suppliers/view.php?id=<?php echo $purchase['supplier_id']; ?>" 
                               class="text-decoration-none">
                                <?php echo htmlspecialchars($purchase['supplier_name']); ?>
                            </a>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Created By</span>
                        <span class="value"><?php echo htmlspecialchars($purchase['created_by']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Date</span>
                        <span class="value"><?php echo date('M d, Y H:i', strtotime($purchase['purchase_date'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Status</span>
                        <span class="value">
                            <?php if ($purchase['status'] == 'completed'): ?>
                                <span class="badge bg-success">Completed</span>
                            <?php elseif ($purchase['status'] == 'pending'): ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Cancelled</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if ($purchase['notes']): ?>
                        <div class="info-row" style="border-bottom:none;">
                            <span class="label">Notes</span>
                            <span class="value">
                                <span class="notes-text"><?php echo nl2br(htmlspecialchars($purchase['notes'])); ?></span>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Order Summary -->
                <div class="info-card" style="margin-bottom:0;">
                    <div class="info-title">
                        <i class="bi bi-calculator"></i> Order Summary
                    </div>
                    <div class="summary-row">
                        <span class="label">Subtotal</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($purchase['subtotal'], 0); ?></span>
                    </div>
                    <?php if ($purchase['discount'] > 0): ?>
                        <div class="summary-row discount">
                            <span class="label">Discount</span>
                            <span class="value">-<?php echo $currency; ?> <?php echo number_format($purchase['discount'], 0); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($purchase['tax'] > 0): ?>
                        <div class="summary-row">
                            <span class="label">Tax</span>
                            <span class="value"><?php echo $currency; ?> <?php echo number_format($purchase['tax'], 0); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($purchase['shipping_cost'] > 0): ?>
                        <div class="summary-row">
                            <span class="label">Shipping</span>
                            <span class="value"><?php echo $currency; ?> <?php echo number_format($purchase['shipping_cost'], 0); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row grand-total">
                        <span class="label">Grand Total</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($purchase['grand_total'], 0); ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Items -->
            <div class="col-lg-8">
                <div class="info-card" style="margin-bottom:0;">
                    <div class="info-title">
                        <i class="bi bi-box"></i> Items
                        <span class="badge bg-secondary ms-2" style="font-size:11px; padding:2px 10px;">
                            <?php echo count($items); ?> items
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover items-table mb-0">
                            <thead>
                                <tr>
                                    <th style="min-width:140px;">Product</th>
                                    <th class="hide-mobile">SKU</th>
                                    <th class="text-center" style="min-width:60px;">Qty</th>
                                    <th class="text-end" style="min-width:80px;">Cost</th>
                                    <th class="text-end" style="min-width:100px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                            No items in this purchase order
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td>
                                                <span class="product-name"><?php echo htmlspecialchars($item['name']); ?></span>
                                            </td>
                                            <td class="hide-mobile">
                                                <span class="sku-badge"><?php echo htmlspecialchars($item['sku']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="qty-badge"><?php echo $item['quantity']; ?></span>
                                            </td>
                                            <td class="text-end price-amount">
                                                <?php echo $currency; ?> <?php echo number_format($item['cost_price'], 0); ?>
                                            </td>
                                            <td class="text-end total-amount">
                                                <?php echo $currency; ?> <?php echo number_format($item['total'], 0); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($items)): ?>
                                <tfoot>
                                    <tr style="border-top:2px solid #e9ecef;">
                                        <td colspan="4" class="text-end fw-bold">Total</td>
                                        <td class="text-end fw-bold" style="color:#4f46e5; font-size:15px;">
                                            <?php echo $currency; ?> <?php echo number_format(array_sum(array_column($items, 'total')), 0); ?>
                                        </td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>