<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

// Lấy thông tin user
$stmt = $conn->prepare("SELECT username, email, fullname, phone, avatar, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Xử lý xóa bài đăng
if(isset($_GET['delete_my_car'])) {
    $id = $_GET['delete_my_car'];
    $stmt = $conn->prepare("DELETE FROM community_cars WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$id, $_SESSION['user_id']]);
    header("Location: dashboard.php?msg=deleted");
    exit();
}

// Lấy danh sách xe đã đăng của user
$stmt = $conn->prepare("SELECT * FROM community_cars WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$my_cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý thông báo
$message = '';
if(isset($_GET['msg'])) {
    if($_GET['msg'] == 'deleted') $message = 'Đã xóa bài đăng thành công!';
    if($_GET['msg'] == 'avatar_updated') $message = 'Cập nhật ảnh đại diện thành công!';
}

// Xác định đường dẫn avatar
$avatar_path = '../uploads/avatars/';
if(!empty($user['avatar']) && file_exists($avatar_path . $user['avatar'])) {
    $avatar_url = $avatar_path . $user['avatar'];
} else {
    $avatar_url = 'https://ui-avatars.com/api/?background=667eea&color=fff&size=128&name=' . urlencode($user['username']);
}

// Thống kê
$total_posts = count($my_cars);
$pending_posts = 0;
$approved_posts = 0;
foreach($my_cars as $car) {
    if($car['status'] == 'pending') $pending_posts++;
    if($car['status'] == 'approved') $approved_posts++;
}
?>

<?php require_once '../includes/header.php'; ?>

<style>
.profile-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px;
    border-radius: 15px;
    color: white;
    margin-bottom: 30px;
}
.avatar-section {
    text-align: center;
    position: relative;
}
.avatar-preview {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid white;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: transform 0.3s;
}
.avatar-preview:hover {
    transform: scale(1.05);
}
.avatar-overlay {
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    cursor: pointer;
    opacity: 0;
    transition: opacity 0.3s;
    white-space: nowrap;
}
.avatar-section:hover .avatar-overlay {
    opacity: 1;
}
.stats-card {
    background: white;
    border-radius: 10px;
    padding: 15px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.3s;
}
.stats-card:hover {
    transform: translateY(-5px);
}
.stats-number {
    font-size: 28px;
    font-weight: bold;
    color: #667eea;
}
.stats-label {
    color: #666;
    font-size: 14px;
}
.info-item {
    padding: 12px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
}
.info-item:last-child {
    border-bottom: none;
}
.info-label {
    font-weight: 600;
    color: #555;
}
.info-value {
    color: #333;
}
.upload-progress {
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    width: 0;
    transition: width 0.3s;
    border-radius: 2px;
}
</style>

<div class="container mt-4">
    <?php if($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Cột trái - Thông tin cá nhân -->
        <div class="col-md-4">
            <div class="profile-header text-center">
                <div class="avatar-section">
                    <img id="avatarPreview" 
                         src="<?php echo $avatar_url; ?>" 
                         alt="Avatar" 
                         class="avatar-preview"
                         onclick="document.getElementById('avatarInput').click()">
                    <div class="avatar-overlay" onclick="document.getElementById('avatarInput').click()">
                        <i class="fas fa-camera"></i> Đổi ảnh
                    </div>
                    <input type="file" 
                           id="avatarInput" 
                           accept="image/jpeg,image/png,image/gif,image/webp" 
                           style="display: none;">
                    <div class="upload-progress mt-2" id="uploadProgress"></div>
                    <div id="uploadStatus" class="small mt-1"></div>
                </div>
                <h4 class="mt-3"><?php echo htmlspecialchars($user['username']); ?></h4>
                <p class="mb-0">Thành viên từ: <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></p>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user"></i> Thông tin cá nhân</h5>
                </div>
                <div class="card-body p-0">
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-user-circle"></i> Họ tên:</span>
                        <span class="info-value"><?php echo !empty($user['fullname']) ? htmlspecialchars($user['fullname']) : '<em class="text-muted">Chưa cập nhật</em>'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-envelope"></i> Email:</span>
                        <span class="info-value"><?php echo $user['email']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-phone"></i> Số điện thoại:</span>
                        <span class="info-value"><?php echo !empty($user['phone']) ? $user['phone'] : '<em class="text-muted">Chưa cập nhật</em>'; ?></span>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="edit_profile.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-edit"></i> Chỉnh sửa thông tin
                    </a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line"></i> Thống kê</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stats-card">
                                <div class="stats-number"><?php echo $total_posts; ?></div>
                                <div class="stats-label">Tổng bài</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stats-card">
                                <div class="stats-number text-warning"><?php echo $pending_posts; ?></div>
                                <div class="stats-label">Chờ duyệt</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stats-card">
                                <div class="stats-number text-success"><?php echo $approved_posts; ?></div>
                                <div class="stats-label">Đã duyệt</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Cột phải - Bài đăng -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> Bài đăng của tôi
                        <a href="sell_car.php" class="btn btn-sm btn-success float-end">
                            <i class="fas fa-plus"></i> Đăng bán xe
                        </a>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if(empty($my_cars)): ?>
                        <div class="alert alert-info text-center py-5">
                            <i class="fas fa-car fa-3x mb-3"></i>
                            <p>Bạn chưa có bài đăng nào.</p>
                            <a href="sell_car.php" class="btn btn-primary">Đăng bán ngay</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tiêu đề</th>
                                        <th>Hãng xe</th>
                                        <th>Giá</th>
                                        <th>Trạng thái</th>
                                        <th>Ngày đăng</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($my_cars as $car): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($car['title']); ?></strong></td>
                                        <td><?php echo $car['brand']; ?></td>
                                        <td class="text-danger"><?php echo number_format($car['price']); ?> VND</td>
                                        <td>
                                            <?php if($car['status'] == 'pending'): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="fas fa-clock"></i> Chờ duyệt
                                                </span>
                                            <?php elseif($car['status'] == 'approved'): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle"></i> Đã duyệt
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-check-double"></i> Đã bán
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?php echo date('d/m/Y', strtotime($car['created_at'])); ?></small></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewDetail(<?php echo $car['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if($car['status'] == 'pending'): ?>
                                                <a href="?delete_my_car=<?php echo $car['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Xóa bài đăng này?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const avatarInput = document.getElementById('avatarInput');
const avatarPreview = document.getElementById('avatarPreview');
const uploadProgress = document.getElementById('uploadProgress');
const uploadStatus = document.getElementById('uploadStatus');

// Xem chi tiết bài đăng
function viewDetail(id) {
    window.location.href = '../car_detail.php?id=' + id;
}

// Xử lý upload ảnh
avatarInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    // Kiểm tra loại file
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        Swal.fire('Lỗi', 'Chỉ chấp nhận file JPG, PNG, GIF, WEBP!', 'error');
        avatarInput.value = '';
        return;
    }
    
    // Kiểm tra kích thước (tối đa 2MB)
    if (file.size > 2 * 1024 * 1024) {
        Swal.fire('Lỗi', 'Kích thước file tối đa 2MB!', 'error');
        avatarInput.value = '';
        return;
    }
    
    // Hiển thị preview
    const reader = new FileReader();
    reader.onload = function(e) {
        avatarPreview.src = e.target.result;
    };
    reader.readAsDataURL(file);
    
    // Upload ảnh
    uploadAvatar(file);
});

// Upload avatar qua AJAX
function uploadAvatar(file) {
    const formData = new FormData();
    formData.append('avatar', file);
    
    uploadProgress.style.width = '50%';
    uploadStatus.innerHTML = '<span class="text-primary"><i class="fas fa-spinner fa-spin"></i> Đang tải lên...</span>';
    
    fetch('../upload_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        uploadProgress.style.width = '100%';
        
        if (data.success) {
            uploadStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> ' + data.message + '</span>';
            Swal.fire('Thành công', data.message, 'success');
            
            // Cập nhật lại avatar trong menu
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            uploadStatus.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> ' + data.message + '</span>';
            Swal.fire('Lỗi', data.message, 'error');
            uploadProgress.style.width = '0';
        }
    })
    .catch(error => {
        uploadStatus.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Lỗi kết nối!</span>';
        Swal.fire('Lỗi', 'Có lỗi xảy ra, vui lòng thử lại!', 'error');
        uploadProgress.style.width = '0';
    })
    .finally(() => {
        setTimeout(() => {
            uploadStatus.innerHTML = '';
            setTimeout(() => {
                uploadProgress.style.width = '0';
            }, 1000);
        }, 3000);
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>