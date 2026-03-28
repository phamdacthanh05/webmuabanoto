<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

// Lấy thông tin user
$stmt = $conn->prepare("SELECT username, avatar FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Xử lý xóa bài đăng
if(isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    // Chỉ cho phép xóa bài đang chờ duyệt
    if($status == 'pending') {
        $delete = $conn->prepare("DELETE FROM community_cars WHERE id = ? AND user_id = ? AND status = 'pending'");
        if($delete->execute([$id, $_SESSION['user_id']])) {
            $message = '<div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> Đã xóa bài đăng thành công!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>';
        } else {
            $error = '<div class="alert alert-danger alert-dismissible fade show">
                      <i class="fas fa-exclamation-circle"></i> Không thể xóa bài đăng!
                      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
        }
    } else {
        $error = '<div class="alert alert-warning alert-dismissible fade show">
                  <i class="fas fa-exclamation-triangle"></i> Chỉ có thể xóa bài đang chờ duyệt!
                  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
    }
}

// Lấy danh sách bài đăng của user
$stmt = $conn->prepare("SELECT * FROM community_cars WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$my_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$total_posts = count($my_posts);
$pending_posts = 0;
$approved_posts = 0;
$sold_posts = 0;

foreach($my_posts as $post) {
    if($post['status'] == 'pending') $pending_posts++;
    if($post['status'] == 'approved') $approved_posts++;
    if($post['status'] == 'sold') $sold_posts++;
}

// Xác định avatar
$avatar_path = '../uploads/avatars/';
if(!empty($user['avatar']) && file_exists($avatar_path . $user['avatar'])) {
    $avatar_url = $avatar_path . $user['avatar'];
} else {
    $avatar_url = 'https://ui-avatars.com/api/?background=667eea&color=fff&size=128&name=' . urlencode($user['username']);
}
?>

<?php require_once '../includes/header.php'; ?>

<style>
.posts-container {
    min-height: 100vh;
    background: #f8f9fa;
}
.stats-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.3s;
}
.stats-card:hover {
    transform: translateY(-5px);
}
.stats-number {
    font-size: 32px;
    font-weight: bold;
}
.stats-label {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
}
.post-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: all 0.3s;
    margin-bottom: 20px;
}
.post-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.post-image {
    width: 100%;
    height: 180px;
    object-fit: cover;
}
.post-info {
    padding: 15px;
}
.post-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
}
.post-detail {
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 5px;
}
.post-detail i {
    width: 20px;
    color: #667eea;
}
.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
    display: inline-block;
}
.status-pending {
    background: #fff3cd;
    color: #856404;
}
.status-approved {
    background: #d4edda;
    color: #155724;
}
.status-sold {
    background: #f8d7da;
    color: #721c24;
}
.price {
    font-size: 1.2rem;
    font-weight: bold;
    color: #e74c3c;
}
.action-btns {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}
.btn-sm-custom {
    padding: 5px 12px;
    font-size: 13px;
    border-radius: 8px;
}
.sidebar-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    margin-bottom: 20px;
}
.avatar-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #667eea;
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 15px;
}
.empty-state i {
    font-size: 64px;
    color: #dee2e6;
    margin-bottom: 20px;
}
</style>

<div class="container-fluid posts-container py-4">
    <div class="container">
        <div class="row">
            <!-- Sidebar bên trái -->
            <div class="col-md-4">
                <!-- Profile Card -->
                <div class="sidebar-card text-center">
                    <img src="<?php echo $avatar_url; ?>" alt="Avatar" class="avatar-large mb-3">
                    <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                    <a href="edit_profile.php" class="btn btn-outline-primary btn-sm mt-2">
                        <i class="fas fa-edit"></i> Chỉnh sửa hồ sơ
                    </a>
                </div>
                
                <!-- Stats Card -->
                <div class="sidebar-card">
                    <h5 class="mb-3"><i class="fas fa-chart-line"></i> Thống kê bài đăng</h5>
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="stats-card p-2">
                                <div class="stats-number text-primary"><?php echo $total_posts; ?></div>
                                <div class="stats-label">Tổng số</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stats-card p-2">
                                <div class="stats-number text-warning"><?php echo $pending_posts; ?></div>
                                <div class="stats-label">Chờ duyệt</div>
                            </div>
                        </div>
                        <div class="col-6 mt-3">
                            <div class="stats-card p-2">
                                <div class="stats-number text-success"><?php echo $approved_posts; ?></div>
                                <div class="stats-label">Đã duyệt</div>
                            </div>
                        </div>
                        <div class="col-6 mt-3">
                            <div class="stats-card p-2">
                                <div class="stats-number text-secondary"><?php echo $sold_posts; ?></div>
                                <div class="stats-label">Đã bán</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="sidebar-card">
                    <h5 class="mb-3"><i class="fas fa-bolt"></i> Thao tác nhanh</h5>
                    <a href="sell_car.php" class="btn btn-success w-100 mb-2">
                        <i class="fas fa-plus-circle"></i> Đăng bán xe mới
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Danh sách bài đăng bên phải -->
            <div class="col-md-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="fas fa-list"></i> Bài đăng của tôi</h3>
                    <a href="sell_car.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Đăng bán xe
                    </a>
                </div>
                
                <?php if(isset($message)) echo $message; ?>
                <?php if(isset($error)) echo $error; ?>
                
                <?php if(empty($my_posts)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h4>Chưa có bài đăng nào</h4>
                        <p class="text-muted">Hãy là người đầu tiên đăng bán xe của bạn!</p>
                        <a href="sell_car.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus-circle"></i> Đăng bán ngay
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach($my_posts as $post): 
                        $images = explode(',', $post['images']);
                        $first_image = !empty($images[0]) ? $images[0] : null;
                    ?>
                    <div class="post-card">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <?php if($first_image && file_exists('../uploads/cars/' . $first_image)): ?>
                                    <img src="../uploads/cars/<?php echo $first_image; ?>" 
                                         class="post-image" 
                                         alt="<?php echo htmlspecialchars($post['title']); ?>">
                                <?php else: ?>
                                    <div class="post-image bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-car fa-3x text-secondary"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <div class="post-info">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h5 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                                        <span class="status-badge status-<?php echo $post['status']; ?>">
                                            <?php if($post['status'] == 'pending'): ?>
                                                <i class="fas fa-clock"></i> Chờ duyệt
                                            <?php elseif($post['status'] == 'approved'): ?>
                                                <i class="fas fa-check-circle"></i> Đã duyệt
                                            <?php else: ?>
                                                <i class="fas fa-check-double"></i> Đã bán
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="row mt-2">
                                        <div class="col-6">
                                            <div class="post-detail">
                                                <i class="fas fa-tag"></i> <?php echo $post['brand']; ?>
                                            </div>
                                            <div class="post-detail">
                                                <i class="fas fa-calendar-alt"></i> Năm: <?php echo $post['year']; ?>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="post-detail">
                                                <i class="fas fa-road"></i> <?php echo number_format($post['mileage']); ?> km
                                            </div>
                                            <div class="post-detail">
                                                <i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="price mt-2">
                                        <?php echo number_format($post['price']); ?> VND
                                    </div>
                                    
                                    <div class="action-btns">
                                        
                                        
                                        <?php if($post['status'] == 'pending'): ?>
                                            <a href="?delete&id=<?php echo $post['id']; ?>&status=pending" 
                                               class="btn btn-danger btn-sm-custom"
                                               onclick="return confirm('Bạn có chắc chắn muốn xóa bài đăng này?')">
                                                <i class="fas fa-trash-alt"></i> Xóa
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($post['status'] == 'approved'): ?>
                                            <button class="btn btn-success btn-sm-custom" onclick="markAsSold(<?php echo $post['id']; ?>)">
                                                <i class="fas fa-check-double"></i> Đã bán
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Xem chi tiết bài đăng
function viewDetail(id) {
    window.location.href = '../car_detail.php?id=' + id;
}

// Đánh dấu đã bán
function markAsSold(id) {
    Swal.fire({
        title: 'Xác nhận',
        text: 'Bạn xác nhận đã bán được xe này?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đã bán',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            // Gửi request cập nhật trạng thái
            fetch('../update_post_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + id + '&status=sold'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Thành công', 'Đã cập nhật trạng thái bài đăng!', 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Lỗi', data.message, 'error');
                }
            });
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>