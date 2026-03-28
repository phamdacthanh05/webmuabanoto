<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

// Lấy thông tin user hiện tại
$stmt = $conn->prepare("SELECT username, email, fullname, phone FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ!";
    } else {
        // Kiểm tra email đã tồn tại chưa (trừ user hiện tại)
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->execute([$email, $_SESSION['user_id']]);
        if ($check_email->rowCount() > 0) {
            $error = "Email đã được sử dụng bởi tài khoản khác!";
        } else {
            // Nếu có thay đổi mật khẩu
            if (!empty($new_password)) {
                // Xác thực mật khẩu cũ
                $check_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $check_pass->execute([$_SESSION['user_id']]);
                $current_hash = $check_pass->fetchColumn();
                
                if (!password_verify($current_password, $current_hash)) {
                    $error = "Mật khẩu hiện tại không đúng!";
                } elseif (strlen($new_password) < 6) {
                    $error = "Mật khẩu mới phải có ít nhất 6 ký tự!";
                } elseif ($new_password != $confirm_password) {
                    $error = "Xác nhận mật khẩu mới không khớp!";
                } else {
                    // Cập nhật cả thông tin và mật khẩu
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET fullname = ?, phone = ?, email = ?, password = ? WHERE id = ?");
                    if ($update->execute([$fullname, $phone, $email, $new_hash, $_SESSION['user_id']])) {
                        $success = "Cập nhật thông tin thành công!";
                        // Cập nhật lại session email nếu cần
                        $_SESSION['email'] = $email;
                        // Refresh thông tin user
                        $user['fullname'] = $fullname;
                        $user['phone'] = $phone;
                        $user['email'] = $email;
                    } else {
                        $error = "Có lỗi xảy ra, vui lòng thử lại!";
                    }
                }
            } else {
                // Chỉ cập nhật thông tin, không đổi mật khẩu
                $update = $conn->prepare("UPDATE users SET fullname = ?, phone = ?, email = ? WHERE id = ?");
                if ($update->execute([$fullname, $phone, $email, $_SESSION['user_id']])) {
                    $success = "Cập nhật thông tin thành công!";
                    // Refresh thông tin user
                    $user['fullname'] = $fullname;
                    $user['phone'] = $phone;
                    $user['email'] = $email;
                } else {
                    $error = "Có lỗi xảy ra, vui lòng thử lại!";
                }
            }
        }
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<style>
.profile-edit-container {
    max-width: 800px;
    margin: 0 auto;
}
.profile-card {
    border: none;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    overflow: hidden;
}
.profile-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px;
    text-align: center;
    color: white;
}
.profile-header i {
    font-size: 60px;
    margin-bottom: 15px;
}
.profile-body {
    padding: 30px;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    font-weight: 600;
    color: #555;
    margin-bottom: 8px;
    display: block;
}
.form-group label i {
    margin-right: 8px;
    color: #667eea;
}
.form-control {
    border: 2px solid #e1e8ed;
    border-radius: 10px;
    padding: 10px 15px;
    transition: all 0.3s;
}
.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
.info-text {
    font-size: 12px;
    color: #888;
    margin-top: 5px;
}
.btn-save {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    transition: transform 0.2s;
}
.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}
.divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 25px 0;
}
.divider::before,
.divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #e1e8ed;
}
.divider span {
    padding: 0 15px;
    color: #888;
    font-size: 14px;
}
</style>

<div class="container mt-5">
    <div class="profile-edit-container">
        <div class="profile-card">
            <div class="profile-header">
                <i class="fas fa-user-edit"></i>
                <h2>Chỉnh sửa thông tin</h2>
                <p>Cập nhật thông tin cá nhân của bạn</p>
            </div>
            
            <div class="profile-body">
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="editProfileForm">
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Tên đăng nhập</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Tên đăng nhập không thể thay đổi
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Họ và tên</label>
                        <input type="text" class="form-control" name="fullname" 
                               value="<?php echo htmlspecialchars($user['fullname']); ?>" 
                               placeholder="Nhập họ và tên đầy đủ">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Số điện thoại</label>
                        <input type="tel" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone']); ?>" 
                               placeholder="0123 456 789">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                               required>
                    </div>
                    
                    <div class="divider">
                        <span>Đổi mật khẩu (không bắt buộc)</span>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> Mật khẩu hiện tại</label>
                        <input type="password" class="form-control" name="current_password" 
                               id="current_password" placeholder="Nhập mật khẩu hiện tại nếu muốn đổi mật khẩu">
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Chỉ cần nhập nếu bạn muốn thay đổi mật khẩu
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> Mật khẩu mới</label>
                                <input type="password" class="form-control" name="new_password" 
                                       id="new_password" placeholder="Nhập mật khẩu mới">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-check-circle"></i> Xác nhận mật khẩu</label>
                                <input type="password" class="form-control" name="confirm_password" 
                                       id="confirm_password" placeholder="Nhập lại mật khẩu mới">
                            </div>
                        </div>
                    </div>
                    
                    <div id="passwordStrength" class="mb-3" style="display: none;">
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar" id="strengthBar" style="width: 0%"></div>
                        </div>
                        <small id="strengthText" class="text-muted"></small>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Quay lại
                        </a>
                        <button type="submit" class="btn btn-save text-white" id="submitBtn">
                            <i class="fas fa-save"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Hàm cập nhật avatar trên navbar
function updateNavbarAvatar(avatarUrl) {
    if(typeof window.updateNavbarAvatar === 'function') {
        window.updateNavbarAvatar(avatarUrl, true);
    } else {
        setTimeout(() => location.reload(), 500);
    }
}

// Trong hàm uploadAvatar
if (data.success) {
    uploadStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> ' + data.message + '</span>';
    Swal.fire('Thành công', data.message, 'success');
    
    // Cập nhật avatar trên navbar
    if(data.avatar_url) {
        updateNavbarAvatar(data.avatar_url);
    }
    
    // Cập nhật avatar preview
    avatarPreview.src = data.avatar_url + '?t=' + Date.now();
}
// Kiểm tra độ mạnh mật khẩu
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthDiv = document.getElementById('passwordStrength');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    if(password.length > 0) {
        strengthDiv.style.display = 'block';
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
                color = '#dc3545';
                break;
            case 2:
                message = 'Yếu';
                color = '#ffc107';
                break;
            case 3:
                message = 'Trung bình';
                color = '#17a2b8';
                break;
            case 4:
                message = 'Mạnh';
                color = '#28a745';
                break;
            case 5:
                message = 'Rất mạnh';
                color = '#28a745';
                break;
        }
        
        strengthBar.style.width = (strength * 20) + '%';
        strengthBar.style.backgroundColor = color;
        strengthText.innerHTML = 'Độ mạnh: ' + message;
        strengthText.style.color = color;
    } else {
        strengthDiv.style.display = 'none';
    }
});

// Kiểm tra xác nhận mật khẩu
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = this.value;
    
    if(confirmPass.length > 0) {
        if(newPass === confirmPass) {
            this.style.borderColor = '#28a745';
        } else {
            this.style.borderColor = '#dc3545';
        }
    } else {
        this.style.borderColor = '#e1e8ed';
    }
});

// Validate form trước khi submit
document.getElementById('editProfileForm').addEventListener('submit', function(e) {
    const currentPass = document.getElementById('current_password').value;
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    
    // Nếu có nhập mật khẩu mới nhưng không nhập mật khẩu hiện tại
    if(newPass && !currentPass) {
        e.preventDefault();
        alert('Vui lòng nhập mật khẩu hiện tại để xác nhận!');
        return false;
    }
    
    // Nếu có nhập mật khẩu hiện tại nhưng không nhập mật khẩu mới
    if(currentPass && !newPass) {
        e.preventDefault();
        alert('Vui lòng nhập mật khẩu mới!');
        return false;
    }
    
    // Kiểm tra mật khẩu mới và xác nhận
    if(newPass && newPass !== confirmPass) {
        e.preventDefault();
        alert('Mật khẩu mới và xác nhận mật khẩu không khớp!');
        return false;
    }
    
    // Kiểm tra độ dài mật khẩu mới
    if(newPass && newPass.length < 6) {
        e.preventDefault();
        alert('Mật khẩu mới phải có ít nhất 6 ký tự!');
        return false;
    }
    
    // Hiệu ứng loading
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang lưu...';
    btn.disabled = true;
    
    return true;
});
</script>

<?php require_once '../includes/footer.php'; ?>