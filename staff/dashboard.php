<?php
// staff/dashboard.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

$currency = getSetting($conn, 'currency') ?? 'Ks';
$user_id = $_SESSION['user_id'];

// Get my sales statistics
// Total Sales
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_sales,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as average_sale,
        MAX(total_amount) as max_sale,
        MIN(total_amount) as min_sale
    FROM sales 
    WHERE user_id = ? AND status = 'completed'
");
$stmt->execute([$user_id]);
$my_stats = $stmt->fetch();

// Today's Sales
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as count,
        SUM(total_amount) as total,
        AVG(total_amount) as average
    FROM sales 
    WHERE user_id = ? AND DATE(sale_date) = CURDATE() AND status = 'completed'
");
$stmt->execute([$user_id]);
$today_stats = $stmt->fetch();

// This Week's Sales
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as count,
        SUM(total_amount) as total,
        AVG(total_amount) as average
    FROM sales 
    WHERE user_id = ? AND YEARWEEK(sale_date) = YEARWEEK(CURDATE()) AND status = 'completed'
");
$stmt->execute([$user_id]);
$week_stats = $stmt->fetch();

// This Month's Sales
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as count,
        SUM(total_amount) as total,
        AVG(total_amount) as average
    FROM sales 
    WHERE user_id = ? AND MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE()) AND status = 'completed'
");
$stmt->execute([$user_id]);
$month_stats = $stmt->fetch();

// Recent Sales (last 5)
$stmt = $conn->prepare("
    SELECT s.*,
           (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
    FROM sales s
    WHERE s.user_id = ? AND s.status = 'completed'
    ORDER BY s.sale_id DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_sales = $stmt->fetchAll();

// Daily Sales (last 7 days)
$stmt = $conn->prepare("
    SELECT DATE(sale_date) as date, 
           COUNT(*) as transactions, 
           SUM(total_amount) as revenue
    FROM sales
    WHERE user_id = ? AND status = 'completed' AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
");
$stmt->execute([$user_id]);
$daily_sales = $stmt->fetchAll();

// My Top Selling Products
$stmt = $conn->prepare("
    SELECT p.name, p.sku, SUM(si.quantity) as total_sold, SUM(si.total) as revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    WHERE s.user_id = ? AND s.status = 'completed'
    GROUP BY si.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$my_top_products = $stmt->fetchAll();

// My Payment Methods
$stmt = $conn->prepare("
    SELECT 
        LOWER(payment_method) as method,
        COUNT(*) as count,
        SUM(total_amount) as total
    FROM sales
    WHERE user_id = ? AND status = 'completed'
    GROUP BY LOWER(payment_method)
");
$stmt->execute([$user_id]);
$my_payment_methods = $stmt->fetchAll();

// My Monthly Performance (last 6 months)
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
$monthly_performance = $stmt->fetchAll();

// Check if staff has any sales
$has_sales = ($my_stats['total_sales'] ?? 0) > 0;

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* ============================================
       STAFF DASHBOARD - MODERN DESIGN
       ============================================ */
    
    /* Fix layout */
    .main-content {
        overflow-x: hidden !important;
        padding: 25px !important;
    }
    
    .main-content .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    
    .main-content .col-12 {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /* Cards */
    .card {
        border-radius: 12px !important;
        overflow: hidden !important;
        border: 1px solid #e9ecef !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .card .card-header {
        padding: 12px 16px;
        background: #fff;
        border-bottom: 2px solid #f1f5f9;
        font-weight: 600;
        font-size: 14px;
        color: #1e293b;
    }
    .card .card-header i {
        color: #4f46e5;
    }
    .card .card-body {
        padding: 16px 20px;
    }
    
    /* Stat Cards */
    .staff-stat {
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    .staff-stat:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    }
    .staff-stat .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .staff-stat .stat-label {
        font-size: 13px;
        color: #64748b;
        margin: 2px 0 0;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        font-weight: 600;
    }
    .staff-stat .stat-icon {
        font-size: 32px;
        opacity: 0.15;
        position: absolute;
        right: 15px;
        top: 15px;
    }
    .staff-stat .stat-change {
        font-size: 12px;
        font-weight: 500;
        padding: 2px 10px;
        border-radius: 20px;
        display: inline-block;
        margin-top: 6px;
    }
    .stat-change.up {
        background: #dcfce7;
        color: #15803d;
    }
    .stat-change.down {
        background: #fee2e2;
        color: #dc2626;
    }
    .stat-change.neutral {
        background: #f1f5f9;
        color: #64748b;
    }
    .staff-stat.bg-primary-light {
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-color: #c7d2fe;
    }
    .staff-stat.bg-primary-light .stat-number { color: #4338ca; }
    .staff-stat.bg-success-light {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-color: #bbf7d0;
    }
    .staff-stat.bg-success-light .stat-number { color: #15803d; }
    .staff-stat.bg-warning-light {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-color: #fde68a;
    }
    .staff-stat.bg-warning-light .stat-number { color: #b45309; }
    .staff-stat.bg-info-light {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border-color: #bfdbfe;
    }
    .staff-stat.bg-info-light .stat-number { color: #1d4ed8; }

    /* Chart */
    .chart-container {
        position: relative;
        height: 200px;
        width: 100%;
    }

    /* Quick Actions */
    .quick-action-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }
    .quick-action-btn {
        padding: 14px;
        border-radius: 10px;
        border: 1px solid #e9ecef;
        background: #fff;
        text-align: center;
        text-decoration: none;
        color: #1e293b;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
    }
    .quick-action-btn:hover {
        border-color: #4f46e5;
        box-shadow: 0 4px 12px rgba(79,70,229,0.1);
        transform: translateY(-2px);
    }
    .quick-action-btn i {
        font-size: 22px;
        color: #4f46e5;
    }
    .quick-action-btn span {
        font-size: 12px;
        font-weight: 500;
    }

    /* Payment Badges */
    .payment-badge-sm {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
    }
    .payment-badge-sm.cash {
        background: #dcfce7;
        color: #15803d;
    }
    .payment-badge-sm.card {
        background: #dbeafe;
        color: #1e40af;
    }
    .payment-badge-sm.mobile {
        background: #fae8ff;
        color: #6b21a8;
    }
    .payment-badge-sm.credit {
        background: #fef3c7;
        color: #92400e;
    }

    /* Top Products */
    .top-product-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 6px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .top-product-item:last-child {
        border-bottom: none;
    }
    .top-product-item .rank {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        flex-shrink: 0;
    }
    .top-product-item .rank.gold { background: #fef3c7; color: #d97706; }
    .top-product-item .rank.silver { background: #f1f3f4; color: #5f6368; }
    .top-product-item .rank.bronze { background: #fce4ec; color: #c62828; }

    /* Welcome Banner */
    .welcome-banner {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        border-radius: 16px;
        padding: 24px 30px;
        color: #fff;
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        right: -50px;
        top: -50px;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: rgba(255,255,255,0.05);
    }
    .welcome-banner .greeting {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .welcome-banner .sub-text {
        opacity: 0.8;
        font-size: 14px;
    }
    .welcome-banner .badge-role {
        background: rgba(255,255,255,0.2);
        padding: 4px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }

    /* Table */
    .table {
        font-size: 13px;
        margin-bottom: 0;
    }
    .table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 8px 12px;
        border-bottom: 2px solid #e9ecef;
    }
    .table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .table tbody tr:hover {
        background: #f8fafc;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content {
            padding: 15px !important;
        }
        .quick-action-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .staff-stat .stat-number {
            font-size: 22px;
        }
        .welcome-banner .greeting {
            font-size: 18px;
        }
        .welcome-banner {
            padding: 16px 20px;
        }
        .card .card-body {
            padding: 14px 16px;
        }
        .table {
            font-size: 12px;
        }
        .table thead th,
        .table tbody td {
            padding: 6px 8px;
        }
    }
    @media (max-width: 576px) {
        .main-content {
            padding: 10px !important;
        }
        .quick-action-grid {
            grid-template-columns: 1fr 1fr;
        }
        .staff-stat .stat-number {
            font-size: 18px;
        }
        .staff-stat {
            padding: 14px 16px;
        }
        .welcome-banner .greeting {
            font-size: 16px;
        }
        .welcome-banner .badge-role {
            font-size: 11px;
            padding: 3px 12px;
        }
    }
</style>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="row">
    <div class="col-12">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <div class="greeting">👋 Good <?php 
                        $hour = date('H');
                        if ($hour < 12) echo 'Morning';
                        elseif ($hour < 17) echo 'Afternoon';
                        else echo 'Evening';
                    ?>, <?php echo $_SESSION['full_name']; ?>!</div>
                    <div class="sub-text">
                        <i class="bi bi-calendar3 me-1"></i> <?php echo date('l, F d, Y'); ?>
                        <span class="ms-3">
                            <i class="bi bi-clock me-1"></i> <?php echo date('h:i A'); ?>
                        </span>
                    </div>
                </div>
                <div>
                    <span class="badge-role">
                        <i class="bi bi-person-badge me-1"></i> <?php echo ucfirst($_SESSION['role']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="staff-stat bg-primary-light">
                    <i class="bi bi-cash-stack stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($today_stats['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">Today's Sales</div>
                    <span class="stat-change <?php echo ($today_stats['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $today_stats['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="staff-stat bg-success-light">
                    <i class="bi bi-calendar-week stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($week_stats['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">This Week</div>
                    <span class="stat-change <?php echo ($week_stats['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $week_stats['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="staff-stat bg-warning-light">
                    <i class="bi bi-calendar-month stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($month_stats['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">This Month</div>
                    <span class="stat-change <?php echo ($month_stats['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $month_stats['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="staff-stat bg-info-light">
                    <i class="bi bi-trophy stat-icon"></i>
                    <div class="stat-number"><?php echo number_format($my_stats['total_sales'] ?? 0); ?></div>
                    <div class="stat-label">Total Sales</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-currency-exchange me-1"></i> <?php echo $currency; ?> <?php echo number_format($my_stats['total_revenue'] ?? 0, 0); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-4 col-md-6">
                <div class="staff-stat">
                    <i class="bi bi-bar-chart stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($my_stats['average_sale'] ?? 0, 0); ?></div>
                    <div class="stat-label">Average Sale</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-arrow-up me-1"></i> <?php echo $my_stats['total_sales'] ?? 0; ?> total sales
                    </span>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="staff-stat">
                    <i class="bi bi-arrow-up stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($my_stats['max_sale'] ?? 0, 0); ?></div>
                    <div class="stat-label">Best Sale</div>
                    <span class="stat-change up">
                        <i class="bi bi-star me-1"></i> Your highest sale
                    </span>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="staff-stat">
                    <i class="bi bi-arrow-down stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($my_stats['min_sale'] ?? 0, 0); ?></div>
                    <div class="stat-label">Lowest Sale</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-receipt me-1"></i> Minimum transaction
                    </span>
                </div>
            </div>
        </div>

        <!-- Chart Row -->
        <div class="row g-3 mb-4">
            <!-- Daily Sales -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-graph-up me-2"></i> My Daily Sales (Last 7 Days)
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="myDailySalesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Monthly Performance -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-calendar-month me-2"></i> Monthly Performance
                    </div>
                    <div class="card-body">
                        <?php if (empty($monthly_performance) || empty(array_filter($monthly_performance, function($m) { return $m['sales_count'] > 0; }))): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-calendar fs-1 d-block mb-2"></i>
                                No monthly data yet.<br>
                                <small>Start making sales to see your performance!</small>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Month</th>
                                            <th class="text-end">Sales</th>
                                            <th class="text-end">Revenue</th>
                                            <th class="text-end">Average</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($monthly_performance as $month): ?>
                                            <tr>
                                                <td><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></td>
                                                <td class="text-end"><?php echo $month['sales_count']; ?></td>
                                                <td class="text-end fw-bold"><?php echo $currency; ?> <?php echo number_format($month['revenue'], 0); ?></td>
                                                <td class="text-end"><?php echo $currency; ?> <?php echo number_format($month['sales_count'] > 0 ? $month['revenue'] / $month['sales_count'] : 0, 0); ?></td>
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

        <!-- My Top Products & Payment Methods Row -->
        <div class="row g-3 mb-4">
            <!-- My Top Products -->
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-box me-2"></i> My Top Selling Products
                    </div>
                    <div class="card-body">
                        <?php if (empty($my_top_products) || empty(array_filter($my_top_products, function($p) { return $p['total_sold'] > 0; }))): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
                                No sales yet. Start selling to see your top products!
                            </div>
                        <?php else: ?>
                            <?php foreach ($my_top_products as $index => $product): ?>
                                <?php 
                                $rank_class = '';
                                if ($index == 0) $rank_class = 'gold';
                                elseif ($index == 1) $rank_class = 'silver';
                                elseif ($index == 2) $rank_class = 'bronze';
                                ?>
                                <div class="top-product-item">
                                    <div class="rank <?php echo $rank_class; ?>"><?php echo $index + 1; ?></div>
                                    <div style="flex:1; min-width:0;">
                                        <div class="fw-medium" style="font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </div>
                                        <small class="text-muted"><?php echo htmlspecialchars($product['sku']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold" style="font-size:14px;"><?php echo $product['total_sold']; ?> sold</div>
                                        <small class="text-muted"><?php echo $currency; ?> <?php echo number_format($product['revenue'], 0); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-credit-card me-2"></i> My Payment Methods
                    </div>
                    <div class="card-body">
                        <?php if (empty($my_payment_methods) || empty(array_filter($my_payment_methods, function($p) { return $p['count'] > 0; }))): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-credit-card fs-1 d-block mb-2"></i>
                                No payment data available
                            </div>
                        <?php else: ?>
                            <?php foreach ($my_payment_methods as $pm): ?>
                                <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                    <div>
                                        <span class="payment-badge-sm <?php echo $pm['method']; ?>">
                                            <?php echo ucfirst($pm['method']); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="fw-bold"><?php echo $currency; ?> <?php echo number_format($pm['total'], 0); ?></span>
                                        <span class="text-muted ms-2">(<?php echo $pm['count']; ?> transactions)</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sales & Quick Actions Row -->
        <div class="row g-3">
            <!-- Recent Sales -->
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <span><i class="bi bi-clock-history me-2"></i> My Recent Sales</span>
                        <a href="/family-store/staff/sales_history.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recent_sales) || empty(array_filter($recent_sales, function($s) { return $s['total_amount'] > 0; }))): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No sales yet
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Sale No.</th>
                                            <th class="text-center">Items</th>
                                            <th class="text-end">Total</th>
                                            <th class="hide-mobile">Date</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_sales as $sale): ?>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium" style="font-size:13px;">
                                                        <?php echo htmlspecialchars($sale['sale_no']); ?>
                                                    </span>
                                                </td>
                                                <td class="text-center"><?php echo $sale['item_count']; ?></td>
                                                <td class="text-end fw-bold">
                                                    <?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?>
                                                </td>
                                                <td class="hide-mobile" style="font-size:12px; color:#94a3b8;">
                                                    <?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?>
                                                </td>
                                                <td class="text-center">
                                                    <a href="/family-store/staff/sale_details.php?id=<?php echo $sale['sale_id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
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

            <!-- Quick Actions -->
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-lightning me-2"></i> Quick Actions
                    </div>
                    <div class="card-body">
                        <div class="quick-action-grid">
                            <a href="/family-store/staff/pos.php" class="quick-action-btn">
                                <i class="bi bi-cart-plus"></i>
                                <span>New Sale</span>
                            </a>
                            <a href="/family-store/staff/sales_history.php" class="quick-action-btn">
                                <i class="bi bi-clock-history"></i>
                                <span>Sales History</span>
                            </a>
                            <a href="/family-store/staff/profile.php" class="quick-action-btn">
                                <i class="bi bi-person"></i>
                                <span>My Profile</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// My Daily Sales Chart
const dailyCtx = document.getElementById('myDailySalesChart').getContext('2d');
const dailyLabels = <?php echo json_encode(array_column($daily_sales, 'date')); ?>;
const dailyRevenue = <?php echo json_encode(array_column($daily_sales, 'revenue')); ?>;
const dailyTransactions = <?php echo json_encode(array_column($daily_sales, 'transactions')); ?>;

new Chart(dailyCtx, {
    type: 'bar',
    data: {
        labels: dailyLabels.length ? dailyLabels : ['No Data'],
        datasets: [
            {
                label: 'Revenue (<?php echo $currency; ?>)',
                data: dailyLabels.length ? dailyRevenue : [0],
                backgroundColor: 'rgba(79, 70, 229, 0.65)',
                borderColor: 'rgba(79, 70, 229, 1)',
                borderWidth: 2,
                borderRadius: 4,
                yAxisID: 'y'
            },
            {
                label: 'Transactions',
                data: dailyLabels.length ? dailyTransactions : [0],
                type: 'line',
                borderColor: 'rgba(34, 197, 94, 1)',
                backgroundColor: 'rgba(34, 197, 94, 0.08)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: 'rgba(34, 197, 94, 1)',
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 15,
                    font: { size: 11 }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                position: 'left',
                ticks: {
                    callback: function(value) {
                        return '<?php echo $currency; ?>' + value;
                    },
                    font: { size: 10 }
                }
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                },
                ticks: {
                    font: { size: 10 }
                }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>