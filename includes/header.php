<?php
// includes/header.php

$store_name = getSetting($conn, 'store_name') ?? 'Family Store';

// Get current page for active menu
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $store_name; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        body {
            background: #f0f2f5;
            padding-top: 70px;
        }
        
        /* Top Navigation */
        .navbar-custom {
            background: linear-gradient(135deg, #2d3436 0%, #1a1a2e 100%);
            padding: 12px 0;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            height: 70px;
        }
        .navbar-custom .navbar-brand {
            font-weight: 700;
            font-size: 20px;
            letter-spacing: 0.5px;
        }
        .navbar-custom .navbar-brand i {
            margin-right: 10px;
        }
        .navbar-custom .nav-link {
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .navbar-custom .nav-link:hover {
            background: rgba(255,255,255,0.1);
        }
        .user-badge {
            background: rgba(255,255,255,0.1);
            padding: 8px 16px;
            border-radius: 20px;
            color: #fff;
            font-size: 14px;
        }
        .user-badge i {
            margin-right: 8px;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            bottom: 0;
            width: 250px;
            background: #2d3436;
            overflow-y: auto;
            padding-top: 15px;
            z-index: 999;
            transition: all 0.3s ease;
        }
        .sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: #2d3436;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
        }
        .sidebar .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar .sidebar-menu li {
            margin-bottom: 2px;
        }
        .sidebar .sidebar-menu li a {
            display: block;
            padding: 11px 25px;
            color: #b2bec3;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            font-size: 14px;
        }
        .sidebar .sidebar-menu li a:hover {
            background: rgba(255,255,255,0.05);
            color: #fff;
        }
        .sidebar .sidebar-menu li a.active {
            background: rgba(255,255,255,0.08);
            color: #fff;
            border-left-color: #667eea;
        }
        .sidebar .sidebar-menu li a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        .sidebar .sidebar-menu li a .badge {
            float: right;
            margin-top: 2px;
        }
        .sidebar .sidebar-header {
            padding: 0 25px 15px;
            color: #dfe6e9;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 10px;
        }
        .sidebar .sidebar-footer {
            padding: 15px 25px;
            border-top: 1px solid rgba(255,255,255,0.05);
            margin-top: 10px;
        }
        .sidebar .sidebar-footer a {
            color: #b2bec3;
            text-decoration: none;
            font-size: 13px;
            display: block;
            padding: 8px 0;
        }
        .sidebar .sidebar-footer a:hover {
            color: #fff;
        }
        .sidebar .sidebar-footer a i {
            margin-right: 10px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 25px;
            min-height: calc(100vh - 70px);
        }
        
        /* Page Title */
        .page-title {
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 25px;
            font-size: 28px;
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        .card:hover {
            box-shadow: 0 5px 25px rgba(0,0,0,0.1);
        }
        .card-header {
            background: transparent;
            border-bottom: 2px solid #f1f2f6;
            padding: 18px 24px;
            font-weight: 600;
        }
        .card-body {
            padding: 24px;
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 10px 24px;
            font-weight: 500;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        /* Stat Cards */
        .stat-card {
            padding: 20px;
            border-radius: 16px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .stat-card .stat-icon {
            font-size: 32px;
            opacity: 0.3;
            position: absolute;
            right: 15px;
            top: 15px;
        }
        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 700;
            margin: 5px 0 0;
        }
        .stat-card .stat-label {
            font-size: 14px;
            opacity: 0.9;
            margin: 0;
        }
        .stat-card.bg-primary-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card.bg-success-gradient {
            background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);
        }
        .stat-card.bg-warning-gradient {
            background: linear-gradient(135deg, #fdcb6e 0%, #f39c12 100%);
        }
        .stat-card.bg-danger-gradient {
            background: linear-gradient(135deg, #e17055 0%, #d63031 100%);
        }
        
        /* Sidebar Toggle */
        .sidebar-toggle {
            display: none;
            background: transparent;
            border: none;
            color: #fff;
            font-size: 24px;
            padding: 0 10px;
        }
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 998;
        }
        .sidebar-overlay.show {
            display: block;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding-top: 60px;
            }
            .navbar-custom {
                height: 60px;
            }
            .sidebar {
                left: -250px;
                top: 60px;
            }
            .sidebar.show {
                left: 0;
            }
            .main-content {
                margin-left: 0;
                padding: 15px;
            }
            .sidebar-toggle {
                display: block !important;
            }
            .sidebar-overlay {
                top: 60px;
            }
        }
        
        /* Currency badge small styling */
        .currency-badge {
            background: rgba(255,255,255,0.05);
            padding: 8px 16px;
            border-radius: 20px;
            color: #fff;
            font-size: 14px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .currency-badge i {
            margin-right: 6px;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <a class="navbar-brand text-white" href="#">
                <i class="bi bi-shop"></i> <?php echo $store_name; ?>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): ?>
                        <!-- User Badge -->
                        <li class="nav-item me-2">
                            <span class="user-badge">
                                <i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?>
                                <span class="badge bg-light text-dark ms-2">
                                    <?php echo ucfirst($_SESSION['role']); ?>
                                </span>
                            </span>
                        </li>
                        <!-- Currency Badge -->
                        <li class="nav-item me-2">
                            <span class="currency-badge">
                                <i class="bi bi-currency-exchange"></i> 
                                <?php echo getSetting($conn, 'currency') ?? 'Ks'; ?>
                            </span>
                        </li>
                        <!-- Logout -->
                        <li class="nav-item">
                            <a class="nav-link text-white" href="/family-store/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- ============================================ -->
    <!-- ADMIN SIDEBAR -->
    <!-- ============================================ -->
    <?php if (isAdmin()): ?>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-grid-3x3-gap-fill"></i> Admin Navigation
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="/family-store/admin/dashboard.php" class="<?php echo ($current_page == 'dashboard.php' && $current_dir == 'admin') ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="/family-store/admin/users/index.php" class="<?php echo ($current_dir == 'users') ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i> Users
                </a>
            </li>
            <li>
                <a href="/family-store/admin/customers/index.php" class="<?php echo ($current_dir == 'customers') ? 'active' : ''; ?>">
                    <i class="bi bi-person-rolodex"></i> Customers
                </a>
            </li>
            <li>
                <a href="/family-store/admin/categories/index.php" class="<?php echo ($current_dir == 'categories') ? 'active' : ''; ?>">
                    <i class="bi bi-tags"></i> Categories
                </a>
            </li>
            <li>
                <a href="/family-store/admin/suppliers/index.php" class="<?php echo ($current_dir == 'suppliers') ? 'active' : ''; ?>">
                    <i class="bi bi-truck"></i> Suppliers
                </a>
            </li>
            <li>
                <a href="/family-store/admin/products/index.php" class="<?php echo ($current_dir == 'products') ? 'active' : ''; ?>">
                    <i class="bi bi-box"></i> Products
                </a>
            </li>
            <li>
                <a href="/family-store/admin/purchases/index.php" class="<?php echo ($current_dir == 'purchases') ? 'active' : ''; ?>">
                    <i class="bi bi-arrow-down-circle"></i> Purchases
                </a>
            </li>
            <li>
                <a href="/family-store/admin/stock/index.php" class="<?php echo ($current_dir == 'stock') ? 'active' : ''; ?>">
                    <i class="bi bi-clipboard-data"></i> Stock
                </a>
            </li>
            <li>
                <a href="/family-store/admin/sales/index.php" class="<?php echo ($current_dir == 'sales') ? 'active' : ''; ?>">
                    <i class="bi bi-cart-check"></i> Sales
                </a>
            </li>
            <li>
                <a href="/family-store/admin/discounts/index.php" class="<?php echo ($current_dir == 'discounts') ? 'active' : ''; ?>">
                    <i class="bi bi-tags"></i> Discounts
                </a>
            </li>
            <li>
                <a href="/family-store/admin/reports/index.php" class="<?php echo ($current_dir == 'reports') ? 'active' : ''; ?>">
                    <i class="bi bi-file-bar-graph"></i> Reports
                </a>
            </li>
            <li>
                <a href="/family-store/admin/alerts.php" class="<?php echo ($current_page == 'alerts.php') ? 'active' : ''; ?>">
                    <i class="bi bi-bell"></i> Alerts
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM alerts WHERE is_read = 0");
                    $stmt->execute();
                    $alert_count = $stmt->fetch()['count'] ?? 0;
                    if ($alert_count > 0):
                    ?>
                    <span class="badge bg-danger"><?php echo $alert_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="/family-store/admin/audit_logs.php" class="<?php echo ($current_page == 'audit_logs.php') ? 'active' : ''; ?>">
                    <i class="bi bi-clock-history"></i> Audit Logs
                </a>
            </li>
            <li>
                <a href="/family-store/admin/settings.php" class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
                    <i class="bi bi-gear"></i> Settings
                </a>
            </li>
        </ul>
    </div>
    <?php endif; ?>

    <!-- ============================================ -->
    <!-- STAFF SIDEBAR -->
    <!-- ============================================ -->
   <!-- Staff Sidebar -->
<?php if (isStaff() && !isAdmin()): ?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <i class="bi bi-grid-3x3-gap-fill"></i> Staff Navigation
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="/family-store/staff/dashboard.php" class="<?php echo ($current_page == 'dashboard.php' && $current_dir == 'staff') ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="/family-store/staff/pos.php" class="<?php echo ($current_page == 'pos.php') ? 'active' : ''; ?>">
                <i class="bi bi-cart"></i> Point of Sale
            </a>
        </li>
        <li>
            <a href="/family-store/staff/sales_history.php" class="<?php echo ($current_page == 'sales_history.php') ? 'active' : ''; ?>">
                <i class="bi bi-clock-history"></i> Sales History
            </a>
        </li>
        <li>
            <a href="/family-store/staff/profile.php" class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                <i class="bi bi-person"></i> My Profile
            </a>
        </li>
    </ul>
</div>
<?php endif; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">