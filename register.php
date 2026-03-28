<?php
session_start();
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    
    // Validate dữ liệu
    if(empty($username) || empty($email) || empty($password)) {
        $error = "Vui lòng điền đầy đủ thông tin bắt buộc!";
    } elseif(strlen($username) < 3) {
        $error = "Tên đăng nhập phải có ít nhất 3 ký tự!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ!";
    } elseif(strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự!";
    } elseif($password != $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp!";
    } else {
        // Kiểm tra username/email đã tồn tại
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        
        if ($check->rowCount() > 0) {
            $error = "Tên đăng nhập hoặc email đã tồn tại!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, email, password, fullname, phone, role) 
                    VALUES (?, ?, ?, ?, ?, 'user')";
            $stmt = $conn->prepare($sql);
            
            if ($stmt->execute([$username, $email, $hashed_password, $fullname, $phone])) {
                $success = "Đăng ký thành công! Vui lòng đăng nhập.";
                // Clear form
                $_POST = [];
            } else {
                $error = "Có lỗi xảy ra, vui lòng thử lại!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - OTO STORE</title>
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
            padding: 40px 0;
        }
        
        .register-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }
        
        .register-card {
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
        
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }
        
        .register-header i {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .register-header h2 {
            margin: 0;
            font-weight: 600;
        }
        
        .register-header p {
            margin: 5px 0 0;
            opacity: 0.9;
        }
        
        .register-body {
            padding: 40px 30px;
        }
        
        .input-group-custom {
            margin-bottom: 20px;
            position: relative;
        }
        
        .input-group-custom label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        
        .input-group-custom label .required {
            color: #dc2626;
            margin-left: 3px;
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
            z-index: 1;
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
        
        .input-group-custom input.error {
            border-color: #dc2626;
        }
        
        .password-strength {
            margin-top: 8px;
            font-size: 12px;
        }
        
        .strength-bar {
            height: 4px;
            background: #e1e8ed;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .strength-bar-fill {
            height: 100%;
            width: 0;
            transition: width 0.3s;
        }
        
        .btn-register {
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
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-register:active {
            transform: translateY(0);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e1e8ed;
        }
        
        .login-link p {
            color: #666;
            margin-bottom: 10px;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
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
        
        .info-text {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }
        
        .info-text i {
            margin-right: 5px;
        }
        
        @media (max-width: 480px) {
            .register-container {
                padding: 10px;
            }
            .register-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <i class="fas fa-user-plus"></i>
                <h2>OTO STORE</h2>
                <p>Tạo tài khoản mới</p>
            </div>
            
            <div class="register-body">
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
                
                <form method="POST" action="" id="registerForm">
                    <div class="input-group-custom">
                        <label><i class="fas fa-user"></i> Tên đăng nhập <span class="required">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" 
                                   name="username" 
                                   id="username"
                                   placeholder="Nhập tên đăng nhập (tối thiểu 3 ký tự)"
                                   required 
                                   autofocus
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                        <div class="info-text" id="usernameHint">
                            <i class="fas fa-info-circle"></i> Chỉ chứa chữ cái, số và dấu gạch dưới
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" 
                                   name="email" 
                                   id="email"
                                   placeholder="example@email.com"
                                   required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-user-circle"></i> Họ và tên</label>
                        <div class="input-icon">
                            <i class="fas fa-user-circle"></i>
                            <input type="text" 
                                   name="fullname" 
                                   placeholder="Nhập họ và tên đầy đủ"
                                   value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-phone"></i> Số điện thoại</label>
                        <div class="input-icon">
                            <i class="fas fa-phone"></i>
                            <input type="tel" 
                                   name="phone" 
                                   placeholder="0123 456 789"
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-lock"></i> Mật khẩu <span class="required">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-key"></i>
                            <input type="password" 
                                   name="password" 
                                   id="password"
                                   placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)"
                                   required>
                            <i class="fas fa-eye-slash toggle-password" 
                               style="position: absolute; right: 15px; left: auto; cursor: pointer; top: 50%; transform: translateY(-50%); z-index: 2;"
                               onclick="togglePassword('password')"></i>
                        </div>
                        <div class="password-strength">
                            <span id="strengthText">Độ mạnh mật khẩu: </span>
                            <div class="strength-bar">
                                <div class="strength-bar-fill" id="strengthBar"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="input-group-custom">
                        <label><i class="fas fa-check-circle"></i> Xác nhận mật khẩu <span class="required">*</span></label>
                        <div class="input-icon">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" 
                                   name="confirm_password" 
                                   id="confirm_password"
                                   placeholder="Nhập lại mật khẩu"
                                   required>
                            <i class="fas fa-eye-slash toggle-password" 
                               style="position: absolute; right: 15px; left: auto; cursor: pointer; top: 50%; transform: translateY(-50%); z-index: 2;"
                               onclick="togglePassword('confirm_password')"></i>
                        </div>
                        <div class="info-text" id="confirmHint"></div>
                    </div>
                    
                    <button type="submit" class="btn-register" id="registerBtn">
                        <i class="fas fa-user-plus"></i> Đăng ký
                    </button>
                </form>
                
                <div class="login-link">
                    <p>Đã có tài khoản?</p>
                    <a href="login.php">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập ngay
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Hiệu ứng loading khi submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            var btn = document.getElementById('registerBtn');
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
        function togglePassword(fieldId) {
            var passwordInput = document.getElementById(fieldId);
            var toggleIcon = passwordInput.parentElement.querySelector('.toggle-password');
            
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
        
        // Kiểm tra độ mạnh mật khẩu
        function checkPasswordStrength(password) {
            let strength = 0;
            let message = '';
            let color = '';
            
            if(password.length >= 6) strength++;
            if(password.length >= 8) strength++;
            if(/[A-Z]/.test(password)) strength++;
            if(/[0-9]/.test(password)) strength++;
            if(/[^A-Za-z0-9]/.test(password)) strength++;
            
            switch(strength) {
                case 0:
                case 1:
                    message = 'Rất yếu';
                    color = '#dc2626';
                    break;
                case 2:
                    message = 'Yếu';
                    color = '#f59e0b';
                    break;
                case 3:
                    message = 'Trung bình';
                    color = '#eab308';
                    break;
                case 4:
                    message = 'Mạnh';
                    color = '#10b981';
                    break;
                case 5:
                    message = 'Rất mạnh';
                    color = '#059669';
                    break;
                default:
                    message = '';
            }
            
            document.getElementById('strengthText').innerHTML = 'Độ mạnh mật khẩu: ' + message;
            document.getElementById('strengthBar').style.width = (strength * 20) + '%';
            document.getElementById('strengthBar').style.backgroundColor = color;
        }
        
        // Kiểm tra xác nhận mật khẩu
        function checkConfirmPassword() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const hint = document.getElementById('confirmHint');
            
            if(confirm.length > 0) {
                if(password === confirm) {
                    hint.innerHTML = '<i class="fas fa-check-circle text-success"></i> Mật khẩu khớp';
                    hint.style.color = '#10b981';
                    document.getElementById('confirm_password').style.borderColor = '#10b981';
                } else {
                    hint.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Mật khẩu không khớp';
                    hint.style.color = '#dc2626';
                    document.getElementById('confirm_password').style.borderColor = '#dc2626';
                }
            } else {
                hint.innerHTML = '';
                document.getElementById('confirm_password').style.borderColor = '#e1e8ed';
            }
        }
        
        // Kiểm tra username
        function checkUsername() {
            const username = document.getElementById('username').value;
            const hint = document.getElementById('usernameHint');
            const regex = /^[a-zA-Z0-9_]+$/;
            
            if(username.length > 0) {
                if(username.length < 3) {
                    hint.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Tên đăng nhập phải có ít nhất 3 ký tự';
                    hint.style.color = '#dc2626';
                } else if(!regex.test(username)) {
                    hint.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Chỉ chứa chữ cái, số và dấu gạch dưới';
                    hint.style.color = '#dc2626';
                } else {
                    hint.innerHTML = '<i class="fas fa-check-circle text-success"></i> Tên đăng nhập hợp lệ';
                    hint.style.color = '#10b981';
                }
            } else {
                hint.innerHTML = '<i class="fas fa-info-circle"></i> Chỉ chứa chữ cái, số và dấu gạch dưới';
                hint.style.color = '#888';
            }
        }
        
        // Gắn sự kiện
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkConfirmPassword();
        });
        
        document.getElementById('confirm_password').addEventListener('input', checkConfirmPassword);
        document.getElementById('username').addEventListener('input', checkUsername);
        
        // Animation khi load
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.register-card');
            card.style.animation = 'slideUp 0.5s ease';
        });
        
        // Validate form trước khi submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const regex = /^[a-zA-Z0-9_]+$/;
            
            if(username.length < 3) {
                e.preventDefault();
                alert('Tên đăng nhập phải có ít nhất 3 ký tự!');
                return false;
            }
            
            if(!regex.test(username)) {
                e.preventDefault();
                alert('Tên đăng nhập chỉ chứa chữ cái, số và dấu gạch dưới!');
                return false;
            }
            
            if(password.length < 6) {
                e.preventDefault();
                alert('Mật khẩu phải có ít nhất 6 ký tự!');
                return false;
            }
            
            if(password !== confirm) {
                e.preventDefault();
                alert('Mật khẩu xác nhận không khớp!');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>