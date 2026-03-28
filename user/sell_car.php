<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

if($_SESSION['role'] != 'user') {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $price = $_POST['price'];
    $mileage = $_POST['mileage'];
    $description = $_POST['description'];
    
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
    
    $sql = "INSERT INTO community_cars (user_id, title, brand, model, year, price, mileage, description, images) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$_SESSION['user_id'], $title, $brand, $model, $year, $price, $mileage, $description, $images])) {
        $success = "Đăng tin thành công! Tin của bạn sẽ được duyệt trước khi hiển thị.";
    } else {
        $error = "Có lỗi xảy ra, vui lòng thử lại!";
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h3 class="mb-0"><i class="fas fa-plus-circle"></i> Đăng bán ô tô cũ</h3>
                </div>
                <div class="card-body">
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label>Tiêu đề *</label>
                            <input type="text" name="title" class="form-control" required>
                            <small class="text-muted">Ví dụ: Toyota Camry 2020 chính chủ</small>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Hãng xe *</label>
                                <select name="brand" class="form-control" required>
                                    <option value="">Chọn hãng xe</option>
                                    <option value="Toyota">Toyota</option>
                                    <option value="Honda">Honda</option>
                                    <option value="Hyundai">Hyundai</option>
                                    <option value="Kia">Kia</option>
                                    <option value="Mazda">Mazda</option>
                                    <option value="Ford">Ford</option>
                                    <option value="VinFast">VinFast</option>
                                    <option value="Mercedes">Mercedes</option>
                                    <option value="BMW">BMW</option>
                                    <option value="Audi">Audi</option>
                                    <option value="Khác">Khác</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Model *</label>
                                <input type="text" name="model" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Năm sản xuất *</label>
                                <input type="number" name="year" class="form-control" required min="1980" max="<?php echo date('Y'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Giá bán (VND) *</label>
                                <input type="number" name="price" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Số km đã đi *</label>
                            <input type="number" name="mileage" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Mô tả chi tiết *</label>
                            <textarea name="description" rows="5" class="form-control" required placeholder="Mô tả chi tiết về xe: tình trạng, phụ kiện, bảo hành..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Hình ảnh xe (có thể chọn nhiều ảnh)</label>
                            <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                            <small class="text-muted">Chọn ít nhất 1 ảnh, hỗ trợ jpg, png, gif</small>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Lưu ý: Bài đăng sẽ được kiểm duyệt trước khi hiển thị công khai.
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-paper-plane"></i> Đăng tin
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary w-100 mt-2">
                            <i class="fas fa-arrow-left"></i> Quay lại
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>