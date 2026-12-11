<?php
// staff/sale_details.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

$currency = getSetting($conn, 'currency') ?? 'Ks';
$store_name = getSetting($conn, 'store_name') ?? 'Family Store';
$store_phone = getSetting($conn, 'store_phone') ?? '';
$store_address = getSetting($conn, 'store_address') ?? '';

$sale_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($sale_id <= 0) {
    $_SESSION['error'] = 'Invalid sale ID';
    header('Location: sales_history.php');
    exit();
}

// Get sale details
$sale = getSaleDetails($conn, $sale_id);
if (!$sale) {
    $_SESSION['error'] = 'Sale not found';
    header('Location: sales_history.php');
    exit();
}

// Get sale items
$items = getSaleItemsDetails($conn, $sale_id);

// Check if user has permission to view this sale
if (!isAdmin() && $sale['user_id'] != $_SESSION['user_id']) {
    $_SESSION['error'] = 'You do not have permission to view this sale';
    header('Location: sales_history.php');
    exit();
}

// Check if print mode
$print_mode = isset($_GET['print']) && $_GET['print'] == 1;

// If print mode, use simplified layout
if ($print_mode) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Receipt - <?php echo $sale['sale_no']; ?></title>
        <style>
            body { 
                font-family: 'Courier New', monospace; 
                padding: 20px; 
                max-width: 350px; 
                margin: 0 auto; 
                background: #fff;
            }
            .receipt { 
                font-size: 13px; 
                line-height: 1.5; 
            }
            .receipt .header { 
                text-align: center; 
                border-bottom: 1px dashed #000; 
                padding-bottom: 10px; 
                margin-bottom: 10px;
            }
            .receipt .header h5 { 
                margin: 0 0 5px 0; 
                text-transform: uppercase; 
                font-size: 16px;
            }
            .receipt .header small {
                display: block;
                font-size: 11px;
                color: #555;
            }
            .receipt .divider { 
                border-top: 1px dashed #000; 
                margin: 10px 0; 
            }
            .receipt .footer { 
                text-align: center; 
                border-top: 1px dashed #000; 
                padding-top: 10px; 
                margin-top: 10px; 
            }
            .receipt .footer strong {
                font-size: 14px;
            }
            .receipt table { 
                width: 100%; 
                font-size: 12px;
            }
            .receipt table th {
                border-bottom: 1px solid #ddd;
                padding-bottom: 5px;
                text-align: left;
            }
            .receipt table td { 
                padding: 3px 0; 
            }
            .receipt .summary-row {
                display: flex;
                justify-content: space-between;
                padding: 2px 0;
                font-size: 13px;
            }
            .receipt .summary-total {
                font-weight: 700;
                font-size: 14px;
                border-top: 1px dashed #000;
                padding-top: 5px;
                margin-top: 5px;
            }
            .text-end { 
                text-align: right; 
            }
            .text-center { 
                text-align: center; 
            }
            .text-left {
                text-align: left;
            }
            @media print {
                body { padding: 10px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
    <div class="receipt">
        <div class="header">
            <h5><?php echo $store_name; ?></h5>
            <small><?php echo $store_address; ?></small>
            <small>Tel: <?php echo $store_phone; ?></small>
            <div style="margin-top: 8px; border-top: 1px dashed #ccc; padding-top: 8px;">
                <small><strong><?php echo htmlspecialchars($sale['sale_no']); ?></strong></small>
                <small><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></small>
                <small>Cashier: <?php echo htmlspecialchars($sale['cashier']); ?></small>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th class="text-left">Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="text-left"><?php echo htmlspecialchars($item['name']); ?></td>
                        <td class="text-center"><?php echo $item['quantity']; ?></td>
                        <td class="text-end"><?php echo $currency; ?> <?php echo number_format($item['total'], 0); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="divider"></div>
        
        <div style="padding:5px 0;">
            <div class="summary-row">
                <span>Subtotal</span>
                <span><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
            </div>
            <div class="summary-row">
                <span>Paid</span>
                <span><?php echo $currency; ?> <?php echo number_format($sale['paid_amount'], 0); ?></span>
            </div>
            <div class="summary-row">
                <span>Change</span>
                <span><?php echo $currency; ?> <?php echo number_format($sale['change_amount'], 0); ?></span>
            </div>
            <div class="summary-row">
                <span>Payment</span>
                <span><?php echo ucfirst($sale['payment_method']); ?></span>
            </div>
            <div class="summary-row summary-total">
                <span>TOTAL</span>
                <span><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
            </div>
        </div>
        
        <div class="divider"></div>
        
        <div class="footer">
            <strong>Thank You!</strong><br>
            <small style="font-size: 10px; color: #666;">Visit us again at <?php echo $store_name; ?></small>
        </div>
    </div>
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
    </body>
    </html>
    <?php
    exit();
}

// If not print mode, show full page with header
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* ============================================
       SALE DETAILS - MODERN DESIGN
       ============================================ */
    
    /* Receipt Card */
    .receipt-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .receipt-card .receipt-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        padding: 16px 20px;
        color: #fff;
        text-align: center;
    }
    .receipt-card .receipt-header h5 {
        font-weight: 700;
        font-size: 18px;
        text-transform: uppercase;
        margin: 0;
        letter-spacing: 1px;
    }
    .receipt-card .receipt-header small {
        font-size: 12px;
        opacity: 0.7;
        display: block;
    }
    .receipt-card .receipt-body {
        padding: 20px;
        font-family: 'Courier New', monospace;
        font-size: 13px;
        line-height: 1.6;
        background: #fafafa;
    }
    .receipt-card .receipt-body .receipt-divider {
        border-top: 1px dashed #dee2e6;
        margin: 8px 0;
    }
    .receipt-card .receipt-body .receipt-footer {
        text-align: center;
        border-top: 2px dashed #dee2e6;
        padding-top: 12px;
        margin-top: 12px;
    }
    .receipt-card .receipt-body .receipt-footer strong {
        font-size: 15px;
    }
    .receipt-card .receipt-body .receipt-footer small {
        font-size: 11px;
        color: #6c757d;
    }
    .receipt-card .receipt-body table {
        width: 100%;
        font-size: 13px;
    }
    .receipt-card .receipt-body table th {
        border-bottom: 1px solid #dee2e6;
        padding-bottom: 4px;
        text-align: left;
        font-weight: 600;
    }
    .receipt-card .receipt-body table td {
        padding: 2px 0;
    }
    .receipt-card .receipt-body .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 2px 0;
    }
    .receipt-card .receipt-body .summary-total {
        font-weight: 700;
        font-size: 15px;
        border-top: 2px solid #000;
        padding-top: 6px;
        margin-top: 4px;
    }
    .receipt-card .receipt-body .points-section {
        border-top: 1px dashed #dee2e6;
        padding-top: 8px;
        margin-top: 8px;
        font-size: 12px;
    }
    .receipt-card .receipt-body .points-section .points-earned {
        color: #059669;
    }
    .receipt-card .receipt-body .points-section .points-redeemed {
        color: #dc2626;
    }

    /* Info Cards */
    .info-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 16px 20px;
        margin-bottom: 16px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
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

    /* Info Rows */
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
    .info-row .value .payment-badge {
        padding: 2px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
    }
    .payment-badge.cash {
        background: #dcfce7;
        color: #15803d;
    }
    .payment-badge.card {
        background: #dbeafe;
        color: #1e40af;
    }
    .payment-badge.mobile {
        background: #fae8ff;
        color: #6b21a8;
    }
    .payment-badge.credit {
        background: #fef3c7;
        color: #92400e;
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
        padding: 8px 12px;
        border-bottom: 2px solid #e9ecef;
    }
    .items-table tbody td {
        padding: 6px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .items-table tbody tr:hover {
        background: #f8fafc;
    }
    .items-table .item-name {
        font-weight: 500;
        color: #1e293b;
    }
    .items-table .item-price {
        color: #475569;
    }
    .items-table .item-total {
        font-weight: 700;
        color: #1e293b;
    }
    .items-table .item-qty {
        font-weight: 600;
        color: #475569;
    }

    /* Scrollable Table */
    .table-scroll {
        max-height: 300px;
        overflow-y: auto;
    }
    .table-scroll::-webkit-scrollbar {
        width: 4px;
    }
    .table-scroll::-webkit-scrollbar-thumb {
        background: #d1d5db;
        border-radius: 4px;
    }
    .table-scroll::-webkit-scrollbar-track {
        background: transparent;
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
        .receipt-card .receipt-body {
            padding: 12px 16px;
            font-size: 12px;
        }
        .receipt-card .receipt-body table {
            font-size: 12px;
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
            padding: 4px 8px;
        }
        .action-btn-group .btn {
            font-size: 12px;
            padding: 5px 12px;
        }
    }
    @media (max-width: 576px) {
        .receipt-card .receipt-header h5 {
            font-size: 15px;
        }
        .receipt-card .receipt-body {
            padding: 10px 12px;
            font-size: 11px;
        }
        .items-table {
            font-size: 11px;
        }
        .items-table thead th,
        .items-table tbody td {
            padding: 3px 6px;
        }
        .table-scroll {
            max-height: 200px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Sale Details</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-receipt me-1"></i> <?php echo htmlspecialchars($sale['sale_no']); ?>
                    <span class="badge bg-secondary ms-2"><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></span>
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="sale_details.php?id=<?php echo $sale_id; ?>&print=1" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Receipt
                </a>
                <a href="sales_history.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row g-3">
            <!-- Left: Receipt -->
            <div class="col-lg-6">
                <div class="receipt-card">
                    <div class="receipt-header">
                        <h5><?php echo $store_name; ?></h5>
                        <small><?php echo $store_address; ?></small>
                        <small>Tel: <?php echo $store_phone; ?></small>
                    </div>
                    <div class="receipt-body">
                        <div style="text-align:center; margin-bottom:10px;">
                            <strong style="font-size:14px;"><?php echo htmlspecialchars($sale['sale_no']); ?></strong>
                            <br>
                            <span style="font-size:11px; color:#6c757d;"><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></span>
                            <br>
                            <span style="font-size:11px; color:#6c757d;">Cashier: <?php echo htmlspecialchars($sale['cashier']); ?></span>
                        </div>
                        
                        <div class="receipt-divider"></div>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align:left;">Item</th>
                                    <th style="text-align:center;">Qty</th>
                                    <th style="text-align:right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td style="text-align:left;"><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td style="text-align:center;"><?php echo $item['quantity']; ?></td>
                                        <td style="text-align:right;"><?php echo $currency; ?> <?php echo number_format($item['total'], 0); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <div class="receipt-divider"></div>
                        
                        <div style="padding:4px 0;">
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
                            </div>
                            <?php if ($sale['discount_amount'] > 0): ?>
                            <div class="summary-row" style="color:#dc3545;">
                                <span>Discount</span>
                                <span>-<?php echo $currency; ?> <?php echo number_format($sale['discount_amount'], 0); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="summary-row">
                                <span>Paid</span>
                                <span><?php echo $currency; ?> <?php echo number_format($sale['paid_amount'], 0); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Change</span>
                                <span><?php echo $currency; ?> <?php echo number_format($sale['change_amount'], 0); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Payment</span>
                                <span><?php echo ucfirst($sale['payment_method']); ?></span>
                            </div>
                            <div class="summary-row summary-total">
                                <span>TOTAL</span>
                                <span><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
                            </div>
                        </div>
                        
                        <div class="receipt-footer">
                            <strong>Thank You!</strong>
                            <small>Visit us again at <?php echo $store_name; ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Information -->
            <div class="col-lg-6">
                <!-- Sale Information -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-info-circle"></i> Sale Information
                        <span class="badge-count">#<?php echo $sale['sale_id']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Sale No.</span>
                        <span class="value"><?php echo htmlspecialchars($sale['sale_no']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Cashier</span>
                        <span class="value"><?php echo htmlspecialchars($sale['cashier']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Date</span>
                        <span class="value"><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Payment Method</span>
                        <span class="value">
                            <span class="payment-badge <?php echo strtolower($sale['payment_method']); ?>">
                                <?php echo ucfirst($sale['payment_method']); ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="label">Items</span>
                        <span class="value"><?php echo count($items); ?> items</span>
                    </div>
                    <div class="info-row">
                        <span class="label">Subtotal</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
                    </div>
                    <?php if ($sale['discount_amount'] > 0): ?>
                    <div class="info-row" style="color:#dc3545;">
                        <span class="label">Discount</span>
                        <span class="value">-<?php echo $currency; ?> <?php echo number_format($sale['discount_amount'], 0); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="label">Paid</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($sale['paid_amount'], 0); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Change</span>
                        <span class="value"><?php echo $currency; ?> <?php echo number_format($sale['change_amount'], 0); ?></span>
                    </div>
                    <div class="info-row" style="border-bottom:none; padding-bottom:0;">
                        <span class="label">Status</span>
                        <span class="value">
                            <span class="badge bg-success">
                                <i class="bi bi-check-circle me-1"></i> Completed
                            </span>
                        </span>
                    </div>
                </div>

                <!-- Items -->
                <div class="info-card" style="margin-bottom:0;">
                    <div class="info-title">
                        <i class="bi bi-box"></i> Items
                        <span class="badge-count"><?php echo count($items); ?> items</span>
                    </div>
                    <div class="table-scroll">
                        <table class="table table-sm items-table mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center" style="width:60px;">Qty</th>
                                    <th class="text-end" style="width:80px;">Price</th>
                                    <th class="text-end" style="width:90px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td class="item-name"><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td class="text-center item-qty"><?php echo $item['quantity']; ?></td>
                                        <td class="text-end item-price"><?php echo $currency; ?> <?php echo number_format($item['price'], 0); ?></td>
                                        <td class="text-end item-total"><?php echo $currency; ?> <?php echo number_format($item['total'], 0); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="border-top:2px solid #e9ecef;">
                                    <td colspan="3" class="text-end fw-bold">Total</td>
                                    <td class="text-end fw-bold" style="color:#4f46e5;">
                                        <?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>