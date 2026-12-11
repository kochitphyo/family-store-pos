<?php
// admin/dashboard.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// Get statistics
// Total Products
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$stmt->execute();
$total_products = $stmt->fetch()['total'];

// Total Users
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
$stmt->execute();
$total_users = $stmt->fetch()['total'];

// Total Suppliers
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM suppliers WHERE is_active = 1");
$stmt->execute();
$total_suppliers = $stmt->fetch()['total'];

// Total Customers
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM customers WHERE is_active = 1");
$stmt->execute();
$total_customers = $stmt->fetch()['total'];

// Total Customer Points
$stmt = $conn->prepare("SELECT SUM(points) as total_points FROM customers WHERE is_active = 1");
$stmt->execute();
$total_points = $stmt->fetch()['total_points'] ?? 0;

// Total Customer Spending
$stmt = $conn->prepare("SELECT SUM(total_spent) as total_spent FROM customers WHERE is_active = 1");
$stmt->execute();
$customer_total_spent = $stmt->fetch()['total_spent'] ?? 0;

// Total Stock
$stmt = $conn->prepare("SELECT SUM(quantity) as total FROM products WHERE is_active = 1");
$stmt->execute();
$total_stock = $stmt->fetch()['total'] ?? 0;

// Total Stock Value
$stmt = $conn->prepare("SELECT SUM(quantity * cost_price) as total FROM products WHERE is_active = 1");
$stmt->execute();
$total_stock_value = $stmt->fetch()['total'] ?? 0;

// Today's Sales
$stmt = $conn->prepare("SELECT SUM(total_amount) as total, COUNT(*) as count FROM sales WHERE DATE(sale_date) = CURDATE() AND status = 'completed'");
$stmt->execute();
$today_sales = $stmt->fetch();

// This Week's Sales
$stmt = $conn->prepare("SELECT SUM(total_amount) as total, COUNT(*) as count FROM sales WHERE YEARWEEK(sale_date) = YEARWEEK(CURDATE()) AND status = 'completed'");
$stmt->execute();
$week_sales = $stmt->fetch();

// This Month's Sales
$stmt = $conn->prepare("SELECT SUM(total_amount) as total, COUNT(*) as count FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE()) AND status = 'completed'");
$stmt->execute();
$month_sales = $stmt->fetch();

// Low Stock Count
$low_stock = getLowStockProducts($conn);
$out_of_stock = getOutOfStockProducts($conn);

// Recent Sales (last 5)
$stmt = $conn->prepare("
    SELECT s.*, u.full_name as cashier,
           (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
    FROM sales s
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE s.status = 'completed'
    ORDER BY s.sale_id DESC
    LIMIT 5
");
$stmt->execute();
$recent_sales = $stmt->fetchAll();

// Recent Activities (last 5 audit logs)
$stmt = $conn->prepare("
    SELECT al.*, u.full_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.log_id DESC
    LIMIT 5
");
$stmt->execute();
$recent_activities = $stmt->fetchAll();

// Top Selling Products (last 30 days)
$stmt = $conn->prepare("
    SELECT p.name, p.sku, SUM(si.quantity) as total_sold, SUM(si.total) as revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    WHERE s.status = 'completed' AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY si.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute();
$top_products = $stmt->fetchAll();

// Sales by Day (last 7 days)
$stmt = $conn->prepare("
    SELECT DATE(sale_date) as date, COUNT(*) as transactions, SUM(total_amount) as revenue
    FROM sales
    WHERE status = 'completed' AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
");
$stmt->execute();
$daily_sales = $stmt->fetchAll();

// Sales by Hour (today)
$stmt = $conn->prepare("
    SELECT HOUR(sale_date) as hour, COUNT(*) as transactions, SUM(total_amount) as revenue
    FROM sales
    WHERE status = 'completed' AND DATE(sale_date) = CURDATE()
    GROUP BY HOUR(sale_date)
    ORDER BY hour ASC
");
$stmt->execute();
$hourly_sales = $stmt->fetchAll();

// Payment Method Breakdown (this month)
$stmt = $conn->prepare("
    SELECT 
        LOWER(payment_method) as method,
        COUNT(*) as count,
        SUM(total_amount) as total
    FROM sales
    WHERE status = 'completed' AND MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())
    GROUP BY LOWER(payment_method)
");
$stmt->execute();
$payment_methods = $stmt->fetchAll();

// Category Sales Breakdown
$stmt = $conn->prepare("
    SELECT c.category_name, SUM(si.quantity) as items_sold, SUM(si.total) as revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN products p ON si.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE s.status = 'completed' AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY p.category_id
    ORDER BY revenue DESC
    LIMIT 5
");
$stmt->execute();
$category_sales = $stmt->fetchAll();

// Top Customers (by spending)
$stmt = $conn->prepare("
    SELECT c.name, c.phone, c.points, c.total_spent,
           (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as purchases
    FROM customers c
    WHERE c.is_active = 1 AND c.total_spent > 0
    ORDER BY c.total_spent DESC
    LIMIT 5
");
$stmt->execute();
$top_customers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<style>
    .dashboard-stat {
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .dashboard-stat:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    }
    .dashboard-stat .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .dashboard-stat .stat-label {
        font-size: 13px;
        color: #64748b;
        margin: 2px 0 0;
    }
    .dashboard-stat .stat-icon {
        font-size: 32px;
        opacity: 0.15;
        position: absolute;
        right: 15px;
        top: 15px;
    }
    .dashboard-stat .stat-change {
        font-size: 12px;
        font-weight: 500;
        padding: 2px 10px;
        border-radius: 20px;
        display: inline-block;
        margin-top: 6px;
    }
    .stat-change.up {
        background: #d1fae5;
        color: #059669;
    }
    .stat-change.down {
        background: #fee2e2;
        color: #dc2626;
    }
    .stat-change.neutral {
        background: #f1f3f4;
        color: #5f6368;
    }

    .dashboard-stat.bg-primary-light {
        background: linear-gradient(135deg, #e8edf5 0%, #d5deef 100%);
    }
    .dashboard-stat.bg-success-light {
        background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    }
    .dashboard-stat.bg-warning-light {
        background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%);
    }
    .dashboard-stat.bg-info-light {
        background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%);
    }
    .dashboard-stat.bg-danger-light {
        background: linear-gradient(135deg, #fce4ec 0%, #f8bbd0 100%);
    }
    .dashboard-stat.bg-purple-light {
        background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
    }

    .chart-container {
        position: relative;
        height: 250px;
        width: 100%;
    }

    .activity-item {
        padding: 10px 0;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .activity-item:last-child {
        border-bottom: none;
    }
    .activity-item .activity-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 14px;
    }
    .activity-icon.login { background: #dbeafe; color: #2563eb; }
    .activity-icon.logout { background: #e2e3e5; color: #5f6368; }
    .activity-icon.sale { background: #d1fae5; color: #059669; }
    .activity-icon.purchase { background: #fce4ec; color: #c62828; }
    .activity-icon.stock { background: #e8eaf6; color: #3949ab; }
    .activity-icon.add { background: #d1fae5; color: #059669; }
    .activity-icon.edit { background: #fef3c7; color: #d97706; }
    .activity-icon.delete { background: #fee2e2; color: #dc2626; }
    .activity-icon.default { background: #f1f3f4; color: #5f6368; }

    .activity-item .activity-text {
        flex: 1;
        font-size: 13px;
    }
    .activity-item .activity-text strong {
        color: #1e293b;
    }
    .activity-item .activity-time {
        font-size: 11px;
        color: #94a3b8;
        white-space: nowrap;
    }

    .top-product-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 0;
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

    .quick-action-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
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
        border-color: #3b82f6;
        box-shadow: 0 4px 12px rgba(59,130,246,0.1);
        transform: translateY(-2px);
    }
    .quick-action-btn i {
        font-size: 22px;
        color: #3b82f6;
    }
    .quick-action-btn span {
        font-size: 12px;
        font-weight: 500;
    }

    .top-customer-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .top-customer-item:last-child {
        border-bottom: none;
    }
    .top-customer-item .customer-rank {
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
    .top-customer-item .customer-rank.gold { background: #fef3c7; color: #d97706; }
    .top-customer-item .customer-rank.silver { background: #f1f3f4; color: #5f6368; }
    .top-customer-item .customer-rank.bronze { background: #fce4ec; color: #c62828; }

    @media (max-width: 768px) {
        .quick-action-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .dashboard-stat .stat-number {
            font-size: 22px;
        }
    }
</style>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px;">Dashboard</h1>
                <p class="text-muted" style="margin:0;">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>
            </div>
            <div>
                <span class="badge bg-secondary">
                    <i class="bi bi-calendar3 me-1"></i> <?php echo date('l, F d, Y'); ?>
                </span>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat bg-primary-light">
                    <i class="bi bi-cash-stack stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($today_sales['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">Today's Sales</div>
                    <span class="stat-change <?php echo ($today_sales['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $today_sales['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat bg-success-light">
                    <i class="bi bi-calendar-week stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($week_sales['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">This Week</div>
                    <span class="stat-change <?php echo ($week_sales['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $week_sales['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat bg-warning-light">
                    <i class="bi bi-calendar-month stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($month_sales['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">This Month</div>
                    <span class="stat-change <?php echo ($month_sales['count'] ?? 0) > 0 ? 'up' : 'neutral'; ?>">
                        <i class="bi bi-receipt me-1"></i> <?php echo $month_sales['count'] ?? 0; ?> transactions
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat bg-danger-light">
                    <i class="bi bi-exclamation-triangle stat-icon"></i>
                    <div class="stat-number"><?php echo count($low_stock) + count($out_of_stock); ?></div>
                    <div class="stat-label">Alerts</div>
                    <span class="stat-change down">
                        <i class="bi bi-box me-1"></i> <?php echo count($out_of_stock); ?> out of stock
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Stats (Second Row) -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat">
                    <i class="bi bi-box-seam stat-icon"></i>
                    <div class="stat-number"><?php echo number_format($total_products); ?></div>
                    <div class="stat-label">Total Products</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-box me-1"></i> Active inventory
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat">
                    <i class="bi bi-clipboard-data stat-icon"></i>
                    <div class="stat-number"><?php echo number_format($total_stock); ?></div>
                    <div class="stat-label">Total Stock</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-currency-exchange me-1"></i> <?php echo $currency; ?> <?php echo number_format($total_stock_value, 0); ?>
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat">
                    <i class="bi bi-people stat-icon"></i>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Users</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-person-plus me-1"></i> <?php echo $total_suppliers; ?> suppliers
                    </span>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-stat">
                    <i class="bi bi-truck stat-icon"></i>
                    <div class="stat-number"><?php echo $total_suppliers; ?></div>
                    <div class="stat-label">Suppliers</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-box me-1"></i> Active partners
                    </span>
                </div>
            </div>
        </div>

        <!-- Customer Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-xl-4 col-md-6">
                <div class="dashboard-stat bg-purple-light">
                    <i class="bi bi-person-rolodex stat-icon"></i>
                    <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                    <div class="stat-label">Total Customers</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-people me-1"></i> Registered customers
                    </span>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="dashboard-stat bg-info-light">
                    <i class="bi bi-star stat-icon"></i>
                    <div class="stat-number"><?php echo number_format($total_points); ?></div>
                    <div class="stat-label">Total Loyalty Points</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-gift me-1"></i> Points accumulated
                    </span>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="dashboard-stat bg-success-light">
                    <i class="bi bi-currency-dollar stat-icon"></i>
                    <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($customer_total_spent, 0); ?></div>
                    <div class="stat-label">Customer Spending</div>
                    <span class="stat-change neutral">
                        <i class="bi bi-cash-stack me-1"></i> Total customer purchases
                    </span>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row g-3 mb-4">
            <!-- Daily Sales Chart -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-graph-up me-2"></i> Daily Sales (Last 7 Days)
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="dailySalesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Hourly Sales Chart -->
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-clock me-2"></i> Hourly Sales (Today)
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="hourlySalesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Methods & Top Products Row -->
        <div class="row g-3 mb-4">
            <!-- Payment Methods -->
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-credit-card me-2"></i> Payment Methods (This Month)
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="height:200px;">
                            <canvas id="paymentChart"></canvas>
                        </div>
                        <div class="row mt-3 g-2">
                            <?php 
                            $payment_colors = ['cash' => '#22c55e', 'card' => '#3b82f6', 'mobile' => '#a855f7', 'credit' => '#f59e0b'];
                            foreach ($payment_methods as $pm):
                                $color = $payment_colors[$pm['method']] ?? '#94a3b8';
                            ?>
                                <div class="col-6">
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width:12px;height:12px;border-radius:50%;background:<?php echo $color; ?>;"></span>
                                        <small class="text-muted"><?php echo ucfirst($pm['method']); ?></small>
                                        <small class="fw-bold ms-auto"><?php echo $currency; ?> <?php echo number_format($pm['total'], 0); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($payment_methods)): ?>
                                <div class="col-12 text-center text-muted">No payment data available</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-box me-2"></i> Top Selling Products (30 Days)
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_products)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
                                No sales data available
                            </div>
                        <?php else: ?>
                            <?php foreach ($top_products as $index => $product): ?>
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

            <!-- Category Sales -->
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-tags me-2"></i> Sales by Category (30 Days)
                    </div>
                    <div class="card-body">
                        <?php if (empty($category_sales)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-tags fs-1 d-block mb-2"></i>
                                No category data available
                            </div>
                        <?php else: ?>
                            <?php foreach ($category_sales as $cat): ?>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div style="flex:1;">
                                        <div class="d-flex justify-content-between">
                                            <span class="fw-medium" style="font-size:13px;">
                                                <?php echo htmlspecialchars($cat['category_name'] ?? 'Uncategorized'); ?>
                                            </span>
                                            <span class="fw-bold" style="font-size:13px;">
                                                <?php echo $currency; ?> <?php echo number_format($cat['revenue'], 0); ?>
                                            </span>
                                        </div>
                                        <div class="progress" style="height:6px;">
                                            <?php 
                                            $max_revenue = !empty($category_sales) ? max(array_column($category_sales, 'revenue')) : 1;
                                            $percentage = ($cat['revenue'] / $max_revenue) * 100;
                                            ?>
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $percentage; ?>%; background: linear-gradient(90deg, #667eea, #764ba2);">
                                            </div>
                                        </div>
                                        <small class="text-muted"><?php echo $cat['items_sold']; ?> items sold</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Customers & Recent Activity Row -->
        <div class="row g-3 mb-4">
            <!-- Top Customers -->
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-trophy me-2"></i> Top Customers</span>
                        <a href="/family-store/admin/customers/index.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_customers)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>
                                No customer data available
                            </div>
                        <?php else: ?>
                            <?php foreach ($top_customers as $index => $customer): ?>
                                <?php 
                                $rank_class = '';
                                if ($index == 0) $rank_class = 'gold';
                                elseif ($index == 1) $rank_class = 'silver';
                                elseif ($index == 2) $rank_class = 'bronze';
                                ?>
                                <div class="top-customer-item">
                                    <div class="customer-rank <?php echo $rank_class; ?>"><?php echo $index + 1; ?></div>
                                    <div style="flex:1; min-width:0;">
                                        <div class="fw-medium" style="font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            <?php echo htmlspecialchars($customer['name']); ?>
                                        </div>
                                        <small class="text-muted"><?php echo htmlspecialchars($customer['phone']); ?></small>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold" style="font-size:13px; color:var(--pos-primary);">
                                            <?php echo $currency; ?> <?php echo number_format($customer['total_spent'], 0); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo $customer['purchases']; ?> purchases · <?php echo $customer['points']; ?> pts
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock-history me-2"></i> Recent Activity</span>
                        <a href="/family-store/admin/audit_logs.php" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_activities)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No recent activity
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <?php 
                                $icon_class = 'default';
                                $action_lower = strtolower($activity['action']);
                                if (strpos($action_lower, 'login') !== false) $icon_class = 'login';
                                elseif (strpos($action_lower, 'logout') !== false) $icon_class = 'logout';
                                elseif (strpos($action_lower, 'sale') !== false) $icon_class = 'sale';
                                elseif (strpos($action_lower, 'purchase') !== false) $icon_class = 'purchase';
                                elseif (strpos($action_lower, 'stock') !== false) $icon_class = 'stock';
                                elseif (strpos($action_lower, 'add') !== false || strpos($action_lower, 'create') !== false) $icon_class = 'add';
                                elseif (strpos($action_lower, 'edit') !== false || strpos($action_lower, 'update') !== false) $icon_class = 'edit';
                                elseif (strpos($action_lower, 'delete') !== false || strpos($action_lower, 'remove') !== false) $icon_class = 'delete';
                                ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?php echo $icon_class; ?>">
                                        <i class="bi bi-<?php 
                                            if ($icon_class == 'login') echo 'box-arrow-in-right';
                                            elseif ($icon_class == 'logout') echo 'box-arrow-right';
                                            elseif ($icon_class == 'sale') echo 'cart-check';
                                            elseif ($icon_class == 'purchase') echo 'arrow-down-circle';
                                            elseif ($icon_class == 'stock') echo 'sliders';
                                            elseif ($icon_class == 'add') echo 'plus-circle';
                                            elseif ($icon_class == 'edit') echo 'pencil';
                                            elseif ($icon_class == 'delete') echo 'trash';
                                            else echo 'info-circle';
                                        ?>"></i>
                                    </div>
                                    <div class="activity-text">
                                        <strong><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?></strong>
                                        <span class="text-muted"><?php echo htmlspecialchars($activity['action']); ?></span>
                                        <?php if ($activity['details']): ?>
                                            <span class="text-muted">- <?php echo htmlspecialchars(substr($activity['details'], 0, 50)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-time">
                                        <?php 
                                        $time = strtotime($activity['created_at']);
                                        $diff = time() - $time;
                                        if ($diff < 60) echo 'Just now';
                                        elseif ($diff < 3600) echo floor($diff / 60) . 'm ago';
                                        elseif ($diff < 86400) echo floor($diff / 3600) . 'h ago';
                                        else echo date('M d', $time);
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-lightning me-2"></i> Quick Actions
                    </div>
                    <div class="card-body">
                        <div class="quick-action-grid">
                            <a href="/family-store/admin/products/add.php" class="quick-action-btn">
                                <i class="bi bi-plus-circle"></i>
                                <span>Add Product</span>
                            </a>
                            <a href="/family-store/admin/purchases/add.php" class="quick-action-btn">
                                <i class="bi bi-arrow-down-circle"></i>
                                <span>New Purchase</span>
                            </a>
                            <a href="/family-store/admin/stock/adjust.php" class="quick-action-btn">
                                <i class="bi bi-sliders2"></i>
                                <span>Adjust Stock</span>
                            </a>
                            <a href="/family-store/admin/customers/index.php" class="quick-action-btn">
                                <i class="bi bi-person-plus"></i>
                                <span>Manage Customers</span>
                            </a>
                            <a href="/family-store/admin/users/index.php" class="quick-action-btn">
                                <i class="bi bi-people"></i>
                                <span>Manage Users</span>
                            </a>
                            <a href="/family-store/admin/suppliers/add.php" class="quick-action-btn">
                                <i class="bi bi-truck"></i>
                                <span>Add Supplier</span>
                            </a>
                            <a href="/family-store/admin/categories/add.php" class="quick-action-btn">
                                <i class="bi bi-tags"></i>
                                <span>Add Category</span>
                            </a>
                            <a href="/family-store/admin/reports/index.php" class="quick-action-btn">
                                <i class="bi bi-file-bar-graph"></i>
                                <span>View Reports</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Daily Sales Chart
const dailyCtx = document.getElementById('dailySalesChart').getContext('2d');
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
                backgroundColor: 'rgba(102, 126, 234, 0.6)',
                borderColor: 'rgba(102, 126, 234, 1)',
                borderWidth: 2,
                borderRadius: 4,
                yAxisID: 'y'
            },
            {
                label: 'Transactions',
                data: dailyLabels.length ? dailyTransactions : [0],
                type: 'line',
                borderColor: 'rgba(0, 184, 148, 1)',
                backgroundColor: 'rgba(0, 184, 148, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: 'rgba(0, 184, 148, 1)',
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

// Hourly Sales Chart
const hourlyCtx = document.getElementById('hourlySalesChart').getContext('2d');
const hourlyLabels = <?php echo json_encode(array_column($hourly_sales, 'hour')); ?>;
const hourlyRevenue = <?php echo json_encode(array_column($hourly_sales, 'revenue')); ?>;

new Chart(hourlyCtx, {
    type: 'line',
    data: {
        labels: hourlyLabels.length ? hourlyLabels.map(h => h + ':00') : ['No Data'],
        datasets: [{
            label: 'Revenue (<?php echo $currency; ?>)',
            data: hourlyLabels.length ? hourlyRevenue : [0],
            backgroundColor: 'rgba(102, 126, 234, 0.2)',
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 4,
            pointBackgroundColor: 'rgba(102, 126, 234, 1)'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '<?php echo $currency; ?>' + value;
                    },
                    font: { size: 10 }
                }
            },
            x: {
                ticks: {
                    font: { size: 10 },
                    maxTicksLimit: 12
                }
            }
        }
    }
});

// Payment Methods Chart
const paymentCtx = document.getElementById('paymentChart').getContext('2d');
const paymentLabels = <?php echo json_encode(array_column($payment_methods, 'method')); ?>;
const paymentValues = <?php echo json_encode(array_column($payment_methods, 'total')); ?>;
const paymentColors = {
    cash: '#22c55e',
    card: '#3b82f6',
    mobile: '#a855f7',
    credit: '#f59e0b'
};
const colors = paymentLabels.map(label => paymentColors[label] || '#94a3b8');

new Chart(paymentCtx, {
    type: 'doughnut',
    data: {
        labels: paymentLabels.length ? paymentLabels.map(l => l.charAt(0).toUpperCase() + l.slice(1)) : ['No Data'],
        datasets: [{
            data: paymentLabels.length ? paymentValues : [1],
            backgroundColor: paymentLabels.length ? colors : ['#e9ecef'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    padding: 15,
                    font: { size: 11 }
                }
            }
        },
        cutout: '60%'
    }
});
</script>
 
<?php include __DIR__ . '/../includes/footer.php'; ?>