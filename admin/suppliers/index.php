<?php
// admin/suppliers/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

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
    $where_conditions[] = "(name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Status filter
if ($status_filter === 'active') {
    $where_conditions[] = "is_active = 1";
} elseif ($status_filter === 'inactive') {
    $where_conditions[] = "is_active = 0";
}

$where_sql = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// ============================================
// GET TOTAL COUNT FOR PAGINATION
// ============================================
$count_sql = "SELECT COUNT(*) as total FROM suppliers $where_sql";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_suppliers = $stmt->fetch()['total'];
$total_pages = ceil($total_suppliers / $per_page);

// ============================================
// GET PAGINATED SUPPLIERS
// ============================================
$sql = "
    SELECT * FROM suppliers 
    $where_sql
    ORDER BY supplier_id DESC
    LIMIT " . intval($per_page) . " OFFSET " . intval($offset) . "
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       SUPPLIER MANAGEMENT - MODERN DESIGN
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
    .status-badge.active i {
        color: #22c55e;
    }
    .status-badge.inactive {
        background: #f1f5f9;
        color: #64748b;
    }
    .status-badge.inactive i {
        color: #94a3b8;
    }

    /* Supplier Icon */
    .supplier-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .supplier-icon.active {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }
    .supplier-icon.inactive {
        background: linear-gradient(135deg, #94a3b8, #64748b);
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

    /* Table - No scroll */
    .suppliers-table {
        font-size: 13px;
        margin-bottom: 0;
        width: 100%;
    }
    .suppliers-table thead th {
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
    .suppliers-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .suppliers-table tbody tr:hover {
        background: #f8fafc;
    }
    .suppliers-table .supplier-name {
        font-weight: 600;
        color: #1e293b;
    }
    .suppliers-table .contact-person {
        color: #475569;
    }
    .suppliers-table .contact-info {
        font-size: 12px;
        color: #64748b;
    }
    .suppliers-table .contact-info a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.2s;
    }
    .suppliers-table .contact-info a:hover {
        color: #4f46e5;
        text-decoration: underline;
    }
    .suppliers-table .contact-info .phone-icon {
        color: #22c55e;
    }
    .suppliers-table .contact-info .email-icon {
        color: #4f46e5;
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
    .no-suppliers-found {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }
    .no-suppliers-found i {
        font-size: 48px;
        display: block;
        margin-bottom: 12px;
        opacity: 0.3;
    }
    .no-suppliers-found h5 {
        color: #64748b;
        margin-bottom: 4px;
    }
    .no-suppliers-found p {
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .suppliers-table {
            font-size: 12px;
        }
        .suppliers-table thead th,
        .suppliers-table tbody td {
            padding: 6px 8px;
        }
        .supplier-icon {
            width: 28px;
            height: 28px;
            font-size: 13px;
        }
        .filter-section {
            padding: 12px 16px;
        }
        .action-btn {
            width: 26px;
            height: 26px;
            font-size: 12px;
        }
        .suppliers-table .hide-mobile {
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
        .suppliers-table .contact-info {
            font-size: 11px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Supplier Management</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-truck me-1"></i> Manage your suppliers and vendors
                    <span class="badge bg-secondary ms-2"><?php echo $total_suppliers; ?> suppliers</span>
                </p>
            </div>
            <a href="add.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Supplier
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
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-search me-1"></i> Search</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Name, contact person, phone or email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-funnel me-1"></i> Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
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
                            Status: <?php echo ucfirst($status_filter); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['status' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Suppliers Table -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-truck me-2"></i> Suppliers
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_suppliers; ?> records</span>
                    <?php if ($search || $status_filter): ?>
                        <span class="badge bg-info ms-1">Filtered</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover suppliers-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th style="width:50px;"></th>
                                <th>Supplier Name</th>
                                <th class="hide-mobile">Contact Person</th>
                                <th>Phone / Email</th>
                                <th>Status</th>
                                <th class="text-center" style="width:120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($suppliers)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="no-suppliers-found">
                                            <i class="bi bi-truck"></i>
                                            <h5>No suppliers found</h5>
                                            <p>Try adjusting your filters or add a new supplier.</p>
                                            <a href="add.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> Add Supplier
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($suppliers as $index => $supplier): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <div class="supplier-icon <?php echo $supplier['is_active'] ? 'active' : 'inactive'; ?>">
                                                <i class="bi bi-building"></i>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="supplier-name"><?php echo htmlspecialchars($supplier['name']); ?></span>
                                        </td>
                                        <td class="hide-mobile">
                                            <?php echo htmlspecialchars($supplier['contact_person']) ?: '<span class="text-muted" style="font-size:12px;">—</span>'; ?>
                                        </td>
                                        <td>
                                            <div class="contact-info">
                                                <?php if ($supplier['phone']): ?>
                                                    <div>
                                                        <i class="bi bi-telephone phone-icon" style="font-size:11px;"></i>
                                                        <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>">
                                                            <?php echo htmlspecialchars($supplier['phone']); ?>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($supplier['email']): ?>
                                                    <div>
                                                        <i class="bi bi-envelope email-icon" style="font-size:11px;"></i>
                                                        <a href="mailto:<?php echo htmlspecialchars($supplier['email']); ?>">
                                                            <?php echo htmlspecialchars($supplier['email']); ?>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!$supplier['phone'] && !$supplier['email']): ?>
                                                    <span class="text-muted" style="font-size:12px;">—</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($supplier['is_active'] == 1): ?>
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
                                                <a href="view.php?id=<?php echo $supplier['supplier_id']; ?>" 
                                                   class="action-btn view" title="View Details">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="edit.php?id=<?php echo $supplier['supplier_id']; ?>" 
                                                   class="action-btn edit" title="Edit Supplier">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="toggle_status.php?id=<?php echo $supplier['supplier_id']; ?>" 
                                                   class="action-btn toggle" 
                                                   title="<?php echo $supplier['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="bi <?php echo $supplier['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i>
                                                </a>
                                                <a href="delete.php?id=<?php echo $supplier['supplier_id']; ?>" 
                                                   class="action-btn delete" 
                                                   title="Delete Supplier"
                                                   onclick="return confirm('Delete this supplier?')">
                                                    <i class="bi bi-trash3"></i>
                                                </a>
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
                        Showing <strong><?php echo count($suppliers); ?></strong> of <strong><?php echo $total_suppliers; ?></strong> suppliers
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