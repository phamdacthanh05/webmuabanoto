<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h2>🔧 Sửa mật khẩu cho tất cả user</h2>";

try {
    // Lấy tất cả user
    $users = $conn->query("SELECT id, username, password FROM users")->fetchAll();
    
    $fixed_count = 0;
    
    foreach($users as $user) {
        $current_hash = $user['password'];
        
        // Kiểm tra xem hash có đúng định dạng không
        if(strlen($current_hash) < 20 || !preg_match('/^\$2y\$/', $current_hash)) {
            // Nếu hash không đúng định dạng, reset mật khẩu
            $new_hash = password_hash('123456', PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$new_hash, $user['id']]);
            
            echo "🔄 Đã reset mật khẩu cho user: {$user['username']} → 123456<br>";
            $fixed_count++;
        } else {
            echo "✅ Mật khẩu user {$user['username']} đúng định dạng<br>";
        }
    }
    
    echo "<br><strong>📊 Đã sửa $fixed_count tài khoản</strong><br>";
    
    // Set lại mật khẩu admin
    $admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $update_admin = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $update_admin->execute([$admin_hash]);
    echo "✅ Đã cập nhật mật khẩu admin → admin123<br>";
    
} catch(PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage();
}

echo "<br><a href='login.php' class='btn btn-primary'>Đến trang đăng nhập</a>";
?>