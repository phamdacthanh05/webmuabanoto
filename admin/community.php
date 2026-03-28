<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Lấy danh sách xe cũ đã được duyệt
$stmt = $conn->prepare("SELECT c.*, u.username, u.phone, u.email, u.status as user_status 
                        FROM community_cars c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.status = 'approved' 
                        ORDER BY c.created_at DESC");
$stmt->execute();
$usedCars = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$totalApproved = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'approved'")->fetchColumn();
$totalPending = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'pending'")->fetchColumn();
$totalBanned = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn();
?>

<?php require_once '../includes/header.php'; ?>

<style>
.community-hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    margin-bottom: 40px;
    border-radius: 0 0 20px 20px;
    color: white;
}
.car-card {
    transition: all 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}
.car-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}
.car-image {
    height: 220px;
    object-fit: cover;
    width: 100%;
}
.car-info {
    padding: 15px;
}
.car-title {
    font-size: 1.2rem;
    font-weight: bold;
    margin-bottom: 10px;
    color: #333;
}
.car-price {
    font-size: 1.3rem;
    font-weight: bold;
    color: #e74c3c;
}
.car-detail {
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 5px;
}
.user-badge {
    background-color: #f8f9fa;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    display: inline-block;
    margin-top: 10px;
}
.search-box {
    background: white;
    border-radius: 50px;
    padding: 5px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.search-box input {
    border: none;
    padding: 12px 20px;
    border-radius: 50px;
    outline: none;
}
.search-box button {
    border-radius: 50px;
    padding: 8px 25px;
}
.filter-btn {
    margin: 5px;
    border-radius: 20px;
    transition: all 0.3s;
}
.filter-btn.active {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: #f8f9fa;
    border-radius: 15px;
}
.empty-state i {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 20px;
}
.admin-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 10;
}
@media (max-width: 768px) {
    .car-image {
        height: 180px;
    }
}
</style>

<div class="community-hero">
    <div class="container text-center">
        <h1 class="display-4 fw-bold mb-3">
            <i class="fas fa-users"></i> Cộng đồng mua bán ô tô cũ
        </h1>
        <p class="lead mb-4">Nơi kết nối người mua và người bán xe cũ uy tín</p>
        
        <div class="mt-3">
            <a href="approve_cars.php" class="btn btn-warning btn-lg mx-2">
                <i class="fas fa-check-circle"></i> Duyệt tin mới
                <?php if($totalPending > 0): ?>
                    <span class="badge bg-danger ms-1"><?php echo $totalPending; ?></span>
                <?php endif; ?>
            </a>
            <a href="manage_community.php" class="btn btn-danger btn-lg mx-2">
                <i class="fas fa-tools"></i> Quản lý cộng đồng
            </a>
        </div>
    </div>
</div>

<div class="container mb-5">
    <!-- Admin Stats Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info alert-dismissible fade show shadow-sm">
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
                        <a href="manage_community.php" class="btn btn-sm btn-danger me-2">
                            <i class="fas fa-trash-alt"></i> Gỡ bài vi phạm
                        </a>
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="alert">
                            <i class="fas fa-times"></i> Đóng
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search và Filter -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <div class="search-box d-flex">
                <input type="text" id="searchInput" class="form-control flex-grow-1" 
                       placeholder="🔍 Tìm kiếm theo tên xe, hãng xe, người bán...">
                <button class="btn btn-primary ms-2" onclick="searchCars()">
                    <i class="fas fa-search"></i> Tìm
                </button>
            </div>
            
            <div class="text-center mt-3">
                <strong class="text-muted me-2">Lọc theo hãng:</strong>
                <button class="filter-btn btn btn-sm btn-outline-secondary active" onclick="filterByBrand('all')">Tất cả</button>
                <?php 
                $brands = array_unique(array_column($usedCars, 'brand'));
                foreach(array_slice($brands, 0, 6) as $brand): 
                ?>
                <button class="filter-btn btn btn-sm btn-outline-secondary" onclick="filterByBrand('<?php echo strtolower($brand); ?>')">
                    <?php echo $brand; ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Danh sách xe -->
    <div class="row" id="carsContainer">
        <?php if(empty($usedCars)): ?>
        <div class="empty-state">
            <i class="fas fa-car"></i>
            <h4 class="mt-3">Chưa có bài đăng nào</h4>
            <p class="text-muted">Hãy duyệt các bài đăng chờ để hiển thị lên cộng đồng!</p>
            <a href="approve_cars.php" class="btn btn-primary mt-2">
                <i class="fas fa-check-circle"></i> Duyệt tin ngay
            </a>
        </div>
        <?php else: ?>
            <?php foreach($usedCars as $car): 
                $images = explode(',', $car['images']);
                $first_image = !empty($images[0]) ? $images[0] : null;
            ?>
            <div class="col-lg-4 col-md-6 mb-4 car-item" 
                 data-title="<?php echo strtolower($car['title']); ?>" 
                 data-brand="<?php echo strtolower($car['brand']); ?>"
                 data-username="<?php echo strtolower($car['username']); ?>">
                <div class="car-card card h-100 position-relative">
                    <!-- Admin Badge -->
                    <div class="admin-badge">
                        <span class="badge bg-danger">Admin View</span>
                    </div>
                    
                    <?php if($first_image): ?>
                        <img src="../uploads/cars/<?php echo $first_image; ?>" 
                             class="car-image card-img-top" 
                             alt="<?php echo htmlspecialchars($car['title']); ?>">
                    <?php else: ?>
                        <div class="car-image bg-light d-flex align-items-center justify-content-center">
                            <i class="fas fa-car fa-4x text-secondary"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="car-info card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="car-title mb-0"><?php echo htmlspecialchars($car['title']); ?></h5>
                            <?php if($car['user_status'] == 'banned'): ?>
                                <span class="badge bg-danger">User đã bị khóa</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="car-price mb-2">
                            <?php echo number_format($car['price']); ?> VND
                        </div>
                        
                        <div class="car-detail">
                            <i class="fas fa-tag text-primary me-1"></i> <?php echo $car['brand']; ?>
                        </div>
                        <div class="car-detail">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> Năm: <?php echo $car['year']; ?>
                        </div>
                        <div class="car-detail">
                            <i class="fas fa-road text-primary me-1"></i> <?php echo number_format($car['mileage']); ?> km
                        </div>
                        <div class="car-detail">
                            <i class="fas fa-user text-primary me-1"></i> 
                            <?php echo htmlspecialchars($car['username']); ?>
                            <a href="manage_users.php?view=<?php echo $car['user_id']; ?>" 
                               class="text-info ms-1" title="Xem chi tiết user">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        </div>
                        
                        <div class="user-badge w-100">
                            <i class="fas fa-phone text-success me-1"></i>
                            <span class="phone-number" data-phone="<?php echo $car['phone']; ?>">
                                <a href="#" onclick="showPhoneNumber(this, event)" class="text-decoration-none">
                                    Hiển thị số điện thoại
                                </a>
                            </span>
                        </div>
                        
                        <div class="mt-3">
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-success btn-sm" onclick="showContact('<?php echo addslashes($car['username']); ?>', '<?php echo $car['phone']; ?>', '<?php echo addslashes($car['title']); ?>')">
                                    <i class="fas fa-phone-alt"></i> Liên hệ
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="quickRemove(<?php echo $car['id']; ?>, '<?php echo addslashes($car['title']); ?>')">
                                    <i class="fas fa-trash-alt"></i> Gỡ bài
                                </button>
                            </div>
                        </div>
                        
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-clock"></i> Đăng: <?php echo date('d/m/Y', strtotime($car['created_at'])); ?>
                        </small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Hiển thị số lượng kết quả -->
    <div class="row mt-3">
        <div class="col-12 text-center">
            <p class="text-muted" id="resultCount">Hiển thị <?php echo count($usedCars); ?> bài đăng</p>
        </div>
    </div>
</div>

<!-- Modal xóa nhanh cho Admin -->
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let quickRemoveId = null;

// Hiển thị số điện thoại
function showPhoneNumber(element, event) {
    event.preventDefault();
    let phone = element.parentElement.getAttribute('data-phone');
    Swal.fire({
        title: '📞 Số điện thoại liên hệ',
        text: phone,
        icon: 'info',
        confirmButtonText: 'Đóng',
        confirmButtonColor: '#3085d6'
    });
}

// Hiển thị popup liên hệ
function showContact(username, phone, title) {
    Swal.fire({
        title: '📞 Liên hệ ' + username,
        html: `
            <div class="text-start">
                <div class="mb-3">
                    <strong><i class="fas fa-user"></i> Người bán:</strong>
                    <p class="mb-0 fs-5">${username}</p>
                </div>
                <div class="mb-3">
                    <strong><i class="fas fa-car"></i> Xe:</strong>
                    <p class="mb-0">${title}</p>
                </div>
                <div class="mb-3">
                    <strong><i class="fas fa-phone"></i> Số điện thoại:</strong>
                    <div class="d-flex align-items-center mt-1">
                        <span class="fs-3 text-primary fw-bold me-2">${phone}</span>
                        <button class="btn btn-sm btn-outline-primary" onclick="copyToClipboard('${phone}')">
                            <i class="fas fa-copy"></i> Sao chép
                        </button>
                    </div>
                </div>
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-shield-alt"></i> <strong>Lưu ý:</strong> Hãy kiểm tra kỹ thông tin xe trước khi giao dịch.
                </div>
            </div>
        `,
        icon: 'info',
        showCloseButton: true,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-phone"></i> Gọi ngay',
        cancelButtonText: 'Đóng',
        confirmButtonColor: '#28a745'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'tel:' + phone;
        }
    });
}

// Hàm copy số điện thoại
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire({
            title: 'Đã sao chép!',
            text: 'Số điện thoại đã được sao chép vào bộ nhớ tạm.',
            icon: 'success',
            timer: 1500,
            showConfirmButton: false
        });
    });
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
function quickRemove(id, title) {
    quickRemoveId = id;
    document.getElementById('quickRemoveTitle').innerText = title;
    var quickRemoveModal = new bootstrap.Modal(document.getElementById('quickRemoveModal'));
    quickRemoveModal.show();
}

document.getElementById('confirmQuickRemoveBtn').onclick = function() {
    if(quickRemoveId) {
        let reason = document.getElementById('quickRemoveReason').value;
        window.location.href = 'manage_community.php?action=remove&id=' + quickRemoveId + '&reason=' + encodeURIComponent(reason);
    }
};

// Tìm kiếm khi nhấn Enter
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if(e.key === 'Enter') {
        searchCars();
    }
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

<?php require_once '../includes/footer.php'; ?>