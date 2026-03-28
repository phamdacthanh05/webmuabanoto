<?php
session_start();

// Xóa session cũ nếu có lỗi
if(isset($_GET['clear_session'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if(empty($username) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!";
    } else {
        try {
            $sql = "SELECT id, username, email, password, role FROM users WHERE username = :username OR email = :email";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':username' => $username,
                ':email' => $username
            ]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_time'] = time();
                    
                    // Ghi nhớ đăng nhập (30 ngày)
                    if($remember) {
                        setcookie('remember_user', $user['id'], time() + (86400 * 30), '/');
                    }
                    
                    session_regenerate_id(true);
                    
                    if ($user['role'] == 'admin') {
                        header("Location: admin/index.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                } else {
                    $error = "Mật khẩu không đúng! Vui lòng kiểm tra lại.";
                }
            } else {
                $error = "Tên đăng nhập hoặc email không tồn tại!";
            }
        } catch(PDOException $e) {
            $error = "Lỗi hệ thống, vui lòng thử lại sau!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - OTO STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }
        
        .login-header i {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .login-header h2 {
            margin: 0;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 5px 0 0;
            opacity: 0.9;
        }
        
        .login-body {
            padding: 40px 30px;
        }
        
        .input-group-custom {
            margin-bottom: 25px;
            position: relative;
        }
        
        .input-group-custom label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        
        .input-group-custom .input-icon {
            position: relative;
        }
        
        .input-group-custom .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 16px;
        }
        
        .input-group-custom input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }
        
        .input-group-custom input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .checkbox-group label {
            display: flex;
            align-items: center;
            cursor: pointer;
            color: #666;
        }
        
        .checkbox-group input {
            margin-right: 8px;
            cursor: pointer;
        }
        
        .checkbox-group a {
            color: #667eea;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .checkbox-group a:hover {
            color: #764ba2;
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e1e8ed;
        }
        
        .register-link p {
            color: #666;
            margin-bottom: 10px;
        }
        
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .register-link a:hover {
            color: #764ba2;
        }
        
        .alert-custom {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .alert-danger-custom {
            background: #fee2e2;
            border-left: 4px solid #dc2626;
            color: #991b1b;
        }
        
        .alert-success-custom {
            background: #d1fae5;
            border-left: 4px solid #10b981;
            color: #065f46;
        }
        
        .demo-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
            color: #666;
        }
        
        .demo-info strong {
            color: #667eea;
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 10px;
            }
            .login-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-car"></i>
                <h2>OTO STORE</h2>
                <p>Đăng nhập để trải nghiệm</p>
            </div>
            
            <div class="login-body">
                <?php if($error): ?>
                    <div class="alert-custom alert-danger-custom">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert-custom alert-success-custom">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="loginForm">
                    <div class="input-group-custom">
                        <label><i class="fas fa-user"></i> Tên đăng nhập / Email</label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="text" 
                                   name="username" 
                                   placeholder="Nhập tên đăng nhập hoặc email"
                                   required 
                                   autofocus
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-lock"></i> Mật khẩu</label>
                        <div class="input-icon">
                            <i class="fas fa-key"></i>
                            <input type="password" 
                                   name="password" 
                                   id="password"
                                   placeholder="Nhập mật khẩu"
                                   required>
                            <i class="fas fa-eye-slash toggle-password" 
                               style="position: absolute; right: 15px; left: auto; cursor: pointer; top: 50%; transform: translateY(-50%);"
                               onclick="togglePassword()"></i>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <label>
                            <input type="checkbox" name="remember"> Ghi nhớ đăng nhập
                        </label>
                        <a href="#" onclick="showForgotPassword()">Quên mật khẩu?</a>
                    </div>
                    
                    <button type="submit" class="btn-login" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập
                    </button>
                </form>
                
                <div class="register-link">
                    <p>Chưa có tài khoản?</p>
                    <a href="register.php">
                        <i class="fas fa-user-plus"></i> Đăng ký ngay
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Hiệu ứng loading khi submit
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            var btn = document.getElementById('loginBtn');
            var originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
            btn.disabled = true;
            
            setTimeout(function() {
                if(btn.disabled) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            }, 5000);
        });
        
        // Toggle hiển thị mật khẩu
        function togglePassword() {
            var passwordInput = document.getElementById('password');
            var toggleIcon = document.querySelector('.toggle-password');
            
            if(passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            }
        }
        
        // Hiển thị popup quên mật khẩu
        function showForgotPassword() {
            Swal.fire({
                title: 'Quên mật khẩu?',
                html: `
                    <div class="text-start">
                        <p>Vui lòng liên hệ với Admin để được hỗ trợ đặt lại mật khẩu:</p>
                        <div class="mt-3 p-3 bg-light rounded">
                            <i class="fas fa-envelope text-primary"></i> <strong>Email:</strong> dacthanh0605@gmail.com<br>
                            <i class="fas fa-phone text-primary"></i> <strong>Hotline:</strong> 0348975461
                        </div>
                        <div class="mt-3 text-muted small">
                            <i class="fas fa-clock"></i> Thời gian hỗ trợ: 8:00 - 17:00 (Thứ 2 - Thứ 7)
                        </div>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Đóng',
                confirmButtonColor: '#667eea'
            });
        }
        
        // Hiệu ứng khi focus vào input
        document.querySelectorAll('.input-icon input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.01)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
        
        // Animation khi load trang
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.login-card');
            card.style.animation = 'slideUp 0.5s ease';
        });
    </script>
</body>
</html>