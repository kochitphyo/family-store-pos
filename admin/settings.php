<?php
// admin/settings.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is admin
requireAdmin();

// Get all settings
$settings = getAllSettings($conn);
$store_info = getStoreInfo($conn);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        'store_name' => trim($_POST['store_name']),
        'store_phone' => trim($_POST['store_phone']),
        'store_email' => trim($_POST['store_email']),
        'store_address' => trim($_POST['store_address']),
        'currency' => trim($_POST['currency']),
        'currency_code' => trim($_POST['currency_code']),
        'tax_rate' => floatval($_POST['tax_rate']),
        'receipt_header' => trim($_POST['receipt_header']),
        'receipt_footer' => trim($_POST['receipt_footer']),
        'low_stock_alert' => intval($_POST['low_stock_alert']),
        // Loyalty Settings
        'loyalty_enabled' => isset($_POST['loyalty_enabled']) ? 1 : 0,
        'loyalty_points_rate' => intval($_POST['loyalty_points_rate']),
        'loyalty_redemption_rate' => floatval($_POST['loyalty_redemption_rate']),
        'loyalty_min_redemption' => intval($_POST['loyalty_min_redemption']),
        'loyalty_max_redemption_percent' => intval($_POST['loyalty_max_redemption_percent'])
    ];
    
    $result = updateSettings($conn, $data);
    
    if ($result['success']) {
        logAction($conn, $_SESSION['user_id'], 'Settings', 'Updated system settings');
        $_SESSION['success'] = 'Settings updated successfully!';
        header('Location: settings.php');
        exit();
    } else {
        $error = 'Failed to update settings: ' . $result['message'];
    }
}

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* ============================================
       SETTINGS - MODERN DESIGN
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
    
    .settings-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .settings-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 18px 20px;
        transition: all 0.3s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .settings-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .settings-card .card-title {
        font-weight: 600;
        font-size: 15px;
        color: #1e293b;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 2px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .settings-card .card-title i {
        color: #4f46e5;
        font-size: 16px;
    }
    .settings-card .form-label {
        font-weight: 600;
        font-size: 12px;
        color: #475569;
        margin-bottom: 4px;
    }
    .settings-card .form-control,
    .settings-card .form-select {
        border-radius: 8px;
        border-color: #e2e8f0;
        font-size: 13px;
        padding: 8px 12px;
        transition: all 0.3s ease;
    }
    .settings-card .form-control:focus,
    .settings-card .form-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .settings-card .form-text {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .settings-card .form-check-input:checked {
        background-color: #4f46e5;
        border-color: #4f46e5;
    }
    .settings-card .form-check-input:focus {
        box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
    }

    .loyalty-badge {
        background: #dbeafe;
        color: #1e40af;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 500;
        margin-left: auto;
    }
    .loyalty-badge.active {
        background: #dcfce7;
        color: #15803d;
    }
    .loyalty-badge.inactive {
        background: #f1f5f9;
        color: #64748b;
    }

    .preview-box {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border: 1px solid #e9ecef;
    }
    .preview-box .preview-row {
        padding: 4px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .preview-box .preview-row:last-child {
        border-bottom: none;
    }
    .preview-box .preview-label {
        font-size: 11px;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        font-weight: 600;
    }
    .preview-box .preview-value {
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
        margin: 0;
    }
    .preview-box .preview-value .text-success { color: #15803d; }
    .preview-box .preview-value .text-danger { color: #dc2626; }

    .btn-save {
        padding: 10px 36px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        background: #4f46e5;
        border: none;
        color: #fff;
        transition: all 0.3s ease;
    }
    .btn-save:hover {
        background: #4338ca;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(79,70,229,0.4);
    }

    /* Responsive */
    @media (max-width: 992px) {
        .settings-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 768px) {
        .main-content {
            padding: 15px !important;
        }
        .settings-card {
            padding: 14px 16px;
        }
        .settings-card .form-control,
        .settings-card .form-select {
            font-size: 14px;
            padding: 10px 12px;
        }
        .preview-box .preview-value {
            font-size: 13px;
        }
        .btn-save {
            width: 100%;
            padding: 12px;
        }
    }
    @media (max-width: 576px) {
        .main-content {
            padding: 10px !important;
        }
        .settings-card {
            padding: 12px 14px;
        }
        .settings-card .card-title {
            font-size: 14px;
        }
        .preview-box .preview-value {
            font-size: 12px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">System Settings</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-gear me-1"></i> Configure your store information and preferences
                </p>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="settings-grid">
                <!-- Store Information -->
                <div class="settings-card">
                    <div class="card-title">
                        <i class="bi bi-shop"></i> Store Information
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Store Name</label>
                        <input type="text" name="store_name" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['store_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="store_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['store_phone']); ?>">
                        <div class="form-text">e.g., 09-123456789</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="store_email" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['store_email']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Store Address</label>
                        <textarea name="store_address" class="form-control" rows="2"><?php echo htmlspecialchars($store_info['store_address']); ?></textarea>
                    </div>
                </div>

                <!-- Currency & Tax -->
                <div class="settings-card">
                    <div class="card-title">
                        <i class="bi bi-currency-exchange"></i> Currency & Tax
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Currency Symbol</label>
                        <input type="text" name="currency" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['currency']); ?>" required>
                        <div class="form-text">e.g., Ks, $, €</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Currency Code</label>
                        <input type="text" name="currency_code" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['currency_code']); ?>" required>
                        <div class="form-text">e.g., MMK, USD, EUR</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" name="tax_rate" class="form-control" step="0.01" 
                               value="<?php echo htmlspecialchars($store_info['tax_rate']); ?>">
                        <div class="form-text">Enter 0 for no tax</div>
                    </div>
                </div>

                <!-- Receipt Settings -->
                <div class="settings-card">
                    <div class="card-title">
                        <i class="bi bi-receipt"></i> Receipt Settings
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Receipt Header</label>
                        <input type="text" name="receipt_header" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['receipt_header']); ?>">
                        <div class="form-text">Text shown at the top of receipts</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Receipt Footer</label>
                        <input type="text" name="receipt_footer" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['receipt_footer']); ?>">
                        <div class="form-text">Thank you message on receipts</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Low Stock Alert Level</label>
                        <input type="number" name="low_stock_alert" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['low_stock_alert']); ?>" min="1">
                        <div class="form-text">Alert when stock falls below this number</div>
                    </div>
                </div>

                <!-- Loyalty Settings -->
                <div class="settings-card">
                    <div class="card-title">
                        <i class="bi bi-gift"></i> Loyalty Program
                        <span class="loyalty-badge <?php echo ($store_info['loyalty_enabled'] ?? 1) ? 'active' : 'inactive'; ?>">
                            <?php echo ($store_info['loyalty_enabled'] ?? 1) ? 'Active' : 'Disabled'; ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="loyalty_enabled" id="loyaltyEnabled" 
                                   <?php echo ($store_info['loyalty_enabled'] ?? 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="loyaltyEnabled">
                                Enable Loyalty Program
                            </label>
                        </div>
                        <div class="form-text">Customers earn points on purchases and redeem them for discounts</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Points per 1,000 MMK</label>
                        <input type="number" name="loyalty_points_rate" class="form-control" 
                               value="<?php echo htmlspecialchars($store_info['loyalty_points_rate'] ?? 10); ?>" min="1" required>
                        <div class="form-text">e.g., 10 points = 10 points per 1,000 MMK spent (1% cashback)</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Redemption Value (1 point = X MMK)</label>
                        <input type="number" name="loyalty_redemption_rate" class="form-control" step="0.01" 
                               value="<?php echo htmlspecialchars($store_info['loyalty_redemption_rate'] ?? 1); ?>" min="0.1" required>
                        <div class="form-text">e.g., 1 = 1 point = 1 MMK discount</div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="mb-3">
                                <label class="form-label">Min. Redemption Points</label>
                                <input type="number" name="loyalty_min_redemption" class="form-control" 
                                       value="<?php echo htmlspecialchars($store_info['loyalty_min_redemption'] ?? 100); ?>" min="1">
                                <div class="form-text">Minimum points to redeem</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-3">
                                <label class="form-label">Max Redemption %</label>
                                <input type="number" name="loyalty_max_redemption_percent" class="form-control" 
                                       value="<?php echo htmlspecialchars($store_info['loyalty_max_redemption_percent'] ?? 50); ?>" min="1" max="100">
                                <div class="form-text">Max % of subtotal that can be redeemed</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 p-3 bg-light rounded" style="background:#f8fafc !important; border:1px solid #e9ecef;">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            <strong>Example:</strong> Spend 5,000 MMK → Earn 
                            <?php echo htmlspecialchars($store_info['loyalty_points_rate'] ?? 10); ?> points → 
                            <?php echo htmlspecialchars(($store_info['loyalty_points_rate'] ?? 10) * 5); ?> points value = 
                            <?php echo htmlspecialchars(($store_info['loyalty_points_rate'] ?? 10) * 5 * ($store_info['loyalty_redemption_rate'] ?? 1)); ?> MMK discount
                        </small>
                    </div>
                </div>

                <!-- Store Preview -->
                <div class="settings-card">
                    <div class="card-title">
                        <i class="bi bi-eye"></i> Store Preview
                    </div>
                    <div class="preview-box">
                        <div class="preview-row">
                            <div class="preview-label">Store Name</div>
                            <p class="preview-value"><?php echo htmlspecialchars($store_info['store_name']); ?></p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Phone</div>
                            <p class="preview-value"><?php echo htmlspecialchars($store_info['store_phone']) ?: '—'; ?></p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Email</div>
                            <p class="preview-value"><?php echo htmlspecialchars($store_info['store_email']) ?: '—'; ?></p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Currency</div>
                            <p class="preview-value"><?php echo htmlspecialchars($store_info['currency']); ?> (<?php echo htmlspecialchars($store_info['currency_code']); ?>)</p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Tax Rate</div>
                            <p class="preview-value"><?php echo htmlspecialchars($store_info['tax_rate']); ?>%</p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Low Stock Alert</div>
                            <p class="preview-value">Below <?php echo htmlspecialchars($store_info['low_stock_alert']); ?> units</p>
                        </div>
                        <div class="preview-row">
                            <div class="preview-label">Loyalty Program</div>
                            <p class="preview-value">
                                <?php if ($store_info['loyalty_enabled'] ?? 1): ?>
                                    <span class="text-success">✓ Active</span>
                                    <span class="text-muted" style="font-size:12px; font-weight:400;">(<?php echo htmlspecialchars($store_info['loyalty_points_rate'] ?? 10); ?> pts/1,000 MMK)</span>
                                <?php else: ?>
                                    <span class="text-danger">✗ Disabled</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="preview-row" style="border-bottom: none;">
                            <div class="preview-label">Address</div>
                            <p class="preview-value" style="font-weight:400;"><?php echo htmlspecialchars($store_info['store_address']) ?: '—'; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Save Button -->
            <div class="text-end mt-3">
                <button type="submit" class="btn btn-save">
                    <i class="bi bi-save me-2"></i> Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>