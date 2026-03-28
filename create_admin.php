<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Kiểm tra kết nối
if(!$conn) {
    die("Không thể kết nối database");
}

// Mật khẩu admin123 đã được mã hóa
$hashed_password = password_hash('admin123', PASSWORD_DEFAULT);

// Kiểm tra xem đã có admin chưa
$check = $conn->prepare("SELECT id FROM users WHERE username = 'admin'");
$check->execute();

if($check->rowCount() > 0) {
    echo "⚠️ Tài khoản admin đã tồn tại!<br>";
    echo "Bạn có thể đăng nhập với:<br>";
    echo "Username: admin<br>";
    echo "Password: admin123";
} else {
    // Thêm admin mới
    $sql = "INSERT INTO users (username, email, password, fullname, role) 
            VALUES ('admin', 'admin@oto.com', :password, 'Administrator', 'admin')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':password', $hashed_password);
    
    if($stmt->execute()) {
        echo "✅ Tạo tài khoản admin thành công!<br><br>";
        echo "📝 Thông tin đăng nhập:<br>";
        echo "🔑 Username: <strong>admin</strong><br>";
        echo "🔑 Password: <strong>admin123</strong><br><br>";
        echo "👉 <a href='login.php'>Đăng nhập ngay</a>";
    } else {
        echo "❌ Lỗi: Không thể tạo tài khoản admin";
    }
}
?>