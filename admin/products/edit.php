<?php
// admin/products/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) {
    $_SESSION['error'] = 'Invalid product ID';
    header('Location: index.php');
    exit();
}

$product = getProduct($conn, $product_id);
if (!$product) {
    $_SESSION['error'] = 'Product not found';
    header('Location: index.php');
    exit();
}

// Get categories and suppliers for dropdowns
$categories = getCategories($conn);
$suppliers = getSuppliers($conn);

$error = '';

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
    
    $image = $product['image'];
    
    if (empty($name) || empty($sku) || $cost_price <= 0 || $selling_price <= 0) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if SKU exists for other products
        $stmt = $conn->prepare("SELECT * FROM products WHERE sku = ? AND product_id != ?");
        $stmt->execute([$sku, $product_id]);
        if ($stmt->fetch()) {
            $error = 'SKU already exists for another product';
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
                    // Delete old image if exists
                    if ($product['image'] && file_exists($_SERVER['DOCUMENT_ROOT'] . '/family-store/' . $product['image'])) {
                        unlink($_SERVER['DOCUMENT_ROOT'] . '/family-store/' . $product['image']);
                    }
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
            
            if (updateProduct($conn, $product_id, $data)) {
                logAction($conn, $_SESSION['user_id'], 'Edit Product', "Updated product: $name (SKU: $sku)");
                $_SESSION['success'] = 'Product updated successfully!';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Failed to update product';
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PRODUCT EDIT - MODERN DESIGN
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

    .product-id-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }

    .current-image-preview {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        background: #f8fafc;
    }
    .current-image-label {
        font-size: 12px;
        color: #64748b;
        font-weight: 500;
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
        .current-image-preview {
            width: 80px;
            height: 80px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Edit Product</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-box-gear me-1"></i> Update product information
                    <span class="product-id-badge ms-2">ID: #<?php echo $product['product_id']; ?></span>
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
                <i class="bi bi-box-gear"></i> Edit Product: <?php echo htmlspecialchars($product['name']); ?>
            </div>
            <div class="form-card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Basic Information -->
                        <div class="col-md-6">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($product['name']); ?>" 
                                   placeholder="Enter product name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SKU <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control" 
                                   value="<?php echo htmlspecialchars($product['sku']); ?>" 
                                   placeholder="Enter SKU" required>
                            <div class="form-text">Unique product code</div>
                        </div>
                        
                        <!-- Category & Supplier -->
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>" 
                                        <?php echo ($product['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Preferred Supplier</label>
                            <select name="preferred_supplier_id" class="form-select">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['supplier_id']; ?>" 
                                        <?php echo ($product['preferred_supplier_id'] == $supplier['supplier_id']) ? 'selected' : ''; ?>>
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
                                       value="<?php echo $product['cost_price']; ?>" 
                                       placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;"><?php echo getSetting($conn, 'currency') ?? 'Ks'; ?></span>
                                <input type="number" step="0.01" name="selling_price" class="form-control" 
                                       value="<?php echo $product['selling_price']; ?>" 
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
                            <label class="form-label">Current Stock</label>
                            <div class="input-group">
                                <input type="number" name="quantity" class="form-control" 
                                       value="<?php echo $product['quantity']; ?>" min="0">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-box-seam"></i>
                                </span>
                            </div>
                            <div class="form-text">Use Stock Adjustment for inventory changes</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Min Stock Level</label>
                            <input type="number" name="min_quantity" class="form-control" 
                                   value="<?php echo $product['min_quantity']; ?>" min="1">
                            <div class="form-text">Alert when stock reaches this level</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Max Stock Level</label>
                            <input type="number" name="max_quantity" class="form-control" 
                                   value="<?php echo $product['max_quantity']; ?>" min="1">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control" 
                                   value="<?php echo $product['expiry_date']; ?>">
                            <div class="form-text">Leave empty if not applicable</div>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Image & Status -->
                        <div class="col-md-8">
                            <label class="form-label">Product Image</label>
                            <?php if ($product['image']): ?>
                                <div class="mb-2">
                                    <div class="current-image-label">Current Image</div>
                                    <img src="/family-store/<?php echo $product['image']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="current-image-preview">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <div class="form-text">
                                <?php if ($product['image']): ?>
                                    Upload new image to replace current
                                <?php else: ?>
                                    Upload a product image (JPG, PNG, GIF)
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="is_active" class="form-check-input" 
                                       value="1" <?php echo ($product['is_active'] == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium">
                                    <?php echo ($product['is_active'] == 1) ? 'Active' : 'Inactive'; ?>
                                </label>
                            </div>
                            <div class="form-text">Active products are visible in POS and store</div>
                        </div>

                        <!-- Submit -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Update Product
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
        // This gives the margin as a percentage of the selling price
        const margin = (profit / selling) * 100;
        const isPositive = profit >= 0;
        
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

// Update status label when checkbox changes
document.querySelector('input[name="is_active"]').addEventListener('change', function() {
    const label = this.nextElementSibling;
    if (this.checked) {
        label.textContent = 'Active';
    } else {
        label.textContent = 'Inactive';
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>