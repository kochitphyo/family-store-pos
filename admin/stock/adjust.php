<?php
// admin/stock/adjust.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$currency = getSetting($conn, 'currency') ?? 'Ks';

// Get all products for dropdown
$products = getProducts($conn);

// Pre-select product if ID is passed
$selected_product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$selected_product = $selected_product_id ? getProduct($conn, $selected_product_id) : null;

$error = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = [
        'product_id' => intval($_POST['product_id'] ?? 0),
        'type' => $_POST['type'] ?? '',
        'quantity' => intval($_POST['quantity'] ?? 0),
        'reason' => trim($_POST['reason'] ?? ''),
        'custom_reason' => trim($_POST['custom_reason'] ?? '')
    ];
    
    // ============================================
    // REAL-WORLD VALIDATION
    // ============================================
    $errors = [];
    
    // 1. Product Validation
    if (empty($form_data['product_id'])) {
        $errors['product_id'] = 'Please select a product';
    }
    
    // 2. Type Validation
    if (empty($form_data['type'])) {
        $errors['type'] = 'Please select adjustment type';
    } elseif (!in_array($form_data['type'], ['increase', 'decrease', 'correction'])) {
        $errors['type'] = 'Invalid adjustment type';
    }
    
    // 3. Quantity Validation
    if ($form_data['quantity'] <= 0) {
        $errors['quantity'] = 'Quantity must be greater than 0';
    }
    
    // 4. Reason Validation
    if (empty($form_data['reason'])) {
        $errors['reason'] = 'Please select a reason for the adjustment';
    }
    
    // 5. Check stock availability for decrease
    if (empty($errors) && $form_data['type'] == 'decrease') {
        $product = getProduct($conn, $form_data['product_id']);
        if ($product && $product['quantity'] < $form_data['quantity']) {
            $errors['quantity'] = 'Cannot decrease stock below 0. Current stock: ' . $product['quantity'];
        }
    }
    
    // ============================================
    // PROCESS FORM
    // ============================================
    if (empty($errors)) {
        // Use custom reason if provided, otherwise use selected reason
        $final_reason = !empty($form_data['custom_reason']) ? $form_data['custom_reason'] : $form_data['reason'];
        
        $data = [
            'product_id' => $form_data['product_id'],
            'user_id' => $_SESSION['user_id'],
            'type' => $form_data['type'],
            'quantity' => $form_data['quantity'],
            'reason' => $final_reason
        ];
        
        $result = createStockAdjustment($conn, $data);
        
        if ($result['success']) {
            logAction($conn, $_SESSION['user_id'], 'Stock Adjustment', 
                "Adjusted stock for product ID {$form_data['product_id']}: {$form_data['type']} by {$form_data['quantity']} units. Reason: $final_reason");
            $_SESSION['success'] = 'Stock adjusted successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to adjust stock: ' . $result['message'];
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       STOCK ADJUST - MODERN DESIGN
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
        background: #f1f5f9;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .info-box {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border: 1px solid #e9ecef;
    }
    .info-box .info-label {
        font-size: 11px;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        font-weight: 600;
    }
    .info-box .info-value {
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
    }
    .info-box .info-value.small {
        font-size: 14px;
    }

    .tip-card {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border: 1px solid #e9ecef;
        height: 100%;
    }
    .tip-card .tip-title {
        font-weight: 600;
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 4px;
    }
    .tip-card .tip-title i {
        margin-right: 6px;
    }
    .tip-card .tip-title .text-success { color: #22c55e; }
    .tip-card .tip-title .text-danger { color: #dc2626; }
    .tip-card .tip-title .text-info { color: #3b82f6; }
    .tip-card ul {
        margin: 0;
        padding-left: 18px;
        font-size: 12px;
        color: #64748b;
    }
    .tip-card ul li {
        padding: 2px 0;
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
        .info-box .info-value {
            font-size: 16px;
        }
        .tip-card {
            margin-bottom: 10px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Adjust Stock</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-sliders me-1"></i> Manually adjust inventory levels
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Stock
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
                <i class="bi bi-sliders"></i> Stock Adjustment
            </div>
            <div class="form-card-body">
                <form method="POST" id="adjustForm" novalidate>
                    <div class="row g-3">
                        <!-- Product Selection -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Select Product <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-box"></i>
                                </span>
                                <select name="product_id" class="form-select" id="productSelect" required>
                                    <option value="">Choose a product...</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['product_id']; ?>" 
                                            data-current-stock="<?php echo $product['quantity']; ?>"
                                            data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                                            <?php echo ($selected_product && $selected_product['product_id'] == $product['product_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['name']); ?> (<?php echo $product['sku']; ?>) - Stock: <?php echo $product['quantity']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if (isset($errors['product_id'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['product_id']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Current Stock Info -->
                        <div class="col-md-6">
                            <label class="form-label">Current Stock Information</label>
                            <div class="info-box">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="info-label">Product Name</div>
                                        <div class="info-value small" id="productNameDisplay">
                                            <?php echo $selected_product ? htmlspecialchars($selected_product['name']) : '—'; ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-label">Current Stock</div>
                                        <div class="info-value" id="currentStockDisplay">
                                            <?php echo $selected_product ? $selected_product['quantity'] : '—'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Adjustment Type -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Adjustment Type <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-arrow-left-right"></i>
                                </span>
                                <select name="type" class="form-select" id="adjustmentType" required>
                                    <option value="">Select type...</option>
                                    <option value="increase" <?php echo (isset($form_data['type']) && $form_data['type'] == 'increase') ? 'selected' : ''; ?>>Increase Stock (+)</option>
                                    <option value="decrease" <?php echo (isset($form_data['type']) && $form_data['type'] == 'decrease') ? 'selected' : ''; ?>>Decrease Stock (-)</option>
                                    <option value="correction" <?php echo (isset($form_data['type']) && $form_data['type'] == 'correction') ? 'selected' : ''; ?>>Correction (Set to specific value)</option>
                                </select>
                            </div>
                            <?php if (isset($errors['type'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['type']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Quantity -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Quantity <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-hash"></i>
                                </span>
                                <input type="number" name="quantity" class="form-control" 
                                       id="quantityInput"
                                       min="1" value="<?php echo isset($form_data['quantity']) ? htmlspecialchars($form_data['quantity']) : 1; ?>" 
                                       required>
                            </div>
                            <div class="form-text" id="quantityHelp">Number of units to add or remove</div>
                            <?php if (isset($errors['quantity'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['quantity']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Reason -->
                        <div class="col-md-8">
                            <label class="form-label">
                                Reason for Adjustment <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-pencil"></i>
                                </span>
                                <select name="reason" class="form-select" id="reasonSelect" required>
                                    <option value="">Select adjustment type first</option>
                                </select>
                            </div>
                            <div class="form-text" id="reasonHelp">Select a reason appropriate for the adjustment type</div>
                            <?php if (isset($errors['reason'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['reason']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Custom Reason</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-pencil-square"></i>
                                </span>
                                <input type="text" name="custom_reason" class="form-control" 
                                       id="customReason"
                                       value="<?php echo isset($form_data['custom_reason']) ? htmlspecialchars($form_data['custom_reason']) : ''; ?>" 
                                       placeholder="Custom reason">
                            </div>
                            <div class="form-text">Enter custom reason if not listed above</div>
                        </div>

                        <!-- Submit -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="bi bi-save me-1"></i> Apply Adjustment
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Adjustment Tips -->
        <div class="row g-3">
            <div class="col-md-4">
                <div class="tip-card">
                    <div class="tip-title">
                        <i class="bi bi-arrow-up text-success"></i> Increase Stock
                    </div>
                    <ul>
                        <li>Returning items from customers</li>
                        <li>Found missing items during count</li>
                        <li>Received items without purchase order</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tip-card">
                    <div class="tip-title">
                        <i class="bi bi-arrow-down text-danger"></i> Decrease Stock
                    </div>
                    <ul>
                        <li>Damaged or expired items</li>
                        <li>Returned to supplier</li>
                        <li>Used for samples or demos</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tip-card">
                    <div class="tip-title">
                        <i class="bi bi-pencil text-info"></i> Correction
                    </div>
                    <ul>
                        <li>Physical count discrepancy</li>
                        <li>System error correction</li>
                        <li>Bulk inventory adjustment</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// REASON OPTIONS
// ============================================
const reasonOptions = {
    increase: [
        { value: 'Customer return', label: 'Customer Return' },
        { value: 'Physical count correction', label: 'Physical Count Correction' },
        { value: 'Inventory discrepancy', label: 'Inventory Discrepancy' },
        { value: 'Found items', label: 'Found Missing Items' },
        { value: 'Other', label: 'Other' }
    ],
    decrease: [
        { value: 'Damaged items', label: 'Damaged Items' },
        { value: 'Return to supplier', label: 'Return to Supplier' },
        { value: 'Expired items', label: 'Expired Items' },
        { value: 'Sample/demo', label: 'Sample/Demo' },
        { value: 'Physical count correction', label: 'Physical Count Correction' },
        { value: 'Inventory discrepancy', label: 'Inventory Discrepancy' },
        { value: 'Other', label: 'Other' }
    ],
    correction: [
        { value: 'Physical count correction', label: 'Physical Count Correction' },
        { value: 'Inventory discrepancy', label: 'Inventory Discrepancy' },
        { value: 'System error', label: 'System Error Correction' },
        { value: 'Other', label: 'Other' }
    ]
};

// ============================================
// UPDATE CURRENT STOCK DISPLAY
// ============================================
document.getElementById('productSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const stock = selectedOption.dataset.currentStock || '—';
    const name = selectedOption.dataset.productName || '—';
    
    document.getElementById('currentStockDisplay').textContent = stock;
    document.getElementById('productNameDisplay').textContent = name;
});

// ============================================
// UPDATE REASONS WHEN ADJUSTMENT TYPE CHANGES
// ============================================
document.getElementById('adjustmentType').addEventListener('change', function() {
    const type = this.value;
    const help = document.getElementById('quantityHelp');
    const reasonSelect = document.getElementById('reasonSelect');
    const reasonHelp = document.getElementById('reasonHelp');
    const customReason = document.getElementById('customReason');
    const quantityInput = document.getElementById('quantityInput');
    
    // Update quantity help text
    if (type === 'increase') {
        help.textContent = 'Number of units to ADD to stock';
        reasonHelp.textContent = 'Reasons for adding stock (customer returns, found items, etc.)';
        quantityInput.min = 1;
        quantityInput.placeholder = 'Enter units to add';
    } else if (type === 'decrease') {
        help.textContent = 'Number of units to REMOVE from stock';
        reasonHelp.textContent = 'Reasons for removing stock (damaged, expired, returned to supplier, etc.)';
        quantityInput.min = 1;
        quantityInput.placeholder = 'Enter units to remove';
    } else if (type === 'correction') {
        help.textContent = 'Set stock to this specific quantity';
        reasonHelp.textContent = 'Reasons for correction (physical count, inventory discrepancy, etc.)';
        quantityInput.min = 0;
        quantityInput.placeholder = 'Enter new stock quantity';
    } else {
        help.textContent = 'Number of units to adjust';
        reasonHelp.textContent = 'Select a reason appropriate for the adjustment type';
        quantityInput.min = 1;
        quantityInput.placeholder = 'Enter quantity';
    }
    
    // Update reason options
    if (type && reasonOptions[type]) {
        reasonSelect.innerHTML = '<option value="">Select a reason...</option>';
        reasonOptions[type].forEach(option => {
            reasonSelect.innerHTML += `
                <option value="${option.value}">${option.label}</option>
            `;
        });
        reasonSelect.disabled = false;
        customReason.disabled = false;
    } else {
        reasonSelect.innerHTML = '<option value="">Select adjustment type first</option>';
        reasonSelect.disabled = true;
        customReason.disabled = true;
    }
    
    // Clear custom reason
    customReason.value = '';
});

// ============================================
// AUTO-FILL CUSTOM REASON
// ============================================
document.getElementById('reasonSelect').addEventListener('change', function() {
    const customReason = document.getElementById('customReason');
    if (this.value && this.value !== 'Other') {
        customReason.value = this.value;
        customReason.disabled = true;
    } else if (this.value === 'Other') {
        customReason.value = '';
        customReason.disabled = false;
        customReason.focus();
    } else {
        customReason.value = '';
        customReason.disabled = false;
    }
});

// ============================================
// FORM SUBMIT VALIDATION
// ============================================
document.getElementById('adjustForm').addEventListener('submit', function(e) {
    const product = document.getElementById('productSelect');
    const type = document.getElementById('adjustmentType');
    const quantity = document.getElementById('quantityInput');
    const reason = document.getElementById('reasonSelect');
    
    let hasError = false;
    
    if (!product.value) {
        product.classList.add('is-invalid');
        hasError = true;
    }
    
    if (!type.value) {
        type.classList.add('is-invalid');
        hasError = true;
    }
    
    if (!quantity.value || parseInt(quantity.value) <= 0) {
        quantity.classList.add('is-invalid');
        hasError = true;
    }
    
    if (!reason.value) {
        reason.classList.add('is-invalid');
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

// ============================================
// REMOVE VALIDATION ON INPUT
// ============================================
document.querySelectorAll('input, select').forEach(element => {
    element.addEventListener('input', function() {
        if (this.classList.contains('is-invalid') && this.value.trim()) {
            this.classList.remove('is-invalid');
        }
    });
});

// ============================================
// INITIALIZE ON PAGE LOAD
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('adjustmentType');
    if (typeSelect) {
        // If there's a selected value from form submission, trigger change
        const selectedValue = typeSelect.value;
        if (selectedValue) {
            typeSelect.dispatchEvent(new Event('change'));
        }
    }
    
    // If there's a selected product, display its info
    const productSelect = document.getElementById('productSelect');
    if (productSelect && productSelect.value) {
        productSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>