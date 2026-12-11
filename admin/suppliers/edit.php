<?php
// admin/suppliers/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$supplier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($supplier_id <= 0) {
    $_SESSION['error'] = 'Invalid supplier ID';
    header('Location: index.php');
    exit();
}

$supplier = getSupplier($conn, $supplier_id);
if (!$supplier) {
    $_SESSION['error'] = 'Supplier not found';
    header('Location: index.php');
    exit();
}

$error = '';
$form_data = [
    'name' => $supplier['name'],
    'contact_person' => $supplier['contact_person'],
    'phone' => $supplier['phone'],
    'email' => $supplier['email'],
    'address' => $supplier['address'],
    'is_active' => $supplier['is_active']
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = [
        'name' => trim($_POST['name'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // ============================================
    // REAL-WORLD VALIDATION
    // ============================================
    $errors = [];
    
    // 1. Supplier Name Validation
    if (empty($form_data['name'])) {
        $errors['name'] = 'Supplier name is required';
    } elseif (strlen($form_data['name']) < 2) {
        $errors['name'] = 'Supplier name must be at least 2 characters';
    } elseif (strlen($form_data['name']) > 100) {
        $errors['name'] = 'Supplier name must not exceed 100 characters';
    } else {
        // Check if supplier exists for other suppliers
        $stmt = $conn->prepare("SELECT * FROM suppliers WHERE name = ? AND supplier_id != ?");
        $stmt->execute([$form_data['name'], $supplier_id]);
        if ($stmt->fetch()) {
            $errors['name'] = 'Supplier name already exists. Please use a different name';
        }
    }
    
    // 2. Contact Person Validation (Optional)
    if (!empty($form_data['contact_person']) && strlen($form_data['contact_person']) > 100) {
        $errors['contact_person'] = 'Contact person name must not exceed 100 characters';
    }
    
    // 3. Phone Validation (Optional)
    if (!empty($form_data['phone'])) {
        $phone_clean = preg_replace('/[^0-9]/', '', $form_data['phone']);
        if (strlen($phone_clean) < 7 || strlen($phone_clean) > 15) {
            $errors['phone'] = 'Please enter a valid phone number (7-15 digits)';
        }
    }
    
    // 4. Email Validation (Optional)
    if (!empty($form_data['email']) && !filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    // 5. Address Validation (Optional)
    if (!empty($form_data['address']) && strlen($form_data['address']) > 500) {
        $errors['address'] = 'Address must not exceed 500 characters';
    }
    
    // ============================================
    // PROCESS FORM
    // ============================================
    if (empty($errors)) {
        $data = [
            'name' => $form_data['name'],
            'contact_person' => $form_data['contact_person'],
            'phone' => $form_data['phone'],
            'email' => $form_data['email'],
            'address' => $form_data['address'],
            'is_active' => $form_data['is_active']
        ];
        
        if (updateSupplier($conn, $supplier_id, $data)) {
            logAction($conn, $_SESSION['user_id'], 'Edit Supplier', "Updated supplier: {$form_data['name']}");
            $_SESSION['success'] = 'Supplier updated successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to update supplier. Please try again.';
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       SUPPLIER EDIT - MODERN DESIGN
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
        background: #0000017c;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .supplier-icon-preview {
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
    .supplier-icon-preview.active {
        background: #dcfce7;
        color: #22c55e;
    }
    .supplier-icon-preview.inactive {
        background: #f1f5f9;
        color: #94a3b8;
    }

    /* Character counter */
    .char-counter {
        font-size: 11px;
        color: #94a3b8;
        float: right;
    }
    .char-counter.over {
        color: #dc2626;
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
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Edit Supplier</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-truck-gear me-1"></i> Update supplier information
                    <span class="badge bg-secondary ms-2">ID: #<?php echo $supplier['supplier_id']; ?></span>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Suppliers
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
                <i class="bi bi-truck-gear"></i> Edit Supplier: <?php echo htmlspecialchars($supplier['name']); ?>
            </div>
            <div class="form-card-body">
                <form method="POST" id="supplierForm" novalidate>
                    <div class="row g-3">
                        <!-- Supplier Name -->
                        <div class="col-12">
                            <label class="form-label">
                                Supplier Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-building"></i>
                                </span>
                                <input type="text" name="name" class="form-control" 
                                       id="supplierName"
                                       value="<?php echo htmlspecialchars($form_data['name']); ?>" 
                                       placeholder="e.g., ABC Trading Co."
                                       required>
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                2-100 characters
                            </div>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['name']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Contact Person -->
                        <div class="col-md-6">
                            <label class="form-label">Contact Person</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" name="contact_person" class="form-control" 
                                       id="contactPerson"
                                       value="<?php echo htmlspecialchars($form_data['contact_person']); ?>" 
                                       placeholder="e.g., Mr. John Doe">
                            </div>
                            <?php if (isset($errors['contact_person'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['contact_person']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-telephone"></i>
                                </span>
                                <input type="tel" name="phone" class="form-control" 
                                       id="phone"
                                       value="<?php echo htmlspecialchars($form_data['phone']); ?>" 
                                       placeholder="e.g., 09123456789">
                            </div>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['phone']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Email -->
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" name="email" class="form-control" 
                                       id="email"
                                       value="<?php echo htmlspecialchars($form_data['email']); ?>" 
                                       placeholder="e.g., info@abctrading.com">
                            </div>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['email']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Address -->
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px; align-items:flex-start; padding-top:10px;">
                                    <i class="bi bi-geo-alt"></i>
                                </span>
                                <textarea name="address" class="form-control" 
                                          id="address"
                                          rows="3"
                                          placeholder="Enter supplier address (optional)"><?php echo htmlspecialchars($form_data['address']); ?></textarea>
                            </div>
                            <div class="form-text">
                                <span class="char-counter" id="charCounter"><?php echo strlen($form_data['address']); ?> / 500 characters</span>
                                <span class="text-muted">Optional</span>
                            </div>
                            <?php if (isset($errors['address'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['address']; ?>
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
                                    Active suppliers are available for purchase orders
                                <?php else: ?>
                                    <i class="bi bi-exclamation-triangle text-warning"></i> 
                                    Inactive suppliers are hidden from purchase order selection
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Preview -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <label class="form-label">Preview</label>
                            <div style="background:#f8fafc; border-radius:8px; padding:12px 16px; border:1px solid #e9ecef;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="supplier-icon-preview <?php echo ($form_data['is_active'] == 1) ? 'active' : 'inactive'; ?>" id="previewIcon">
                                        <i class="bi bi-building"></i>
                                    </div>
                                    <div>
                                        <div style="font-weight:600; color:#1e293b;" id="previewName">
                                            <?php echo htmlspecialchars($form_data['name']); ?>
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
                                    <i class="bi bi-save me-1"></i> Update Supplier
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

// 1. Supplier Name Validation
document.getElementById('supplierName').addEventListener('input', function() {
    const value = this.value;
    const formText = this.parentElement.parentElement.querySelector('.form-text');
    
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        if (formText) formText.style.color = '#94a3b8';
        return;
    }
    
    if (value.length >= 2 && value.length <= 100) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
        if (formText) formText.style.color = '#22c55e';
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
        if (formText) formText.style.color = '#dc2626';
    }
    
    // Update preview
    updatePreview();
});

// 2. Phone Validation
document.getElementById('phone').addEventListener('input', function() {
    const value = this.value.replace(/\D/g, '');
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    if (value.length >= 7 && value.length <= 15) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});

// 3. Email Validation
document.getElementById('email').addEventListener('input', function() {
    const value = this.value;
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});

// 4. Address Character Counter
document.getElementById('address').addEventListener('input', function() {
    const length = this.value.length;
    const counter = document.getElementById('charCounter');
    const maxLength = 500;
    
    counter.textContent = length + ' / ' + maxLength + ' characters';
    
    if (length > maxLength) {
        counter.classList.add('over');
        this.classList.add('is-invalid');
    } else {
        counter.classList.remove('over');
        this.classList.remove('is-invalid');
        if (length > 0) {
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
        }
    }
    
    // Update preview
    updatePreview();
});

// 5. Status Toggle Label
document.getElementById('isActive').addEventListener('change', function() {
    const label = document.getElementById('statusLabel');
    const previewStatus = document.getElementById('previewStatusText');
    const previewIcon = document.getElementById('previewIcon');
    
    if (this.checked) {
        label.textContent = 'Active';
        label.style.color = '#22c55e';
        previewStatus.textContent = 'Active';
        previewStatus.style.color = '#22c55e';
        previewIcon.classList.remove('inactive');
        previewIcon.classList.add('active');
    } else {
        label.textContent = 'Inactive';
        label.style.color = '#dc2626';
        previewStatus.textContent = 'Inactive';
        previewStatus.style.color = '#dc2626';
        previewIcon.classList.remove('active');
        previewIcon.classList.add('inactive');
    }
});

// 6. Update Preview
function updatePreview() {
    const name = document.getElementById('supplierName').value.trim();
    const previewName = document.getElementById('previewName');
    const previewIcon = document.getElementById('previewIcon');
    
    if (name) {
        previewName.textContent = name;
        previewName.style.color = '#1e293b';
    } else {
        previewName.innerHTML = '<span class="text-muted">Supplier name will appear here</span>';
        previewName.style.color = '#94a3b8';
    }
}

// 7. Form Submit Validation
document.getElementById('supplierForm').addEventListener('submit', function(e) {
    const supplierName = document.getElementById('supplierName');
    const address = document.getElementById('address');
    const phone = document.getElementById('phone');
    const email = document.getElementById('email');
    
    let hasError = false;
    
    // Check required fields
    if (!supplierName.value.trim()) {
        supplierName.classList.add('is-invalid');
        hasError = true;
    }
    
    // Check address length
    if (address.value.length > 500) {
        address.classList.add('is-invalid');
        hasError = true;
    }
    
    // Check phone if provided
    if (phone.value.trim()) {
        const phoneClean = phone.value.replace(/\D/g, '');
        if (phoneClean.length < 7 || phoneClean.length > 15) {
            phone.classList.add('is-invalid');
            hasError = true;
        }
    }
    
    // Check email if provided
    if (email.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        email.classList.add('is-invalid');
        hasError = true;
    }
    
    if (hasError) {
        e.preventDefault();
        // Scroll to first error
        const firstError = document.querySelector('.is-invalid');
        if (firstError) {
            firstError.focus();
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
});

// 8. Real-time validation on blur
document.querySelectorAll('input, textarea, select').forEach(element => {
    element.addEventListener('blur', function() {
        if (this.hasAttribute('required') && !this.value.trim()) {
            this.classList.add('is-invalid');
        }
    });
});

// 9. Remove validation on input
document.querySelectorAll('input, textarea, select').forEach(element => {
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
    const previewIcon = document.getElementById('previewIcon');
    
    if (isActive.checked) {
        statusLabel.textContent = 'Active';
        statusLabel.style.color = '#22c55e';
        previewStatus.textContent = 'Active';
        previewStatus.style.color = '#22c55e';
        previewIcon.classList.remove('inactive');
        previewIcon.classList.add('active');
    } else {
        statusLabel.textContent = 'Inactive';
        statusLabel.style.color = '#dc2626';
        previewStatus.textContent = 'Inactive';
        previewStatus.style.color = '#dc2626';
        previewIcon.classList.remove('active');
        previewIcon.classList.add('inactive');
    }
    
    // Update preview if there's a value
    if (document.getElementById('supplierName').value.trim()) {
        updatePreview();
    }
    
    // Initialize char counter
    const addressLength = document.getElementById('address').value.length;
    document.getElementById('charCounter').textContent = addressLength + ' / 500 characters';
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>