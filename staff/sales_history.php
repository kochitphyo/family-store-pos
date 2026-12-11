<?php
// staff/sales_history.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

$currency = getSetting($conn, 'currency') ?? 'Ks';
$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Get filter parameters
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : 'today';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build date filter
$date_condition = '';
switch ($filter_date) {
    case 'today':
        $date_condition = "DATE(s.sale_date) = CURDATE()";
        break;
    case 'yesterday':
        $date_condition = "DATE(s.sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        break;
    case 'week':
        $date_condition = "YEARWEEK(s.sale_date) = YEARWEEK(CURDATE())";
        break;
    case 'month':
        $date_condition = "MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())";
        break;
    case 'custom':
        if (!empty($start_date) && !empty($end_date)) {
            $date_condition = "DATE(s.sale_date) BETWEEN '$start_date' AND '$end_date'";
        } else {
            $date_condition = "DATE(s.sale_date) = CURDATE()";
            $filter_date = 'today';
        }
        break;
    default:
        $date_condition = "DATE(s.sale_date) = CURDATE()";
        $filter_date = 'today';
}

// Build search condition
$search_condition = '';
if (!empty($search)) {
    $search_condition = "AND (s.sale_no LIKE '%$search%' OR u.full_name LIKE '%$search%')";
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get sales with filters
if ($is_admin) {
    $sql = "
        SELECT s.*, u.full_name as cashier,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.status = 'completed' 
        AND $date_condition
        $search_condition
        ORDER BY s.sale_id DESC
    ";
    $count_sql = "
        SELECT COUNT(*) as total 
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.status = 'completed' 
        AND $date_condition
        $search_condition
    ";
} else {
    $sql = "
        SELECT s.*, u.full_name as cashier,
               (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.user_id = ? AND s.status = 'completed' 
        AND $date_condition
        $search_condition
        ORDER BY s.sale_id DESC
    ";
    $count_sql = "
        SELECT COUNT(*) as total 
        FROM sales s
        WHERE s.user_id = ? AND s.status = 'completed' 
        AND $date_condition
        $search_condition
    ";
}

// Get paginated sales
if ($is_admin) {
    $stmt = $conn->prepare($sql . " LIMIT " . intval($per_page) . " OFFSET " . intval($offset));
    $stmt->execute();
    $sales = $stmt->fetchAll();
    
    $stmt = $conn->prepare($count_sql);
    $stmt->execute();
    $total_sales = $stmt->fetch()['total'];
} else {
    $stmt = $conn->prepare($sql . " LIMIT " . intval($per_page) . " OFFSET " . intval($offset));
    $stmt->execute([$user_id]);
    $sales = $stmt->fetchAll();
    
    $stmt = $conn->prepare($count_sql);
    $stmt->execute([$user_id]);
    $total_sales = $stmt->fetch()['total'];
}

$total_pages = ceil($total_sales / $per_page);

// Get summary statistics
if ($is_admin) {
    $stats_sql = "
        SELECT 
            COUNT(*) as total_transactions,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as average_sale,
            MAX(total_amount) as max_sale,
            MIN(total_amount) as min_sale,
            SUM(CASE WHEN LOWER(payment_method) = 'cash' THEN total_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN LOWER(payment_method) = 'card' THEN total_amount ELSE 0 END) as card_total,
            SUM(CASE WHEN LOWER(payment_method) = 'mobile' THEN total_amount ELSE 0 END) as mobile_total,
            SUM(CASE WHEN LOWER(payment_method) = 'credit' THEN total_amount ELSE 0 END) as credit_total
        FROM sales s
        WHERE s.status = 'completed' AND $date_condition
    ";
    $stmt = $conn->prepare($stats_sql);
    $stmt->execute();
    $stats = $stmt->fetch();
} else {
    $stats_sql = "
        SELECT 
            COUNT(*) as total_transactions,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as average_sale,
            MAX(total_amount) as max_sale,
            MIN(total_amount) as min_sale,
            SUM(CASE WHEN LOWER(payment_method) = 'cash' THEN total_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN LOWER(payment_method) = 'card' THEN total_amount ELSE 0 END) as card_total,
            SUM(CASE WHEN LOWER(payment_method) = 'mobile' THEN total_amount ELSE 0 END) as mobile_total,
            SUM(CASE WHEN LOWER(payment_method) = 'credit' THEN total_amount ELSE 0 END) as credit_total
        FROM sales s
        WHERE s.user_id = ? AND s.status = 'completed' AND $date_condition
    ";
    $stmt = $conn->prepare($stats_sql);
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
}

// Get daily breakdown for chart
if ($is_admin) {
    $daily_sql = "
        SELECT DATE(s.sale_date) as date, 
               COUNT(*) as transactions,
               SUM(total_amount) as revenue
        FROM sales s
        WHERE s.status = 'completed' AND $date_condition
        GROUP BY DATE(s.sale_date)
        ORDER BY date DESC
        LIMIT 7
    ";
    $stmt = $conn->prepare($daily_sql);
    $stmt->execute();
    $daily_stats = $stmt->fetchAll();
} else {
    $daily_sql = "
        SELECT DATE(s.sale_date) as date, 
               COUNT(*) as transactions,
               SUM(total_amount) as revenue
        FROM sales s
        WHERE s.user_id = ? AND s.status = 'completed' AND $date_condition
        GROUP BY DATE(s.sale_date)
        ORDER BY date DESC
        LIMIT 7
    ";
    $stmt = $conn->prepare($daily_sql);
    $stmt->execute([$user_id]);
    $daily_stats = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* ============================================
       SALES HISTORY - MODERN DESIGN
       ============================================ */
    
    /* Filter Card */
    .filter-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        border: 1px solid #e9ecef;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .filter-card .form-control,
    .filter-card .form-select {
        border-radius: 8px;
        font-size: 13px;
        border-color: #e2e8f0;
        padding: 8px 12px;
    }
    .filter-card .form-control:focus,
    .filter-card .form-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .filter-card .btn {
        border-radius: 8px;
        font-weight: 500;
        font-size: 13px;
        padding: 8px 16px;
    }
    .filter-card .btn-primary {
        background: #4f46e5;
        border: none;
    }
    .filter-card .btn-primary:hover {
        background: #4338ca;
    }
    .filter-card .btn-clear {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .filter-card .btn-clear:hover {
        background: #e2e8f0;
    }

    /* Stats Cards - Compact */
    .stats-card {
        padding: 12px 16px;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
        min-height: 70px;
    }
    .stats-card:hover {
        box-shadow: 0 2px 12px rgba(0,0,0,0.05);
    }
    .stats-card .stats-number {
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .stats-card .stats-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        margin: 0;
        font-weight: 600;
    }
    .stats-card .stats-icon {
        font-size: 24px;
        opacity: 0.15;
    }
    .stats-card.bg-primary-light {
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-color: #c7d2fe;
    }
    .stats-card.bg-primary-light .stats-number { color: #4338ca; }
    .stats-card.bg-success-light {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-color: #bbf7d0;
    }
    .stats-card.bg-success-light .stats-number { color: #15803d; }
    .stats-card.bg-warning-light {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-color: #fde68a;
    }
    .stats-card.bg-warning-light .stats-number { color: #b45309; }
    .stats-card.bg-info-light {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border-color: #bfdbfe;
    }
    .stats-card.bg-info-light .stats-number { color: #1d4ed8; }

    /* Payment Badges - Clean */
    .payment-badge {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
        white-space: nowrap;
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

    /* Payment Summary - Compact Grid */
    .payment-summary {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px 12px;
        margin-top: 4px;
    }
    .payment-summary .payment-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        padding: 2px 0;
    }
    .payment-summary .payment-item .pay-label {
        color: #64748b;
    }
    .payment-summary .payment-item .pay-amount {
        font-weight: 600;
        color: #1e293b;
    }

    /* Sales Table - Compact */
    .sales-table {
        font-size: 13px;
    }
    .sales-table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 10px 12px;
        border-bottom: 2px solid #e9ecef;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .sales-table tbody td {
        padding: 10px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .sales-table tbody tr:hover {
        background: #f8fafc;
    }
    .sales-table .sale-no {
        font-weight: 600;
        color: #1e293b;
        font-size: 13px;
    }
    .sales-table .cashier-name {
        color: #475569;
        font-size: 13px;
    }
    .sales-table .item-count-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    .sales-table .total-amount {
        font-weight: 700;
        color: #1e293b;
        font-size: 14px;
    }
    .sales-table .date-display {
        font-size: 12px;
        color: #94a3b8;
        white-space: nowrap;
    }
    .sales-table .date-display .time {
        font-size: 10px;
        color: #cbd5e1;
    }

    /* Daily Breakdown - Compact */
    .daily-breakdown {
        font-size: 13px;
    }
    .daily-breakdown thead th {
        background: #f8fafc;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        padding: 8px 12px;
    }
    .daily-breakdown tbody td {
        padding: 6px 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .daily-breakdown .day-revenue {
        font-weight: 600;
        color: #1e293b;
    }
    .daily-breakdown .day-transactions {
        color: #64748b;
    }

    /* Pagination - Clean */
    .pagination-custom {
        display: flex;
        justify-content: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .pagination-custom .page-link {
        color: #475569;
        border-radius: 8px;
        padding: 6px 14px;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: all 0.2s ease;
        font-size: 13px;
        min-width: 36px;
        text-align: center;
        background: #fff;
    }
    .pagination-custom .page-link:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }
    .pagination-custom .page-link.active {
        background: #4f46e5;
        color: #fff;
        border-color: #4f46e5;
    }
    .pagination-custom .page-link.disabled {
        opacity: 0.4;
        pointer-events: none;
        background: #f8fafc;
    }
    .pagination-info {
        font-size: 12px;
        color: #94a3b8;
        text-align: center;
        margin-top: 10px;
    }

    /* Action Buttons */
    .action-btn-sm {
        padding: 4px 8px;
        border-radius: 6px;
        border: 1px solid transparent;
        background: transparent;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .action-btn-sm:hover {
        background: #f1f5f9;
    }
    .action-btn-sm.view:hover {
        color: #4f46e5;
        background: #eef2ff;
    }
    .action-btn-sm.print:hover {
        color: #059669;
        background: #dcfce7;
    }

    /* Scrollable Table Container */
    .table-scroll {
        overflow-x: auto;
        max-height: 600px;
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

    /* No Data */
    .no-data {
        text-align: center;
        padding: 30px 20px;
        color: #94a3b8;
    }
    .no-data i {
        font-size: 36px;
        display: block;
        margin-bottom: 8px;
        opacity: 0.3;
    }
    .no-data p {
        font-size: 14px;
        margin: 0;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stats-card .stats-number {
            font-size: 17px;
        }
        .sales-table {
            font-size: 12px;
        }
        .sales-table thead th,
        .sales-table tbody td {
            padding: 6px 8px;
        }
        .payment-summary {
            grid-template-columns: 1fr;
            gap: 2px;
        }
        .filter-card {
            padding: 12px 16px;
        }
        .filter-card .row {
            gap: 8px;
        }
    }
    @media (max-width: 576px) {
        .stats-card {
            min-height: 60px;
            padding: 10px 14px;
        }
        .stats-card .stats-number {
            font-size: 15px;
        }
        .sales-table .sale-no {
            font-size: 12px;
        }
        .sales-table .total-amount {
            font-size: 13px;
        }
        .pagination-custom .page-link {
            padding: 4px 10px;
            font-size: 12px;
            min-width: 30px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Sales History</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-calendar3 me-1"></i> 
                    <?php 
                    switch ($filter_date) {
                        case 'today': echo 'Today\'s transactions'; break;
                        case 'yesterday': echo 'Yesterday\'s transactions'; break;
                        case 'week': echo 'This week\'s transactions'; break;
                        case 'month': echo 'This month\'s transactions'; break;
                        case 'custom': 
                            if (!empty($start_date) && !empty($end_date)) {
                                echo date('M d', strtotime($start_date)) . ' - ' . date('M d', strtotime($end_date));
                            } else {
                                echo 'Today';
                            }
                            break;
                        default: echo 'All transactions';
                    }
                    ?>
                    <span class="badge bg-secondary ms-2"><?php echo $total_sales; ?> sales</span>
                </p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print
                </button>
                <?php if (!$is_admin): ?>
                    <a href="pos.php" class="btn btn-primary btn-sm">
                        <i class="bi bi-cart-plus me-1"></i> New Sale
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card">
            <form method="GET" action="" id="filterForm" class="row g-2 align-items-end">
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-bold mb-1">Date Range</label>
                    <select name="filter_date" class="form-select" id="filterDate" onchange="handleFilterChange()">
                        <option value="today" <?php echo $filter_date == 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="yesterday" <?php echo $filter_date == 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                        <option value="week" <?php echo $filter_date == 'week' ? 'selected' : ''; ?>>This Week</option>
                        <option value="month" <?php echo $filter_date == 'month' ? 'selected' : ''; ?>>This Month</option>
                        <option value="custom" <?php echo $filter_date == 'custom' ? 'selected' : ''; ?>>Custom</option>
                    </select>
                </div>
                <div class="col-md-2 col-6" id="dateRange" style="<?php echo $filter_date == 'custom' ? '' : 'display:none;'; ?>">
                    <label class="form-label small fw-bold mb-1">From</label>
                    <input type="date" name="start_date" class="form-control" id="startDate" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-2 col-6" id="dateRangeEnd" style="<?php echo $filter_date == 'custom' ? '' : 'display:none;'; ?>">
                    <label class="form-label small fw-bold mb-1">To</label>
                    <input type="date" name="end_date" class="form-control" id="endDate" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-4 col-12">
                    <label class="form-label small fw-bold mb-1">Search</label>
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute" style="left:12px; top:50%; transform:translateY(-50%); color:#94a3b8;"></i>
                        <input type="text" name="search" class="form-control" placeholder="Search by sale no. or cashier..." 
                               style="padding-left:36px;" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2 col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <?php if ($search || $filter_date != 'today'): ?>
                            <a href="sales_history.php" class="btn btn-clear">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-2 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-primary-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Revenue</p>
                            <h3 class="stats-number"><?php echo $currency; ?> <?php echo number_format($stats['total_revenue'] ?? 0, 0); ?></h3>
                        </div>
                        <i class="bi bi-cash-stack stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-success-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Transactions</p>
                            <h3 class="stats-number"><?php echo number_format($stats['total_transactions'] ?? 0); ?></h3>
                        </div>
                        <i class="bi bi-receipt stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-warning-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Average Sale</p>
                            <h3 class="stats-number"><?php echo $currency; ?> <?php echo number_format($stats['average_sale'] ?? 0, 0); ?></h3>
                        </div>
                        <i class="bi bi-bar-chart stats-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card bg-info-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stats-label">Payment Methods</p>
                            <div class="payment-summary">
                                <div class="payment-item">
                                    <span class="pay-label">Cash</span>
                                    <span class="pay-amount"><?php echo $currency; ?> <?php echo number_format($stats['cash_total'] ?? 0, 0); ?></span>
                                </div>
                                <div class="payment-item">
                                    <span class="pay-label">Card</span>
                                    <span class="pay-amount"><?php echo $currency; ?> <?php echo number_format($stats['card_total'] ?? 0, 0); ?></span>
                                </div>
                                <div class="payment-item">
                                    <span class="pay-label">Mobile</span>
                                    <span class="pay-amount"><?php echo $currency; ?> <?php echo number_format($stats['mobile_total'] ?? 0, 0); ?></span>
                                </div>
                                <div class="payment-item">
                                    <span class="pay-label">Credit</span>
                                    <span class="pay-amount"><?php echo $currency; ?> <?php echo number_format($stats['credit_total'] ?? 0, 0); ?></span>
                                </div>
                            </div>
                        </div>
                        <i class="bi bi-credit-card stats-icon" style="font-size:20px;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Breakdown -->
        <?php if (!empty($daily_stats)): ?>
        <div class="card mb-4">
            <div class="card-header" style="padding:10px 16px; background:transparent; border-bottom:2px solid #f1f5f9;">
                <i class="bi bi-calendar-week me-2"></i> Daily Breakdown
                <span class="badge bg-secondary ms-2">Last 7 days</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm daily-breakdown mb-0">
                        <thead>
                            <tr>
                                <th style="padding-left:16px;">Date</th>
                                <th class="text-end">Transactions</th>
                                <th class="text-end">Revenue</th>
                                <th class="text-end">Average</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_stats as $day): ?>
                                <tr>
                                    <td style="padding-left:16px; font-weight:500;">
                                        <?php echo date('M d, Y', strtotime($day['date'])); ?>
                                    </td>
                                    <td class="text-end day-transactions"><?php echo $day['transactions']; ?></td>
                                    <td class="text-end day-revenue"><?php echo $currency; ?> <?php echo number_format($day['revenue'], 0); ?></td>
                                    <td class="text-end text-muted"><?php echo $currency; ?> <?php echo number_format($day['transactions'] > 0 ? $day['revenue'] / $day['transactions'] : 0, 0); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Sales Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:transparent; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-clock-history me-2"></i> Sales Records
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_sales; ?> records</span>
                    <?php if ($is_admin): ?>
                        <span class="badge bg-info ms-1">All Staff</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-scroll">
                    <table class="table table-hover sales-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th style="min-width:140px;">Sale No.</th>
                                <th style="min-width:120px;">Cashier</th>
                                <th class="text-center" style="width:70px;">Items</th>
                                <th class="text-end" style="min-width:100px;">Total</th>
                                <th class="text-end" style="min-width:100px;">Paid</th>
                                <th style="min-width:90px;">Payment</th>
                                <th style="min-width:130px;">Date</th>
                                <th class="text-center" style="width:100px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sales)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="no-data">
                                            <i class="bi bi-inbox"></i>
                                            <p>No sales found for this period</p>
                                            <small class="text-muted">Try adjusting your filters</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($sales as $index => $sale): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <span class="sale-no"><?php echo htmlspecialchars($sale['sale_no']); ?></span>
                                        </td>
                                        <td>
                                            <span class="cashier-name"><?php echo htmlspecialchars($sale['cashier']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="item-count-badge"><?php echo $sale['item_count']; ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="total-amount"><?php echo $currency; ?> <?php echo number_format($sale['total_amount'], 0); ?></span>
                                        </td>
                                        <td class="text-end text-muted">
                                            <?php echo $currency; ?> <?php echo number_format($sale['paid_amount'], 0); ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $method = strtolower($sale['payment_method']);
                                            ?>
                                            <span class="payment-badge <?php echo $method; ?>">
                                                <?php echo ucfirst($method); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="date-display">
                                                <?php echo date('M d, Y', strtotime($sale['sale_date'])); ?>
                                                <span class="time"><?php echo date('H:i', strtotime($sale['sale_date'])); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <a href="sale_details.php?id=<?php echo $sale['sale_id']; ?>" 
                                               class="action-btn-sm view" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="sale_details.php?id=<?php echo $sale['sale_id']; ?>&print=1" 
                                               class="action-btn-sm print" title="Print Receipt" target="_blank">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="card-footer" style="padding:12px 16px; border-top:1px solid #f1f5f9;">
                    <div class="pagination-custom">
                        <?php if ($page > 1): ?>
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="bi bi-chevron-left"></i></span>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <a class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>" 
                               href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="pagination-info">
                        Showing <?php echo count($sales); ?> of <?php echo $total_sales; ?> sales
                        <?php if ($search): ?>
                            <span class="text-muted">(filtered)</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Section - Admin Only -->
        <?php if ($is_admin): ?>
        <div class="card mt-3">
            <div class="card-body" style="padding:12px 16px;">
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i> 
                            Showing data for: 
                            <strong>
                                <?php 
                                switch ($filter_date) {
                                    case 'today': echo 'Today'; break;
                                    case 'yesterday': echo 'Yesterday'; break;
                                    case 'week': echo 'This Week'; break;
                                    case 'month': echo 'This Month'; break;
                                    case 'custom': 
                                        if (!empty($start_date) && !empty($end_date)) {
                                            echo date('M d, Y', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date));
                                        } else {
                                            echo 'Today';
                                        }
                                        break;
                                    default: echo 'All Time';
                                }
                                ?>
                            </strong>
                            <span class="badge bg-danger ms-2">Admin Only</span>
                        </small>
                    </div>
                    <div class="col-md-5 text-end">
                        <button class="btn btn-success btn-sm" onclick="exportSales('csv')">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> CSV
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="exportSales('pdf')">
                            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Handle filter change - don't auto-submit for custom
function handleFilterChange() {
    const filterVal = document.getElementById('filterDate').value;
    const dateRange = document.getElementById('dateRange');
    const dateRangeEnd = document.getElementById('dateRangeEnd');
    
    if (filterVal === 'custom') {
        dateRange.style.display = 'block';
        dateRangeEnd.style.display = 'block';
    } else {
        dateRange.style.display = 'none';
        dateRangeEnd.style.display = 'none';
        document.getElementById('filterForm').submit();
    }
}

// Auto-submit on date change (only when both dates are filled)
document.getElementById('startDate').addEventListener('change', function() {
    const endDate = document.getElementById('endDate').value;
    if (this.value && endDate) {
        document.getElementById('filterForm').submit();
    }
});

document.getElementById('endDate').addEventListener('change', function() {
    const startDate = document.getElementById('startDate').value;
    if (startDate && this.value) {
        document.getElementById('filterForm').submit();
    }
});

// Search on Enter key
document.querySelector('input[name="search"]').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('filterForm').submit();
    }
});

// Export function - Admin only
function exportSales(type) {
    const startDate = document.querySelector('input[name="start_date"]').value;
    const endDate = document.querySelector('input[name="end_date"]').value;
    const search = document.querySelector('input[name="search"]').value;
    const filterDate = document.getElementById('filterDate').value;
    
    let url = '/family-store/admin/export_sales.php?type=' + type + '&filter_date=' + filterDate;
    
    if (filterDate === 'custom') {
        url += '&start_date=' + startDate + '&end_date=' + endDate;
    }
    
    if (search) {
        url += '&search=' + encodeURIComponent(search);
    }
    
    window.location.href = url;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>