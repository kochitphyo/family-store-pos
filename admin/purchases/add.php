<?php
// admin/purchases/add.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

// Get suppliers
$suppliers = getSuppliers($conn);
$currency = getSetting($conn, 'currency') ?? 'Ks';

$error = '';
$purchase_no = generatePurchaseNo();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_id = intval($_POST['supplier_id']);
    $notes = trim($_POST['notes']);
    $cart_items = json_decode($_POST['cart_items'], true);
    
    // Debug: Check if cart_items is empty or invalid
    if (empty($cart_items) || !is_array($cart_items)) {
        $error = 'Please add at least one product to the cart';
    } elseif (empty($supplier_id)) {
        $error = 'Please select a supplier';
    } else {
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['quantity'] * $item['cost_price'];
        }
        
        $discount = floatval($_POST['discount'] ?? 0);
        $tax = floatval($_POST['tax'] ?? 0);
        $shipping_cost = floatval($_POST['shipping_cost'] ?? 0);
        $grand_total = $subtotal - $discount + $tax + $shipping_cost;
        
        $data = [
            'purchase_no' => $purchase_no,
            'supplier_id' => $supplier_id,
            'user_id' => $_SESSION['user_id'],
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'shipping_cost' => $shipping_cost,
            'grand_total' => $grand_total,
            'notes' => $notes,
            'status' => 'completed',
            'items' => $cart_items
        ];
        
        $result = createPurchase($conn, $data);
        
        if ($result['success']) {
            // Always update product cost price with purchase price
            foreach ($cart_items as $item) {
                $stmt = $conn->prepare("UPDATE products SET cost_price = ? WHERE product_id = ?");
                $stmt->execute([$item['cost_price'], $item['product_id']]);
            }
            
            logAction($conn, $_SESSION['user_id'], 'Add Purchase', "Created purchase order: $purchase_no");
            $_SESSION['success'] = 'Purchase order created successfully! Stock has been updated.';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to create purchase: ' . $result['message'];
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       PURCHASE ADD - MODERN DESIGN
       ============================================ */
    
    .purchase-form-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 16px 20px;
        margin-bottom: 16px;
        transition: all 0.2s ease;
    }
    .purchase-form-card .card-title {
        font-weight: 600;
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 2px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .purchase-form-card .card-title i {
        color: #4f46e5;
        font-size: 16px;
    }
    .purchase-form-card .form-label {
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
    }
    .purchase-form-card .form-control,
    .purchase-form-card .form-select {
        border-radius: 8px;
        border-color: #e2e8f0;
        font-size: 13px;
        padding: 8px 12px;
        transition: all 0.3s ease;
    }
    .purchase-form-card .form-control:focus,
    .purchase-form-card .form-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
    }
    .purchase-form-card .form-control:disabled {
        background: #f8fafc;
        color: #64748b;
    }
    .purchase-form-card .form-text {
        font-size: 11px;
        color: #94a3b8;
    }

    /* Supplier Info */
    .supplier-info-box {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border-left: 3px solid #4f46e5;
        margin-top: 8px;
    }
    .supplier-info-box .supplier-name {
        font-weight: 600;
        color: #1e293b;
        font-size: 14px;
    }
    .supplier-info-box .supplier-detail {
        font-size: 12px;
        color: #64748b;
        padding: 2px 0;
    }
    .supplier-info-box .supplier-detail i {
        width: 16px;
        color: #94a3b8;
    }

    /* Summary */
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 4px 0;
        font-size: 13px;
    }
    .summary-row .label {
        color: #64748b;
    }
    .summary-row .value {
        font-weight: 500;
        color: #1e293b;
    }
    .summary-row.discount .value {
        color: #dc2626;
    }
    .summary-row.grand-total {
        border-top: 2px solid #e9ecef;
        padding-top: 8px;
        margin-top: 4px;
    }
    .summary-row.grand-total .label {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
    }
    .summary-row.grand-total .value {
        font-weight: 700;
        font-size: 18px;
        color: #4f46e5;
    }

    /* Cart Table */
    .cart-table {
        font-size: 13px;
    }
    .cart-table thead th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 8px 12px;
        border-bottom: 2px solid #e9ecef;
    }
    .cart-table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .cart-table .product-name {
        font-weight: 500;
        color: #1e293b;
    }
    .cart-table .qty-badge {
        background: #eef2ff;
        color: #4f46e5;
        padding: 2px 10px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .cart-table .price-amount {
        font-weight: 600;
        color: #1e293b;
    }
    .cart-table .total-amount {
        font-weight: 700;
        color: #1e293b;
    }

    /* Product Selection */
    .product-selection-area {
        background: #f8fafc;
        border-radius: 8px;
        padding: 12px 16px;
        border: 1px dashed #e2e8f0;
    }
    .product-selection-area .form-control,
    .product-selection-area .form-select {
        background: #fff;
    }

    /* Empty Cart */
    .empty-cart-message {
        text-align: center;
        padding: 30px 20px;
        color: #94a3b8;
    }
    .empty-cart-message i {
        font-size: 40px;
        display: block;
        margin-bottom: 8px;
        opacity: 0.3;
    }
    .empty-cart-message h6 {
        color: #64748b;
        margin-bottom: 2px;
    }
    .empty-cart-message p {
        font-size: 13px;
        margin: 0;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .purchase-form-card {
            padding: 12px 16px;
        }
        .summary-row.grand-total .value {
            font-size: 16px;
        }
        .cart-table {
            font-size: 12px;
        }
        .cart-table thead th,
        .cart-table tbody td {
            padding: 6px 8px;
        }
        .product-selection-area {
            padding: 10px 12px;
        }
        .empty-cart-message i {
            font-size: 32px;
        }
    }
    @media (max-width: 576px) {
        .purchase-form-card .row.g-2 {
            gap: 6px;
        }
        .purchase-form-card .col-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        .cart-table .hide-mobile {
            display: none;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">New Purchase Order</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-receipt me-1"></i> Create a new supplier purchase order
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Purchases
            </a>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" style="border-radius:10px; font-size:14px;">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" id="purchaseForm">
            <input type="hidden" name="cart_items" id="cartItems" value="">
            <input type="hidden" name="discount" id="discountInput" value="0">
            <input type="hidden" name="tax" id="taxInput" value="0">
            <input type="hidden" name="shipping_cost" id="shippingInput" value="0">

            <div class="row g-3">
                <!-- Left Column -->
                <div class="col-lg-4">
                    <!-- Purchase Details -->
                    <div class="purchase-form-card">
                        <div class="card-title">
                            <i class="bi bi-info-circle"></i> Purchase Details
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Purchase No.</label>
                            <input type="text" class="form-control" value="<?php echo $purchase_no; ?>" disabled>
                            <div class="form-text">Auto-generated</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" class="form-select" id="supplierSelect" required onchange="updateProducts()">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['supplier_id']; ?>">
                                        <?php echo htmlspecialchars($supplier['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                        </div>
                    </div>

                    <!-- Supplier Info -->
                    <div class="purchase-form-card" id="supplierInfo" style="display:none;">
                        <div class="card-title">
                            <i class="bi bi-truck"></i> Supplier Information
                        </div>
                        <div id="supplierInfoBody">
                            <p class="text-muted" style="font-size:13px;">Select a supplier to view details</p>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="purchase-form-card">
                        <div class="card-title">
                            <i class="bi bi-calculator"></i> Order Summary
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <span class="text-muted" style="font-size:12px;">Items</span>
                                <div class="fw-bold" id="itemCountDisplay">0</div>
                            </div>
                            <div class="col-6 text-end">
                                <span class="text-muted" style="font-size:12px;">Subtotal</span>
                                <div class="fw-bold" id="subtotalDisplay"><?php echo $currency; ?> 0</div>
                            </div>
                            
                            <div class="col-12">
                                <hr class="my-1">
                            </div>
                            
                            <div class="col-6">
                                <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b;">Discount</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="0.01" class="form-control" id="discountField" value="0" onchange="updateTotals()" style="font-size:13px;">
                                    <span class="input-group-text" style="font-size:12px;"><?php echo $currency; ?></span>
                                </div>
                            </div>
                            <div class="col-6 text-end">
                                <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b;">or %</label>
                                <input type="number" step="0.1" class="form-control form-control-sm" id="discountPercent" value="0" onchange="applyDiscountPercent()" style="font-size:13px;">
                            </div>
                            
                            <div class="col-6">
                                <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b;">Tax</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="0.01" class="form-control" id="taxField" value="0" onchange="updateTotals()" style="font-size:13px;">
                                    <span class="input-group-text" style="font-size:12px;"><?php echo $currency; ?></span>
                                </div>
                            </div>
                            <div class="col-6 text-end">
                                <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b;">or %</label>
                                <input type="number" step="0.1" class="form-control form-control-sm" id="taxPercent" value="0" onchange="applyTaxPercent()" style="font-size:13px;">
                            </div>
                            
                            <div class="col-6">
                                <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b;">Shipping</label>
                                <input type="number" step="0.01" class="form-control form-control-sm" id="shippingField" value="0" onchange="updateTotals()" style="font-size:13px;">
                            </div>
                            <div class="col-6 text-end text-danger" id="discountDisplay" style="font-size:14px; font-weight:600;">-<?php echo $currency; ?> 0</div>
                            
                            <div class="col-12 border-top pt-2 mt-2">
                                <div class="row">
                                    <div class="col-6 fw-bold" style="font-size:14px;">Grand Total</div>
                                    <div class="col-6 text-end fw-bold text-primary" id="grandTotalDisplay" style="font-size:18px;"><?php echo $currency; ?> 0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-lg-8">
                    <!-- Product Selection -->
                    <div class="purchase-form-card">
                        <div class="card-title">
                            <i class="bi bi-box"></i> Add Products
                        </div>
                        <div class="product-selection-area">
                            <div class="row g-2">
                                <div class="col-sm-5">
                                    <input type="text" id="productSearch" class="form-control" placeholder="Search products..." disabled>
                                </div>
                                <div class="col-sm-7">
                                    <select id="productSelect" class="form-select" disabled>
                                        <option value="">Select a supplier first</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Product Details -->
                            <div class="row g-2 mt-2" id="productDetails" style="display:none;">
                                <div class="col-md-5">
                                    <input type="text" id="selectedProductName" class="form-control" disabled placeholder="Product name">
                                </div>
                                <div class="col-md-2">
                                    <input type="number" id="quantityInput" class="form-control" value="1" min="1" placeholder="Qty">
                                </div>
                                <div class="col-md-3">
                                    <input type="number" step="0.01" id="costPriceInput" class="form-control" placeholder="Cost price">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary w-100" onclick="addToCart()" style="border-radius:8px; font-weight:500;">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart -->
                    <div class="purchase-form-card">
                        <div class="card-title d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-cart"></i> Cart</span>
                            <span class="badge bg-secondary" id="cartBadge" style="font-size:12px; padding:4px 12px;">0 items</span>
                        </div>
                        
                        <div id="emptyCartMessage" class="empty-cart-message">
                            <i class="bi bi-cart-plus"></i>
                            <h6>Your cart is empty</h6>
                            <p>Select a supplier and add products</p>
                        </div>
                        
                        <div id="cartTableWrapper" style="display:none;">
                            <div class="table-responsive">
                                <table class="table table-hover cart-table mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:40%;">Product</th>
                                            <th class="text-center" style="width:15%;">Qty</th>
                                            <th class="text-end" style="width:20%;">Cost</th>
                                            <th class="text-end" style="width:20%;">Total</th>
                                            <th class="text-center" style="width:5%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="cartBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="purchase-form-card">
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="submit" class="btn btn-success" id="submitBtn" disabled style="border-radius:8px; font-weight:500; padding:8px 24px;">
                                <i class="bi bi-check-circle me-1"></i> Complete Purchase
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary" style="border-radius:8px; font-weight:500; padding:8px 24px;">
                                Cancel
                            </a>
                        </div>
                        <div class="mt-2 text-end">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Product cost prices will be updated automatically
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let cart = [];
let allProducts = <?php echo json_encode(getProducts($conn)); ?>;
let suppliers = <?php echo json_encode($suppliers); ?>;
const currency = '<?php echo $currency; ?>';

function updateProducts() {
    const supplierId = document.getElementById('supplierSelect').value;
    const productSelect = document.getElementById('productSelect');
    const productSearch = document.getElementById('productSearch');
    const supplierInfo = document.getElementById('supplierInfo');
    const supplierInfoBody = document.getElementById('supplierInfoBody');
    
    if (cart.length > 0) {
        if (!confirm('Changing supplier will clear the cart. Continue?')) {
            document.getElementById('supplierSelect').value = '';
            return;
        }
        cart = [];
        updateCart();
    }
    
    if (supplierId) {
        const supplier = suppliers.find(s => s.supplier_id == supplierId);
        if (supplier) {
            supplierInfo.style.display = 'block';
            supplierInfoBody.innerHTML = `
                <div class="supplier-info-box">
                    <div class="supplier-name">${supplier.name}</div>
                    <div class="supplier-detail"><i class="bi bi-person"></i> ${supplier.contact_person || 'N/A'}</div>
                    <div class="supplier-detail"><i class="bi bi-telephone"></i> ${supplier.phone || 'N/A'}</div>
                    <div class="supplier-detail"><i class="bi bi-envelope"></i> ${supplier.email || 'N/A'}</div>
                    ${supplier.address ? `<div class="supplier-detail"><i class="bi bi-geo-alt"></i> ${supplier.address}</div>` : ''}
                </div>
            `;
        }
        
        productSelect.disabled = false;
        productSearch.disabled = false;
        document.getElementById('submitBtn').disabled = false;
        
        fetch('ajax_get_products.php?supplier_id=' + supplierId)
            .then(response => response.json())
            .then(products => {
                productSelect.innerHTML = '<option value="">Select a product...</option>';
                if (products.length === 0) {
                    productSelect.innerHTML += '<option value="" disabled>No products from this supplier</option>';
                } else {
                    products.forEach(product => {
                        productSelect.innerHTML += `
                            <option value="${product.product_id}" data-cost="${product.cost_price}">
                                ${product.name} (${product.sku})
                            </option>
                        `;
                    });
                }
            });
    } else {
        supplierInfo.style.display = 'none';
        productSelect.disabled = true;
        productSearch.disabled = true;
        document.getElementById('submitBtn').disabled = true;
        productSelect.innerHTML = '<option value="">Select a supplier first</option>';
    }
}

document.getElementById('productSelect').addEventListener('change', function() {
    const productId = this.value;
    if (productId) {
        const selectedOption = this.options[this.selectedIndex];
        const costPrice = selectedOption.dataset.cost || 0;
        const fullText = selectedOption.text;
        const nameMatch = fullText.match(/^(.*?)\s*\(/);
        const productName = nameMatch ? nameMatch[1].trim() : fullText;
        
        document.getElementById('selectedProductName').value = productName;
        document.getElementById('costPriceInput').value = costPrice;
        document.getElementById('productDetails').style.display = 'block';
    } else {
        document.getElementById('productDetails').style.display = 'none';
    }
});

function addToCart() {
    const productSelect = document.getElementById('productSelect');
    const productId = productSelect.value;
    const quantity = parseInt(document.getElementById('quantityInput').value);
    const costPrice = parseFloat(document.getElementById('costPriceInput').value);
    const supplierId = document.getElementById('supplierSelect').value;
    
    if (!supplierId) { 
        alert('Please select a supplier first'); 
        return; 
    }
    if (!productId) { 
        alert('Please select a product'); 
        return; 
    }
    if (quantity < 1) { 
        alert('Quantity must be at least 1'); 
        return; 
    }
    if (!costPrice || costPrice <= 0) { 
        alert('Please enter a valid cost price'); 
        return; 
    }
    
    const selectedOption = productSelect.options[productSelect.selectedIndex];
    const fullText = selectedOption.text;
    const nameMatch = fullText.match(/^(.*?)\s*\(/);
    const productName = nameMatch ? nameMatch[1].trim() : fullText;
    
    const existing = cart.find(item => item.product_id == productId);
    if (existing) {
        existing.quantity += quantity;
        existing.cost_price = costPrice;
    } else {
        cart.push({
            product_id: productId,
            name: productName,
            quantity: quantity,
            cost_price: costPrice
        });
    }
    
    updateCart();
    clearProductSelection();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

function updateCart() {
    const cartBody = document.getElementById('cartBody');
    const cartBadge = document.getElementById('cartBadge');
    const emptyMessage = document.getElementById('emptyCartMessage');
    const cartTable = document.getElementById('cartTableWrapper');
    const itemCountDisplay = document.getElementById('itemCountDisplay');
    
    if (cart.length === 0) {
        emptyMessage.style.display = 'block';
        cartTable.style.display = 'none';
        cartBadge.textContent = '0 items';
        itemCountDisplay.textContent = '0';
        updateTotals();
        return;
    }
    
    emptyMessage.style.display = 'none';
    cartTable.style.display = 'block';
    cartBadge.textContent = cart.length + ' items';
    itemCountDisplay.textContent = cart.length;
    
    let html = '';
    cart.forEach((item, index) => {
        const total = item.quantity * item.cost_price;
        html += `
            <tr>
                <td>
                    <span class="product-name">${item.name}</span>
                </td>
                <td class="text-center">
                    <span class="qty-badge">${item.quantity}</span>
                </td>
                <td class="text-end price-amount">${currency} ${item.cost_price.toFixed(0)}</td>
                <td class="text-end total-amount">${currency} ${total.toFixed(0)}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})" style="border-radius:6px;">
                        <i class="bi bi-x"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    cartBody.innerHTML = html;
    updateTotals();
}

function applyDiscountPercent() {
    const percent = parseFloat(document.getElementById('discountPercent').value) || 0;
    const subtotal = getSubtotal();
    const discount = (subtotal * percent) / 100;
    document.getElementById('discountField').value = discount;
    updateTotals();
}

function applyTaxPercent() {
    const percent = parseFloat(document.getElementById('taxPercent').value) || 0;
    const subtotal = getSubtotal() - parseFloat(document.getElementById('discountField').value || 0);
    const tax = (subtotal * percent) / 100;
    document.getElementById('taxField').value = tax;
    updateTotals();
}

function getSubtotal() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.quantity * item.cost_price;
    });
    return subtotal;
}

function updateTotals() {
    let subtotal = getSubtotal();
    
    const discount = parseFloat(document.getElementById('discountField').value) || 0;
    const tax = parseFloat(document.getElementById('taxField').value) || 0;
    const shipping = parseFloat(document.getElementById('shippingField').value) || 0;
    const grandTotal = subtotal - discount + tax + shipping;
    
    document.getElementById('subtotalDisplay').textContent = currency + ' ' + subtotal.toFixed(0);
    document.getElementById('discountDisplay').textContent = '-' + currency + ' ' + discount.toFixed(0);
    document.getElementById('grandTotalDisplay').textContent = currency + ' ' + grandTotal.toFixed(0);
    
    // Update hidden fields
    document.getElementById('cartItems').value = JSON.stringify(cart);
    document.getElementById('discountInput').value = discount;
    document.getElementById('taxInput').value = tax;
    document.getElementById('shippingInput').value = shipping;
    
    document.getElementById('submitBtn').disabled = (cart.length === 0);
}

function clearProductSelection() {
    document.getElementById('productSelect').value = '';
    document.getElementById('selectedProductName').value = '';
    document.getElementById('quantityInput').value = 1;
    document.getElementById('costPriceInput').value = '';
    document.getElementById('productDetails').style.display = 'none';
}

document.getElementById('purchaseForm').addEventListener('submit', function(e) {
    document.getElementById('cartItems').value = JSON.stringify(cart);
    document.getElementById('discountInput').value = parseFloat(document.getElementById('discountField').value) || 0;
    document.getElementById('taxInput').value = parseFloat(document.getElementById('taxField').value) || 0;
    document.getElementById('shippingInput').value = parseFloat(document.getElementById('shippingField').value) || 0;
    
    if (cart.length === 0) {
        e.preventDefault();
        alert('Please add at least one product to the cart');
        return false;
    }
});

document.getElementById('productSearch').addEventListener('keyup', function() {
    const search = this.value.toLowerCase();
    const options = document.getElementById('productSelect').options;
    for (let i = 0; i < options.length; i++) {
        const text = options[i].text.toLowerCase();
        options[i].style.display = (search === '' || text.includes(search)) ? '' : 'none';
    }
});

document.getElementById('quantityInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') addToCart();
});
document.getElementById('costPriceInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') addToCart();
});

document.addEventListener('DOMContentLoaded', function() {
    updateTotals();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>