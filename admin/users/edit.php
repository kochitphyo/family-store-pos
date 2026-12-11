<?php
// admin/users/edit.php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is admin
requireAdmin();

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($user_id <= 0) {
    $_SESSION['error'] = 'Invalid user ID';
    header('Location: index.php');
    exit();
}

$user = getUser($conn, $user_id);
if (!$user) {
    $_SESSION['error'] = 'User not found';
    header('Location: index.php');
    exit();
}

// Prevent editing admin if not needed (optional security)
if ($user['role'] == 'admin' && $user_id != $_SESSION['user_id']) {
    // Allow admin to edit other admins, but with caution
    // You can add additional checks here if needed
}

$error = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = [
        'username' => trim($_POST['username'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'role' => $_POST['role'] ?? 'staff',
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // ============================================
    // REAL-WORLD VALIDATION
    // ============================================
    $errors = [];
    
    // 1. Username Validation
    if (empty($form_data['username'])) {
        $errors['username'] = 'Username is required';
    } elseif (strlen($form_data['username']) < 3) {
        $errors['username'] = 'Username must be at least 3 characters';
    } elseif (strlen($form_data['username']) > 20) {
        $errors['username'] = 'Username must not exceed 20 characters';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $form_data['username'])) {
        $errors['username'] = 'Username can only contain letters, numbers, and underscores';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND user_id != ?");
        $stmt->execute([$form_data['username'], $user_id]);
        if ($stmt->fetch()) {
            $errors['username'] = 'Username already exists. Please choose another';
        }
    }
    
    // 2. Full Name Validation
    if (empty($form_data['full_name'])) {
        $errors['full_name'] = 'Full name is required';
    } elseif (strlen($form_data['full_name']) < 2) {
        $errors['full_name'] = 'Full name must be at least 2 characters';
    } elseif (strlen($form_data['full_name']) > 100) {
        $errors['full_name'] = 'Full name must not exceed 100 characters';
    } elseif (!preg_match('/^[\p{L}\s\-\.]+$/u', $form_data['full_name'])) {
        $errors['full_name'] = 'Full name can only contain letters, spaces, hyphens, and dots';
    }
    
    // 3. Email Validation
    if (empty($form_data['email'])) {
        $errors['email'] = 'Email address is required';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    } elseif (strlen($form_data['email']) > 100) {
        $errors['email'] = 'Email must not exceed 100 characters';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$form_data['email'], $user_id]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email already registered. Please use another';
        }
    }
    
    // 4. Phone Validation (Optional)
    if (!empty($form_data['phone'])) {
        $phone_clean = preg_replace('/[^0-9]/', '', $form_data['phone']);
        if (strlen($phone_clean) < 7 || strlen($phone_clean) > 15) {
            $errors['phone'] = 'Please enter a valid phone number (7-15 digits)';
        }
    }
    
    // 5. Password Validation (Only if password is being changed)
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters';
        } elseif (strlen($password) > 50) {
            $errors['password'] = 'Password must not exceed 50 characters';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors['password'] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors['password'] = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Password must contain at least one number';
        } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $errors['password'] = 'Password must contain at least one special character';
        }
    }
    
    // 6. Confirm Password Validation
    if (!empty($password) && empty($confirm_password)) {
        $errors['confirm_password'] = 'Please confirm your password';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    // 7. Role Validation
    if (!in_array($form_data['role'], ['admin', 'staff'])) {
        $errors['role'] = 'Invalid role selected';
    }
    
    // 8. Prevent self-lockout - can't deactivate yourself
    if ($user_id == $_SESSION['user_id'] && $form_data['is_active'] == 0) {
        $errors['is_active'] = 'You cannot deactivate your own account';
    }
    
    // 9. Prevent changing own role to staff if last admin
    if ($user_id == $_SESSION['user_id'] && $form_data['role'] != $user['role']) {
        // Check if this is the last admin
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND is_active = 1");
        $stmt->execute();
        $admin_count = $stmt->fetch()['count'];
        
        if ($user['role'] == 'admin' && $form_data['role'] == 'staff' && $admin_count <= 1) {
            $errors['role'] = 'You are the last admin. Cannot change your own role to staff.';
        }
    }
    
    // 10. Prevent changing another admin's role to staff (optional extra security)
    if ($user['role'] == 'admin' && $form_data['role'] == 'staff' && $user_id != $_SESSION['user_id']) {
        // Check if this would leave no admins
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND is_active = 1 AND user_id != ?");
        $stmt->execute([$user_id]);
        $remaining_admins = $stmt->fetch()['count'];
        
        if ($remaining_admins == 0) {
            $errors['role'] = 'Cannot change the last admin to staff. There must be at least one admin.';
        }
    }
    
    // ============================================
    // PROCESS FORM
    // ============================================
    if (empty($errors)) {
        $data = [
            'username' => $form_data['username'],
            'full_name' => $form_data['full_name'],
            'email' => $form_data['email'],
            'phone' => $form_data['phone'],
            'role' => $form_data['role'],
            'is_active' => $form_data['is_active']
        ];
        
        // Only include password if it's being changed
        if (!empty($password)) {
            $data['password'] = $password;
        }
        
        if (updateUser($conn, $user_id, $data)) {
            logAction($conn, $_SESSION['user_id'], 'Edit User', "Updated user: {$form_data['username']}");
            $_SESSION['success'] = 'User updated successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to update user. Please try again.';
        }
    }
}

// Include header
include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* ============================================
       USER EDIT - MODERN DESIGN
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
        background: #03132397;
    }

    .form-section-divider {
        border-top: 1px solid #f1f5f9;
        margin: 8px 0 16px;
    }

    .user-id-badge {
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }

    .role-badge-preview {
        display: inline-block;
        padding: 3px 12px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    .role-badge-preview.admin {
        background: #fee2e2;
        color: #b91c1c;
    }
    .role-badge-preview.staff {
        background: #dbeafe;
        color: #1e40af;
    }

    .password-requirements {
        background: #f8fafc;
        border-radius: 8px;
        padding: 10px 14px;
        margin-top: 6px;
        font-size: 12px;
        border: 1px solid #e9ecef;
    }
    .password-requirements .req-item {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 2px 0;
        color: #94a3b8;
        transition: color 0.3s ease;
    }
    .password-requirements .req-item.met {
        color: #22c55e;
    }
    .password-requirements .req-item i {
        font-size: 14px;
    }
    .form-text span{
        margin: 2px 0px;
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
                <h1 class="page-title" style="margin-bottom:2px; font-size:24px;">Edit User</h1>
                <p class="text-muted" style="margin:0; font-size:14px;">
                    <i class="bi bi-person-gear me-1"></i> Update user account
                    <span class="user-id-badge ms-2">ID: #<?php echo $user['user_id']; ?></span>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Users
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
                <i class="bi bi-person-gear"></i> Edit User: <?php echo htmlspecialchars($user['username']); ?>
            </div>
            <div class="form-card-body">
                <form method="POST" id="userForm" novalidate>
                    <div class="row g-3">
                        <!-- Basic Information -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Username <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" name="username" class="form-control" 
                                       id="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" 
                                       placeholder="e.g., john_doe"
                                       pattern="[a-zA-Z0-9_]{3,20}"
                                       required>
                            </div>
                            <div class="form-text">3-20 characters, letters, numbers, underscores only</div>
                            <?php if (isset($errors['username'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['username']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">
                                Full Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-person-badge"></i>
                                </span>
                                <input type="text" name="full_name" class="form-control" 
                                       id="fullName"
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                       placeholder="e.g., John Doe"
                                       required>
                            </div>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['full_name']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                Email <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" name="email" class="form-control" 
                                       id="email"
                                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       placeholder="e.g., john@example.com"
                                       required>
                            </div>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['email']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-telephone"></i>
                                </span>
                                <input type="tel" name="phone" class="form-control" 
                                       id="phone"
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       placeholder="e.g., 09123456789">
                            </div>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['phone']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Password Section (Optional - only if changing password) -->
                        <div class="col-12">
                            <div class="alert alert-info" style="border-radius:8px; font-size:13px; background:#eff6ff; border-color:#bfdbfe; color:#1e40af;">
                                <i class="bi bi-info-circle me-1"></i>
                                Leave password fields blank to keep the current password.
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" name="password" class="form-control" 
                                       id="password"
                                       placeholder="Enter new password (optional)">
                            </div>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['password']; ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Password Requirements -->
                            <div class="password-requirements" id="passwordRequirements" style="display:none;">
                                <div class="req-item" id="reqLength">
                                    <i class="bi bi-circle"></i> At least 6 characters
                                </div>
                                <div class="req-item" id="reqUppercase">
                                    <i class="bi bi-circle"></i> At least one uppercase letter
                                </div>
                                <div class="req-item" id="reqLowercase">
                                    <i class="bi bi-circle"></i> At least one lowercase letter
                                </div>
                                <div class="req-item" id="reqNumber">
                                    <i class="bi bi-circle"></i> At least one number
                                </div>
                                <div class="req-item" id="reqSpecial">
                                    <i class="bi bi-circle"></i> At least one special character
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background:#f8fafc; font-size:13px;">
                                    <i class="bi bi-shield-lock"></i>
                                </span>
                                <input type="password" name="confirm_password" class="form-control" 
                                       id="confirmPassword"
                                       placeholder="Re-enter new password">
                            </div>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['confirm_password']; ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text" id="passwordMatchHint">
                                <i class="bi bi-check-circle" style="color:#22c55e;"></i> Passwords must match
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-section-divider"></div>
                        </div>

                        <!-- Role & Status -->
                        <div class="col-md-6">
                            <label class="form-label">
                                Role <span class="text-danger">*</span>
                            </label>
                            <select name="role" class="form-select" id="role" required>
                                <option value="staff" <?php echo ($user['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                                <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            </select>
                            <div class="form-text">
                                <span class="role-badge-preview staff">Staff</span> - Limited access to POS and sales
                                <br>
                                <span class="role-badge-preview admin">Admin</span> - Full system access
                            </div>
                            <?php if (isset($errors['role'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['role']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input type="checkbox" name="is_active" class="form-check-input" 
                                       id="isActive"
                                       value="1" <?php echo ($user['is_active'] == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-medium" for="isActive">
                                    <span id="statusLabel"><?php echo ($user['is_active'] == 1) ? 'Active' : 'Inactive'; ?></span>
                                </label>
                            </div>
                            <div class="form-text">
                                <?php if ($user_id == $_SESSION['user_id']): ?>
                                    <i class="bi bi-exclamation-triangle text-warning"></i> 
                                    You cannot deactivate your own account
                                <?php endif; ?>
                            </div>
                            <?php if (isset($errors['is_active'])): ?>
                                <div class="invalid-feedback d-block">
                                    <i class="bi bi-exclamation-circle"></i> <?php echo $errors['is_active']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Submit -->
                        <div class="col-12">
                            <div class="form-section-divider"></div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="bi bi-save me-1"></i> Update User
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

// 1. Username Validation
document.getElementById('username').addEventListener('input', function() {
    const value = this.value;
    const feedback = this.parentElement.parentElement.querySelector('.invalid-feedback');
    const formText = this.parentElement.parentElement.querySelector('.form-text');
    
    if (value.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        if (formText) formText.style.color = '#94a3b8';
        return;
    }
    
    if (/^[a-zA-Z0-9_]{3,20}$/.test(value)) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
        if (feedback) feedback.style.display = 'none';
        if (formText) formText.style.color = '#22c55e';
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
        if (formText) formText.style.color = '#dc2626';
    }
});

// 2. Email Validation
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

// 3. Phone Validation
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

// 4. Password Validation (only when user starts typing)
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const requirements = document.getElementById('passwordRequirements');
    
    if (password.length === 0) {
        requirements.style.display = 'none';
        this.classList.remove('is-valid', 'is-invalid');
        return;
    }
    
    requirements.style.display = 'block';
    
    // Requirements
    const reqLength = document.getElementById('reqLength');
    const reqUppercase = document.getElementById('reqUppercase');
    const reqLowercase = document.getElementById('reqLowercase');
    const reqNumber = document.getElementById('reqNumber');
    const reqSpecial = document.getElementById('reqSpecial');
    
    // Check each requirement
    const hasLength = password.length >= 6;
    const hasUppercase = /[A-Z]/.test(password);
    const hasLowercase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[^a-zA-Z0-9]/.test(password);
    
    // Update UI
    updateRequirement(reqLength, hasLength, 'At least 6 characters');
    updateRequirement(reqUppercase, hasUppercase, 'At least one uppercase letter');
    updateRequirement(reqLowercase, hasLowercase, 'At least one lowercase letter');
    updateRequirement(reqNumber, hasNumber, 'At least one number');
    updateRequirement(reqSpecial, hasSpecial, 'At least one special character');
    
    // Update password field validation
    if (hasLength && hasUppercase && hasLowercase && hasNumber && hasSpecial) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
    
    // Check password match
    checkPasswordMatch();
});

function updateRequirement(element, isMet, text) {
    if (isMet) {
        element.classList.add('met');
        element.innerHTML = `<i class="bi bi-check-circle-fill"></i> ${text}`;
    } else {
        element.classList.remove('met');
        element.innerHTML = `<i class="bi bi-circle"></i> ${text}`;
    }
}

// 5. Confirm Password Validation
document.getElementById('confirmPassword').addEventListener('input', function() {
    checkPasswordMatch();
});

function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirmPassword').value;
    const hint = document.getElementById('passwordMatchHint');
    
    if (password.length === 0 || confirm.length === 0) {
        document.getElementById('confirmPassword').classList.remove('is-valid', 'is-invalid');
        hint.innerHTML = `<i class="bi bi-check-circle" style="color:#22c55e;"></i> Passwords must match`;
        hint.style.color = '#94a3b8';
        return;
    }
    
    if (password === confirm) {
        document.getElementById('confirmPassword').classList.remove('is-invalid');
        document.getElementById('confirmPassword').classList.add('is-valid');
        hint.innerHTML = `<i class="bi bi-check-circle-fill" style="color:#22c55e;"></i> Passwords match ✓`;
        hint.style.color = '#22c55e';
    } else {
        document.getElementById('confirmPassword').classList.remove('is-valid');
        document.getElementById('confirmPassword').classList.add('is-invalid');
        hint.innerHTML = `<i class="bi bi-exclamation-circle" style="color:#dc2626;"></i> Passwords do not match`;
        hint.style.color = '#dc2626';
    }
}

// 6. Status Toggle Label
document.getElementById('isActive').addEventListener('change', function() {
    const label = document.getElementById('statusLabel');
    if (this.checked) {
        label.textContent = 'Active';
        label.style.color = '#22c55e';
    } else {
        label.textContent = 'Inactive';
        label.style.color = '#dc2626';
    }
});

// 7. Form Submit Validation
document.getElementById('userForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username');
    const fullName = document.getElementById('fullName');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirmPassword');
    
    let hasError = false;
    
    // Check required fields
    if (!username.value.trim()) {
        username.classList.add('is-invalid');
        hasError = true;
    }
    if (!fullName.value.trim()) {
        fullName.classList.add('is-invalid');
        hasError = true;
    }
    if (!email.value.trim()) {
        email.classList.add('is-invalid');
        hasError = true;
    }
    
    // Check password if it's being changed
    if (password.value && !confirmPassword.value) {
        confirmPassword.classList.add('is-invalid');
        hasError = true;
    }
    if (password.value && password.value !== confirmPassword.value) {
        confirmPassword.classList.add('is-invalid');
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

// Initialize status label
document.addEventListener('DOMContentLoaded', function() {
    const statusLabel = document.getElementById('statusLabel');
    const isActive = document.getElementById('isActive');
    if (isActive.checked) {
        statusLabel.textContent = 'Active';
        statusLabel.style.color = '#22c55e';
    } else {
        statusLabel.textContent = 'Inactive';
        statusLabel.style.color = '#dc2626';
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>