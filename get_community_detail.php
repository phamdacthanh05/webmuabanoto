<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Lấy ID từ GET và ép kiểu int
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Kiểm tra ID hợp lệ
if($id == 0) {
    echo '<div class="alert alert-danger">ID không hợp lệ</div>';
    exit();
}

// Truy vấn với ID chính xác
$stmt = $conn->prepare("SELECT c.*, u.username, u.phone, u.fullname, u.email 
                        FROM community_cars c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.id = ? AND c.status = 'approved'");
$stmt->execute([$id]);

// Kiểm tra có dữ liệu không
if($stmt->rowCount() == 0) {
    echo '<div class="alert alert-warning">Không tìm thấy thông tin xe!</div>';
    exit();
}

$car = $stmt->fetch(PDO::FETCH_ASSOC);

// Hiển thị chi tiết
$images = explode(',', $car['images']);
$valid_images = array_filter($images);
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-6">
            <?php if(!empty($valid_images)): ?>
                <div id="carDetailImages" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php $first = true; foreach($valid_images as $img): ?>
                        <div class="carousel-item <?php echo $first ? 'active' : ''; ?>">
                            <img src="uploads/cars/<?php echo $img; ?>" 
                                 class="d-block w-100" 
                                 style="height: 300px; object-fit: cover; border-radius: 10px;">
                        </div>
                        <?php $first = false; endforeach; ?>
                    </div>
                    <?php if(count($valid_images) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#carDetailImages" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon bg-dark rounded-circle p-2"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carDetailImages" data-bs-slide="next">
                        <span class="carousel-control-next-icon bg-dark rounded-circle p-2"></span>
                    </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="bg-light text-center py-5 rounded">
                    <i class="fas fa-image fa-4x text-muted"></i>
                    <p class="mt-2">Không có hình ảnh</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <h3 class="text-primary"><?php echo htmlspecialchars($car['title']); ?></h3>
            <hr>
            <div class="row">
                <div class="col-6">
                    <p><strong><i class="fas fa-tag"></i> Hãng:</strong> <?php echo $car['brand']; ?></p>
                    <p><strong><i class="fas fa-calendar-alt"></i> Năm:</strong> <?php echo $car['year']; ?></p>
                    <p><strong><i class="fas fa-road"></i> Số km:</strong> <?php echo number_format($car['mileage']); ?> km</p>
                </div>
                <div class="col-6">
                    <p><strong><i class="fas fa-user"></i> Người đăng:</strong> <?php echo htmlspecialchars($car['username']); ?></p>
                    <p><strong><i class="fas fa-phone"></i> SĐT:</strong> <?php echo $car['phone']; ?></p>
                    <p><strong><i class="fas fa-envelope"></i> Email:</strong> <?php echo $car['email']; ?></p>
                </div>
            </div>
            <div class="mt-3">
                <h4 class="text-danger">💰 Giá: <?php echo number_format($car['price']); ?> VND</h4>
            </div>
            <div class="mt-3">
                <h5><i class="fas fa-align-left"></i> Mô tả:</h5>
                <div class="border p-3 rounded bg-light" style="max-height: 200px; overflow-y: auto;">
                    <?php echo nl2br(htmlspecialchars($car['description'])); ?>
                </div>
            </div>
            <div class="mt-3 text-muted">
                <small><i class="fas fa-clock"></i> Đăng: <?php echo date('d/m/Y H:i', strtotime($car['created_at'])); ?></small>
            </div>
        </div>
    </div>
</div>