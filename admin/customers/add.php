<?php
// admin/customers/add.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $points = intval($_POST['points'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($name) || empty($phone)) {
        $error = 'Name and Phone are required fields';
    } else {
        // Check if phone already exists
        $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE phone = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            $error = 'Phone number already registered to another customer';
        } else {
            $data = [
                'name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'address' => $address ?: null,
                'points' => $points,
                'total_spent' => 0,
                'is_active' => $is_active
            ];
            
            $result = createCustomer($conn, $data);
            
            if ($result) {
                $customer_id = $conn->lastInsertId();
                logAction($conn, $_SESSION['user_id'], 'Add Customer', "Created customer: $name ($phone)");
                $_SESSION['success'] = 'Customer created successfully!';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Failed to create customer';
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
</style>

<div class="row">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="page-title" style="margin-bottom:2px;">Add New Customer</h1>
                <p class="text-muted" style="margin:0;">Register a new customer in the system</p>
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
                <i class="bi bi-person-plus"></i> Customer Information
            </div>

            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" 
                               placeholder="Enter customer name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" 
                               placeholder="e.g., 09123456789" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                        <div class="form-text">Must be unique in the system</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter email address" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <div class="form-text">Optional - used for customer communication</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2" 
                                  placeholder="Enter customer address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        <div class="form-text">Optional - customer's shipping or billing address</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Initial Loyalty Points</label>
                        <input type="number" name="points" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['points'] ?? 0); ?>" min="0">
                        <div class="form-text">Can be updated later based on purchases</div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-4">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                            <label class="form-check-label switch-label" for="isActive">
                                <i class="bi bi-check-circle text-success me-1"></i>
                                Customer is <strong>Active</strong>
                            </label>
                        </div>
                        <div class="form-text">Inactive customers cannot make purchases</div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-save">
                        <i class="bi bi-save me-1"></i> Save Customer
                    </button>
                    <a href="index.php" class="btn btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>