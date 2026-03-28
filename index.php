<?php
session_start();
require_once 'config/database.php';
require_once 'includes/header.php';

$db = new Database();
$conn = $db->getConnection();

// Lấy xe hot
$hotCars = $conn->query("SELECT * FROM cars WHERE is_hot = 1 AND status = 'new' LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Lấy xe phổ biến
$popularCars = $conn->query("SELECT * FROM cars WHERE is_popular = 1 AND status = 'new' LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Lấy tất cả xe mới (thêm phần này)
$allNewCars = $conn->query("SELECT * FROM cars WHERE status = 'new' ORDER BY id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.hero-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 80px 0;
    color: white;
}
.car-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.car-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
}
.car-image {
    height: 200px;
    object-fit: cover;
    width: 100%;
}
.car-price {
    font-size: 1.3rem;
    font-weight: bold;
    color: #e74c3c;
}
.badge-hot {
    position: absolute;
    top: 10px;
    left: 10px;
    background: #e74c3c;
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    z-index: 10;
}
.badge-popular {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #f39c12;
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    z-index: 10;
}
.section-title {
    position: relative;
    margin-bottom: 40px;
    text-align: center;
}
.section-title h2 {
    font-size: 2rem;
    font-weight: bold;
    display: inline-block;
    padding-bottom: 10px;
}
.section-title h2:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background: #007bff;
}
</style>

<div class="hero-section">
    <div class="container text-center">
        <h1 class="display-4 fw-bold mb-3">
            <i class="fas fa-car"></i> OTO STORE
        </h1>
        <p class="lead mb-4">Nơi bạn tìm thấy chiếc xe mơ ước của mình</p>
        <a href="community.php" class="btn btn-light btn-lg px-4 me-2">
            <i class="fas fa-handshake"></i> Cộng đồng giao lưu Xe
        </a>
        <a href="#new-cars" class="btn btn-outline-light btn-lg px-4">
            <i class="fas fa-car"></i> Xe mới
        </a>
    </div>
</div>

<div class="container mt-5">
    <!-- Xe Hot -->
    <div class="section-title">
        <h2>🔥 Xe Hot</h2>
    </div>
    <div class="row">
        <?php foreach($hotCars as $car): 
            $images = explode(',', $car['images']);
            $first_image = !empty($images[0]) ? $images[0] : null;
        ?>
        <div class="col-md-4 mb-4">
            <div class="car-card card h-100 position-relative">
                <span class="badge-hot"><i class="fas fa-fire"></i> HOT</span>
                <?php if($first_image): ?>
                    <img src="uploads/cars/<?php echo $first_image; ?>" class="car-image card-img-top" alt="<?php echo $car['name']; ?>">
                <?php else: ?>
                    <div class="car-image bg-light d-flex align-items-center justify-content-center">
                        <i class="fas fa-car fa-3x text-secondary"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo $car['name']; ?></h5>
                    <p class="card-text">
                        <i class="fas fa-tag text-primary"></i> <?php echo $car['brand']; ?><br>
                        <i class="fas fa-calendar-alt text-primary"></i> <?php echo $car['year']; ?><br>
                        <i class="fas fa-gas-pump text-primary"></i> <?php echo $car['fuel_type']; ?><br>
                        <i class="fas fa-cogs text-primary"></i> <?php echo $car['transmission']; ?>
                    </p>
                    <div class="car-price"><?php echo number_format($car['price']); ?> VND</div>
                </div>
                <div class="card-footer bg-white border-0 pb-3">
                    <a href="car_detail.php?id=<?php echo $car['id']; ?>" class="btn btn-primary w-100">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Xe Phổ Biến -->
    <div class="section-title mt-5">
        <h2>⭐ Xe Phổ Biến</h2>
    </div>
    <div class="row">
        <?php foreach($popularCars as $car): 
            $images = explode(',', $car['images']);
            $first_image = !empty($images[0]) ? $images[0] : null;
        ?>
        <div class="col-md-4 mb-4">
            <div class="car-card card h-100 position-relative">
                <span class="badge-popular"><i class="fas fa-star"></i> PHỔ BIẾN</span>
                <?php if($first_image): ?>
                    <img src="uploads/cars/<?php echo $first_image; ?>" class="car-image card-img-top" alt="<?php echo $car['name']; ?>">
                <?php else: ?>
                    <div class="car-image bg-light d-flex align-items-center justify-content-center">
                        <i class="fas fa-car fa-3x text-secondary"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo $car['name']; ?></h5>
                    <p class="card-text">
                        <i class="fas fa-tag text-primary"></i> <?php echo $car['brand']; ?><br>
                        <i class="fas fa-calendar-alt text-primary"></i> <?php echo $car['year']; ?><br>
                        <i class="fas fa-gas-pump text-primary"></i> <?php echo $car['fuel_type']; ?>
                    </p>
                    <div class="car-price"><?php echo number_format($car['price']); ?> VND</div>
                </div>
                <div class="card-footer bg-white border-0 pb-3">
                    <a href="car_detail.php?id=<?php echo $car['id']; ?>" class="btn btn-primary w-100">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tất cả xe mới -->
    <div class="section-title mt-5" id="new-cars">
        <h2>🚗 Xe Mới Về</h2>
    </div>
    <div class="row">
        <?php foreach($allNewCars as $car): 
            $images = explode(',', $car['images']);
            $first_image = !empty($images[0]) ? $images[0] : null;
        ?>
        <div class="col-md-3 mb-4">
            <div class="car-card card h-100">
                <?php if($first_image): ?>
                    <img src="uploads/cars/<?php echo $first_image; ?>" class="car-image card-img-top" alt="<?php echo $car['name']; ?>" style="height: 160px;">
                <?php else: ?>
                    <div class="car-image bg-light d-flex align-items-center justify-content-center" style="height: 160px;">
                        <i class="fas fa-car fa-2x text-secondary"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h6 class="card-title"><?php echo $car['name']; ?></h6>
                    <p class="card-text small">
                        <i class="fas fa-tag text-primary"></i> <?php echo $car['brand']; ?><br>
                        <i class="fas fa-calendar-alt text-primary"></i> <?php echo $car['year']; ?>
                    </p>
                    <div class="car-price small"><?php echo number_format($car['price']); ?> VND</div>
                </div>
                <div class="card-footer bg-white border-0 pb-2">
                    <a href="car_detail.php?id=<?php echo $car['id']; ?>" class="btn btn-sm btn-primary w-100">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>