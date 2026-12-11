<?php
// admin/stock/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : '';
$stock_filter = isset($_GET['stock']) ? $_GET['stock'] : '';

// ============================================
// PAGINATION
// ============================================
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// ============================================
// BUILD QUERY FOR PRODUCTS
// ============================================
$where_conditions = [];
$params = [];

// Search condition
if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Category filter
if (!empty($category_filter)) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
}

// Stock filter
if ($stock_filter === 'in_stock') {
    $where_conditions[] = "p.quantity > p.min_quantity AND p.quantity > 0 AND p.is_active = 1";
} elseif ($stock_filter === 'low_stock') {
    $where_conditions[] = "p.quantity <= p.min_quantity AND p.quantity > 0 AND p.is_active = 1";
} elseif ($stock_filter === 'out_of_stock') {
    $where_conditions[] = "p.quantity <= 0 AND p.is_active = 1";
}

$where_conditions[] = "p.is_active = 1";

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// ============================================
// GET TOTAL COUNT FOR PAGINATION
// ============================================
$count_sql = "
    SELECT COUNT(*) as total 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    $where_sql
";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_products = $stmt->fetch()['total'];
$total_pages = ceil($total_products / $per_page);

// ============================================
// GET PAGINATED PRODUCTS
// ============================================
$sql = "
    SELECT p.*, c.category_name, s.name as supplier_name 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN suppliers s ON p.preferred_supplier_id = s.supplier_id
    $where_sql
    ORDER BY p.product_id DESC
    LIMIT " . intval($per_page) . " OFFSET " . intval($offset) . "
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// ============================================
// GET CATEGORIES FOR FILTER
// ============================================
$categories = getCategories($conn);

// ============================================
// GET STOCK STATISTICS (ALL PRODUCTS)
// ============================================
$total_stock = 0;
$total_value = 0;
$low_stock_count = 0;
$out_of_stock_count = 0;

$stmt = $conn->prepare("SELECT quantity, cost_price, min_quantity FROM products WHERE is_active = 1");
$stmt->execute();
$all_products = $stmt->fetchAll();

foreach ($all_products as $product) {
    $total_stock += $product['quantity'];
    $total_value += $product['quantity'] * $product['cost_price'];
    if ($product['quantity'] <= 0) {
        $out_of_stock_count++;
    } elseif ($product['quantity'] <= $product['min_quantity']) {
        $low_stock_count++;
    }
}

// ============================================
// GET STOCK ADJUSTMENTS HISTORY
// ============================================
$adjustments = getStockAdjustments($conn);

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       STOCK MANAGEMENT - MODERN DESIGN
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

    /* Stat Cards */
    .stock-stat-card {
        padding: 18px 20px;
        border-radius: 12px;
        background: #fff;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        min-height: 90px;
    }
    .stock-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    }
    .stock-stat-card .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
    }
    .stock-stat-card .stat-label {
        font-size: 13px;
        color: #6c757d;
        margin: 0;
    }
    .stock-stat-card .stat-icon {
        font-size: 28px;
        opacity: 0.3;
    }
    .stock-stat-card.bg-primary-light {
        background: linear-gradient(135deg, #e8edf5 0%, #d5deef 100%);
    }
    .stock-stat-card.bg-success-light {
        background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    }
    .stock-stat-card.bg-warning-light {
        background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%);
    }
    .stock-stat-card.bg-danger-light {
        background: linear-gradient(135deg, #fce4ec 0%, #f8bbd0 100%);
    }

    /* Badges */
    .stock-badge {
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .stock-badge.in-stock {
        background: #dcfce7;
        color: #15803d;
    }
    .stock-badge.in-stock i {
        color: #22c55e;
    }
    .stock-badge.low-stock {
        background: #fef3c7;
        color: #92400e;
    }
    .stock-badge.low-stock i {
        color: #d97706;
    }
    .stock-badge.out-of-stock {
        background: #fee2e2;
        color: #b91c1c;
    }
    .stock-badge.out-of-stock i {
        color: #dc2626;
    }

    .adjust-badge {
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 600;
        display: inline-block;
    }
    .adjust-badge.increase {
        background: #dcfce7;
        color: #15803d;
    }
    .adjust-badge.decrease {
        background: #fee2e2;
        color: #b91c1c;
    }
    .adjust-badge.correction {
        background: #dbeafe;
        color: #1e40af;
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
    .action-btn.adjust:hover {
        color: #4f46e5;
        background: #eef2ff;
    }

    /* Table */
    .stock-table {
        font-size: 13px;
    }
    .stock-table thead th {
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
    .stock-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .stock-table tbody tr:hover {
        background: #f8fafc;
    }
    .stock-table .product-name {
        font-weight: 600;
        color: #1e293b;
    }
    .stock-table .sku-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 1px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 500;
        display: inline-block;
    }
    .stock-table .amount-cell {
        font-weight: 600;
        color: #1e293b;
        font-size: 13px;
    }
    .stock-table .stock-qty {
        font-weight: 700;
        font-size: 14px;
    }
    .stock-table .stock-qty.in-stock { color: #15803d; }
    .stock-table .stock-qty.low-stock { color: #b45309; }
    .stock-table .stock-qty.out-of-stock { color: #b91c1c; }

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
    .no-products-found {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }
    .no-products-found i {
        font-size: 48px;
        display: block;
        margin-bottom: 12px;
        opacity: 0.3;
    }
    .no-products-found h5 {
        color: #64748b;
        margin-bottom: 4px;
    }
    .no-products-found p {
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stock-table {
            font-size: 12px;
        }
        .stock-table thead th,
        .stock-table tbody td {
            padding: 6px 8px;
        }
        .filter-section {
            padding: 12px 16px;
        }
        .action-btn {
            width: 26px;
            height: 26px;
            font-size: 12px;
        }
        .stock-stat-card .stat-number {
            font-size: 22px;
        }
        .stock-table .hide-mobile {
            display: none;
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
        .pagination-custom .page-link {
            min-width: 28px;
            height: 28px;
            font-size: 11px;
            padding: 0 6px;
        }
        .stock-stat-card .stat-number {
            font-size: 18px;
        }
        .stock-table .stock-qty {
            font-size: 13px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Stock Management</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-box-seam me-1"></i> Monitor and manage your inventory levels
                    <span class="badge bg-secondary ms-2"><?php echo $total_products; ?> products</span>
                </p>
            </div>
            <a href="adjust.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Adjust Stock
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
                           placeholder="Product name or SKU..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-tags me-1"></i> Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" 
                                    <?php echo ($category_filter == $cat['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-funnel me-1"></i> Stock Status</label>
                    <select name="stock" class="form-select">
                        <option value="">All Products</option>
                        <option value="in_stock" <?php echo ($stock_filter == 'in_stock') ? 'selected' : ''; ?>>In Stock</option>
                        <option value="low_stock" <?php echo ($stock_filter == 'low_stock') ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="out_of_stock" <?php echo ($stock_filter == 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <?php if ($search || $category_filter || $stock_filter): ?>
                            <a href="index.php" class="btn btn-clear" title="Clear filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
            
            <!-- Active Filters Display -->
            <?php if ($search || $category_filter || $stock_filter): ?>
                <div class="mt-3 pt-2 border-top" style="border-color:#e9ecef;">
                    <small class="text-muted me-2">Active Filters:</small>
                    <?php if ($search): ?>
                        <span class="filter-badge">
                            Search: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($category_filter): ?>
                        <?php 
                            $cat_name = '';
                            foreach ($categories as $cat) {
                                if ($cat['category_id'] == $category_filter) {
                                    $cat_name = $cat['category_name'];
                                    break;
                                }
                            }
                        ?>
                        <span class="filter-badge">
                            Category: <?php echo htmlspecialchars($cat_name); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($stock_filter): ?>
                        <span class="filter-badge">
                            Stock: <?php echo ucfirst(str_replace('_', ' ', $stock_filter)); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['stock' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Stock Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stock-stat-card bg-primary-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stat-label">Total Items</p>
                            <h3 class="stat-number"><?php echo number_format($total_stock); ?></h3>
                        </div>
                        <i class="bi bi-box-seam stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stock-stat-card bg-success-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stat-label">Total Value(<?php echo $currency; ?>)</p>
                            <h3 class="stat-number"><?php echo number_format($total_value, 0); ?></h3>
                        </div>
                        <i class="bi bi-cash-stack stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stock-stat-card bg-warning-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stat-label">Low Stock</p>
                            <h3 class="stat-number"><?php echo $low_stock_count; ?></h3>
                        </div>
                        <i class="bi bi-exclamation-triangle stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stock-stat-card bg-danger-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="stat-label">Out of Stock</p>
                            <h3 class="stat-number"><?php echo $out_of_stock_count; ?></h3>
                        </div>
                        <i class="bi bi-x-circle stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock by Category -->
        <div class="card mb-4" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <i class="bi bi-pie-chart me-2"></i> Stock by Category
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size:13px;">
                        <thead class="table-light">
                            <tr>
                                <th style="padding:8px 12px;">Category</th>
                                <th class="text-end" style="padding:8px 12px;">Items</th>
                                <th class="text-end" style="padding:8px 12px;">Total Value(<?php echo $currency; ?>)</th>
                                <th class="text-end" style="padding:8px 12px;">% of Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $categories_stock = getStockValueByCategory($conn);
                            if (empty($categories_stock)): 
                            ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No categories with products</td>
                                </tr>
                            <?php else: 
                                $total_all_value = array_sum(array_column($categories_stock, 'total_value'));
                            ?>
                                <?php foreach ($categories_stock as $cat): ?>
                                    <tr>
                                        <td style="padding:6px 12px;"><?php echo htmlspecialchars($cat['category_name'] ?? 'Uncategorized'); ?></td>
                                        <td class="text-end" style="padding:6px 12px;"><?php echo number_format($cat['total_quantity']); ?></td>
                                        <td class="text-end" style="padding:6px 12px; font-weight:600;"><?php echo number_format($cat['total_value'], 0); ?></td>
                                        <td class="text-end" style="padding:6px 12px;">
                                            <?php 
                                            $percentage = $total_all_value > 0 ? ($cat['total_value'] / $total_all_value) * 100 : 0;
                                            ?>
                                            <span class="badge bg-primary"><?php echo number_format($percentage, 1); ?>%</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-list-ul me-2"></i> Inventory List
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_products; ?> records</span>
                    <?php if ($search || $category_filter || $stock_filter): ?>
                        <span class="badge bg-info ms-1">Filtered</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover stock-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th>Product</th>
                                <th>SKU</th>
                                <th class="hide-mobile">Category</th>
                                <th class="text-end" style="width:90px;">Cost(<?php echo $currency; ?>)</th>
                                <th class="text-end" style="width:80px;">Stock</th>
                                <th class="text-end hide-mobile" style="width:110px;">Total Value(<?php echo $currency; ?>)</th>
                                <th class="text-center" style="width:110px;">Status</th>
                                <th class="text-center" style="width:50px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="no-products-found">
                                            <i class="bi bi-box-seam"></i>
                                            <h5>No products found</h5>
                                            <p>Try adjusting your filters or add a new product.</p>
                                            <a href="/family-store/admin/products/add.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> Add Product
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $index => $product): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <span class="product-name"><?php echo htmlspecialchars($product['name']); ?></span>
                                            <?php if ($product['supplier_name']): ?>
                                                <br>
                                                <small class="text-muted" style="font-size:10px;">
                                                    <i class="bi bi-truck"></i> <?php echo htmlspecialchars($product['supplier_name']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="sku-badge"><?php echo htmlspecialchars($product['sku']); ?></span>
                                        </td>
                                        <td class="hide-mobile">
                                            <?php echo htmlspecialchars($product['category_name']) ?: '<span class="text-muted" style="font-size:12px;">—</span>'; ?>
                                        </td>
                                        <td class="text-end amount-cell">
                                            <?php echo number_format($product['cost_price'], 0); ?>
                                        </td>
                                        <td class="text-end">
                                            <span class="stock-qty <?php 
                                                echo $product['quantity'] <= 0 ? 'out-of-stock' : 
                                                    ($product['quantity'] <= $product['min_quantity'] ? 'low-stock' : 'in-stock'); 
                                            ?>">
                                                <?php echo $product['quantity']; ?>
                                            </span>
                                        </td>
                                        <td class="text-end hide-mobile amount-cell">
                                            <?php echo number_format($product['quantity'] * $product['cost_price'], 0); ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($product['quantity'] <= 0): ?>
                                                <span class="stock-badge out-of-stock">
                                                    <i class="bi bi-x-circle me-1"></i> Out of Stock
                                                </span>
                                            <?php elseif ($product['quantity'] <= $product['min_quantity']): ?>
                                                <span class="stock-badge low-stock">
                                                    <i class="bi bi-exclamation-triangle me-1"></i> Low Stock
                                                </span>
                                            <?php else: ?>
                                                <span class="stock-badge in-stock">
                                                    <i class="bi bi-check-circle me-1"></i> In Stock
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="adjust.php?product_id=<?php echo $product['product_id']; ?>" 
                                               class="action-btn adjust" title="Adjust Stock">
                                                <i class="bi bi-sliders"></i>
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
                        Showing <strong><?php echo count($products); ?></strong> of <strong><?php echo $total_products; ?></strong> products
                        <?php if ($search || $category_filter || $stock_filter): ?>
                            <span class="text-muted">(filtered)</span>
                        <?php endif; ?>
                        <span class="mx-2">|</span>
                        <span class="text-muted">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Adjustment History -->
        <div class="card mt-4" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-clock-history me-2"></i> Stock Adjustment History
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo count($adjustments); ?> records</span>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover stock-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th>Product</th>
                                <th class="text-center" style="width:90px;">Type</th>
                                <th class="text-end" style="width:70px;">Old</th>
                                <th class="text-end" style="width:70px;">New</th>
                                <th class="hide-mobile">Reason</th>
                                <th class="hide-mobile" style="width:110px;">By</th>
                                <th style="width:130px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($adjustments)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
                                        No adjustments made yet
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($adjustments as $index => $adj): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <span class="product-name"><?php echo htmlspecialchars($adj['product_name']); ?></span>
                                            <br>
                                            <span class="sku-badge"><?php echo htmlspecialchars($adj['sku']); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($adj['type'] == 'increase'): ?>
                                                <span class="adjust-badge increase">
                                                    <i class="bi bi-arrow-up"></i> Increase
                                                </span>
                                            <?php elseif ($adj['type'] == 'decrease'): ?>
                                                <span class="adjust-badge decrease">
                                                    <i class="bi bi-arrow-down"></i> Decrease
                                                </span>
                                            <?php else: ?>
                                                <span class="adjust-badge correction">
                                                    <i class="bi bi-pencil"></i> Correction
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end"><?php echo $adj['old_quantity']; ?></td>
                                        <td class="text-end fw-bold"><?php echo $adj['new_quantity']; ?></td>
                                        <td class="hide-mobile"><?php echo htmlspecialchars($adj['reason']) ?: '<span class="text-muted" style="font-size:12px;">—</span>'; ?></td>
                                        <td class="hide-mobile"><?php echo htmlspecialchars($adj['adjusted_by']); ?></td>
                                        <td style="font-size:12px; color:#94a3b8;">
                                            <?php echo date('M d, Y H:i', strtotime($adj['created_at'])); ?>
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>