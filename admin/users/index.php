<?php
// admin/users/index.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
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
    $where_conditions[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Role filter
if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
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
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_users = $stmt->fetch()['total'];
$total_pages = ceil($total_users / $per_page);

// ============================================
// GET PAGINATED USERS
// ============================================
$sql = "
    SELECT * FROM users 
    $where_sql
    ORDER BY user_id DESC
    LIMIT " . intval($per_page) . " OFFSET " . intval($offset) . "
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       USER MANAGEMENT - MODERN DESIGN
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
    .role-badge {
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .role-badge.admin {
        background: #fee2e2;
        color: #b91c1c;
    }
    .role-badge.staff {
        background: #dbeafe;
        color: #1e40af;
    }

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

    /* User Avatar */
    .user-avatar {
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
    .user-avatar.admin {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
    }
    .user-avatar.staff {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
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
    .users-table {
        font-size: 13px;
        margin-bottom: 0;
        width: 100%;
    }
    .users-table thead th {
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
    .users-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .users-table tbody tr:hover {
        background: #f8fafc;
    }
    .users-table .username {
        font-weight: 600;
        color: #1e293b;
    }
    .users-table .fullname {
        color: #475569;
    }
    .users-table .email-link {
        color: #475569;
        text-decoration: none;
        transition: color 0.2s;
    }
    .users-table .email-link:hover {
        color: #4f46e5;
        text-decoration: underline;
    }
    .users-table .last-login {
        font-size: 12px;
        color: #94a3b8;
        white-space: nowrap;
    }
    .users-table .last-login .never {
        color: #cbd5e1;
        font-style: italic;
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
    .no-users-found {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }
    .no-users-found i {
        font-size: 48px;
        display: block;
        margin-bottom: 12px;
        opacity: 0.3;
    }
    .no-users-found h5 {
        color: #64748b;
        margin-bottom: 4px;
    }
    .no-users-found p {
        font-size: 14px;
        margin-bottom: 16px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .users-table {
            font-size: 12px;
        }
        .users-table thead th,
        .users-table tbody td {
            padding: 6px 8px;
        }
        .user-avatar {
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
        .users-table .hide-mobile {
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
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">User Management</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-people me-1"></i> Manage system users and permissions
                    <span class="badge bg-secondary ms-2"><?php echo $total_users; ?> users</span>
                </p>
            </div>
            <a href="add.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New User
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
                           placeholder="Username, name or email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label"><i class="bi bi-person-badge me-1"></i> Role</label>
                    <select name="role" class="form-select">
                        <option value="">All Roles</option>
                        <option value="admin" <?php echo ($role_filter == 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="staff" <?php echo ($role_filter == 'staff') ? 'selected' : ''; ?>>Staff</option>
                    </select>
                </div>
                <div class="col-md-3">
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
                        <?php if ($search || $role_filter || $status_filter): ?>
                            <a href="index.php" class="btn btn-clear" title="Clear filters">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
            
            <!-- Active Filters Display -->
            <?php if ($search || $role_filter || $status_filter): ?>
                <div class="mt-3 pt-2 border-top" style="border-color:#e9ecef;">
                    <small class="text-muted me-2">Active Filters:</small>
                    <?php if ($search): ?>
                        <span class="filter-badge">
                            Search: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if ($role_filter): ?>
                        <span class="filter-badge">
                            Role: <?php echo ucfirst($role_filter); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['role' => ''])); ?>" class="remove">×</a>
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

        <!-- Users Table -->
        <div class="card" style="border-radius:12px; overflow:hidden; border:1px solid #e9ecef;">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="padding:10px 16px; background:#fff; border-bottom:2px solid #f1f5f9;">
                <span style="font-weight:600; font-size:15px;">
                    <i class="bi bi-people me-2"></i> Users
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_users; ?> records</span>
                    <?php if ($search || $role_filter || $status_filter): ?>
                        <span class="badge bg-info ms-1">Filtered</span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover users-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No.</th>
                                <th style="width:50px;"></th>
                                <th>Username</th>
                                <th class="hide-mobile">Full Name</th>
                                <th class="hide-mobile">Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="hide-mobile" style="min-width:100px;">Last Login</th>
                                <th class="text-center" style="width:120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="no-users-found">
                                            <i class="bi bi-people"></i>
                                            <h5>No users found</h5>
                                            <p>Try adjusting your filters or add a new user.</p>
                                            <a href="add.php" class="btn btn-primary btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i> Add User
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $index => $user): ?>
                                    <tr>
                                        <td>
                                            <span class="text-muted" style="font-size:12px; font-weight:600;"><?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <div class="user-avatar <?php echo $user['role']; ?>">
                                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                                        </td>
                                        <td class="hide-mobile">
                                            <span class="fullname"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                        </td>
                                        <td class="hide-mobile">
                                            <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="email-link">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($user['role'] == 'admin'): ?>
                                                <span class="role-badge admin">
                                                    <i class="bi bi-shield-lock me-1"></i> Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="role-badge staff">
                                                    <i class="bi bi-person me-1"></i> Staff
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active'] == 1): ?>
                                                <span class="status-badge active">
                                                    <i class="bi bi-check-circle me-1"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge inactive">
                                                    <i class="bi bi-x-circle me-1"></i> Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="hide-mobile">
                                            <?php if ($user['last_login']): ?>
                                                <span class="last-login">
                                                    <?php echo date('M d, Y', strtotime($user['last_login'])); ?>
                                                    <br>
                                                    <span style="font-size:10px; color:#cbd5e1;">
                                                        <?php echo date('H:i', strtotime($user['last_login'])); ?>
                                                    </span>
                                                </span>
                                            <?php else: ?>
                                                <span class="last-login">
                                                    <span class="never">Never</span>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-center">
                                                <a href="edit.php?id=<?php echo $user['user_id']; ?>" 
                                                   class="action-btn edit" title="Edit User">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                
                                                <?php if ($user['role'] != 'admin'): ?>
                                                    <a href="toggle_status.php?id=<?php echo $user['user_id']; ?>" 
                                                       class="action-btn toggle" 
                                                       title="<?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                        <i class="bi <?php echo $user['is_active'] ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i>
                                                    </a>
                                                    <a href="delete.php?id=<?php echo $user['user_id']; ?>" 
                                                       class="action-btn delete" 
                                                       title="Delete User"
                                                       onclick="return confirm('Delete this user?')">
                                                        <i class="bi bi-trash3"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="action-btn locked" title="Admin user cannot be modified">
                                                        <i class="bi bi-lock"></i>
                                                    </span>
                                                    <span class="action-btn locked" title="Admin user cannot be deleted">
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
                        Showing <strong><?php echo count($users); ?></strong> of <strong><?php echo $total_users; ?></strong> users
                        <?php if ($search || $role_filter || $status_filter): ?>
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