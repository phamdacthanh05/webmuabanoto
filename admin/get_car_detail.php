<?php
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$id = isset($_GET['id']) ? $_GET['id'] : 0;

$stmt = $conn->prepare("SELECT c.*, u.username, u.email, u.phone, u.fullname 
                        FROM community_cars c 
                        JOIN users u ON c.user_id = u.id 
                        WHERE c.id = ?");
$stmt->execute([$id]);
$car = $stmt->fetch(PDO::FETCH_ASSOC);

if($car):
?>
<div class="container">
    <div class="row">
        <div class="col-md-6">
            <?php 
            $images = explode(',', $car['images']);
            if(!empty($images[0]) && $images[0] != ''): 
            ?>
            <div id="carImages" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php foreach($images as $index => $img): 
                        if(empty($img)) continue;
                    ?>
                    <div class="carousel-item <?php echo $index == 0 ? 'active' : ''; ?>">
                        <img src="../uploads/cars/<?php echo $img; ?>" class="d-block w-100" style="height: 300px; object-fit: cover;">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if(count(array_filter($images)) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#carImages" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carImages" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-secondary text-center">
                <i class="fas fa-image fa-3x"></i>
                <p>Không có hình ảnh</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <h4><?php echo htmlspecialchars($car['title']); ?></h4>
            <table class="table table-bordered table-sm">
                <tr>
                    <th>Người đăng:</th>
                    <td><?php echo htmlspecialchars($car['username']); ?></td>
                </tr>
                <tr>
                    <th>Họ tên:</th>
                    <td><?php echo htmlspecialchars($car['fullname']); ?></td>
                </tr>
                <tr>
                    <th>Email:</th>
                    <td><?php echo $car['email']; ?></td>
                </tr>
                <tr>
                    <th>Số điện thoại:</th>
                    <td><?php echo $car['phone']; ?></td>
                </tr>
                <tr>
                    <th>Hãng xe:</th>
                    <td><?php echo $car['brand']; ?></td>
                </tr>
                <tr>
                    <th>Năm sản xuất:</th>
                    <td><?php echo $car['year']; ?></td>
                </tr>
                <tr>
                    <th>Số km:</th>
                    <td><?php echo number_format($car['mileage']); ?> km</td>
                </tr>
                <tr>
                    <th>Giá bán:</th>
                    <td class="text-danger h5"><?php echo number_format($car['price']); ?> VND</td>
                </tr>
                <tr>
                    <th>Ngày đăng:</th>
                    <td><?php echo $car['created_at']; ?></td>
                </tr>
            </table>
            <div class="mt-3">
                <h6>Mô tả chi tiết:</h6>
                <p><?php echo nl2br(htmlspecialchars($car['description'])); ?></p>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="alert alert-danger">Không tìm thấy bài đăng</div>
<?php endif; ?>