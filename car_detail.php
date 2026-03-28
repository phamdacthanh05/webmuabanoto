<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$db = new Database();
$conn = $db->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;
$car = null;

if($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
    $stmt->execute([$id]);
    $car = $stmt->fetch(PDO::FETCH_ASSOC);
}

if(!$car) {
    header("Location: index.php");
    exit();
}

$images = explode(',', $car['images']);
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-6">
            <div id="carousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php foreach($images as $index => $image): ?>
                    <div class="carousel-item <?php echo $index == 0 ? 'active' : ''; ?>">
                        <img src="uploads/cars/<?php echo $image; ?>" class="d-block w-100" alt="..." style="height: 400px; object-fit: cover;">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if(count($images) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#carousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-6">
            <h2><?php echo $car['name']; ?></h2>
            <p class="text-muted"><?php echo $car['brand']; ?> - <?php echo $car['model']; ?></p>
            <h3 class="text-danger"><?php echo number_format($car['price']); ?> VND</h3>
            <hr>
            <table class="table">
                <tr>
                    <th>Năm sản xuất:</th>
                    <td><?php echo $car['year']; ?></td>
                </tr>
                <tr>
                    <th>Số km đã đi:</th>
                    <td><?php echo number_format($car['mileage']); ?> km</td>
                </tr>
                <tr>
                    <th>Nhiên liệu:</th>
                    <td><?php echo $car['fuel_type']; ?></td>
                </tr>
                <tr>
                    <th>Hộp số:</th>
                    <td><?php echo $car['transmission']; ?></td>
                </tr>
                <tr>
                    <th>Màu sắc:</th>
                    <td><?php echo $car['color']; ?></td>
                </tr>
            </table>
            <div class="mt-3">
                <h5>Mô tả:</h5>
                <p><?php echo nl2br($car['description']); ?></p>
            </div>
            <button class="btn btn-success btn-lg mt-3" onclick="alert('Vui lòng đăng nhập để liên hệ!')">
                <i class="fas fa-phone"></i> Liên hệ ngay
            </button>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>