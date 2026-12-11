<?php
// admin/categories/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($category_id <= 0) {
    $_SESSION['error'] = 'Invalid category ID';
    header('Location: index.php');
    exit();
}

$category = getCategory($conn, $category_id);
if (!$category) {
    $_SESSION['error'] = 'Category not found';
    header('Location: index.php');
    exit();
}

$error = '';
$form_data = [
    'category_name' => $category['category_name'],
    'description' => $category['description'],
    'is_active' => $category['is_active']
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = [
        'category_name' => trim($_POST['category_name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // ============================================
    // REAL-WORLD VALIDATION
    // ============================================
    $errors = [];
    
    // 1. Category Name Validation
    if (empty($form_data['category_name'])) {
        $errors['category_name'] = 'Category name is required';
    } elseif (strlen($form_data['category_name']) < 2) {
        $errors['category_name'] = 'Category name must be at least 2 characters';
    } elseif (strlen($form_data['category_name']) > 50) {
        $errors['category_name'] = 'Category name must not exceed 50 characters';
    } elseif (!preg_match('/^[a-zA-Z0-9\s\-&]+$/', $form_data['category_name'])) {
        $errors['category_name'] = 'Category name can only contain letters, numbers, spaces, hyphens, and ampersands';
    } else {
        // Check if category exists for other categories
        $stmt = $conn->prepare("SELECT * FROM categories WHERE category_name = ? AND category_id != ?");
        $stmt->execute([$form_data['category_name'], $category_id]);
        if ($stmt->fetch()) {
            $errors['category_name'] = 'Category name already exists. Please use a different name';
        }
    }
    
    // 2. Description Validation (Optional)
    if (!empty($form_data['description']) && strlen($form_data['description']) > 500) {
        $errors['description'] = 'Description must not exceed 500 characters';
    }
    
    // ============================================
    // PROCESS FORM
    // ============================================
    if (empty($errors)) {
        $data = [
            'category_name' => $form_data['category_name'],
            'description' => $form_data['description'],
            'is_active' => $form_data['is_active']
        ];
        
        if (updateCategory($conn, $category_id, $data)) {
            logAction($conn, $_SESSION['user_id'], 'Edit Category', "Updated category: {$form_data['category_name']}");
            $_SESSION['success'] = 'Category updated successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to update category. Please try again.';
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       CATEGORY EDIT - MODERN DESIGN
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
        background: #00070e8d;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .category-icon-preview {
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
    .category-icon-preview.active {
        background: #dcfce7;
        color: #22c55e;
    }
    .category-icon-preview.inactive {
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
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Edit Category</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-tag-gear me-1"></i> Update category information
                    <span class="badge bg-secondary ms-2">ID: #<?php echo $category['category_id']; ?></span>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Categories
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
                <i class="bi bi-tag-gear"></i> Edit Category: <?php echo htmlspecialchars($category['category_name']); ?>
            </div>
            <div class="form-card-body">
                <form method="POST" id="categoryForm" novalidate>
                    <div class="row g-3">
                        <!-- Category Name -->
                        <div class="col-12">
                            <label class="form-label">
                                Category Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-tag"></i>
                                </span>
                                <input type="text" name="category_name" class="form-control" 
                                       id="categoryName"
                                       value="<?php echo htmlspecialchars($form_data['category_name']); ?>" 
                                       placeholder="e.g., Electronics, Clothing, Food"
                                       required>
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                2-50 characters, letters, numbers, spaces, hyphens, and ampersands only
                            </div>
                            <?php if (isset($errors['category_name'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['category_name']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" 
                                      id="description"
                                      rows="4"
                                      placeholder="Enter a brief description for this category (optional)"><?php echo htmlspecialchars($form_data['description']); ?></textarea>
                            <div class="form-text">
                                <span class="char-counter" id="charCounter"><?php echo strlen($form_data['description']); ?> / 500 characters</span>
                                <span class="text-muted">Optional description</span>
                            </div>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['description']; ?>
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
                                    Active categories are visible in product listings and POS
                                <?php else: ?>
                                    <i class="bi bi-exclamation-triangle text-warning"></i> 
                                    Inactive categories are hidden from product listings and POS
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Preview -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <label class="form-label">Preview</label>
                            <div style="background:#f8fafc; border-radius:8px; padding:12px 16px; border:1px solid #e9ecef;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="category-icon-preview <?php echo ($form_data['is_active'] == 1) ? 'active' : 'inactive'; ?>" id="previewIcon">
                                        <i class="bi bi-tag"></i>
                                    </div>
                                    <div>
                                        <div style="font-weight:600; color:#1e293b;" id="previewName">
                                            <?php echo htmlspecialchars($form_data['category_name']); ?>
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
                                    <i class="bi bi-save me-1"></i> Update Category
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

// 1. Category Name Validation
document.getElementById('categoryName').addEventListener('input', function() {
    const value = this.value;
    const formText = this.parentElement.parentElement.querySelector('.form-text');
    
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        if (formText) formText.style.color = '#94a3b8';
        return;
    }
    
    if (/^[a-zA-Z0-9\s\-&]{2,50}$/.test(value)) {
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

// 2. Description Character Counter
document.getElementById('description').addEventListener('input', function() {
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

// 3. Status Toggle Label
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

// 4. Update Preview
function updatePreview() {
    const name = document.getElementById('categoryName').value.trim();
    const previewName = document.getElementById('previewName');
    const previewIcon = document.getElementById('previewIcon');
    
    if (name) {
        previewName.textContent = name;
        previewName.style.color = '#1e293b';
    } else {
        previewName.textContent = 'Category name will appear here';
        previewName.style.color = '#94a3b8';
    }
}

// 5. Form Submit Validation
document.getElementById('categoryForm').addEventListener('submit', function(e) {
    const categoryName = document.getElementById('categoryName');
    const description = document.getElementById('description');
    
    let hasError = false;
    
    // Check required fields
    if (!categoryName.value.trim()) {
        categoryName.classList.add('is-invalid');
        hasError = true;
    }
    
    // Check description length
    if (description.value.length > 500) {
        description.classList.add('is-invalid');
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

// 6. Real-time validation on blur
document.querySelectorAll('input, textarea, select').forEach(element => {
    element.addEventListener('blur', function() {
        if (this.hasAttribute('required') && !this.value.trim()) {
            this.classList.add('is-invalid');
        }
    });
});

// 7. Remove validation on input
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
    if (document.getElementById('categoryName').value.trim()) {
        updatePreview();
    }
    
    // Initialize char counter
    const descLength = document.getElementById('description').value.length;
    document.getElementById('charCounter').textContent = descLength + ' / 500 characters';
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>