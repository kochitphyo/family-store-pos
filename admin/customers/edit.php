<?php
// admin/customers/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($customer_id <= 0) {
    $_SESSION['error'] = 'Invalid customer ID';
    header('Location: index.php');
    exit();
}

// Get customer data
$customer = getCustomer($conn, $customer_id);
if (!$customer) {
    $_SESSION['error'] = 'Customer not found';
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($name) || empty($phone)) {
        $error = 'Name and Phone are required fields';
    } else {
        // Check if phone already exists (excluding current customer)
        $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE phone = ? AND customer_id != ?");
        $stmt->execute([$phone, $customer_id]);
        if ($stmt->fetch()) {
            $error = 'Phone number already registered to another customer';
        } else {
            $data = [
                'name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'address' => $address ?: null,
                'is_active' => $is_active
            ];
            
            $result = updateCustomer($conn, $customer_id, $data);
            
            if ($result) {
                logAction($conn, $_SESSION['user_id'], 'Edit Customer', "Updated customer: $name ($phone)");
                $_SESSION['success'] = 'Customer updated successfully!';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Failed to update customer';
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<style>
    .form-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        padding: 24px;
        max-width: 700px;
        margin: 0 auto;
    }
    .form-card .form-title {
        font-weight: 700;
        font-size: 20px;
        color: #1e293b;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .form-card .form-title i {
        color: #667eea;
    }
    .form-card .form-label {
        font-weight: 500;
        font-size: 13px;
        color: #475569;
    }
    .form-card .form-control {
        border-radius: 8px;
        border-color: #e2e8f0;
        padding: 10px 14px;
        transition: all 0.3s ease;
    }
    .form-card .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
    }
    .form-card .form-text {
        font-size: 12px;
        color: #94a3b8;
    }
    .form-card .btn-save {
        padding: 10px 40px;
        border-radius: 8px;
        font-weight: 600;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border: none;
        color: #fff;
        transition: all 0.3s ease;
    }
    .form-card .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(102,126,234,0.4);
    }
    .form-card .btn-cancel {
        padding: 10px 30px;
        border-radius: 8px;
        font-weight: 600;
        background: #f1f3f4;
        color: #5f6368;
        border: 1px solid #dadce0;
        transition: all 0.3s ease;
    }
    .form-card .btn-cancel:hover {
        background: #e8eaed;
    }
    .form-card .switch-label {
        font-weight: 500;
        color: #475569;
        cursor: pointer;
    }
    .form-card .form-check-input:checked {
        background-color: #667eea;
        border-color: #667eea;
    }
    .customer-info-box {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 12px 16px;
        border-left: 3px solid #667eea;
        margin-bottom: 20px;
    }
    .customer-info-box .info-label {
        font-size: 12px;
        color: #6c757d;
    }
    .customer-info-box .info-value {
        font-weight: 600;
        color: #1e293b;
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px;">Edit Customer</h1>
                <p class="text-muted" style="margin:0;">Update customer information</p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Customers
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-title">
                <i class="bi bi-person"></i> Edit Customer
            </div>

            <!-- Customer Info Summary -->
            <div class="customer-info-box">
                <div class="row g-2">
                    <div class="col-md-4">
                        <div class="info-label">Customer ID</div>
                        <div class="info-value">#<?php echo $customer['customer_id']; ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-label">Total Spent</div>
                        <div class="info-value"><?php echo getSetting($conn, 'currency') ?? 'Ks'; ?> <?php echo number_format($customer['total_spent'] ?? 0, 0); ?></div>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" 
                               value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" 
                               value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                        <div class="form-text">e.g., 09123456789</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                        <div class="form-text">Optional - used for customer communication</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                        <div class="form-text">Optional - customer's shipping or billing address</div>
                    </div>
                    <div class="col-md-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" 
                                   <?php echo ($customer['is_active'] == 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label switch-label" for="isActive">
                                <i class="bi <?php echo ($customer['is_active'] == 1) ? 'bi-check-circle text-success' : 'bi-x-circle text-danger'; ?> me-1"></i>
                                Customer is <strong><?php echo ($customer['is_active'] == 1) ? 'Active' : 'Inactive'; ?></strong>
                            </label>
                        </div>
                        <div class="form-text">Inactive customers cannot make purchases</div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-save">
                        <i class="bi bi-save me-1"></i> Update Customer
                    </button>
                    <a href="index.php" class="btn btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>