<?php
// admin/customers/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'total_spent';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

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
    $where_conditions[] = "(name LIKE ? OR phone LIKE ? OR email LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Status filter
if ($status_filter === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "is_active = 0";
} elseif ($status_filter === 'with_points') {
    $where_conditions[] = "points > 0";
} elseif ($status_filter === 'no_points') {
    $where_conditions[] = "points = 0";
}

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// ============================================
// SORTING
// ============================================
$valid_sort_columns = ['name', 'phone', 'points', 'total_spent', 'created_at'];
$sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'total_spent';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

// ============================================
// GET TOTAL COUNT FOR PAGINATION
// ============================================
$count_sql = "SELECT COUNT(*) as total FROM customers $where_sql";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_customers = $stmt->fetch()['total'];
$total_pages = ceil($total_customers / $per_page);

// ============================================
// GET PAGINATED CUSTOMERS
// ============================================
$sql = "
    SELECT c.*,
           (SELECT COUNT(*) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_purchases,
           (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE customer_id = c.customer_id AND status = 'completed') as total_spent
    FROM customers c
    $where_sql
    ORDER BY $sort_by $sort_order
    LIMIT " . intval($per_page) . " OFFSET " . intval($offset) . "
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       CUSTOMER MANAGEMENT - MODERN DESIGN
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

    /* Badges */
    .status-badge {
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .status-badge.active {
        background: #dcfce7;
        color: #15803d;
    }
    .status-badge.inactive {
        background: #f1f5f9;
        color: #64748b;
    }

    .points-badge {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .points-badge.high {
        background: #fef3c7;
        color: #92400e;
    }
    .points-badge.medium {
        background: #dbeafe;
        color: #1e40af;
    }
    .points-badge.low {
        background: #f1f5f9;
        color: #64748b;
    }

    /* Customer Avatar */
    .customer-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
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
    .action-btn.edit:hover {
        color: #4f46e5;
        background: #eef2ff;
    }
    .action-btn.toggle:hover {
        color: #d97706;
        background: #fef3c7;
    }
    .action-btn.delete:hover {
        color: #dc2626;
        background: #fee2e2;
    }
    .action-btn.locked {
        opacity: 0.3;
        cursor: not-allowed;
    }
    .action-btn.locked:hover {
        background: transparent;
    }

    /* Sort Link */
    .sort-link {
        color: #475569;
        text-decoration: none;
        transition: color 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-weight: 600;
    }
    .sort-link:hover {
        color: #4f46e5;
    }
    .sort-link.active {
        color: #4f46e5;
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
    .customers-table {
        font-size: 13px;
    }
    .customers-table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 10px 12px;
        border-bottom: 2px solid #e9ecef;
    }
    .customers-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .customers-table tbody tr:hover {
        background: #f8fafc;
    }
    .customers-table .customer-name {
        font-weight: 600;
        color: #1e293b;
    }
    .customers-table .customer-phone {
        color: #475569;
        font-size: 12px;
    }
    .customers-table .customer-email {
        color: #94a3b8;
        font-size: 12px;
    }
    .customers-table .customer-spent {
        font-weight: 700;
        color: #1e293b;
    }

    /* Stat Summary */
    .stat-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .stat-summary .stat-item {
        background: #fff;
        border-radius: 10px;
        padding: 12px 16px;
        border: 1px solid #e9ecef;
        text-align: center;
    }
    .stat-summary .stat-item .stat-number {
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
    }
    .stat-summary .stat-item .stat-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        font-weight: 600;
    }
    .stat-summary .stat-item .stat-icon {
        font-size: 18px;
        color: #4f46e5;
        opacity: 0.5;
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
    .no-customers-found {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }
    .no-customers-found i {
        font-size: 48px;
        display: block;
        margin-bottom: 12px;
        opacity: 0.3;
    }
    .no-customers-found h5 {
        color: #64748b;
        margin-bottom: 4px;
    }
    .no-customers-found p {
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .customers-table .hide-tablet {
            display: none;
        }
    }
    @media (max-width: 768px) {
        .customers-table {
            font-size: 12px;
        }
        .customers-table thead th,
        .customers-table tbody td {
            padding: 6px 8px;
        }
        .customer-avatar {
            width: 28px;
            height: 28px;
            font-size: 11px;
        }
        .filter-section {
            padding: 12px 16px;
        }
        .action-btn {
            width: 26px;
            height: 26px;
            font-size: 12px;
        }
        .customers-table .hide-mobile {
            display: none;
        }
        .stat-summary {
            grid-template-columns: repeat(2, 1fr);
        }
        .pagination-custom .page-link {
            min-width: 32px;
            height: 32px;
            font-size: 12px;
            padding: 0 8px;
        }
    }
    @media (max-width: 576px) {
        .stat-summary {
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .stat-summary .stat-item .stat-number {
            font-size: 17px;
        }
        .filter-section .btn-clear {
            padding: 6px 12px;
            font-size: 12px;
        }
        .pagination-custom .page-link {
            min-width: 28px;
            height: 28px;
            font-size: 11px;
            padding: 0 6px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Customer Management</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-person-rolodex me-1"></i> Manage your store customers
                    <span class="badge bg-secondary ms-2"><?php echo $total_customers; ?> customers</span>
                </p>
            </div>
            <a href="add.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Customer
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

        <!-- Statistics Summary -->
        <?php 
        $stats = getCustomerStats($conn);
        if ($stats):
        ?>
        <div class="stat-summary">
            <div class="stat-item">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div class="stat-number"><?php echo number_format($stats['total_customers'] ?? 0); ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-item">
                <div class="stat-icon"><i class="bi bi-star"></i></div>
                <div class="stat-number"><?php echo number_format($stats['total_points'] ?? 0); ?></div>
                <div class="stat-label">Loyalty Points</div>
            </div>
            <div class="stat-item">
                <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-number"><?php echo $currency; ?> <?php echo number_format($stats['total_spent'] ?? 0, 0); ?></div>
                <div class="stat-label">Total Spending</div>
            </div>
            <div class="stat-item">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-number"><?php echo number_format($stats['active_customers'] ?? 0); ?></div>
                <div class="stat-label">Active Customers</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-search me-1"></i> Search</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Name, phone or email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-funnel me-1"></i> Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Customers</option>
                        <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="with_points" <?php echo ($status_filter == 'with_points') ? 'selected' : ''; ?>>Has Points</option>
                        <option value="no_points" <?php echo ($status_filter == 'no_points') ? 'selected' : ''; ?>>No Points</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-arrow-up-down me-1"></i> Sort By</label>
                    <select name="sort" class="form-select">
                        <option value="total_spent" <?php echo ($sort_by == 'total_spent') ? 'selected' : ''; ?>>Total Spent</option>
                        <option value="points" <?php echo ($sort_by == 'points') ? 'selected' : ''; ?>>Points</option>
                        <option value="name" <?php echo ($sort_by == 'name') ? 'selected' : ''; ?>>Name</option>
                        <option value="phone" <?php echo ($sort_by == 'phone') ? 'selected' : ''; ?>>Phone</option>
                        <option value="created_at" <?php echo ($sort_by == 'created_at') ? 'selected' : ''; ?>>Date Added</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <?php if ($search || $status_filter): ?>
                            <a href="index.php" class="btn btn-clear" title="Clear filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
            
            <!-- Active Filters Display -->
            <?php if ($search || $status_filter): ?>
                <div class="mt-3 pt-2 border-top" style="border-color:#e9ecef;">
                    <small class="text-muted me-2">Active Filters:</small>
                    <?php if ($search): ?>
                        <span class="filter-badge">
                            Search: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($status_filter): ?>
                        <span class="filter-badge">
                            Status: <?php echo ucfirst(str_replace('_', ' ', $status_filter)); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <span class="filter-badge">
                        Sort: <?php echo ucfirst(str_replace('_', ' ', $sort_by)); ?>
                        (<?php echo $sort_order == 'DESC' ? 'Descending' : 'Ascending'; ?>)
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Customers Table -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-person-rolodex me-2"></i> Customers
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_customers; ?> records</span>
                    <?php if ($search || $status_filter): ?>
                        <span class="badge bg-info ms-1">Filtered</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover customers-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th style="width:50px;"></th>
                                <th>
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'name', 'order' => ($sort_by == 'name' && $sort_order == 'DESC') ? 'ASC' : 'DESC'])); ?>" 
                                       class="sort-link <?php echo ($sort_by == 'name') ? 'active' : ''; ?>">
                                        Name
                                        <?php if ($sort_by == 'name'): ?>
                                            <i class="bi bi-chevron-<?php echo $sort_order == 'DESC' ? 'down' : 'up'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th class="hide-mobile">Phone</th>
                                <th class="hide-mobile hide-tablet">Email</th>
                                <th class="text-end">
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'points', 'order' => ($sort_by == 'points' && $sort_order == 'DESC') ? 'ASC' : 'DESC'])); ?>" 
                                       class="sort-link <?php echo ($sort_by == 'points') ? 'active' : ''; ?>">
                                        Points
                                        <?php if ($sort_by == 'points'): ?>
                                            <i class="bi bi-chevron-<?php echo $sort_order == 'DESC' ? 'down' : 'up'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th class="text-end">
                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'total_spent', 'order' => ($sort_by == 'total_spent' && $sort_order == 'DESC') ? 'ASC' : 'DESC'])); ?>" 
                                       class="sort-link <?php echo ($sort_by == 'total_spent') ? 'active' : ''; ?>">
                                        Spent(<?php echo $currency; ?>)
                                        <?php if ($sort_by == 'total_spent'): ?>
                                            <i class="bi bi-chevron-<?php echo $sort_order == 'DESC' ? 'down' : 'up'; ?>"></i>
                                        <?php endif; ?>
                                    </a>
                                </th>
                                <th>Status</th>
                                <th class="text-center" style="width:130px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="no-customers-found">
                                            <i class="bi bi-person-rolodex"></i>
                                            <h5>No customers found</h5>
                                            <p>Try adjusting your filters or add a new customer.</p>
                                            <a href="add.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> Add Customer
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customers as $index => $customer): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <div class="customer-avatar">
                                                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="customer-name"><?php echo htmlspecialchars($customer['name']); ?></span>
                                        </td>
                                        <td class="hide-mobile">
                                            <span class="customer-phone"><?php echo htmlspecialchars($customer['phone']); ?></span>
                                        </td>
                                        <td class="hide-mobile hide-tablet">
                                            <?php if ($customer['email']): ?>
                                                <span class="customer-email"><?php echo htmlspecialchars($customer['email']); ?></span>
                                            <?php else: ?>
                                                <span class="customer-email">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php 
                                            $points = $customer['points'] ?? 0;
                                            if ($points >= 100):
                                                $badge_class = 'high';
                                            elseif ($points >= 50):
                                                $badge_class = 'medium';
                                            else:
                                                $badge_class = 'low';
                                            endif;
                                            ?>
                                            <span class="points-badge <?php echo $badge_class; ?>">
                                                <?php echo number_format($points); ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <span class="customer-spent">
                                                <?php echo number_format($customer['total_spent'] ?? 0, 0); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($customer['is_active'] == 1): ?>
                                                <span class="status-badge active">
                                                    <i class="bi bi-check-circle me-1"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge inactive">
                                                    <i class="bi bi-x-circle me-1"></i> Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-center">
                                                <a href="view.php?id=<?php echo $customer['customer_id']; ?>" 
                                                   class="action-btn view" title="View Customer">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="edit.php?id=<?php echo $customer['customer_id']; ?>" 
                                                   class="action-btn edit" title="Edit Customer">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="toggle_status.php?id=<?php echo $customer['customer_id']; ?>" 
                                                   class="action-btn toggle" 
                                                   title="<?php echo $customer['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="bi <?php echo $customer['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i>
                                                </a>
                                                <?php if (($customer['total_purchases'] ?? 0) == 0): ?>
                                                    <a href="delete.php?id=<?php echo $customer['customer_id']; ?>" 
                                                       class="action-btn delete" 
                                                       title="Delete Customer"
                                                       onclick="return confirm('Delete customer: <?php echo htmlspecialchars($customer['name']); ?>? This will permanently remove all their data.')">
                                                        <i class="bi bi-trash3"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="action-btn locked" title="Cannot delete - customer has <?php echo $customer['total_purchases']; ?> purchase(s)">
                                                        <i class="bi bi-lock"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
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
                        Showing <strong><?php echo count($customers); ?></strong> of <strong><?php echo $total_customers; ?></strong> customers
                        <?php if ($search || $status_filter): ?>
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