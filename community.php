<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$db = new Database();
$conn = $db->getConnection();

// Lấy danh sách xe cũ đã được duyệt
$stmt = $conn->prepare("SELECT c.*, u.username, u.phone, u.email, u.status as user_status, u.id as seller_id
                        FROM community_cars c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.status = 'approved' 
                        ORDER BY c.created_at DESC");
$stmt->execute();
$usedCars = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê cho Admin
$totalApproved = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'approved'")->fetchColumn();
$totalPending = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'pending'")->fetchColumn();
$totalBanned = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn();
?>

<div class="container mt-5">
    <h2 class="text-center mb-4">
        <i class="fas fa-users"></i> Cộng đồng mua bán ô tô cũ
    </h2>
    
    <!-- Admin Quick Stats -->
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <i class="fas fa-chart-line fa-2x float-start me-3"></i>
                        <div>
                            <strong>📊 Thống kê cộng đồng</strong><br>
                            <span class="badge bg-success me-2">Đã duyệt: <?php echo $totalApproved; ?></span>
                            <span class="badge bg-warning me-2">Chờ duyệt: <?php echo $totalPending; ?></span>
                            <span class="badge bg-danger">User bị khóa: <?php echo $totalBanned; ?></span>
                        </div>
                    </div>
                    <div class="col-md-6 text-md-end mt-2 mt-md-0">
                        <a href="admin/approve_cars.php" class="btn btn-warning btn-sm me-2">
                            <i class="fas fa-check-circle"></i> Duyệt tin mới
                            <?php if($totalPending > 0): ?>
                                <span class="badge bg-danger"><?php echo $totalPending; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="admin/manage_community.php" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash-alt"></i> Quản lý bài đăng
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Nút đăng bài cho User -->
    <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] == 'user'): ?>
    <div class="text-center mb-4">
        <a href="user/sell_car.php" class="btn btn-success btn-lg">
            <i class="fas fa-plus-circle"></i> Đăng bán xe của bạn
        </a>
    </div>
    <?php endif; ?>
    
    <!-- Thanh tìm kiếm -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <div class="input-group">
                <input type="text" id="searchInput" class="form-control" placeholder="🔍 Tìm kiếm theo tên xe, hãng xe, người đăng...">
                <button class="btn btn-primary" onclick="searchCars()">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
            </div>
            <div class="mt-2 text-center">
                <button class="btn btn-sm btn-outline-secondary me-1 filter-btn active" onclick="filterByBrand('all')">Tất cả</button>
                <?php 
                $brands = array_unique(array_column($usedCars, 'brand'));
                foreach(array_slice($brands, 0, 6) as $brand): 
                ?>
                <button class="btn btn-sm btn-outline-secondary me-1 filter-btn" onclick="filterByBrand('<?php echo strtolower($brand); ?>')">
                    <?php echo $brand; ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Danh sách xe -->
    <div class="row" id="carsContainer">
        <?php if(empty($usedCars)): ?>
        <div class="col-12">
            <div class="alert alert-info text-center py-5">
                <i class="fas fa-car fa-4x mb-3 text-muted"></i>
                <h5>Hiện chưa có tin đăng bán xe cũ nào.</h5>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="user/sell_car.php" class="btn btn-primary mt-3">Đăng bán ngay</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary mt-3">Đăng nhập để đăng bán</a>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
            <?php foreach($usedCars as $car): 
                $images = explode(',', $car['images']);
                $first_image = !empty($images[0]) ? $images[0] : null;
            ?>
            <div class="col-md-6 mb-4 car-item" 
                 data-title="<?php echo strtolower($car['title']); ?>" 
                 data-brand="<?php echo strtolower($car['brand']); ?>"
                 data-username="<?php echo strtolower($car['username']); ?>">
                <div class="card h-100 shadow-sm hover-shadow">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <?php if($first_image && file_exists('uploads/cars/' . $first_image)): ?>
                                <img src="uploads/cars/<?php echo $first_image; ?>" 
                                     class="img-fluid rounded-start" 
                                     alt="<?php echo htmlspecialchars($car['title']); ?>"
                                     style="height: 200px; width: 100%; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-car fa-4x text-secondary"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($car['title']); ?></h5>
                                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin' && $car['user_status'] == 'banned'): ?>
                                        <span class="badge bg-danger">User đã bị khóa</span>
                                    <?php endif; ?>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-6">
                                        <p class="card-text mb-1">
                                            <i class="fas fa-tag text-primary"></i> 
                                            <strong><?php echo $car['brand']; ?></strong>
                                        </p>
                                        <p class="card-text mb-1">
                                            <i class="fas fa-calendar-alt text-primary"></i> 
                                            Năm: <?php echo $car['year']; ?>
                                        </p>
                                        <p class="card-text mb-1">
                                            <i class="fas fa-road text-primary"></i> 
                                            <?php echo number_format($car['mileage']); ?> km
                                        </p>
                                    </div>
                                    <div class="col-6">
                                        <p class="card-text mb-1">
                                            <i class="fas fa-user text-primary"></i> 
                                            <?php echo htmlspecialchars($car['username']); ?>
                                        </p>
                                        <p class="card-text mb-1">
                                            <i class="fas fa-money-bill-wave text-danger"></i> 
                                            <strong class="text-danger"><?php echo number_format($car['price']); ?> VND</strong>
                                        </p>
                                    </div>
                                </div>
                                <p class="card-text mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-clock"></i> Đăng: <?php echo date('d/m/Y', strtotime($car['created_at'])); ?>
                                    </small>
                                </p>
                                <div class="btn-group w-100" role="group">
                                    <button class="btn btn-primary btn-sm" onclick="openChat(<?php echo $car['id']; ?>, <?php echo $car['seller_id']; ?>, '<?php echo addslashes($car['username']); ?>', '<?php echo addslashes($car['title']); ?>')">
                                        <i class="fas fa-comment-dots"></i> Nhắn tin
                                    </button>
                                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                        <button class="btn btn-danger btn-sm" onclick="quickRemove(<?php echo $car['id']; ?>, '<?php echo addslashes($car['title']); ?>')">
                                            <i class="fas fa-trash-alt"></i> Gỡ bài
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Số lượng kết quả -->
    <div class="row mt-3">
        <div class="col-12 text-center">
            <p class="text-muted" id="resultCount">Hiển thị <?php echo count($usedCars); ?> bài đăng</p>
        </div>
    </div>
</div>

<!-- Modal yêu cầu đăng nhập -->
<div class="modal fade" id="loginRequiredModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Yêu cầu đăng nhập</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fas fa-lock fa-4x text-warning mb-3"></i>
                <h5>Vui lòng đăng nhập để nhắn tin</h5>
                <p class="text-muted">Bạn cần đăng nhập để nhắn tin với người bán.</p>
                <div class="mt-3">
                    <a href="login.php" class="btn btn-primary me-2">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập
                    </a>
                    <a href="register.php" class="btn btn-outline-secondary">
                        <i class="fas fa-user-plus"></i> Đăng ký
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal xóa nhanh cho Admin -->
<?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
<div class="modal fade" id="quickRemoveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Gỡ bài đăng</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn gỡ bài đăng: <strong id="quickRemoveTitle"></strong>?</p>
                <div class="mb-3">
                    <label>Lý do gỡ bài:</label>
                    <select id="quickRemoveReason" class="form-control">
                        <option value="Vi phạm quy định">Vi phạm quy định đăng tin</option>
                        <option value="Nội dung không phù hợp">Nội dung không phù hợp</option>
                        <option value="Thông tin sai sự thật">Thông tin sai sự thật</option>
                        <option value="Spam">Spam</option>
                        <option value="Đã bán xe">Đã bán xe</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmQuickRemoveBtn">Gỡ bài</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.hover-shadow {
    transition: transform 0.2s, box-shadow 0.2s;
}
.hover-shadow:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}
.btn-group .btn {
    border-radius: 0;
}
.btn-group .btn:first-child {
    border-radius: 5px 0 0 5px;
}
.btn-group .btn:last-child {
    border-radius: 0 5px 5px 0;
}
.filter-btn.active {
    background-color: #007bff;
    color: white;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let quickRemoveId = null;

// Hàm mở chat (gọi từ chat_modal.php)
function openChat(carId, sellerId, sellerName, carTitle) {
    <?php if(!isset($_SESSION['user_id'])): ?>
        var loginModal = new bootstrap.Modal(document.getElementById('loginRequiredModal'));
        loginModal.show();
    <?php else: ?>
        if(typeof window.openChatModal === 'function') {
            window.openChatModal(carId, sellerId, sellerName, carTitle);
        } else {
            console.error('openChatModal not defined');
        }
    <?php endif; ?>
}

// Tìm kiếm
function searchCars() {
    let keyword = document.getElementById('searchInput').value.toLowerCase();
    let items = document.getElementsByClassName('car-item');
    let visibleCount = 0;
    
    for(let i = 0; i < items.length; i++) {
        let title = items[i].getAttribute('data-title') || '';
        let brand = items[i].getAttribute('data-brand') || '';
        let username = items[i].getAttribute('data-username') || '';
        
        if(title.includes(keyword) || brand.includes(keyword) || username.includes(keyword) || keyword === '') {
            items[i].style.display = 'block';
            visibleCount++;
        } else {
            items[i].style.display = 'none';
        }
    }
    document.getElementById('resultCount').innerHTML = `Hiển thị ${visibleCount} / ${items.length} bài đăng`;
}

// Lọc theo hãng
function filterByBrand(brand) {
    let items = document.getElementsByClassName('car-item');
    let visibleCount = 0;
    
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
        if(btn.innerText.toLowerCase() === brand || (brand === 'all' && btn.innerText === 'Tất cả')) {
            btn.classList.add('active');
        }
    });
    
    for(let i = 0; i < items.length; i++) {
        let itemBrand = items[i].getAttribute('data-brand') || '';
        if(brand === 'all' || itemBrand === brand) {
            items[i].style.display = 'block';
            visibleCount++;
        } else {
            items[i].style.display = 'none';
        }
    }
    document.getElementById('resultCount').innerHTML = `Hiển thị ${visibleCount} / ${items.length} bài đăng`;
    document.getElementById('searchInput').value = '';
}

// Xóa nhanh cho Admin
<?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
function quickRemove(id, title) {
    quickRemoveId = id;
    document.getElementById('quickRemoveTitle').innerText = title;
    var quickRemoveModal = new bootstrap.Modal(document.getElementById('quickRemoveModal'));
    quickRemoveModal.show();
}

document.getElementById('confirmQuickRemoveBtn').onclick = function() {
    if(quickRemoveId) {
        let reason = document.getElementById('quickRemoveReason').value;
        window.location.href = 'admin/manage_community.php?action=remove&id=' + quickRemoveId + '&reason=' + encodeURIComponent(reason);
    }
};
<?php endif; ?>

// Tìm kiếm khi nhấn Enter
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if(e.key === 'Enter') searchCars();
});

// Animation khi load
document.addEventListener('DOMContentLoaded', function() {
    const items = document.querySelectorAll('.car-item');
    items.forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        setTimeout(() => {
            item.style.transition = 'all 0.5s ease';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
</script>

<?php include 'chat_modal.php'; ?>
<?php require_once 'includes/footer.php'; ?>