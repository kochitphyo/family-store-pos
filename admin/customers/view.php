<?php
// admin/customers/view.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($customer_id <= 0) {
    $_SESSION['error'] = 'Invalid customer ID';
    header('Location: index.php');
    exit();
}

// Get customer details
$customer = getCustomer($conn, $customer_id);
if (!$customer) {
    $_SESSION['error'] = 'Customer not found';
    header('Location: index.php');
    exit();
}

// Get customer sales
$sales = getCustomerSales($conn, $customer_id, 10);

// Get points history
$stmt = $conn->prepare("
    SELECT * FROM points_history 
    WHERE customer_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$customer_id]);
$points_history = $stmt->fetchAll();

// Get points summary
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN type = 'earned' THEN points ELSE 0 END) as total_earned,
        SUM(CASE WHEN type = 'redeemed' THEN ABS(points) ELSE 0 END) as total_redeemed
    FROM points_history 
    WHERE customer_id = ?
");
$stmt->execute([$customer_id]);
$points_summary = $stmt->fetch();

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       CUSTOMER PROFILE - MODERN DESIGN
       ============================================ */
    
    /* Header */
    .customer-profile-header {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 16px;
        padding: 24px 30px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .customer-profile-header::before {
        content: '';
        position: absolute;
        right: -80px;
        top: -80px;
        width: 300px;
        height: 300px;
        border-radius: 50%;
        background: rgba(255,255,255,0.03);
    }
    .customer-profile-header::after {
        content: '';
        position: absolute;
        right: 40px;
        bottom: -60px;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: rgba(255,255,255,0.02);
    }
    .customer-profile-header .customer-avatar-large {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: rgba(255,255,255,0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        font-weight: 700;
        border: 2px solid rgba(255,255,255,0.2);
        flex-shrink: 0;
        position: relative;
        z-index: 1;
    }
    .customer-profile-header .customer-name {
        font-size: 22px;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }
    .customer-profile-header .customer-phone {
        font-size: 14px;
        opacity: 0.8;
        position: relative;
        z-index: 1;
    }
    .customer-profile-header .customer-since {
        font-size: 12px;
        opacity: 0.6;
        position: relative;
        z-index: 1;
    }
    .customer-profile-header .stat-badge {
        background: rgba(255,255,255,0.08);
        padding: 8px 16px;
        border-radius: 10px;
        text-align: center;
        backdrop-filter: blur(4px);
        border: 1px solid rgba(255,255,255,0.06);
        min-width: 80px;
        position: relative;
        z-index: 1;
    }
    .customer-profile-header .stat-badge .number {
        font-size: 18px;
        font-weight: 700;
    }
    .customer-profile-header .stat-badge .label {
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
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-card .info-title i {
        color: #667eea;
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
        width: 100px;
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
    .info-row .value .badge-status {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
    }
    .badge-status.active {
        background: #dcfce7;
        color: #15803d;
    }
    .badge-status.inactive {
        background: #f1f5f9;
        color: #64748b;
    }

    /* Points Progress - Compact */
    .points-progress {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        margin-top: 8px;
    }
    .points-progress .points-value {
        font-size: 22px;
        font-weight: 700;
        color: #4f46e5;
    }
    .points-progress .points-label {
        font-size: 11px;
        color: #94a3b8;
    }
    .points-progress .progress {
        height: 4px;
        border-radius: 2px;
        background: #e9ecef;
        margin-top: 6px;
    }
    .points-progress .progress-bar {
        background: linear-gradient(90deg, #4f46e5, #7c3aed);
        border-radius: 2px;
    }

    /* Sale Items - Compact */
    .sale-item {
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .sale-item:last-child {
        border-bottom: none;
    }
    .sale-item .sale-info .sale-no {
        font-weight: 600;
        font-size: 13px;
    }
    .sale-item .sale-info .sale-date {
        font-size: 11px;
        color: #94a3b8;
    }
    .sale-item .sale-info .sale-items {
        font-size: 11px;
        color: #94a3b8;
    }
    .sale-item .sale-amount {
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
    }

    /* Points History - Compact */
    .points-history-table {
        font-size: 12px;
    }
    .points-history-table th {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        font-weight: 600;
        padding: 6px 8px;
        background: #f8fafc;
    }
    .points-history-table td {
        padding: 6px 8px;
        vertical-align: middle;
    }
    .points-history-table .points-earned {
        color: #059669;
        font-weight: 600;
    }
    .points-history-table .points-redeemed {
        color: #dc2626;
        font-weight: 600;
    }
    .points-history-table .points-zero {
        color: #94a3b8;
    }

    /* Quick Stats - Compact */
    .quick-stat {
        background: #f8fafc;
        border-radius: 8px;
        padding: 10px 12px;
        text-align: center;
    }
    .quick-stat .stat-number {
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
    }
    .quick-stat .stat-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        margin-top: 2px;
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

    /* Scrollable Container */
    .scrollable-content {
        max-height: 280px;
        overflow-y: auto;
    }
    .scrollable-content::-webkit-scrollbar {
        width: 4px;
    }
    .scrollable-content::-webkit-scrollbar-thumb {
        background: #d1d5db;
        border-radius: 2px;
    }
    .scrollable-content::-webkit-scrollbar-track {
        background: transparent;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .customer-profile-header {
            padding: 16px 20px;
        }
        .customer-profile-header .customer-avatar-large {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }
        .customer-profile-header .customer-name {
            font-size: 18px;
        }
        .customer-profile-header .stat-badge {
            padding: 6px 12px;
            min-width: 60px;
        }
        .customer-profile-header .stat-badge .number {
            font-size: 15px;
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
        .sale-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .sale-item .sale-amount {
            font-size: 14px;
        }
        .action-btn-group .btn {
            font-size: 12px;
            padding: 5px 12px;
        }
    }
    @media (max-width: 576px) {
        .customer-profile-header .stat-badge {
            min-width: 50px;
            padding: 4px 10px;
        }
        .customer-profile-header .stat-badge .number {
            font-size: 13px;
        }
        .customer-profile-header .stat-badge .label {
            font-size: 8px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Back Button -->
        <div class="mb-3">
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Customers
            </a>
            <a href="edit.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-primary btn-sm ms-2">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
            <a href="toggle_status.php?id=<?php echo $customer['customer_id']; ?>" 
               class="btn <?php echo $customer['is_active'] ? 'btn-warning' : 'btn-success'; ?> btn-sm ms-1">
                <i class="bi <?php echo $customer['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?> me-1"></i>
                <?php echo $customer['is_active'] ? 'Deactivate' : 'Activate'; ?>
            </a>
            <?php if (($customer['total_purchases'] ?? 0) == 0): ?>
                <a href="delete.php?id=<?php echo $customer['customer_id']; ?>" 
                   class="btn btn-danger btn-sm ms-1"
                   onclick="return confirm('Delete customer: <?php echo htmlspecialchars($customer['name']); ?>? This action cannot be undone.')">
                    <i class="bi bi-trash3 me-1"></i> Delete
                </a>
            <?php endif; ?>
        </div>

        <!-- Customer Profile Header -->
        <div class="customer-profile-header">
            <div class="row align-items-center g-3">
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="customer-avatar-large">
                            <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="customer-name"><?php echo htmlspecialchars($customer['name']); ?></div>
                            <div class="customer-phone">
                                <i class="bi bi-phone me-1"></i> <?php echo htmlspecialchars($customer['phone']); ?>
                                <?php if ($customer['email']): ?>
                                    <span class="mx-2 opacity-25">|</span>
                                    <i class="bi bi-envelope me-1"></i> <?php echo htmlspecialchars($customer['email']); ?>
                                <?php endif; ?>
                            </div>
                            <div class="customer-since">
                                <i class="bi bi-calendar3 me-1"></i> Member since <?php echo date('M d, Y', strtotime($customer['created_at'])); ?>
                                <?php if ($customer['last_purchase_date']): ?>
                                    <span class="mx-2 opacity-25">|</span>
                                    <i class="bi bi-clock me-1"></i> Last purchase: <?php echo date('M d, Y', strtotime($customer['last_purchase_date'])); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                        <div class="stat-badge">
                            <div class="number"><?php echo number_format($customer['points'] ?? 0); ?></div>
                            <div class="label">Points</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $currency; ?> <?php echo number_format($customer['total_spent'] ?? 0, 0); ?></div>
                            <div class="label">Spent</div>
                        </div>
                        <div class="stat-badge">
                            <div class="number"><?php echo $customer['total_purchases'] ?? 0; ?></div>
                            <div class="label">Orders</div>
                        </div>
                        <div class="stat-badge" style="background: rgba(255,255,255,0.12);">
                            <div class="number" style="font-size:14px;">
                                <?php if ($customer['is_active'] == 1): ?>
                                    <span style="color:#4ade80;">●</span> Active
                                <?php else: ?>
                                    <span style="color:#f87171;">●</span> Inactive
                                <?php endif; ?>
                            </div>
                            <div class="label">Status</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="row g-3">
            <!-- Left Column: Info & Stats -->
            <div class="col-lg-4">
                <!-- Customer Information - Compact -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-person"></i> Information
                    </div>
                    <div class="info-row">
                        <span class="label">Name</span>
                        <span class="value"><?php echo htmlspecialchars($customer['name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Phone</span>
                        <span class="value"><?php echo htmlspecialchars($customer['phone']); ?></span>
                    </div>
                    <?php if ($customer['email']): ?>
                    <div class="info-row">
                        <span class="label">Email</span>
                        <span class="value">
                            <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($customer['email']); ?>
                            </a>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if ($customer['address']): ?>
                    <div class="info-row">
                        <span class="label">Address</span>
                        <span class="value" style="font-weight:400;"><?php echo htmlspecialchars($customer['address']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row">
                        <span class="label">Status</span>
                        <span class="value">
                            <?php if ($customer['is_active'] == 1): ?>
                                <span class="badge-status active">● Active</span>
                            <?php else: ?>
                                <span class="badge-status inactive">● Inactive</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <!-- Loyalty Points -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-star"></i> Loyalty Points
                        <span class="badge-count">
                            <?php echo $currency; ?> <?php echo number_format(($customer['points'] ?? 0) * 1, 0); ?> value
                        </span>
                    </div>
                    <div class="points-progress">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="points-value"><?php echo number_format($customer['points'] ?? 0); ?></div>
                                <div class="points-label">Total Points</div>
                            </div>
                            <div class="text-end">
                                <?php if (($customer['points'] ?? 0) >= 100): ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle me-1"></i> Eligible
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        Need <?php echo 100 - ($customer['points'] ?? 0); ?> more
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php 
                        $max_points = 500;
                        $percentage = min(($customer['points'] ?? 0) / $max_points * 100, 100);
                        ?>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?php echo $percentage; ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted">0 pts</small>
                            <small class="text-muted"><?php echo number_format($max_points); ?> pts</small>
                        </div>
                    </div>
                    <?php if ($points_summary): ?>
                    <div class="row g-2 mt-2">
                        <div class="col-6">
                            <div style="font-size:11px; color:#94a3b8;">Earned</div>
                            <div style="font-weight:600; color:#059669;">+<?php echo number_format($points_summary['total_earned'] ?? 0); ?></div>
                        </div>
                        <div class="col-6 text-end">
                            <div style="font-size:11px; color:#94a3b8;">Redeemed</div>
                            <div style="font-weight:600; color:#dc2626;">-<?php echo number_format($points_summary['total_redeemed'] ?? 0); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Stats -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-graph-up"></i> Statistics
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="quick-stat">
                                <div class="stat-number"><?php echo number_format($customer['total_purchases'] ?? 0); ?></div>
                                <div class="stat-label">Orders</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quick-stat">
                                <div class="stat-number"><?php echo $currency; ?> <?php echo number_format(($customer['total_purchases'] ?? 0) > 0 ? ($customer['total_spent'] ?? 0) / ($customer['total_purchases'] ?? 1) : 0, 0); ?></div>
                                <div class="stat-label">Avg Order</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quick-stat">
                                <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($sales ? max(array_column($sales, 'total_amount')) : 0, 0); ?></div>
                                <div class="stat-label">Highest Order</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="quick-stat">
                                <div class="stat-number"><?php echo number_format($customer['points'] ?? 0); ?></div>
                                <div class="stat-label">Points</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Orders & Points History -->
            <div class="col-lg-8">
                <!-- Recent Orders -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-clock-history"></i> Recent Orders
                        <span class="badge-count"><?php echo count($sales); ?> orders</span>
                        <?php if (($customer['total_purchases'] ?? 0) > 10): ?>
                            <a href="/family-store/admin/sales/index.php?customer_id=<?php echo $customer['customer_id']; ?>" 
                               class="btn btn-sm btn-outline-secondary ms-2" style="font-size:11px; padding:2px 10px;">
                                View All
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($sales) || empty(array_filter($sales, function($s) { return $s['total_amount'] > 0; }))): ?>
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                            <p style="font-size:13px;">No orders yet</p>
                        </div>
                    <?php else: ?>
                        <div class="scrollable-content">
                            <?php foreach ($sales as $sale): ?>
                                <div class="sale-item">
                                    <div class="sale-info">
                                        <div class="sale-no">
                                            <a href="/family-store/staff/sale_details.php?id=<?php echo $sale['sale_id']; ?>" 
                                               class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars($sale['sale_no']); ?>
                                            </a>
                                        </div>
                                        <div class="sale-date">
                                            <?php echo date('M d, Y', strtotime($sale['sale_date'])); ?>
                                            <span class="mx-1">·</span>
                                            <?php echo date('H:i', strtotime($sale['sale_date'])); ?>
                                            <span class="mx-1">·</span>
                                            <span class="badge bg-secondary"><?php echo ucfirst($sale['payment_method']); ?></span>
                                            <span class="mx-1">·</span>
                                            <span class="text-muted"><?php echo $sale['item_count']; ?> items</span>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="sale-amount"><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
                                        <a href="/family-store/staff/sale_details.php?id=<?php echo $sale['sale_id']; ?>" 
                                           class="btn btn-sm btn-outline-primary ms-2" style="font-size:11px; padding:2px 8px;">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Points History -->
                <div class="info-card">
                    <div class="info-title">
                        <i class="bi bi-star"></i> Points Activity
                        <span class="badge-count"><?php echo count($points_history); ?> entries</span>
                    </div>
                    <?php if (empty($points_history)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="bi bi-star fs-3 d-block mb-1"></i>
                            <p style="font-size:13px;">No points activity yet</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm points-history-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:25%;">Date</th>
                                        <th style="width:40%;">Activity</th>
                                        <th style="width:15%; text-align:center;">Points</th>
                                        <th style="width:20%; text-align:right;">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($points_history as $entry): ?>
                                        <tr>
                                            <td>
                                                <span style="font-size:12px; white-space:nowrap;">
                                                    <?php echo date('M d', strtotime($entry['created_at'])); ?>
                                                    <br>
                                                    <span style="font-size:10px; color:#94a3b8;">
                                                        <?php echo date('H:i', strtotime($entry['created_at'])); ?>
                                                    </span>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-size:12px;">
                                                    <?php echo htmlspecialchars($entry['description']); ?>
                                                </span>
                                                <?php if ($entry['sale_id']): ?>
                                                    <br>
                                                    <small>
                                                        <a href="/family-store/staff/sale_details.php?id=<?php echo $entry['sale_id']; ?>" 
                                                           class="text-decoration-none" style="font-size:10px; color:#667eea;">
                                                            View Order
                                                        </a>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($entry['points'] > 0): ?>
                                                    <span class="points-earned">+<?php echo $entry['points']; ?></span>
                                                <?php elseif ($entry['points'] < 0): ?>
                                                    <span class="points-redeemed"><?php echo $entry['points']; ?></span>
                                                <?php else: ?>
                                                    <span class="points-zero">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end fw-bold" style="font-size:13px;">
                                                <?php echo number_format($entry['balance_after'] ?? 0); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>