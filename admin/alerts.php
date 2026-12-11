<?php
// admin/alerts.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is admin
requireAdmin();

// Check and create alerts
checkAndCreateAlerts($conn);

// Clean up resolved alerts
cleanResolvedAlerts($conn);

// Get alert counts
$alert_counts = getAlertCounts($conn);

// Get filter
$filter_type = isset($_GET['type']) ? $_GET['type'] : 'all';

// Get alerts
if ($filter_type == 'all') {
    $alerts = getAlerts($conn);
} else {
    $alerts = getAlerts($conn, null, $filter_type);
}

// Get unread count
$unread_count = getUnreadAlerts($conn);

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $alert_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($action == 'mark_read' && $alert_id > 0) {
        markAlertRead($conn, $alert_id);
        logAction($conn, $_SESSION['user_id'], 'Alert', "Marked alert #$alert_id as read");
        $_SESSION['success'] = 'Alert marked as read.';
        header('Location: alerts.php');
        exit();
    } elseif ($action == 'mark_all_read') {
        markAllAlertsRead($conn);
        logAction($conn, $_SESSION['user_id'], 'Alert', "Marked all alerts as read");
        $_SESSION['success'] = 'All alerts marked as read.';
        header('Location: alerts.php');
        exit();
    } elseif ($action == 'delete' && $alert_id > 0) {
        // Only delete if the alert type no longer exists
        $alert = $conn->prepare("SELECT * FROM alerts WHERE alert_id = ?");
        $alert->execute([$alert_id]);
        $alert_data = $alert->fetch();
        
        if ($alert_data) {
            // Check if the issue is actually resolved
            $product_id = $alert_data['product_id'];
            $type = $alert_data['type'];
            $resolved = false;
            
            if ($type == 'out_of_stock' || $type == 'low_stock') {
                $stmt = $conn->prepare("SELECT quantity, min_quantity FROM products WHERE product_id = ? AND is_active = 1");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                if ($product) {
                    if ($type == 'out_of_stock' && $product['quantity'] > 0) {
                        $resolved = true;
                    } elseif ($type == 'low_stock' && $product['quantity'] > $product['min_quantity']) {
                        $resolved = true;
                    }
                }
            } elseif ($type == 'expiry') {
                $stmt = $conn->prepare("SELECT expiry_date FROM products WHERE product_id = ? AND is_active = 1");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                if ($product && strtotime($product['expiry_date']) > strtotime('+30 days')) {
                    $resolved = true;
                }
            }
            
            if ($resolved) {
                deleteAlert($conn, $alert_id);
                logAction($conn, $_SESSION['user_id'], 'Alert', "Deleted alert #$alert_id - Issue resolved");
                $_SESSION['success'] = 'Alert removed - Issue has been resolved!';
            } else {
                // Mark as read instead of delete
                markAlertRead($conn, $alert_id);
                logAction($conn, $_SESSION['user_id'], 'Alert', "Dismissed alert #$alert_id");
                $_SESSION['success'] = 'Alert dismissed. (Issue still exists, will reappear if not fixed)';
            }
        }
        header('Location: alerts.php');
        exit();
    } elseif ($action == 'refresh') {
        checkAndCreateAlerts($conn);
        cleanResolvedAlerts($conn);
        $_SESSION['success'] = 'Alerts refreshed.';
        header('Location: alerts.php');
        exit();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-box {
        background: #fff;
        border-radius: 12px;
        padding: 20px 24px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .stat-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    }
    .stat-box .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-bottom: 12px;
    }
    .stat-box .stat-icon.danger {
        background: #fee2e2;
        color: #dc2626;
    }
    .stat-box .stat-icon.warning {
        background: #fef3c7;
        color: #d97706;
    }
    .stat-box .stat-icon.info {
        background: #dbeafe;
        color: #2563eb;
    }
    .stat-box .stat-icon.success {
        background: #d1fae5;
        color: #059669;
    }
    .stat-box .stat-number {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .stat-box .stat-label {
        font-size: 14px;
        color: #64748b;
        margin: 4px 0 0;
    }
    .stat-box .stat-change {
        font-size: 12px;
        font-weight: 500;
        padding: 2px 10px;
        border-radius: 20px;
        display: inline-block;
        margin-top: 8px;
    }
    .stat-box .stat-change.positive {
        background: #d1fae5;
        color: #059669;
    }
    .stat-box .stat-change.negative {
        background: #fee2e2;
        color: #dc2626;
    }

    /* Filters */
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 24px;
        background: #fff;
        padding: 12px 16px;
        border-radius: 12px;
        border: 1px solid #e9ecef;
    }
    .filter-btn {
        padding: 6px 18px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #64748b;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .filter-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #1e293b;
    }
    .filter-btn.active {
        background: #1e293b;
        border-color: #1e293b;
        color: #fff;
    }
    .filter-btn .badge {
        font-size: 10px;
        padding: 2px 8px;
        border-radius: 12px;
        background: rgba(0,0,0,0.1);
        color: inherit;
    }
    .filter-btn.active .badge {
        background: rgba(255,255,255,0.2);
        color: #fff;
    }

    /* Alert List */
    .alert-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .alert-item {
        background: #fff;
        border-radius: 12px;
        padding: 16px 20px;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
        display: flex;
        align-items: flex-start;
        gap: 16px;
    }
    .alert-item:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }
    .alert-item.unread {
        background: #f8fafc;
        border-left: 4px solid #3b82f6;
    }
    .alert-item.unread:hover {
        background: #f1f5f9;
    }
    .alert-item.read {
        opacity: 0.75;
    }
    .alert-item .alert-badge {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
        margin-top: 6px;
    }
    .alert-item .alert-badge.danger {
        background: #dc2626;
    }
    .alert-item .alert-badge.warning {
        background: #d97706;
    }
    .alert-item .alert-badge.info {
        background: #2563eb;
    }
    .alert-item .alert-content {
        flex: 1;
        min-width: 0;
    }
    .alert-item .alert-title {
        font-weight: 500;
        color: #1e293b;
        font-size: 14px;
        margin-bottom: 2px;
    }
    .alert-item .alert-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        font-size: 12px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .alert-item .alert-meta a {
        color: #3b82f6;
        text-decoration: none;
    }
    .alert-item .alert-meta a:hover {
        text-decoration: underline;
    }
    .alert-item .alert-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }
    .alert-item .alert-tags .tag {
        font-size: 10px;
        font-weight: 600;
        padding: 2px 10px;
        border-radius: 12px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .tag-critical {
        background: #fee2e2;
        color: #dc2626;
    }
    .tag-warning {
        background: #fef3c7;
        color: #d97706;
    }
    .tag-info {
        background: #dbeafe;
        color: #2563eb;
    }
    .tag-new {
        background: #d1fae5;
        color: #059669;
    }
    
    /* Action Buttons */
    .alert-actions {
        display: flex;
        gap: 6px;
        flex-shrink: 0;
        flex-wrap: wrap;
    }
    .btn-action-sm {
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: 1px solid transparent;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-action-sm i {
        font-size: 14px;
    }
    .btn-action-sm.btn-primary {
        background: #dbeafe;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .btn-action-sm.btn-primary:hover {
        background: #bfdbfe;
    }
    .btn-action-sm.btn-success {
        background: #d1fae5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .btn-action-sm.btn-success:hover {
        background: #a7f3d0;
    }
    .btn-action-sm.btn-warning {
        background: #fef3c7;
        color: #d97706;
        border-color: #fde68a;
    }
    .btn-action-sm.btn-warning:hover {
        background: #fde68a;
    }
    .btn-action-sm.btn-danger {
        background: #fee2e2;
        color: #dc2626;
        border-color: #fca5a5;
    }
    .btn-action-sm.btn-danger:hover {
        background: #fca5a5;
    }
    .btn-action-sm.btn-secondary {
        background: #f1f3f4;
        color: #5f6368;
        border-color: #dadce0;
    }
    .btn-action-sm.btn-secondary:hover {
        background: #e8eaed;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }
    .empty-state .empty-icon {
        font-size: 56px;
        color: #94a3b8;
        margin-bottom: 16px;
    }
    .empty-state h4 {
        color: #1e293b;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .empty-state p {
        color: #94a3b8;
        font-size: 14px;
        max-width: 400px;
        margin: 0 auto;
    }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-top: 20px;
    }
    .quick-action-btn {
        padding: 14px;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        background: #fff;
        text-align: center;
        text-decoration: none;
        color: #1e293b;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }
    .quick-action-btn:hover {
        border-color: #3b82f6;
        box-shadow: 0 4px 12px rgba(59,130,246,0.1);
        transform: translateY(-2px);
    }
    .quick-action-btn i {
        font-size: 24px;
        color: #3b82f6;
    }
    .quick-action-btn span {
        font-size: 13px;
        font-weight: 500;
    }

    @media (max-width: 992px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .quick-actions {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .quick-actions {
            grid-template-columns: 1fr 1fr;
        }
        .alert-item {
            flex-wrap: wrap;
        }
        .alert-actions {
            width: 100%;
            justify-content: flex-start;
            padding-top: 8px;
            border-top: 1px solid #f1f5f9;
        }
        .filter-bar {
            gap: 6px;
        }
        .filter-btn {
            font-size: 12px;
            padding: 4px 12px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:4px;">Alerts & Notifications</h1>
                <p class="text-muted" style="margin:0;">Monitor inventory issues and system notifications</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($unread_count > 0): ?>
                    <a href="alerts.php?action=mark_all_read" class="btn btn-outline-primary btn-sm" onclick="return confirm('Mark all alerts as read?')">
                        <i class="bi bi-check-all me-1"></i> Mark All Read
                    </a>
                <?php endif; ?>
                <a href="alerts.php?action=refresh" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Refresh
                </a>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-icon danger"><i class="bi bi-x-circle"></i></div>
                <div class="stat-number"><?php echo $alert_counts['out_of_stock'] ?? 0; ?></div>
                <div class="stat-label">Out of Stock</div>
                <span class="stat-change negative"><i class="bi bi-exclamation-triangle me-1"></i> Critical</span>
            </div>
            <div class="stat-box">
                <div class="stat-icon warning"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="stat-number"><?php echo $alert_counts['low_stock'] ?? 0; ?></div>
                <div class="stat-label">Low Stock</div>
                <span class="stat-change negative"><i class="bi bi-arrow-up me-1"></i> Needs attention</span>
            </div>
            <div class="stat-box">
                <div class="stat-icon info"><i class="bi bi-clock"></i></div>
                <div class="stat-number"><?php echo $alert_counts['expiry'] ?? 0; ?></div>
                <div class="stat-label">Expiring Soon</div>
                <span class="stat-change positive"><i class="bi bi-calendar me-1"></i> Within 30 days</span>
            </div>
            <div class="stat-box">
                <div class="stat-icon success"><i class="bi bi-bell"></i></div>
                <div class="stat-number"><?php echo $unread_count; ?></div>
                <div class="stat-label">Unread</div>
                <span class="stat-change <?php echo $unread_count > 0 ? 'negative' : 'positive'; ?>">
                    <?php if ($unread_count > 0): ?>
                        <i class="bi bi-clock me-1"></i> Action required
                    <?php else: ?>
                        <i class="bi bi-check-circle me-1"></i> All clear
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-bar">
            <a href="alerts.php?type=all" class="filter-btn <?php echo $filter_type == 'all' ? 'active' : ''; ?>">
                All <span class="badge"><?php echo count($alerts); ?></span>
            </a>
            <a href="alerts.php?type=out_of_stock" class="filter-btn <?php echo $filter_type == 'out_of_stock' ? 'active' : ''; ?>">
                <i class="bi bi-x-circle text-danger"></i> Out of Stock
                <span class="badge"><?php echo $alert_counts['out_of_stock'] ?? 0; ?></span>
            </a>
            <a href="alerts.php?type=low_stock" class="filter-btn <?php echo $filter_type == 'low_stock' ? 'active' : ''; ?>">
                <i class="bi bi-exclamation-triangle text-warning"></i> Low Stock
                <span class="badge"><?php echo $alert_counts['low_stock'] ?? 0; ?></span>
            </a>
            <a href="alerts.php?type=expiry" class="filter-btn <?php echo $filter_type == 'expiry' ? 'active' : ''; ?>">
                <i class="bi bi-clock text-info"></i> Expiring
                <span class="badge"><?php echo $alert_counts['expiry'] ?? 0; ?></span>
            </a>
            <?php if ($filter_type != 'all'): ?>
                <a href="alerts.php?type=all" class="filter-btn" style="margin-left:auto;">
                    <i class="bi bi-x"></i> Clear
                </a>
            <?php endif; ?>
        </div>

        <!-- Alerts -->
        <div class="card" style="border:none; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <div class="card-body p-0">
                <?php if (empty($alerts)): ?>
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-check-circle"></i></div>
                        <h4>All Clear!</h4>
                        <p>No alerts found. Everything looks good! Alerts are automatically checked when you visit this page.</p>
                    </div>
                <?php else: ?>
                    <div class="alert-list" style="padding:16px;">
                        <?php foreach ($alerts as $alert): ?>
                            <?php
                            $badge_class = '';
                            $tag_class = '';
                            $fix_link = '';
                            $fix_label = '';
                            
                            switch ($alert['type']) {
                                case 'out_of_stock':
                                    $badge_class = 'danger';
                                    $tag_class = 'tag-critical';
                                    $fix_link = '/family-store/admin/stock/adjust.php?product_id=' . $alert['product_id'];
                                    $fix_label = 'Restock Now';
                                    break;
                                case 'low_stock':
                                    $badge_class = 'warning';
                                    $tag_class = 'tag-warning';
                                    $fix_link = '/family-store/admin/purchases/add.php?product_id=' . $alert['product_id'];
                                    $fix_label = 'Order More';
                                    break;
                                case 'expiry':
                                    $badge_class = 'info';
                                    $tag_class = 'tag-info';
                                    $fix_link = '/family-store/admin/products/edit.php?id=' . $alert['product_id'];
                                    $fix_label = 'View Product';
                                    break;
                                default:
                                    $badge_class = 'info';
                                    $tag_class = 'tag-info';
                                    $fix_link = '#';
                                    $fix_label = 'View';
                            }
                            ?>
                            <div class="alert-item <?php echo $alert['is_read'] ? 'read' : 'unread'; ?>">
                                <div class="alert-badge <?php echo $badge_class; ?>"></div>
                                <div class="alert-content">
                                    <div class="alert-title"><?php echo htmlspecialchars($alert['message']); ?></div>
                                    <div class="alert-tags">
                                        <?php if (!$alert['is_read']): ?>
                                            <span class="tag tag-new">New</span>
                                        <?php endif; ?>
                                        <span class="tag <?php echo $tag_class; ?>">
                                            <?php echo str_replace('_', ' ', ucfirst($alert['type'])); ?>
                                        </span>
                                    </div>
                                    <div class="alert-meta">
                                        <span><i class="bi bi-clock me-1"></i> <?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?></span>
                                        <?php if ($alert['product_name']): ?>
                                            <span>
                                                <i class="bi bi-box me-1"></i>
                                                <a href="/family-store/admin/products/view.php?id=<?php echo $alert['product_id']; ?>">
                                                    <?php echo htmlspecialchars($alert['product_name']); ?>
                                                </a>
                                                <span class="text-muted">(<?php echo htmlspecialchars($alert['sku']); ?>)</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="alert-actions">
                                    <?php if (!$alert['is_read']): ?>
                                        <a href="alerts.php?action=mark_read&id=<?php echo $alert['alert_id']; ?>" 
                                           class="btn-action-sm btn-primary" title="Mark as Read">
                                            <i class="bi bi-check-lg"></i> Read
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($fix_link != '#'): ?>
                                        <a href="<?php echo $fix_link; ?>" 
                                           class="btn-action-sm btn-success" title="Fix this issue">
                                            <i class="bi bi-tools"></i> <?php echo $fix_label; ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="alerts.php?action=delete&id=<?php echo $alert['alert_id']; ?>" 
                                       class="btn-action-sm btn-secondary" 
                                       title="Dismiss Alert"
                                       onclick="return confirm('Dismiss this alert? (It will reappear if the issue persists)')">
                                        <i class="bi bi-x-lg"></i> Dismiss
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="/family-store/admin/stock/adjust.php" class="quick-action-btn">
                <i class="bi bi-sliders2"></i>
                <span>Adjust Stock</span>
            </a>
            <a href="/family-store/admin/purchases/add.php" class="quick-action-btn">
                <i class="bi bi-cart-plus"></i>
                <span>New Purchase</span>
            </a>
            <a href="/family-store/admin/products/index.php" class="quick-action-btn">
                <i class="bi bi-box-seam"></i>
                <span>View Products</span>
            </a>
            <a href="alerts.php?action=refresh" class="quick-action-btn">
                <i class="bi bi-arrow-repeat"></i>
                <span>Refresh Alerts</span>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>