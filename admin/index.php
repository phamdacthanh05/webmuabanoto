<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Thống kê
$totalUsers = $conn->query("SELECT COUNT(*) FROM users WHERE role='user' AND (status = 'active' OR status IS NULL)")->fetchColumn();
$totalBanned = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn();
$totalCars = $conn->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$totalPending = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status='pending'")->fetchColumn();
$totalCommunity = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status='approved'")->fetchColumn();

// Thống kê thêm
$todayPosts = $conn->query("SELECT COUNT(*) FROM community_cars WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$totalRevenue = $conn->query("SELECT SUM(price) FROM cars")->fetchColumn();

// Lấy 5 bài đăng mới nhất
$recentPosts = $conn->query("SELECT c.*, u.username 
                             FROM community_cars c 
                             JOIN users u ON c.user_id = u.id 
                             WHERE c.status = 'pending' 
                             ORDER BY c.created_at DESC 
                             LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../includes/header.php'; ?>

<style>
.dashboard-card {
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
}
.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}
.stat-icon {
    font-size: 2.5rem;
    opacity: 0.7;
}
.recent-item {
    transition: background-color 0.2s;
}
.recent-item:hover {
    background-color: #f8f9fa;
}
</style>

<div class="container-fluid mt-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="fas fa-user-shield"></i> 
                <strong>Xin chào, <?php echo htmlspecialchars($_SESSION['username']); ?>!</strong>
                <span class="float-end">
                    <i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y H:i'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row">
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Người dùng</h6>
                            <h2 class="mb-0"><?php echo $totalUsers; ?></h2>
                            <small>Thành viên hoạt động</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Bị khóa</h6>
                            <h2 class="mb-0"><?php echo $totalBanned; ?></h2>
                            <small>Tài khoản bị khóa</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-ban"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Xe mới</h6>
                            <h2 class="mb-0"><?php echo $totalCars; ?></h2>
                            <small>Xe trong kho</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-car"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Chờ duyệt</h6>
                            <h2 class="mb-0"><?php echo $totalPending; ?></h2>
                            <small>Tin đăng cần duyệt</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Xe cũ đã duyệt</h6>
                            <h2 class="mb-0"><?php echo $totalCommunity; ?></h2>
                            <small>Hiển thị trên cộng đồng</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-secondary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Bài đăng hôm nay</h6>
                            <h2 class="mb-0"><?php echo $todayPosts; ?></h2>
                            <small>Tin đăng mới</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-white bg-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Tổng giá trị xe</h6>
                            <h2 class="mb-0"><?php echo number_format($totalRevenue / 1000000000, 1); ?>B</h2>
                            <small>VNĐ (ước tính)</small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions & Recent Posts -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-bolt"></i> Quản lý nhanh</h5>
                </div>
                <div class="card-body">
                    <a href="manage_cars.php" class="btn btn-outline-primary w-100 mb-2 text-start">
                        <i class="fas fa-car"></i> Quản lý xe mới
                    </a>
                    <a href="manage_users.php" class="btn btn-outline-info w-100 mb-2 text-start">
                        <i class="fas fa-users"></i> Quản lý người dùng
                    </a>
                    <a href="approve_cars.php" class="btn btn-outline-warning w-100 mb-2 text-start">
                        <i class="fas fa-check-circle"></i> Duyệt tin đăng 
                        <?php if($totalPending > 0): ?>
                            <span class="badge bg-danger float-end"><?php echo $totalPending; ?> mới</span>
                        <?php endif; ?>
                    </a>
                    <a href="manage_community.php" class="btn btn-outline-success w-100 mb-2 text-start">
                        <i class="fas fa-users"></i> Quản lý cộng đồng
                    </a>
                    <a href="../index.php" class="btn btn-outline-secondary w-100 text-start">
                        <i class="fas fa-globe"></i> Xem trang chủ
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="fas fa-clock"></i> Tin chờ duyệt gần đây</h5>
                </div>
                <div class="card-body p-0">
                    <?php if(empty($recentPosts)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-2"></i>
                            <p class="text-muted mb-0">Không có tin chờ duyệt</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach($recentPosts as $post): ?>
                            <div class="list-group-item recent-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($post['title']); ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i> <?php echo $post['username']; ?> |
                                            <i class="fas fa-tag"></i> <?php echo $post['brand']; ?> |
                                            <i class="fas fa-money-bill"></i> <?php echo number_format($post['price']); ?> VND
                                        </small>
                                    </div>
                                    <a href="approve_cars.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-check"></i> Duyệt
                                    </a>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>
                                </small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-simple"></i> Thống kê nhanh</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Xe mới trong kho:</span>
                            <strong><?php echo $totalCars; ?></strong>
                        </div>
                        <div class="progress mt-1">
                            <div class="progress-bar bg-success" style="width: <?php echo min(100, ($totalCars/100)*100); ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Tin đăng cộng đồng:</span>
                            <strong><?php echo $totalCommunity; ?></strong>
                        </div>
                        <div class="progress mt-1">
                            <div class="progress-bar bg-info" style="width: <?php echo min(100, ($totalCommunity/100)*100); ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Tỷ lệ duyệt:</span>
                            <strong>
                                <?php 
                                $totalPosts = $totalPending + $totalCommunity;
                                $approveRate = $totalPosts > 0 ? round(($totalCommunity / $totalPosts) * 100) : 0;
                                echo $approveRate . '%';
                                ?>
                            </strong>
                        </div>
                        <div class="progress mt-1">
                            <div class="progress-bar bg-warning" style="width: <?php echo $approveRate; ?>%"></div>
                        </div>
                    </div>
                    <hr>
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-database"></i> Cập nhật: <?php echo date('d/m/Y H:i'); ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Tips -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-lightbulb"></i> Hướng dẫn nhanh</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-car fa-2x text-primary mb-2"></i>
                                <h6>Quản lý xe</h6>
                                <small class="text-muted">Thêm, sửa, xóa xe mới</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-users fa-2x text-info mb-2"></i>
                                <h6>Quản lý người dùng</h6>
                                <small class="text-muted">Xem và quản lý tài khoản</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-check-circle fa-2x text-warning mb-2"></i>
                                <h6>Duyệt tin đăng</h6>
                                <small class="text-muted">Duyệt bài đăng từ cộng đồng</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <i class="fas fa-trash-alt fa-2x text-danger mb-2"></i>
                                <h6>Quản lý cộng đồng</h6>
                                <small class="text-muted">Gỡ bài vi phạm, khóa user</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>