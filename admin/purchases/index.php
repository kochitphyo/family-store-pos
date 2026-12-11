<?php
// admin/purchases/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// ============================================
// PAGINATION
// ============================================
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// ============================================
// BUILD QUERY
// ============================================
$where_conditions = [];
$params = [];

// Search condition
if (!empty($search)) {
    $where_conditions[] = "(p.purchase_no LIKE ? OR s.name LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Date range filter
if (!empty($date_from)) {
    $where_conditions[] = "DATE(p.purchase_date) >= ?";
    $params[] = $date_from;
}
if (!empty($date_to)) {
    $where_conditions[] = "DATE(p.purchase_date) <= ?";
    $params[] = $date_to;
}

// Only show completed purchases
$where_conditions[] = "p.status = 'completed'";

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// ============================================
// GET TOTAL COUNT FOR PAGINATION
// ============================================
$count_sql = "
    SELECT COUNT(*) as total 
    FROM purchases p
    LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
    $where_sql
";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_purchases = $stmt->fetch()['total'];
$total_pages = ceil($total_purchases / $per_page);

// ============================================
// GET PAGINATED PURCHASES
// ============================================
$sql = "
    SELECT p.*, s.name as supplier_name, u.full_name as created_by,
           (SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.purchase_id) as item_count
    FROM purchases p
    LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
    LEFT JOIN users u ON p.user_id = u.user_id
    $where_sql
    ORDER BY p.purchase_id DESC
    LIMIT " . intval($per_page) . " OFFSET " . intval($offset) . "
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PURCHASE MANAGEMENT - MODERN DESIGN
       ============================================ */
    
    /* Filter Section */
    .filter-section {
        background: #fff;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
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
    .filter-section .form-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .filter-section .btn-primary {
        background: #4f46e5;
        border: none;
        font-weight: 500;
        font-size: 13px;
    }
    .filter-section .btn-primary:hover {
        background: #4338ca;
    }
    .filter-section .btn-clear {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
        font-weight: 500;
        font-size: 13px;
        padding: 8px 16px;
        border-radius: 8px;
    }
    .filter-section .btn-clear:hover {
        background: #e2e8f0;
    }
    .filter-section .date-range-inputs {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    .filter-section .date-range-inputs input {
        flex: 1;
        min-width: 0;
    }
    .filter-section .date-range-inputs span {
        color: #94a3b8;
        font-size: 13px;
        font-weight: 500;
    }

    /* Status Badge */
    .status-badge {
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .status-badge.completed {
        background: #dcfce7;
        color: #15803d;
    }
    .status-badge.completed i {
        color: #22c55e;
    }

    /* Purchase Icon */
    .purchase-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    /* Action Buttons */
    .action-btn {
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
        width: 30px;
        height: 30px;
    }
    .action-btn:hover {
        background: #f1f5f9;
    }
    .action-btn.view:hover {
        color: #4f46e5;
        background: #eef2ff;
    }

    /* Filter Badges */
    .filter-badge {
        background: #f1f5f9;
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 12px;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .filter-badge .remove {
        color: #94a3b8;
        cursor: pointer;
        text-decoration: none;
        font-weight: 700;
    }
    .filter-badge .remove:hover {
        color: #dc2626;
    }

    /* Table */
    .purchases-table {
        font-size: 13px;
    }
    .purchases-table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 10px 12px;
        border-bottom: 2px solid #e9ecef;
        white-space: nowrap;
    }
    .purchases-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .purchases-table tbody tr:hover {
        background: #f8fafc;
    }
    .purchases-table .purchase-no {
        font-weight: 600;
        color: #1e293b;
        font-size: 13px;
    }
    .purchases-table .created-by {
        font-size: 11px;
        color: #94a3b8;
    }
    .purchases-table .supplier-name {
        color: #475569;
        font-weight: 500;
    }
    .purchases-table .item-count-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
    }
    .purchases-table .amount-cell {
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
    }
    .purchases-table .subtotal-amount {
        font-size: 13px;
        color: #64748b;
    }
    .purchases-table .grand-total-amount {
        font-weight: 700;
        color: #1e293b;
        font-size: 15px;
    }
    .purchases-table .date-text {
        font-size: 12px;
        color: #94a3b8;
        white-space: nowrap;
    }

    /* Pagination */
    .pagination-custom {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .pagination-custom .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .pagination-custom .page-link:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #1e293b;
    }
    .pagination-custom .page-link.active {
        background: #4f46e5;
        color: #fff;
        border-color: #4f46e5;
        box-shadow: 0 2px 8px rgba(79,70,229,0.3);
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

    /* No Data */
    .no-purchases-found {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }
    .no-purchases-found i {
        font-size: 48px;
        display: block;
        margin-bottom: 12px;
        opacity: 0.3;
    }
    .no-purchases-found h5 {
        color: #64748b;
        margin-bottom: 4px;
    }
    .no-purchases-found p {
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .purchases-table .hide-tablet {
            display: none;
        }
    }
    @media (max-width: 768px) {
        .purchases-table {
            font-size: 12px;
        }
        .purchases-table thead th,
        .purchases-table tbody td {
            padding: 6px 8px;
        }
        .purchase-icon {
            width: 28px;
            height: 28px;
            font-size: 13px;
        }
        .filter-section {
            padding: 12px 16px;
        }
        .filter-section .date-range-inputs {
            flex-wrap: wrap;
        }
        .filter-section .date-range-inputs input {
            min-width: 100px;
        }
        .action-btn {
            width: 26px;
            height: 26px;
            font-size: 12px;
        }
        .purchases-table .hide-mobile {
            display: none;
        }
        .purchases-table .grand-total-amount {
            font-size: 13px;
        }
        .pagination-custom .page-link {
            min-width: 32px;
            height: 32px;
            font-size: 12px;
            padding: 0 8px;
        }
    }
    @media (max-width: 576px) {
        .filter-section .btn-clear {
            padding: 6px 12px;
            font-size: 12px;
        }
        .filter-section .date-range-inputs {
            flex-direction: column;
            gap: 4px;
        }
        .filter-section .date-range-inputs span {
            display: none;
        }
        .pagination-custom .page-link {
            min-width: 28px;
            height: 28px;
            font-size: 11px;
            padding: 0 6px;
        }
        .purchases-table .purchase-no {
            font-size: 12px;
        }
        .purchases-table .amount-cell {
            font-size: 12px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Purchase Management</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-receipt me-1"></i> Manage supplier purchase orders
                    <span class="badge bg-secondary ms-2"><?php echo $total_purchases; ?> purchases</span>
                </p>
            </div>
            <a href="add.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> New Purchase Order
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-search me-1"></i> Search</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="PO No. or Supplier..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-calendar me-1"></i> Date Range</label>
                    <div class="date-range-inputs">
                        <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>" placeholder="From">
                        <span>→</span>
                        <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>" placeholder="To">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <?php if ($search || $date_from || $date_to): ?>
                            <a href="index.php" class="btn btn-clear" title="Clear filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
            
            <!-- Active Filters Display -->
            <?php if ($search || $date_from || $date_to): ?>
                <div class="mt-3 pt-2 border-top" style="border-color:#e9ecef;">
                    <small class="text-muted me-2">Active Filters:</small>
                    <?php if ($search): ?>
                        <span class="filter-badge">
                            Search: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($date_from || $date_to): ?>
                        <span class="filter-badge">
                            Date: <?php echo $date_from ? date('M d, Y', strtotime($date_from)) : 'Any'; ?> 
                            → 
                            <?php echo $date_to ? date('M d, Y', strtotime($date_to)) : 'Any'; ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['date_from' => '', 'date_to' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Purchases Table -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-receipt me-2"></i> Purchase Orders
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_purchases; ?> records</span>
                    <?php if ($search || $date_from || $date_to): ?>
                        <span class="badge bg-info ms-1">Filtered</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover purchases-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th style="width:50px;"></th>
                                <th>Purchase No.</th>
                                <th class="hide-mobile">Supplier</th>
                                <th class="text-center" style="min-width:60px;">Items</th>
                                <th class="text-end" style="min-width:100px;">Subtotal(<?php echo $currency; ?>)</th>
                                <th class="text-end" style="min-width:110px;">Grand Total(<?php echo $currency; ?>)</th>
                                <th style="min-width:80px;">Status</th>
                                <th class="hide-mobile" style="min-width:90px;">Date</th>
                                <th class="text-center" style="width:60px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($purchases)): ?>
                                <tr>
                                    <td colspan="10">
                                        <div class="no-purchases-found">
                                            <i class="bi bi-receipt"></i>
                                            <h5>No purchase orders found</h5>
                                            <p>Try adjusting your filters or create a new purchase order.</p>
                                            <a href="add.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> New Purchase Order
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($purchases as $index => $purchase): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <div class="purchase-icon">
                                                <i class="bi bi-receipt"></i>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="purchase-no"><?php echo htmlspecialchars($purchase['purchase_no']); ?></div>
                                            <div class="created-by">
                                                <i class="bi bi-person me-1"></i> <?php echo htmlspecialchars($purchase['created_by']); ?>
                                            </div>
                                        </td>
                                        <td class="hide-mobile">
                                            <span class="supplier-name"><?php echo htmlspecialchars($purchase['supplier_name']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="item-count-badge">
                                                <?php 
                                                $item_count = isset($purchase['item_count']) ? $purchase['item_count'] : 0;
                                                echo $item_count; 
                                                ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <span class="subtotal-amount"><?php echo number_format($purchase['subtotal'] ?? 0, 0); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <span class="grand-total-amount"> <?php echo number_format($purchase['grand_total'] ?? 0, 0); ?></span>
                                        </td>
                                        <td>
                                            <span class="status-badge completed">
                                                <i class="bi bi-check-circle me-1"></i> Completed
                                            </span>
                                        </td>
                                        <td class="hide-mobile">
                                            <span class="date-text">
                                                <?php echo date('M d, Y', strtotime($purchase['purchase_date'] ?? date('Y-m-d'))); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <a href="details.php?id=<?php echo $purchase['purchase_id']; ?>" 
                                               class="action-btn view" title="View Details">
                                                <i class="bi bi-eye"></i>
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
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">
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
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="pagination-info">
                        Showing <strong><?php echo count($purchases); ?></strong> of <strong><?php echo $total_purchases; ?></strong> purchase orders
                        <?php if ($search || $date_from || $date_to): ?>
                            <span class="text-muted">(filtered)</span>
                        <?php endif; ?>
                        <span class="mx-2">|</span>
                        <span class="text-muted">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>