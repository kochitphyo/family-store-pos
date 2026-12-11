<?php
// admin/audit_logs.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is admin
requireAdmin();

// Check if export is requested
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    exportAuditLogsCSV($conn);
    exit();
}

// Export CSV function
function exportAuditLogsCSV($conn) {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : '';
    $action = isset($_GET['action']) ? trim($_GET['action']) : '';
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    
    $filters = [];
    if ($user_id) $filters['user_id'] = $user_id;
    if ($action) $filters['action'] = $action;
    if ($start_date) $filters['start_date'] = $start_date;
    if ($end_date) $filters['end_date'] = $end_date;
    
    $logs = getAuditLogs($conn, null, null, $filters);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, [
        'ID',
        'User',
        'Action',
        'Details',
        'Device',
        'Date & Time'
    ]);
    
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['log_id'],
            $log['full_name'] ?? 'System',
            $log['action'],
            $log['details'] ?? '',
            $log['user_agent'] ?? 'Unknown',
            date('Y-m-d H:i:s', strtotime($log['created_at']))
        ]);
    }
    
    fclose($output);
    exit();
}

// Get filter parameters
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : '';
$action = isset($_GET['action']) ? trim($_GET['action']) : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 30;
$offset = ($page - 1) * $per_page;

// Build filters
$filters = [];
if ($user_id) $filters['user_id'] = $user_id;
if ($action) $filters['action'] = $action;
if ($start_date) $filters['start_date'] = $start_date;
if ($end_date) $filters['end_date'] = $end_date;

// Get data
$logs = getAuditLogs($conn, $per_page, $offset, $filters);
$total_logs = getAuditLogCount($conn, $filters);
$total_pages = ceil($total_logs / $per_page);
$summary = getAuditLogSummary($conn);
$actions = getAuditLogActions($conn);
$users = getUsers($conn);

include __DIR__ . '/../includes/header.php';
?>

<style>
    .log-stat-card {
        padding: 15px 20px;
        border-radius: 12px;
        background: #fff;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        min-height: 80px;
    }
    .log-stat-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .log-stat-card .stat-number {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
    }
    .log-stat-card .stat-label {
        font-size: 13px;
        color: #6c757d;
        margin: 0;
    }
    .log-stat-card.bg-primary-light {
        background: linear-gradient(135deg, #e8edf5 0%, #d5deef 100%);
    }
    .log-stat-card.bg-success-light {
        background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    }
    .log-stat-card.bg-warning-light {
        background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%);
    }
    .log-stat-card.bg-info-light {
        background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%);
    }
    
    .filter-section {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 15px 20px;
        margin-bottom: 20px;
        border: 1px solid #e9ecef;
    }
    .filter-section .form-control,
    .filter-section .form-select {
        border-radius: 8px;
        font-size: 14px;
        border-color: #dee2e6;
    }
    .filter-section .btn {
        border-radius: 8px;
        padding: 9px 24px;
    }
    
    .log-table {
        font-size: 13px;
    }
    .log-table thead th {
        background: #f8f9fa;
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #dee2e6;
    }
    .log-table tbody tr:hover {
        background: #f8f9fa;
    }
    .log-table .action-badge {
        padding: 2px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 500;
    }
    .action-badge.login {
        background: #dbeafe;
        color: #2563eb;
    }
    .action-badge.logout {
        background: #e2e3e5;
        color: #383d41;
    }
    .action-badge.add {
        background: #d1fae5;
        color: #059669;
    }
    .action-badge.edit {
        background: #fef3c7;
        color: #d97706;
    }
    .action-badge.delete {
        background: #fee2e2;
        color: #dc2626;
    }
    .action-badge.sale {
        background: #e0e7ff;
        color: #4f46e5;
    }
    .action-badge.purchase {
        background: #fce4ec;
        color: #c62828;
    }
    .action-badge.stock {
        background: #e8eaf6;
        color: #3949ab;
    }
    .action-badge.default {
        background: #f1f3f4;
        color: #5f6368;
    }
    .log-details {
        font-size: 12px;
        color: #6c757d;
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    .device-badge {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
        background: #f1f5f9;
        color: #1e293b;
        display: inline-block;
        white-space: nowrap;
    }
    .device-badge i {
        margin-right: 6px;
        color: #64748b;
    }
    
    .btn-action {
        padding: 6px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }
    .btn-action-secondary {
        background: #f1f3f4;
        color: #5f6368;
        border-color: #dadce0;
    }
    .btn-action-secondary:hover {
        background: #e8eaed;
        color: #202124;
    }
    .btn-action-success {
        background: #d1fae5;
        color: #059669;
        border-color: #a7f3d0;
    }
    .btn-action-success:hover {
        background: #a7f3d0;
        color: #047857;
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:4px;">Audit Logs</h1>
                <p class="text-muted" style="margin:0;">Track all system activities and user actions</p>
            </div>
            <div class="d-flex gap-2">
                <a href="audit_logs.php" class="btn-action btn-action-secondary">
                    <i class="bi bi-arrow-repeat"></i> Refresh
                </a>
                <a href="audit_logs.php?export=csv<?php 
                    echo $user_id ? '&user_id=' . $user_id : '';
                    echo $action ? '&action=' . urlencode($action) : '';
                    echo $start_date ? '&start_date=' . $start_date : '';
                    echo $end_date ? '&end_date=' . $end_date : '';
                ?>" class="btn-action btn-action-success">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="log-stat-card bg-primary-light">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Total Activities</p>
                            <h3 class="stat-number"><?php echo number_format($summary['total_logs'] ?? 0); ?></h3>
                        </div>
                        <i class="bi bi-clock-history fs-1 opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="log-stat-card bg-success-light">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Active Users</p>
                            <h3 class="stat-number"><?php echo $summary['total_users'] ?? 0; ?></h3>
                        </div>
                        <i class="bi bi-people fs-1 opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="log-stat-card bg-warning-light">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Different Actions</p>
                            <h3 class="stat-number"><?php echo $summary['total_actions'] ?? 0; ?></h3>
                        </div>
                        <i class="bi bi-list-task fs-1 opacity-25"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="log-stat-card bg-info-light">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="stat-label">Last Activity</p>
                            <h6 class="stat-number" style="font-size:14px;">
                                <?php echo $summary['last_activity'] ? date('M d, Y H:i', strtotime($summary['last_activity'])) : 'Never'; ?>
                            </h6>
                        </div>
                        <i class="bi bi-clock fs-1 opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">User</label>
                    <select name="user_id" class="form-select">
                        <option value="">All Users</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['user_id']; ?>" 
                                    <?php echo ($user_id == $user['user_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name']); ?> (@<?php echo htmlspecialchars($user['username']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Action</label>
                    <select name="action" class="form-select">
                        <option value="">All Actions</option>
                        <?php foreach ($actions as $act): ?>
                            <option value="<?php echo htmlspecialchars($act['action']); ?>" 
                                    <?php echo ($action == $act['action']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($act['action']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">From</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">To</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Logs Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <span>
                    <i class="bi bi-list-ul me-2"></i> Activity Logs
                </span>
                <span>
                    <span class="badge bg-secondary"><?php echo $total_logs; ?> records</span>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover log-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="py-3 px-3">#</th>
                                <th class="py-3">User</th>
                                <th class="py-3">Action</th>
                                <th class="py-3">Details</th>
                                <th class="py-3">Device</th>
                                <th class="py-3">Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No activity logs found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $index => $log): ?>
                                    <?php
                                    $badge_class = 'default';
                                    $action_lower = strtolower($log['action']);
                                    if (strpos($action_lower, 'login') !== false) $badge_class = 'login';
                                    elseif (strpos($action_lower, 'logout') !== false) $badge_class = 'logout';
                                    elseif (strpos($action_lower, 'add') !== false || strpos($action_lower, 'create') !== false) $badge_class = 'add';
                                    elseif (strpos($action_lower, 'edit') !== false || strpos($action_lower, 'update') !== false) $badge_class = 'edit';
                                    elseif (strpos($action_lower, 'delete') !== false || strpos($action_lower, 'remove') !== false) $badge_class = 'delete';
                                    elseif (strpos($action_lower, 'sale') !== false) $badge_class = 'sale';
                                    elseif (strpos($action_lower, 'purchase') !== false) $badge_class = 'purchase';
                                    elseif (strpos($action_lower, 'stock') !== false) $badge_class = 'stock';
                                    ?>
                                    <tr>
                                        <td class="px-3">
                                            <span class="fw-bold text-secondary">#<?php echo $offset + $index + 1; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($log['full_name']): ?>
                                                <span class="fw-medium"><?php echo htmlspecialchars($log['full_name']); ?></span>
                                                <br>
                                                <small class="text-muted">@<?php echo htmlspecialchars($log['username']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">System</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="action-badge <?php echo $badge_class; ?>">
                                                <?php echo htmlspecialchars($log['action']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="log-details" title="<?php echo htmlspecialchars($log['details'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($log['details'] ?? '—'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $device = $log['user_agent'] ?? 'Unknown Device';
                                            ?>
                                            <span class="device-badge">
                                                <i class="bi bi-device-desktop"></i>
                                                <?php echo htmlspecialchars($device); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                                            </small>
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
                <div class="card-footer">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                        <i class="bi bi-chevron-left"></i> Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                        Next <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <div class="text-center text-muted small mt-2">
                        Showing <?php echo count($logs); ?> of <?php echo $total_logs; ?> records
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Section -->
        <div class="card mt-3">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i> 
                            Audit logs track all user activities in the system
                        </small>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="audit_logs.php?export=csv<?php 
                            echo $user_id ? '&user_id=' . $user_id : '';
                            echo $action ? '&action=' . urlencode($action) : '';
                            echo $start_date ? '&start_date=' . $start_date : '';
                            echo $end_date ? '&end_date=' . $end_date : '';
                        ?>" class="btn-action btn-action-success">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>