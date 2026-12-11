<?php
// login.php

require_once 'config/database.php';
require_once 'includes/functions.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: staff/dashboard.php');
    }
    exit();
}

$error = '';
$username_value = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $username_value = $username;
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Login success
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Update last login
                    $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                    $update->execute([$user['user_id']]);
                    
                    // Log login action
                    logAction($conn, $user['user_id'], 'Login', 'User logged in');
                    
                    // Redirect based on role
                    if ($user['role'] == 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: staff/dashboard.php');
                    }
                    exit();
                } else {
                    $error = 'Invalid password';
                }
            } else {
                $error = 'Username not found';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Clear logout message if it exists (will be shown once)
$logout_message = isset($_SESSION['logout_success']) ? $_SESSION['logout_success'] : '';
unset($_SESSION['logout_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Store - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            margin: 0;
        }
        .login-wrapper {
            width: 100%;
            padding: 20px;
        }
        .login-card {
            max-width: 420px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #2d3436 0%, #1a1a2e 100%);
            padding: 35px 30px;
            text-align: center;
            position: relative;
        }
        .login-header .store-icon {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 32px;
            color: #fff;
        }
        .login-header h2 {
            color: #fff;
            font-weight: 700;
            font-size: 24px;
            margin: 0;
            letter-spacing: 1px;
        }
        .login-header p {
            color: rgba(255,255,255,0.7);
            margin: 5px 0 0;
            font-size: 14px;
            font-weight: 300;
        }
        .login-body {
            padding: 35px 30px 30px;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #2d3436;
            margin-bottom: 6px;
        }
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #6c757d;
        }
        .form-control-with-icon {
            border-radius: 0 10px 10px 0;
            border-left: none;
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 13px;
            font-weight: 600;
            font-size: 16px;
            border-radius: 10px;
            color: #fff;
            transition: all 0.3s ease;
            width: 100%;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-login i {
            margin-right: 8px;
        }
        .login-footer {
            padding: 0 30px 30px;
            text-align: center;
        }
        .login-footer .divider {
            border-top: 2px solid #f1f2f6;
            margin: 0 0 20px;
            position: relative;
        }
        .login-footer .divider span {
            background: #fff;
            padding: 0 15px;
            position: relative;
            top: -11px;
            color: #95a5a6;
            font-size: 13px;
        }
        .badge-demo {
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 20px;
            margin: 3px;
        }
        .badge-demo.bg-admin {
            background: #667eea;
            color: #fff;
        }
        .badge-demo.bg-staff {
            background: #a29bfe;
            color: #fff;
        }
        .alert-custom {
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            border-left: 4px solid #e74c3c;
        }
        .input-group {
            margin-bottom: 20px;
        }
        /* Logout success alert */
        .alert-logout {
            background: #d1fae5;
            border: 1px solid #86efac;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 14px;
            color: #065f46;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .alert-logout i {
            font-size: 18px;
            color: #059669;
            flex-shrink: 0;
        }
        .alert-logout .btn-close {
            margin-left: auto;
            padding: 4px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <div class="store-icon">
                    <i class="bi bi-shop"></i>
                </div>
                <h2>Family Store</h2>
                <p>Point of Sale and Inventory Management System</p>
            </div>
            
            <!-- Body -->
            <div class="login-body">
                <!-- Logout Success Message -->
                <?php if ($logout_message): ?>
                    <div class="alert-logout" id="logoutAlert">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?php echo htmlspecialchars($logout_message); ?></span>
                        <button type="button" class="btn-close" onclick="closeLogoutAlert()"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-custom">
                        <i class="bi bi-exclamation-circle-fill me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" name="username" class="form-control form-control-with-icon" 
                               placeholder="Username" value="<?php echo htmlspecialchars($username_value); ?>" required autofocus>
                    </div>
                    
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" name="password" class="form-control form-control-with-icon" 
                               placeholder="Password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Sign In
                    </button>
                </form>
            </div>
            
            <!-- Footer -->
            <div class="login-footer">
                <div class="divider">
                   <hr>
                </div>
                
                <p class="mt-3 text-muted" style="font-size: 12px;">
                    <i class="bi bi-shield-check me-1"></i> Secure Login System
                </p>
            </div>
        </div>
    </div>

    <script>
        function closeLogoutAlert() {
            const alert = document.getElementById('logoutAlert');
            if (alert) {
                alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 300);
            }
        }

        // Auto-hide logout message after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alert = document.getElementById('logoutAlert');
            if (alert) {
                setTimeout(function() {
                    closeLogoutAlert();
                }, 5000);
            }
        });
    </script>
</body>
</html>