<?php
// staff/profile.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
requireLogin();

$currency = getSetting($conn, 'currency') ?? 'Ks';
$user_id = $_SESSION['user_id'];

// Get user data
$user = getUser($conn, $user_id);
if (!$user) {
    $_SESSION['error'] = 'User not found';
    header('Location: dashboard.php');
    exit();
}

// Get sales statistics
$stats = getStaffSalesStats($conn, $user_id);
$recent_sales = getStaffRecentSales($conn, $user_id);
$monthly_sales = getStaffMonthlySales($conn, $user_id);

$error = '';
$success = '';

// Update profile (Staff can only update phone and password)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $phone = trim($_POST['phone']);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $data = ['phone' => $phone];
    
    if (!empty($password)) {
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            $data['password'] = $password;
        }
    }
    
    if (empty($error)) {
        if (updateProfile($conn, $user_id, $data)) {
            // Update session data
            $_SESSION['phone'] = $phone;
            
            logAction($conn, $user_id, 'Update Profile', 'User updated their profile');
            $success = 'Profile updated successfully!';
            
            // Refresh user data
            $user = getUser($conn, $user_id);
        } else {
            $error = 'Failed to update profile';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* ============================================
       PROFILE - MODERN DESIGN
       ============================================ */
    
    /* Fix layout */
    .main-content {
        overflow-x: hidden !important;
    }
    
    .main-content .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    
    .main-content .col-12 {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: #fff;
        margin: 0 auto 15px;
        box-shadow: 0 4px 20px rgba(79,70,229,0.3);
    }
    
    .stat-box {
        padding: 14px;
        border-radius: 12px;
        background: #fff;
        text-align: center;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        height: 100%;
    }
    .stat-box:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        transform: translateY(-2px);
    }
    .stat-box .stat-number {
        font-size: 22px;
        font-weight: 700;
        color: #1e293b;
    }
    .stat-box .stat-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #94a3b8;
        margin: 0;
        font-weight: 600;
    }
    .stat-box.bg-primary-light {
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border-color: #c7d2fe;
    }
    .stat-box.bg-primary-light .stat-number { color: #4338ca; }
    .stat-box.bg-success-light {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-color: #bbf7d0;
    }
    .stat-box.bg-success-light .stat-number { color: #15803d; }
    .stat-box.bg-warning-light {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-color: #fde68a;
    }
    .stat-box.bg-warning-light .stat-number { color: #b45309; }
    .stat-box.bg-info-light {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border-color: #bfdbfe;
    }
    .stat-box.bg-info-light .stat-number { color: #1d4ed8; }

    .info-item {
        padding: 6px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .info-item:last-child {
        border-bottom: none;
    }
    .info-label {
        font-weight: 600;
        color: #94a3b8;
        font-size: 12px;
    }
    .info-value {
        font-weight: 500;
        color: #1e293b;
        font-size: 13px;
    }
    .info-value.readonly {
        color: #94a3b8;
        cursor: not-allowed;
    }
    .info-value.readonly .text-muted {
        font-size: 10px;
        color: #cbd5e1;
    }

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
    .card .card-body .form-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
    }
    .card .card-body .form-control {
        border-radius: 8px;
        border-color: #e2e8f0;
        font-size: 13px;
        padding: 8px 12px;
    }
    .card .card-body .form-control:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .card .card-body .form-control:disabled {
        background: #f8fafc;
        cursor: not-allowed;
    }
    .card .card-body .form-text {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .card .card-body .form-text.text-danger {
        color: #dc2626 !important;
    }
    .card .card-body .btn-primary {
        background: #4f46e5;
        border: none;
        border-radius: 8px;
        padding: 8px 24px;
        font-weight: 500;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    .card .card-body .btn-primary:hover {
        background: #4338ca;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(79,70,229,0.3);
    }
    .card .card-body .btn-outline-secondary {
        border-radius: 8px;
        font-weight: 500;
        font-size: 14px;
        padding: 8px 24px;
    }
    .card .card-body .btn-outline-secondary:hover {
        background: #f1f5f9;
    }

    .table-responsive {
        overflow-x: auto !important;
    }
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

    .alert {
        border-radius: 10px;
        font-size: 14px;
    }
    .alert-info {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1e40af;
    }
    .alert-info i {
        color: #3b82f6;
    }

    /* Badge */
    .badge-role {
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content {
            padding: 15px !important;
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            font-size: 32px;
        }
        .stat-box .stat-number {
            font-size: 18px;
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
        .profile-avatar {
            width: 60px;
            height: 60px;
            font-size: 24px;
        }
        .stat-box .stat-number {
            font-size: 16px;
        }
        .stat-box {
            padding: 10px;
        }
        .card .card-body .btn-primary,
        .card .card-body .btn-outline-secondary {
            width: 100%;
            margin-bottom: 8px;
        }
        .card .card-body .btn-outline-secondary {
            margin-bottom: 0;
        }
        .card .card-body .d-flex.gap-2 {
            flex-direction: column;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">My Profile</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-person me-1"></i> Manage your account information
                </p>
            </div>
            <span class="badge-role" style="background: #eef2ff; color: #4338ca;">
                <i class="bi bi-person-badge me-1"></i> <?php echo ucfirst($user['role']); ?>
            </span>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Column: Profile Information -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="profile-avatar">
                            <i class="bi bi-person"></i>
                        </div>
                        <h4 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                        <p class="text-muted" style="font-size:13px;">@<?php echo htmlspecialchars($user['username']); ?></p>
                        <div class="mt-2">
                            <span class="badge bg-primary"><?php echo ucfirst($user['role']); ?></span>
                            <?php if ($user['is_active'] == 1): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </div>
                        <hr>
                        <div class="text-start small">
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Username:</div>
                                    <div class="col-8 info-value readonly">
                                        <i class="bi bi-lock me-1"></i> <?php echo htmlspecialchars($user['username']); ?>
                                        <br><span class="text-muted">Cannot be changed</span>
                                    </div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Full Name:</div>
                                    <div class="col-8 info-value readonly">
                                        <i class="bi bi-lock me-1"></i> <?php echo htmlspecialchars($user['full_name']); ?>
                                        <br><span class="text-muted">Contact admin to change</span>
                                    </div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Email:</div>
                                    <div class="col-8 info-value readonly">
                                        <i class="bi bi-lock me-1"></i> <?php echo htmlspecialchars($user['email']); ?>
                                        <br><span class="text-muted">Contact admin to change</span>
                                    </div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Phone:</div>
                                    <div class="col-8 info-value"><?php echo htmlspecialchars($user['phone']) ?: '<span class="text-muted">Not set</span>'; ?></div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Joined:</div>
                                    <div class="col-8 info-value"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Last Login:</div>
                                    <div class="col-8 info-value"><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></div>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="row">
                                    <div class="col-4 info-label">Role:</div>
                                    <div class="col-8 info-value readonly">
                                        <i class="bi bi-lock me-1"></i> <?php echo ucfirst($user['role']); ?>
                                        <br><span class="text-muted">Contact admin to change</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card mt-3">
                    <div class="card-header">
                        <i class="bi bi-bar-chart me-2"></i> Performance Stats
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="stat-box bg-primary-light">
                                    <p class="stat-label">Total Sales</p>
                                    <h5 class="stat-number"><?php echo $stats['total_sales'] ?? 0; ?></h5>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box bg-success-light">
                                    <p class="stat-label">Total Revenue</p>
                                    <h5 class="stat-number"><?php echo $currency; ?> <?php echo number_format($stats['total_revenue'] ?? 0, 0); ?></h5>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box bg-warning-light">
                                    <p class="stat-label">Today's Sales</p>
                                    <h5 class="stat-number"><?php echo $stats['today_sales'] ?? 0; ?></h5>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stat-box bg-info-light">
                                    <p class="stat-label">Today's Revenue</p>
                                    <h5 class="stat-number"><?php echo $currency; ?> <?php echo number_format($stats['today_revenue'] ?? 0, 0); ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Edit Profile -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-pencil-square me-2"></i> Edit Profile
                        <small class="text-muted ms-2">(Only phone and password can be changed)</small>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" disabled>
                                <div class="form-text text-danger">
                                    <i class="bi bi-lock me-1"></i> Contact admin to change
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <div class="form-text text-danger">
                                    <i class="bi bi-lock me-1"></i> Cannot be changed
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <div class="form-text text-danger">
                                    <i class="bi bi-lock me-1"></i> Contact admin to change
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>">
                                <div class="form-text">You can update your phone number</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
                                <div class="form-text">Minimum 6 characters</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Leave blank to keep current">
                            </div>
                            <div class="col-12">
                                <hr>
                                <div class="alert alert-info small">
                                    <i class="bi bi-info-circle me-1"></i>
                                    <strong>Note:</strong> Only your phone number and password can be changed. 
                                    For other changes (name, email, role), please contact your administrator.
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save me-1"></i> Update Profile
                                    </button>
                                    <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <span><i class="bi bi-clock-history me-2"></i> Recent Sales</span>
                        <a href="sales_history.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Sale No.</th>
                                        <th class="text-center">Items</th>
                                        <th class="text-end">Total</th>
                                        <th class="hide-mobile">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_sales)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">
                                                <i class="bi bi-inbox d-block mb-1"></i>
                                                No sales yet
                                            </td>
                                        </tr>
                                    <?php else: ?>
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
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Monthly Sales Chart -->
                <?php if (!empty($monthly_sales)): ?>
                <div class="card mt-3">
                    <div class="card-header">
                        <i class="bi bi-graph-up me-2"></i> Monthly Sales
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Month</th>
                                        <th class="text-end">Sales</th>
                                        <th class="text-end">Revenue</th>
                                        <th class="text-end">Average</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthly_sales as $month): ?>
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
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>