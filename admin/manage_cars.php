<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Xử lý xóa xe
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_cars.php");
    exit();
}

// Xử lý thêm/xe mới
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_car'])) {
    $name = $_POST['name'];
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $price = $_POST['price'];
    $mileage = $_POST['mileage'];
    $fuel_type = $_POST['fuel_type'];
    $transmission = $_POST['transmission'];
    $color = $_POST['color'];
    $description = $_POST['description'];
    $is_hot = isset($_POST['is_hot']) ? 1 : 0;
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    
    // Xử lý upload ảnh
    $image_names = [];
    if(isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $target_dir = "../uploads/cars/";
        if(!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        foreach($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            $file_name = time() . '_' . $_FILES['images']['name'][$key];
            $target_file = $target_dir . $file_name;
            if(move_uploaded_file($tmp_name, $target_file)) {
                $image_names[] = $file_name;
            }
        }
    }
    
    $images = implode(',', $image_names);
    
    $sql = "INSERT INTO cars (name, brand, model, year, price, mileage, fuel_type, transmission, color, description, images, is_hot, is_popular, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$name, $brand, $model, $year, $price, $mileage, $fuel_type, $transmission, $color, $description, $images, $is_hot, $is_popular]);
    
    header("Location: manage_cars.php");
    exit();
}

// Lấy danh sách xe
$cars = $conn->query("SELECT * FROM cars ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../includes/header.php'; ?>

<div class="container mt-5">
    <h2>Quản lý xe</h2>
    
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addCarModal">
        <i class="fas fa-plus"></i> Thêm xe mới
    </button>
    
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Hình ảnh</th>
                <th>Tên xe</th>
                <th>Hãng</th>
                <th>Giá</th>
                <th>Hot</th>
                <th>Phổ biến</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($cars as $car): ?>
            <tr>
                <td><?php echo $car['id']; ?></td>
                <td>
                    <?php 
                    $images = explode(',', $car['images']);
                    if(!empty($images[0])): 
                    ?>
                        <img src="../uploads/cars/<?php echo $images[0]; ?>" width="50" height="50" style="object-fit: cover;">
                    <?php endif; ?>
                </td>
                <td><?php echo $car['name']; ?></td>
                <td><?php echo $car['brand']; ?></td>
                <td><?php echo number_format($car['price']); ?> VND</td>
                <td><?php echo $car['is_hot'] ? '✓' : '✗'; ?></td>
                <td><?php echo $car['is_popular'] ? '✓' : '✗'; ?></td>
                <td>
                    <a href="edit_car.php?id=<?php echo $car['id']; ?>" class="btn btn-sm btn-warning">Sửa</a>
                    <a href="?delete=<?php echo $car['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa xe này?')">Xóa</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal thêm xe -->
<div class="modal fade" id="addCarModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm xe mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Tên xe *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Hãng xe *</label>
                            <input type="text" name="brand" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Model *</label>
                            <input type="text" name="model" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Năm sản xuất *</label>
                            <input type="number" name="year" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Giá (VND) *</label>
                            <input type="number" name="price" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Số km *</label>
                            <input type="number" name="mileage" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label>Nhiên liệu</label>
                            <select name="fuel_type" class="form-control">
                                <option value="Xăng">Xăng</option>
                                <option value="Dầu">Dầu</option>
                                <option value="Điện">Điện</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Hộp số</label>
                            <select name="transmission" class="form-control">
                                <option value="Tự động">Tự động</option>
                                <option value="Số sàn">Số sàn</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Màu sắc</label>
                            <input type="text" name="color" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Mô tả</label>
                        <textarea name="description" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Hình ảnh</label>
                        <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_hot" class="form-check-input" id="is_hot">
                                <label class="form-check-label" for="is_hot">Xe Hot</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="is_popular" class="form-check-input" id="is_popular">
                                <label class="form-check-label" for="is_popular">Xe Phổ biến</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" name="add_car" class="btn btn-primary">Thêm xe</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>