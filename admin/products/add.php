<?php
// admin/products/add.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

// Get categories and suppliers for dropdowns
$categories = getCategories($conn);
$suppliers = getSuppliers($conn);

$error = '';

// Auto-generate SKU based on category
$suggested_sku = generateSKU($conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $sku = trim($_POST['sku']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $preferred_supplier_id = !empty($_POST['preferred_supplier_id']) ? intval($_POST['preferred_supplier_id']) : null;
    $cost_price = floatval($_POST['cost_price']);
    $selling_price = floatval($_POST['selling_price']);
    $quantity = intval($_POST['quantity'] ?? 0);
    $min_quantity = intval($_POST['min_quantity'] ?? 5);
    $max_quantity = intval($_POST['max_quantity'] ?? 100);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $image = null;
    
    if (empty($name) || empty($sku) || $cost_price <= 0 || $selling_price <= 0) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if SKU exists
        $stmt = $conn->prepare("SELECT * FROM products WHERE sku = ?");
        $stmt->execute([$sku]);
        if ($stmt->fetch()) {
            $error = 'SKU already exists. Please use a different SKU.';
        } else {
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/family-store/assets/uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $upload_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image = 'assets/uploads/products/' . $filename;
                }
            }
            
            $data = [
                'name' => $name,
                'sku' => $sku,
                'category_id' => $category_id,
                'preferred_supplier_id' => $preferred_supplier_id,
                'cost_price' => $cost_price,
                'selling_price' => $selling_price,
                'quantity' => $quantity,
                'min_quantity' => $min_quantity,
                'max_quantity' => $max_quantity,
                'expiry_date' => $expiry_date,
                'image' => $image,
                'is_active' => $is_active
            ];
            
            if (createProduct($conn, $data)) {
                logAction($conn, $_SESSION['user_id'], 'Add Product', "Added new product: $name (SKU: $sku)");
                $_SESSION['success'] = 'Product created successfully!';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Failed to create product';
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PRODUCT ADD - MODERN DESIGN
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
    .form-card .form-control[type="file"] {
        padding: 6px 12px;
    }
    .form-card .form-text {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .form-card .text-danger {
        color: #dc2626;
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
        background: #03132397;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .profit-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
    }
    .profit-badge.positive {
        background: #dcfce7;
        color: #15803d;
    }
    .profit-badge.positive i {
        color: #22c55e;
    }
    .profit-badge.negative {
        background: #fee2e2;
        color: #b91c1c;
    }
    .profit-badge.negative i {
        color: #ef4444;
    }
    .profit-badge.zero {
        background: #f1f5f9;
        color: #64748b;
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
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Add New Product</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-box-plus me-1"></i> Create a new product in your inventory
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Products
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
                <i class="bi bi-box"></i> Product Information
            </div>
            <div class="form-card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Basic Information -->
                        <div class="col-md-6">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                                   placeholder="Enter product name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SKU <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" name="sku" class="form-control" 
                                       value="<?php echo isset($_POST['sku']) ? htmlspecialchars($_POST['sku']) : htmlspecialchars($suggested_sku); ?>" 
                                       placeholder="Enter SKU" required>
                                <button type="button" class="btn btn-outline-secondary" onclick="generateSKU()" title="Generate new SKU">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i> 
                                Suggested: <strong><?php echo htmlspecialchars($suggested_sku); ?></strong>
                                <span class="text-muted">(Click refresh icon to generate new)</span>
                            </div>
                        </div>
                        
                        <!-- Category & Supplier -->
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" id="categorySelect" onchange="updateSKU()">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>" 
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Category affects SKU generation</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Preferred Supplier</label>
                            <select name="preferred_supplier_id" class="form-select">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['supplier_id']; ?>" 
                                        <?php echo (isset($_POST['preferred_supplier_id']) && $_POST['preferred_supplier_id'] == $supplier['supplier_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supplier['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Default supplier for reordering</div>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Pricing -->
                        <div class="col-md-4">
                            <label class="form-label">Cost Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;"><?php echo getSetting($conn, 'currency') ?? 'Ks'; ?></span>
                                <input type="number" step="0.01" name="cost_price" class="form-control" 
                                       value="<?php echo isset($_POST['cost_price']) ? htmlspecialchars($_POST['cost_price']) : ''; ?>" 
                                       placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;"><?php echo getSetting($conn, 'currency') ?? 'Ks'; ?></span>
                                <input type="number" step="0.01" name="selling_price" class="form-control" 
                                       value="<?php echo isset($_POST['selling_price']) ? htmlspecialchars($_POST['selling_price']) : ''; ?>" 
                                       placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Profit Margin</label>
                            <div id="profitDisplay" style="min-height:38px; display:flex; align-items:center;">
                                <span class="text-muted">—</span>
                            </div>
                            <div class="form-text">Calculated automatically from cost and selling price</div>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Stock Management -->
                        <div class="col-md-3">
                            <label class="form-label">Initial Stock</label>
                            <input type="number" name="quantity" class="form-control" 
                                   value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : 0; ?>" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Min Stock Level</label>
                            <input type="number" name="min_quantity" class="form-control" 
                                   value="<?php echo isset($_POST['min_quantity']) ? htmlspecialchars($_POST['min_quantity']) : 5; ?>" min="1">
                            <div class="form-text">Alert when stock reaches this level</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Max Stock Level</label>
                            <input type="number" name="max_quantity" class="form-control" 
                                   value="<?php echo isset($_POST['max_quantity']) ? htmlspecialchars($_POST['max_quantity']) : 100; ?>" min="1">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control" 
                                   value="<?php echo isset($_POST['expiry_date']) ? htmlspecialchars($_POST['expiry_date']) : ''; ?>">
                            <div class="form-text">Leave empty if not applicable</div>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Image & Status -->
                        <div class="col-md-8">
                            <label class="form-label">Product Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <div class="form-text">Supported formats: JPG, PNG, GIF (Max size: 2MB)</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="is_active" class="form-check-input" 
                                       value="1" <?php echo (!isset($_POST['is_active']) || $_POST['is_active'] == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium">Active</label>
                            </div>
                            <div class="form-text">Active products are visible in POS and store</div>
                        </div>

                        <!-- Submit -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Create Product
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
// Auto-generate SKU based on category
function generateSKU() {
    const categorySelect = document.getElementById('categorySelect');
    const categoryId = categorySelect.value;
    
    fetch('ajax_generate_sku.php?category_id=' + categoryId)
        .then(response => response.text())
        .then(data => {
            document.querySelector('input[name="sku"]').value = data;
        });
}

function updateSKU() {
    // If SKU field is empty or contains the default value, auto-generate
    const skuInput = document.querySelector('input[name="sku"]');
    const currentSku = skuInput.value;
    const suggestedSku = '<?php echo $suggested_sku; ?>';
    
    // Only auto-update if the current SKU matches the previous suggestion
    if (currentSku === suggestedSku || currentSku === '') {
        generateSKU();
    }
}

// Calculate profit margin in real-time
document.querySelector('input[name="cost_price"]').addEventListener('input', calculateProfit);
document.querySelector('input[name="selling_price"]').addEventListener('input', calculateProfit);

function calculateProfit() {
    const cost = parseFloat(document.querySelector('input[name="cost_price"]').value) || 0;
    const selling = parseFloat(document.querySelector('input[name="selling_price"]').value) || 0;
    const profitDisplay = document.getElementById('profitDisplay');
    const currency = '<?php echo getSetting($conn, 'currency') ?? 'Ks'; ?>';
    
    if (cost > 0 && selling > 0) {
        const profit = selling - cost;
        // Correct margin calculation: (Profit / Selling Price) * 100
        const margin = (profit / selling) * 100;
        
        let badgeClass = 'zero';
        let icon = 'bi-dash-circle';
        let statusText = 'Break Even';
        
        if (profit > 0) {
            badgeClass = 'positive';
            icon = 'bi-arrow-up-circle';
            statusText = 'Profit';
        } else if (profit < 0) {
            badgeClass = 'negative';
            icon = 'bi-arrow-down-circle';
            statusText = 'Loss';
        }
        
        profitDisplay.innerHTML = `
            <span class="profit-badge ${badgeClass}">
                <i class="bi ${icon}"></i>
                ${currency} ${profit.toFixed(0)} (${margin.toFixed(1)}%) - ${statusText}
            </span>
        `;
    } else {
        profitDisplay.innerHTML = `<span class="text-muted">—</span>`;
    }
}

// Auto-calculate profit on page load
document.addEventListener('DOMContentLoaded', calculateProfit);
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>