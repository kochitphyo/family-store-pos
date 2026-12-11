<?php
// admin/discounts/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$discount_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($discount_id <= 0) {
    $_SESSION['error'] = 'Invalid discount ID';
    header('Location: index.php');
    exit();
}

$discount = getDiscount($conn, $discount_id);
if (!$discount) {
    $_SESSION['error'] = 'Discount not found';
    header('Location: index.php');
    exit();
}

$currency = getSetting($conn, 'currency') ?? 'Ks';
$error = '';
$form_data = [
    'name' => $discount['name'],
    'type' => $discount['type'],
    'value' => $discount['value'],
    'min_purchase' => $discount['min_purchase'],
    'max_discount' => $discount['max_discount'],
    'start_date' => $discount['start_date'],
    'end_date' => $discount['end_date'],
    'is_active' => $discount['is_active']
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = [
        'name' => trim($_POST['name'] ?? ''),
        'type' => $_POST['type'] ?? 'percentage',
        'value' => floatval($_POST['value'] ?? 0),
        'min_purchase' => floatval($_POST['min_purchase'] ?? 0),
        'max_discount' => !empty($_POST['max_discount']) ? floatval($_POST['max_discount']) : null,
        'start_date' => !empty($_POST['start_date']) ? $_POST['start_date'] : null,
        'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // ============================================
    // REAL-WORLD VALIDATION
    // ============================================
    $errors = [];
    
    // 1. Name Validation
    if (empty($form_data['name'])) {
        $errors['name'] = 'Discount name is required';
    } elseif (strlen($form_data['name']) < 3) {
        $errors['name'] = 'Discount name must be at least 3 characters';
    } elseif (strlen($form_data['name']) > 100) {
        $errors['name'] = 'Discount name must not exceed 100 characters';
    }
    
    // 2. Value Validation
    if ($form_data['value'] <= 0) {
        $errors['value'] = 'Discount value must be greater than 0';
    } elseif ($form_data['type'] == 'percentage' && $form_data['value'] > 100) {
        $errors['value'] = 'Percentage discount cannot exceed 100%';
    }
    
    // 3. Date Validation
    if ($form_data['start_date'] && $form_data['end_date']) {
        if (strtotime($form_data['start_date']) > strtotime($form_data['end_date'])) {
            $errors['end_date'] = 'End date cannot be before start date';
        }
    }
    
    // 4. Min Purchase Validation
    if ($form_data['min_purchase'] < 0) {
        $errors['min_purchase'] = 'Minimum purchase cannot be negative';
    }
    
    // 5. Max Discount Validation
    if ($form_data['max_discount'] !== null && $form_data['max_discount'] < 0) {
        $errors['max_discount'] = 'Maximum discount cannot be negative';
    }
    
    // ============================================
    // PROCESS FORM
    // ============================================
    if (empty($errors)) {
        $data = [
            'name' => $form_data['name'],
            'type' => $form_data['type'],
            'value' => $form_data['value'],
            'min_purchase' => $form_data['min_purchase'],
            'max_discount' => $form_data['max_discount'],
            'start_date' => $form_data['start_date'],
            'end_date' => $form_data['end_date'],
            'is_active' => $form_data['is_active']
        ];
        
        if (updateDiscount($conn, $discount_id, $data)) {
            logAction($conn, $_SESSION['user_id'], 'Edit Discount', "Updated discount: {$form_data['name']}");
            $_SESSION['success'] = 'Discount updated successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to update discount. Please try again.';
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       DISCOUNT EDIT - MODERN DESIGN
       ============================================ */
    
    .form-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 0;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .form-card .form-card-header {
        padding: 14px 20px;
        background: #f8fafc;
        border-bottom: 2px solid #f1f5f9;
        font-weight: 600;
        font-size: 15px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .form-card .form-card-header i {
        color: #4f46e5;
    }
    .form-card .form-card-body {
        padding: 20px 24px;
    }
    .form-card .form-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
    }
    .form-card .form-label .text-danger {
        color: #dc2626;
    }
    .form-card .form-control,
    .form-card .form-select {
        border-radius: 8px;
        border-color: #e2e8f0;
        font-size: 13px;
        padding: 8px 12px;
        transition: all 0.3s ease;
    }
    .form-card .form-control:focus,
    .form-card .form-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .form-card .form-control.is-valid {
        border-color: #22c55e;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2322c55e' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 16px 16px;
        padding-right: 36px;
    }
    .form-card .form-control.is-invalid {
        border-color: #dc2626;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc2626'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc2626' stroke='none'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 16px 16px;
        padding-right: 36px;
    }
    .form-card .form-text {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .form-card .invalid-feedback {
        font-size: 12px;
        color: #dc2626;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .form-card .valid-feedback {
        font-size: 12px;
        color: #22c55e;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .form-card .form-check-input:checked {
        background-color: #4f46e5;
        border-color: #4f46e5;
    }
    .form-card .btn-primary {
        background: #4f46e5;
        border: none;
        border-radius: 8px;
        padding: 8px 24px;
        font-weight: 500;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    .form-card .btn-primary:hover {
        background: #4338ca;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(79,70,229,0.3);
    }
    .form-card .btn-outline-secondary {
        border-radius: 8px;
        font-weight: 500;
        font-size: 14px;
        padding: 8px 24px;
    }
    .form-card .btn-outline-secondary:hover {
        background: #00030682;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .discount-icon-preview {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 18px;
        margin-right: 8px;
    }
    .discount-icon-preview.percentage {
        background: #dbeafe;
        color: #1e40af;
    }
    .discount-icon-preview.fixed {
        background: #d1fae5;
        color: #15803d;
    }

    .preview-box {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border: 1px solid #e9ecef;
    }

    .discount-id-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .form-card .form-card-body {
            padding: 16px;
        }
        .form-card .form-control,
        .form-card .form-select {
            font-size: 14px;
            padding: 10px 12px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Edit Discount</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-tag-gear me-1"></i> Update discount information
                    <span class="discount-id-badge ms-2">ID: #<?php echo $discount['discount_id']; ?></span>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Discounts
            </a>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="form-card">
            <div class="form-card-header">
                <i class="bi bi-tag-gear"></i> Edit Discount: <?php echo htmlspecialchars($discount['name']); ?>
            </div>
            <div class="form-card-body">
                <form method="POST" id="discountForm" novalidate>
                    <div class="row g-3">
                        <!-- Discount Name -->
                        <div class="col-12">
                            <label class="form-label">
                                Discount Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-tag"></i>
                                </span>
                                <input type="text" name="name" class="form-control" 
                                       id="discountName"
                                       value="<?php echo htmlspecialchars($form_data['name']); ?>" 
                                       placeholder="e.g., Summer Sale 10%"
                                       required>
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                3-100 characters
                            </div>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['name']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Type & Value -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Discount Type <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-percent"></i>
                                </span>
                                <select name="type" class="form-select" id="discountType" required>
                                    <option value="percentage" <?php echo ($form_data['type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                    <option value="fixed" <?php echo ($form_data['type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount</option>
                                </select>
                            </div>
                            <div class="form-text">% off or fixed amount off</div>
                            <?php if (isset($errors['type'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['type']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Discount Value <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-currency-exchange"></i>
                                </span>
                                <input type="number" step="0.01" name="value" class="form-control" 
                                       id="discountValue"
                                       value="<?php echo htmlspecialchars($form_data['value']); ?>" 
                                       placeholder="10"
                                       required>
                            </div>
                            <div class="form-text">
                                <span id="valueHint"><?php echo $form_data['type'] == 'percentage' ? 'Percentage discount' : 'Fixed amount discount'; ?></span>
                            </div>
                            <?php if (isset($errors['value'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['value']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Min Purchase & Max Discount -->
                        <div class="col-md-6">
                            <label class="form-label">Minimum Purchase</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-cart"></i>
                                </span>
                                <input type="number" step="0.01" name="min_purchase" class="form-control" 
                                       id="minPurchase"
                                       value="<?php echo htmlspecialchars($form_data['min_purchase']); ?>" 
                                       placeholder="0">
                            </div>
                            <div class="form-text">Minimum subtotal to apply discount</div>
                            <?php if (isset($errors['min_purchase'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['min_purchase']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Maximum Discount Limit</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-arrow-up-circle"></i>
                                </span>
                                <input type="number" step="0.01" name="max_discount" class="form-control" 
                                       id="maxDiscount"
                                       value="<?php echo htmlspecialchars($form_data['max_discount']); ?>" 
                                       placeholder="Leave empty for no limit">
                            </div>
                            <div class="form-text">Maximum discount amount (for percentage discounts)</div>
                            <?php if (isset($errors['max_discount'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['max_discount']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Date Range -->
                        <div class="col-md-6">
                            <label class="form-label">Start Date</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-calendar-start"></i>
                                </span>
                                <input type="date" name="start_date" class="form-control" 
                                       id="startDate"
                                       value="<?php echo htmlspecialchars($form_data['start_date']); ?>">
                            </div>
                            <div class="form-text">Leave empty for immediate start</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-calendar-end"></i>
                                </span>
                                <input type="date" name="end_date" class="form-control" 
                                       id="endDate"
                                       value="<?php echo htmlspecialchars($form_data['end_date']); ?>">
                            </div>
                            <div class="form-text">Leave empty for no expiry</div>
                            <?php if (isset($errors['end_date'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['end_date']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Status -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="is_active" class="form-check-input" 
                                       id="isActive"
                                       value="1" <?php echo ($form_data['is_active'] == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="isActive">
                                    <span id="statusLabel"><?php echo ($form_data['is_active'] == 1) ? 'Active' : 'Inactive'; ?></span>
                                </label>
                            </div>
                            <div class="form-text">
                                <?php if ($form_data['is_active'] == 1): ?>
                                    <i class="bi bi-check-circle text-success"></i> 
                                    Active discounts will appear in POS for customer checkout
                                <?php else: ?>
                                    <i class="bi bi-exclamation-triangle text-warning"></i> 
                                    Inactive discounts won't appear in POS
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Preview -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <label class="form-label">Preview</label>
                            <div class="preview-box">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="discount-icon-preview <?php echo ($form_data['type'] == 'percentage') ? 'percentage' : 'fixed'; ?>" id="previewIcon">
                                        <i class="bi <?php echo ($form_data['type'] == 'percentage') ? 'bi-percent' : 'bi-currency-dollar'; ?>"></i>
                                    </div>
                                    <div>
                                        <div style="font-weight:600; color:#1e293b;" id="previewName">
                                            <?php echo htmlspecialchars($form_data['name']); ?>
                                        </div>
                                        <div style="font-size:13px; color:#94a3b8;" id="previewDetails">
                                            <span id="previewType"><?php echo ucfirst($form_data['type']); ?></span> · 
                                            <span id="previewValue">
                                                <?php if ($form_data['type'] == 'percentage'): ?>
                                                    <?php echo $form_data['value']; ?>%
                                                <?php else: ?>
                                                    <?php echo $currency; ?> <?php echo number_format($form_data['value'], 0); ?>
                                                <?php endif; ?>
                                            </span>
                                            <?php if ($form_data['min_purchase'] > 0): ?>
                                                · Min: <?php echo $currency; ?> <?php echo number_format($form_data['min_purchase'], 0); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:13px; color:#94a3b8;" id="previewStatus">
                                            Status: <span id="previewStatusText" style="color:<?php echo ($form_data['is_active'] == 1) ? '#22c55e' : '#dc2626'; ?>;">
                                                <?php echo ($form_data['is_active'] == 1) ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="bi bi-save me-1"></i> Update Discount
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// REAL-WORLD VALIDATION
// ============================================

// 1. Discount Name Validation
document.getElementById('discountName').addEventListener('input', function() {
    const value = this.value;
    const formText = this.parentElement.parentElement.querySelector('.form-text');
    
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        if (formText) formText.style.color = '#94a3b8';
        return;
    }
    
    if (value.length >= 3 && value.length <= 100) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
        if (formText) formText.style.color = '#22c55e';
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
        if (formText) formText.style.color = '#dc2626';
    }
    
    updatePreview();
});

// 2. Discount Value Validation
document.getElementById('discountValue').addEventListener('input', function() {
    const value = parseFloat(this.value);
    const type = document.getElementById('discountType').value;
    const hint = document.getElementById('valueHint');
    
    if (value <= 0) {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
        hint.textContent = 'Value must be greater than 0';
        hint.style.color = '#dc2626';
    } else if (type === 'percentage' && value > 100) {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
        hint.textContent = 'Percentage cannot exceed 100%';
        hint.style.color = '#dc2626';
    } else {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
        hint.textContent = type === 'percentage' ? 'Percentage discount' : 'Fixed amount discount';
        hint.style.color = '#94a3b8';
    }
    
    updatePreview();
});

// 3. Discount Type Change
document.getElementById('discountType').addEventListener('change', function() {
    const valueHint = document.getElementById('valueHint');
    if (this.value === 'percentage') {
        valueHint.textContent = 'Percentage discount (max 100%)';
    } else {
        valueHint.textContent = 'Fixed amount discount';
    }
    updatePreview();
});

// 4. Date Validation
document.getElementById('endDate').addEventListener('change', function() {
    const startDate = document.getElementById('startDate').value;
    const endDate = this.value;
    
    if (startDate && endDate && new Date(startDate) > new Date(endDate)) {
        this.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
    }
});

// 5. Status Toggle Label
document.getElementById('isActive').addEventListener('change', function() {
    const label = document.getElementById('statusLabel');
    const previewStatus = document.getElementById('previewStatusText');
    
    if (this.checked) {
        label.textContent = 'Active';
        label.style.color = '#22c55e';
        previewStatus.textContent = 'Active';
        previewStatus.style.color = '#22c55e';
    } else {
        label.textContent = 'Inactive';
        label.style.color = '#dc2626';
        previewStatus.textContent = 'Inactive';
        previewStatus.style.color = '#dc2626';
    }
});

// 6. Update Preview
function updatePreview() {
    const name = document.getElementById('discountName').value.trim();
    const type = document.getElementById('discountType').value;
    const value = document.getElementById('discountValue').value;
    const previewName = document.getElementById('previewName');
    const previewIcon = document.getElementById('previewIcon');
    const previewType = document.getElementById('previewType');
    const previewValue = document.getElementById('previewValue');
    
    // Update name
    if (name) {
        previewName.textContent = name;
        previewName.style.color = '#1e293b';
    } else {
        previewName.innerHTML = '<span class="text-muted">Discount name will appear here</span>';
        previewName.style.color = '#94a3b8';
    }
    
    // Update type icon
    previewIcon.className = 'discount-icon-preview';
    if (type === 'percentage') {
        previewIcon.classList.add('percentage');
        previewIcon.innerHTML = '<i class="bi bi-percent"></i>';
    } else {
        previewIcon.classList.add('fixed');
        previewIcon.innerHTML = '<i class="bi bi-currency-dollar"></i>';
    }
    
    // Update type text
    previewType.textContent = type === 'percentage' ? 'Percentage' : 'Fixed';
    
    // Update value
    if (value && parseFloat(value) > 0) {
        if (type === 'percentage') {
            previewValue.textContent = parseFloat(value) + '%';
        } else {
            previewValue.textContent = '<?php echo $currency; ?> ' + parseFloat(value).toFixed(0);
        }
    } else {
        previewValue.textContent = type === 'percentage' ? '0%' : '<?php echo $currency; ?> 0';
    }
}

// 7. Form Submit Validation
document.getElementById('discountForm').addEventListener('submit', function(e) {
    const name = document.getElementById('discountName');
    const value = document.getElementById('discountValue');
    const endDate = document.getElementById('endDate');
    const startDate = document.getElementById('startDate');
    
    let hasError = false;
    
    if (!name.value.trim()) {
        name.classList.add('is-invalid');
        hasError = true;
    }
    
    if (!value.value || parseFloat(value.value) <= 0) {
        value.classList.add('is-invalid');
        hasError = true;
    }
    
    if (startDate.value && endDate.value && new Date(startDate.value) > new Date(endDate.value)) {
        endDate.classList.add('is-invalid');
        hasError = true;
    }
    
    if (hasError) {
        e.preventDefault();
        const firstError = document.querySelector('.is-invalid');
        if (firstError) {
            firstError.focus();
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
});

// 8. Real-time validation on blur
document.querySelectorAll('input, select').forEach(element => {
    element.addEventListener('blur', function() {
        if (this.hasAttribute('required') && !this.value.trim()) {
            this.classList.add('is-invalid');
        }
    });
});

// 9. Remove validation on input
document.querySelectorAll('input, select').forEach(element => {
    element.addEventListener('input', function() {
        if (this.classList.contains('is-invalid') && this.value.trim()) {
            this.classList.remove('is-invalid');
        }
    });
});

// Initialize preview on page load
document.addEventListener('DOMContentLoaded', function() {
    const statusLabel = document.getElementById('statusLabel');
    const isActive = document.getElementById('isActive');
    const previewStatus = document.getElementById('previewStatusText');
    
    if (isActive.checked) {
        statusLabel.textContent = 'Active';
        statusLabel.style.color = '#22c55e';
        previewStatus.textContent = 'Active';
        previewStatus.style.color = '#22c55e';
    } else {
        statusLabel.textContent = 'Inactive';
        statusLabel.style.color = '#dc2626';
        previewStatus.textContent = 'Inactive';
        previewStatus.style.color = '#dc2626';
    }
    
    // Update preview if there's a value
    if (document.getElementById('discountName').value.trim() || document.getElementById('discountValue').value) {
        updatePreview();
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>