<?php
// admin/reports/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// Get date range
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get all report data
$sales_data = getSalesReport($conn, $start_date, $end_date);
$product_data = getProductSalesReport($conn, $start_date, $end_date);
$category_data = getCategorySalesReport($conn, $start_date, $end_date);
$staff_data = getStaffPerformanceReport($conn, $start_date, $end_date);
$summary = getSalesSummary($conn, $start_date, $end_date);
$inventory_data = getInventoryReport($conn);
$totals = getReportTotals($conn, $start_date, $end_date);

// Prepare chart data
$chart_labels = [];
$chart_revenue = [];
$chart_transactions = [];
foreach ($sales_data as $day) {
    $chart_labels[] = date('M d', strtotime($day['date']));
    $chart_revenue[] = floatval($day['revenue']);
    $chart_transactions[] = intval($day['transactions']);
}

// Calculate trend
$trend = 0;
if (count($sales_data) >= 2) {
    $first_half = array_slice($chart_revenue, 0, floor(count($chart_revenue)/2));
    $second_half = array_slice($chart_revenue, floor(count($chart_revenue)/2));
    $first_avg = count($first_half) > 0 ? array_sum($first_half) / count($first_half) : 0;
    $second_avg = count($second_half) > 0 ? array_sum($second_half) / count($second_half) : 0;
    $trend = $first_avg > 0 ? (($second_avg - $first_avg) / $first_avg) * 100 : 0;
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       REPORTS DASHBOARD - MODERN DESIGN
       ============================================ */
    
    /* Filter Section */
    .filter-section {
        background: #fff;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
        border: 1px solid #e9ecef;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .filter-section .form-control,
    .filter-section .form-select {
        border-radius: 8px;
        font-size: 13px;
        border-color: #e2e8f0;
        padding: 8px 12px;
    }
    .filter-section .form-control:focus,
    .filter-section .form-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .filter-section .btn-primary {
        background: #4f46e5;
        border: none;
        font-weight: 500;
        padding: 8px 24px;
    }
    .filter-section .btn-primary:hover {
        background: #4338ca;
    }
    .filter-section .form-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #64748b;
        margin-bottom: 4px;
    }

    /* Stat Cards */
    .report-stat-card {
        padding: 16px 18px;
        border-radius: 12px;
        background: #fff;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    .report-stat-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        transform: translateY(-2px);
    }
    .report-stat-card .stat-icon {
        font-size: 22px;
        opacity: 0.12;
        position: absolute;
        right: 14px;
        top: 14px;
    }
    .report-stat-card .stat-number {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .report-stat-card .stat-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        margin: 0;
        font-weight: 600;
    }
    .report-stat-card .stat-change {
        font-size: 11px;
        font-weight: 600;
        padding: 2px 10px;
        border-radius: 20px;
        display: inline-block;
        margin-top: 4px;
    }
    .stat-change.positive {
        background: #dcfce7;
        color: #15803d;
    }
    .stat-change.negative {
        background: #fee2e2;
        color: #dc2626;
    }
    .stat-change.neutral {
        background: #f1f5f9;
        color: #64748b;
    }
    .report-stat-card.bg-primary-light {
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-color: #c7d2fe;
    }
    .report-stat-card.bg-primary-light .stat-number { color: #4338ca; }
    .report-stat-card.bg-success-light {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-color: #bbf7d0;
    }
    .report-stat-card.bg-success-light .stat-number { color: #15803d; }
    .report-stat-card.bg-warning-light {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-color: #fde68a;
    }
    .report-stat-card.bg-warning-light .stat-number { color: #b45309; }
    .report-stat-card.bg-info-light {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border-color: #bfdbfe;
    }
    .report-stat-card.bg-info-light .stat-number { color: #1d4ed8; }
    .report-stat-card.bg-purple-light {
        background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
        border-color: #c4b5fd;
    }
    .report-stat-card.bg-purple-light .stat-number { color: #6d28d9; }

    /* Trend Badge */
    .trend-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .trend-badge.up {
        background: #dcfce7;
        color: #15803d;
    }
    .trend-badge.down {
        background: #fee2e2;
        color: #dc2626;
    }
    .trend-badge.flat {
        background: #f1f5f9;
        color: #64748b;
    }

    /* Tabs */
    .report-tabs {
        border-bottom: 2px solid #f1f5f9;
        padding: 0 16px;
    }
    .report-tabs .nav-link {
        border: none;
        color: #94a3b8;
        font-weight: 500;
        font-size: 13px;
        padding: 12px 16px;
        border-radius: 8px 8px 0 0;
        transition: all 0.2s ease;
        position: relative;
    }
    .report-tabs .nav-link:hover {
        color: #1e293b;
        background: #f8fafc;
    }
    .report-tabs .nav-link.active {
        color: #4f46e5;
        background: transparent;
        font-weight: 600;
    }
    .report-tabs .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 3px;
        background: #4f46e5;
        border-radius: 3px 3px 0 0;
    }
    .report-tabs .nav-link i {
        margin-right: 8px;
        font-size: 14px;
    }

    /* Tables */
    .report-table {
        font-size: 13px;
    }
    .report-table thead th {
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
    .report-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .report-table tbody tr:hover {
        background: #f8fafc;
    }
    .report-table .product-name {
        font-weight: 500;
        color: #1e293b;
    }
    .report-table .sku-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
    }
    .report-table .revenue-amount {
        font-weight: 700;
        color: #1e293b;
    }

    /* Payment Badges */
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

    /* Chart Container */
    .chart-container {
        position: relative;
        height: 280px;
        width: 100%;
    }

    /* Scrollable Table */
    .table-scroll {
        max-height: 400px;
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

    /* Export Buttons */
    .btn-export {
        border-radius: 8px;
        padding: 6px 14px;
        font-weight: 500;
        font-size: 12px;
        transition: all 0.2s ease;
    }
    .btn-export i {
        margin-right: 4px;
    }
    .btn-export:hover {
        transform: translateY(-1px);
    }

    /* Tab Content */
    .tab-content {
        padding-top: 20px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .report-stat-card .stat-number {
            font-size: 20px;
        }
        .report-tabs .nav-link {
            font-size: 12px;
            padding: 10px 12px;
        }
        .report-tabs .nav-link i {
            margin-right: 4px;
        }
        .report-table {
            font-size: 12px;
        }
        .report-table thead th,
        .report-table tbody td {
            padding: 6px 8px;
        }
        .filter-section {
            padding: 12px 16px;
        }
        .chart-container {
            height: 200px;
        }
    }
    @media (max-width: 576px) {
        .report-stat-card {
            padding: 12px 14px;
        }
        .report-stat-card .stat-number {
            font-size: 17px;
        }
        .report-stat-card .stat-icon {
            font-size: 18px;
            right: 10px;
            top: 10px;
        }
        .report-tabs .nav-link {
            font-size: 11px;
            padding: 8px 10px;
        }
        .btn-export {
            font-size: 11px;
            padding: 4px 10px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Reports Dashboard</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-calendar-range me-1"></i> 
                    <?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>
                    <span class="badge bg-secondary ms-2"><?php echo count($sales_data); ?> days</span>
                </p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-success btn-export" onclick="exportReport('csv')">
                    <i class="bi bi-file-earmark-spreadsheet"></i> CSV
                </button>
                <button class="btn btn-danger btn-export" onclick="exportReport('pdf')">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </button>
                <button class="btn btn-outline-secondary btn-export" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" id="reportForm" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-calendar3 me-1"></i> Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-calendar3 me-1"></i> End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-clock me-1"></i> Quick Select</label>
                    <select class="form-select" onchange="quickDateSelect(this.value)">
                        <option value="">Custom Range</option>
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="lastmonth">Last Month</option>
                        <option value="quarter">This Quarter</option>
                        <option value="year">This Year</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-1"></i> Generate
                    </button>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="report-stat-card bg-primary-light">
                    <i class="bi bi-cash-stack stat-icon"></i>
                    <p class="stat-label">Total Revenue</p>
                    <h3 class="stat-number"><?php echo $currency; ?> <?php echo number_format($summary['total_revenue'] ?? 0, 0); ?></h3>
                    <div>
                        <span class="stat-change positive">
                            <i class="bi bi-arrow-up"></i> <?php echo $summary['total_transactions'] ?? 0; ?> transactions
                        </span>
                        <?php if ($trend != 0): ?>
                        <span class="trend-badge <?php echo $trend >= 0 ? 'up' : 'down'; ?> ms-1">
                            <?php echo $trend >= 0 ? '↑' : '↓'; ?> <?php echo number_format(abs($trend), 1); ?>%
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="report-stat-card bg-success-light">
                    <i class="bi bi-receipt stat-icon"></i>
                    <p class="stat-label">Average Sale</p>
                    <h3 class="stat-number"><?php echo $currency; ?> <?php echo number_format($summary['average_sale'] ?? 0, 0); ?></h3>
                    <div>
                        <span class="stat-change neutral">
                            <i class="bi bi-clock"></i> <?php echo $summary['active_days'] ?? 0; ?> active days
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="report-stat-card bg-purple-light">
                    <i class="bi bi-arrow-up-down stat-icon"></i>
                    <p class="stat-label">Sale Range</p>
                    <h3 class="stat-number" style="font-size:18px;">
                        <?php echo $currency; ?> <?php echo number_format($summary['min_sale'] ?? 0, 0); ?> - <?php echo $currency; ?> <?php echo number_format($summary['max_sale'] ?? 0, 0); ?>
                    </h3>
                    <div>
                        <span class="stat-change neutral">
                            <i class="bi bi-box"></i> <?php echo $totals['total_products'] ?? 0; ?> products
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="report-stat-card bg-info-light">
                    <i class="bi bi-credit-card stat-icon"></i>
                    <p class="stat-label">Payment Methods</p>
                    <div style="display:flex; flex-wrap:wrap; gap:4px; margin-top:4px;">
                        <?php if (($summary['cash_total'] ?? 0) > 0): ?>
                        <span class="payment-badge cash">Cash <?php echo $currency; ?> <?php echo number_format($summary['cash_total'] ?? 0, 0); ?></span>
                        <?php endif; ?>
                        <?php if (($summary['card_total'] ?? 0) > 0): ?>
                        <span class="payment-badge card">Card <?php echo $currency; ?> <?php echo number_format($summary['card_total'] ?? 0, 0); ?></span>
                        <?php endif; ?>
                        <?php if (($summary['mobile_total'] ?? 0) > 0): ?>
                        <span class="payment-badge mobile">Mobile <?php echo $currency; ?> <?php echo number_format($summary['mobile_total'] ?? 0, 0); ?></span>
                        <?php endif; ?>
                        <?php if (($summary['credit_total'] ?? 0) > 0): ?>
                        <span class="payment-badge credit">Credit <?php echo $currency; ?> <?php echo number_format($summary['credit_total'] ?? 0, 0); ?></span>
                        <?php endif; ?>
                        <?php if (empty(array_filter([$summary['cash_total'] ?? 0, $summary['card_total'] ?? 0, $summary['mobile_total'] ?? 0, $summary['credit_total'] ?? 0]))): ?>
                        <span class="text-muted" style="font-size:12px;">No data</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="stat-change neutral">
                            <i class="bi bi-people"></i> <?php echo $totals['total_staff'] ?? 0; ?> staff
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header p-0" style="background:#fff; border-bottom:2px solid #f1f5f9;">
                <ul class="nav nav-tabs report-tabs" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-tab-pane" type="button" role="tab">
                            <i class="bi bi-graph-up"></i> Sales
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="products-tab" data-bs-toggle="tab" data-bs-target="#products-tab-pane" type="button" role="tab">
                            <i class="bi bi-box"></i> Products
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories-tab-pane" type="button" role="tab">
                            <i class="bi bi-tags"></i> Categories
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="staff-tab" data-bs-toggle="tab" data-bs-target="#staff-tab-pane" type="button" role="tab">
                            <i class="bi bi-people"></i> Staff
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory-tab-pane" type="button" role="tab">
                            <i class="bi bi-clipboard-data"></i> Inventory
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body" style="padding:20px;">
                <div class="tab-content" id="reportTabsContent">
                    <!-- Sales Overview Tab -->
                    <div class="tab-pane fade show active" id="sales-tab-pane" role="tabpanel">
                        <div class="row">
                            <div class="col-12">
                                <div class="chart-container mb-3">
                                    <canvas id="salesChart"></canvas>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="table-scroll">
                                    <table class="table table-hover report-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th class="text-end">Transactions</th>
                                                <th class="text-end">Revenue</th>
                                                <th class="text-end">Average</th>
                                                <th>Payment Methods</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($sales_data)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-3">
                                                        <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                                        No sales data for this period
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($sales_data as $day): ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y', strtotime($day['date'])); ?></td>
                                                        <td class="text-end"><?php echo $day['transactions']; ?></td>
                                                        <td class="text-end revenue-amount"><?php echo $currency; ?> <?php echo number_format($day['revenue'], 0); ?></td>
                                                        <td class="text-end"><?php echo $currency; ?> <?php echo number_format($day['average'], 0); ?></td>
                                                        <td>
                                                            <?php if ($day['cash_total'] > 0): ?>
                                                            <span class="payment-badge cash">C <?php echo $currency; ?> <?php echo number_format($day['cash_total'], 0); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($day['card_total'] > 0): ?>
                                                            <span class="payment-badge card">Cd <?php echo $currency; ?> <?php echo number_format($day['card_total'], 0); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($day['mobile_total'] > 0): ?>
                                                            <span class="payment-badge mobile">M <?php echo $currency; ?> <?php echo number_format($day['mobile_total'], 0); ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($day['credit_total'] > 0): ?>
                                                            <span class="payment-badge credit">Cr <?php echo $currency; ?> <?php echo number_format($day['credit_total'], 0); ?></span>
                                                            <?php endif; ?>
                                                            <?php if (empty(array_filter([$day['cash_total'], $day['card_total'], $day['mobile_total'], $day['credit_total']]))): ?>
                                                            <span class="text-muted" style="font-size:11px;">—</span>
                                                            <?php endif; ?>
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

                    <!-- Products Tab -->
                    <div class="tab-pane fade" id="products-tab-pane" role="tabpanel">
                        <div class="table-scroll">
                            <table class="table table-hover report-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th class="text-center">Sold</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">Avg Price</th>
                                        <th class="text-center">Orders</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($product_data)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-3">
                                                <i class="bi bi-box-seam fs-4 d-block mb-1"></i>
                                                No products sold in this period
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($product_data as $product): ?>
                                            <tr>
                                                <td class="product-name"><?php echo htmlspecialchars($product['name']); ?></td>
                                                <td><span class="sku-badge"><?php echo htmlspecialchars($product['sku']); ?></span></td>
                                                <td><?php echo htmlspecialchars($product['category_name']) ?: '—'; ?></td>
                                                <td class="text-center fw-bold"><?php echo $product['total_quantity']; ?></td>
                                                <td class="text-end revenue-amount"><?php echo $currency; ?> <?php echo number_format($product['total_revenue'], 0); ?></td>
                                                <td class="text-end"><?php echo $currency; ?> <?php echo number_format($product['avg_price'], 0); ?></td>
                                                <td class="text-center"><?php echo $product['times_sold']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Categories Tab -->
                    <div class="tab-pane fade" id="categories-tab-pane" role="tabpanel">
                        <div class="table-scroll">
                            <table class="table table-hover report-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th class="text-center">Transactions</th>
                                        <th class="text-center">Items Sold</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">% of Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($category_data)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">
                                                <i class="bi bi-tags fs-4 d-block mb-1"></i>
                                                No category data available
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $total_revenue = array_sum(array_column($category_data, 'revenue'));
                                        foreach ($category_data as $cat): 
                                        ?>
                                            <tr>
                                                <td class="product-name"><?php echo htmlspecialchars($cat['category_name'] ?? 'Uncategorized'); ?></td>
                                                <td class="text-center"><?php echo $cat['transactions']; ?></td>
                                                <td class="text-center"><?php echo $cat['items_sold']; ?></td>
                                                <td class="text-end revenue-amount"><?php echo $currency; ?> <?php echo number_format($cat['revenue'], 0); ?></td>
                                                <td class="text-end">
                                                    <?php 
                                                    $percentage = $total_revenue > 0 ? ($cat['revenue'] / $total_revenue) * 100 : 0;
                                                    ?>
                                                    <div class="progress" style="height:6px; width:100px; display:inline-block; vertical-align:middle;">
                                                        <div class="progress-bar" role="progressbar" 
                                                             style="width: <?php echo $percentage; ?>%; background: linear-gradient(90deg, #4f46e5, #7c3aed);">
                                                        </div>
                                                    </div>
                                                    <span class="ms-2 fw-bold" style="font-size:12px;"><?php echo number_format($percentage, 1); ?>%</span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Staff Performance Tab -->
                    <div class="tab-pane fade" id="staff-tab-pane" role="tabpanel">
                        <div class="table-scroll">
                            <table class="table table-hover report-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Staff</th>
                                        <th class="text-center">Sales</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">Average</th>
                                        <th class="text-center">Active Days</th>
                                        <th>Range</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($staff_data)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-3">
                                                <i class="bi bi-people fs-4 d-block mb-1"></i>
                                                No staff activity in this period
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($staff_data as $staff): ?>
                                            <tr>
                                                <td>
                                                    <span class="product-name"><?php echo htmlspecialchars($staff['full_name']); ?></span>
                                                    <br>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($staff['username']); ?></small>
                                                </td>
                                                <td class="text-center fw-bold"><?php echo $staff['transactions']; ?></td>
                                                <td class="text-end revenue-amount"><?php echo $currency; ?> <?php echo number_format($staff['revenue'], 0); ?></td>
                                                <td class="text-end"><?php echo $currency; ?> <?php echo number_format($staff['average_sale'], 0); ?></td>
                                                <td class="text-center"><?php echo $staff['active_days']; ?></td>
                                                <td>
                                                    <span style="font-size:12px;">
                                                        <?php echo $currency; ?> <?php echo number_format($staff['min_sale'], 0); ?> - <?php echo $currency; ?> <?php echo number_format($staff['max_sale'], 0); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Inventory Tab -->
                    <div class="tab-pane fade" id="inventory-tab-pane" role="tabpanel">
                        <div class="table-scroll">
                            <table class="table table-hover report-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th class="text-end">Stock</th>
                                        <th class="text-end">Cost Value</th>
                                        <th class="text-end">Potential Revenue</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($inventory_data)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-3">
                                                <i class="bi bi-box-seam fs-4 d-block mb-1"></i>
                                                No products found
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($inventory_data as $item): ?>
                                            <tr>
                                                <td class="product-name"><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td><span class="sku-badge"><?php echo htmlspecialchars($item['sku']); ?></span></td>
                                                <td><?php echo htmlspecialchars($item['category_name']) ?: '—'; ?></td>
                                                <td class="text-end">
                                                    <?php if ($item['quantity'] <= 0): ?>
                                                        <span class="text-danger fw-bold"><?php echo $item['quantity']; ?></span>
                                                    <?php elseif ($item['quantity'] <= $item['min_quantity']): ?>
                                                        <span class="text-warning fw-bold"><?php echo $item['quantity']; ?></span>
                                                    <?php else: ?>
                                                        <span class="text-success fw-bold"><?php echo $item['quantity']; ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end"><?php echo $currency; ?> <?php echo number_format($item['stock_value'], 0); ?></td>
                                                <td class="text-end"><?php echo $currency; ?> <?php echo number_format($item['potential_revenue'], 0); ?></td>
                                                <td>
                                                    <?php if ($item['stock_status'] == 'Out of Stock'): ?>
                                                        <span class="badge bg-danger">Out of Stock</span>
                                                    <?php elseif ($item['stock_status'] == 'Low Stock'): ?>
                                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">In Stock</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3 pt-2 border-top">
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <small class="text-muted">
                                        <i class="bi bi-box me-1"></i> Total Items: 
                                        <strong><?php echo array_sum(array_column($inventory_data, 'quantity')); ?></strong>
                                    </small>
                                </div>
                                <div class="col-md-4 text-center">
                                    <small class="text-muted">
                                        <i class="bi bi-cash me-1"></i> Stock Value: 
                                        <strong><?php echo $currency; ?> <?php echo number_format(array_sum(array_column($inventory_data, 'stock_value')), 0); ?></strong>
                                    </small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <small class="text-muted">
                                        <i class="bi bi-graph-up me-1"></i> Potential Revenue: 
                                        <strong><?php echo $currency; ?> <?php echo number_format(array_sum(array_column($inventory_data, 'potential_revenue')), 0); ?></strong>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Quick Date Select
function quickDateSelect(value) {
    if (!value) return;
    const today = new Date();
    let start = new Date();
    let end = new Date();
    
    switch(value) {
        case 'today':
            start = today;
            end = today;
            break;
        case 'yesterday':
            start = new Date(today);
            start.setDate(start.getDate() - 1);
            end = start;
            break;
        case 'week':
            start = new Date(today);
            start.setDate(start.getDate() - start.getDay());
            end = today;
            break;
        case 'month':
            start = new Date(today.getFullYear(), today.getMonth(), 1);
            end = today;
            break;
        case 'lastmonth':
            start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            end = new Date(today.getFullYear(), today.getMonth(), 0);
            break;
        case 'quarter':
            const quarter = Math.floor(today.getMonth() / 3);
            start = new Date(today.getFullYear(), quarter * 3, 1);
            end = today;
            break;
        case 'year':
            start = new Date(today.getFullYear(), 0, 1);
            end = today;
            break;
        default:
            return;
    }
    
    document.querySelector('input[name="start_date"]').value = formatDate(start);
    document.querySelector('input[name="end_date"]').value = formatDate(end);
    document.getElementById('reportForm').submit();
}

function formatDate(date) {
    return date.toISOString().split('T')[0];
}

// Sales Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    const labels = <?php echo json_encode($chart_labels); ?>;
    const revenue = <?php echo json_encode($chart_revenue); ?>;
    const transactions = <?php echo json_encode($chart_transactions); ?>;
    
    const hasData = labels.length > 0 && revenue.some(v => v > 0);
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: hasData ? labels : ['No Data'],
            datasets: [
                {
                    label: 'Revenue (<?php echo $currency; ?>)',
                    data: hasData ? revenue : [0],
                    backgroundColor: 'rgba(79, 70, 229, 0.65)',
                    borderColor: 'rgba(79, 70, 229, 1)',
                    borderWidth: 2,
                    borderRadius: 4,
                    order: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Transactions',
                    data: hasData ? transactions : [0],
                    type: 'line',
                    borderColor: 'rgba(34, 197, 94, 1)',
                    backgroundColor: 'rgba(34, 197, 94, 0.08)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: 'rgba(34, 197, 94, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    order: 0,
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
                        padding: 16,
                        font: { size: 12, weight: '500' }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            let value = context.raw;
                            if (context.dataset.label.includes('Revenue')) {
                                return label + ': <?php echo $currency; ?> ' + value.toFixed(0);
                            }
                            return label + ': ' + value;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    grid: { color: 'rgba(0,0,0,0.04)' },
                    ticks: {
                        callback: function(value) {
                            return '<?php echo $currency; ?>' + value.toLocaleString();
                        },
                        font: { size: 11 }
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        font: { size: 11 },
                        stepSize: 1
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
});

// Export functions
function exportReport(type) {
    const startDate = document.querySelector('input[name="start_date"]').value;
    const endDate = document.querySelector('input[name="end_date"]').value;
    
    if (type === 'csv') {
        exportCSV(startDate, endDate);
    } else if (type === 'pdf') {
        exportPDF(startDate, endDate);
    }
}

function exportCSV(startDate, endDate) {
    const activeTab = document.querySelector('.tab-pane.active');
    const table = activeTab.querySelector('table');
    
    if (!table) {
        alert('No data to export');
        return;
    }
    
    let csv = '';
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = [];
        cols.forEach(col => {
            let text = col.innerText.trim();
            text = text.replace(/<?php echo $currency; ?>/g, '').trim();
            if (text.includes(',')) {
                text = text.replace(/,/g, '');
            }
            rowData.push('"' + text + '"');
        });
        csv += rowData.join(',') + '\n';
    });
    
    const header = 'Report Period: ' + startDate + ' to ' + endDate + '\n\n';
    csv = header + csv;
    
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'report_' + startDate + '_to_' + endDate + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}

function exportPDF(startDate, endDate) {
    window.print();
}

// Auto-submit on date change
document.querySelector('input[name="start_date"]').addEventListener('change', function() {
    if (this.value && document.querySelector('input[name="end_date"]').value) {
        document.getElementById('reportForm').submit();
    }
});
document.querySelector('input[name="end_date"]').addEventListener('change', function() {
    if (this.value && document.querySelector('input[name="start_date"]').value) {
        document.getElementById('reportForm').submit();
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>