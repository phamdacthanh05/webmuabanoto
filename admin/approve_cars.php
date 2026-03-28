<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Xử lý duyệt tin
if(isset($_GET['approve'])) {
    $id = $_GET['approve'];
    $stmt = $conn->prepare("UPDATE community_cars SET status = 'approved' WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: approve_cars.php");
    exit();
}

// Xử lý từ chối (xóa luôn)
if(isset($_GET['reject'])) {
    $id = $_GET['reject'];
    $stmt = $conn->prepare("DELETE FROM community_cars WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: approve_cars.php");
    exit();
}

// Xử lý xóa bài đã duyệt
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $reason = isset($_GET['reason']) ? $_GET['reason'] : 'Vi phạm quy định';
    
    // Lấy thông tin bài đăng trước khi xóa để log
    $getCar = $conn->prepare("SELECT * FROM community_cars WHERE id = ?");
    $getCar->execute([$id]);
    $car = $getCar->fetch(PDO::FETCH_ASSOC);
    
    if($car) {
        // Xóa bài đăng
        $delete = $conn->prepare("DELETE FROM community_cars WHERE id = ?");
        if($delete->execute([$id])) {
            // Có thể ghi log hoặc gửi email thông báo cho user
            // Tạo thông báo trong session
            session_start();
            $_SESSION['delete_message'] = "Đã xóa bài đăng ID: $id - Lý do: $reason";
        }
    }
    
    header("Location: approve_cars.php");
    exit();
}

// Xử lý xóa nhiều bài cùng lúc
if(isset($_POST['delete_multiple'])) {
    $ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
    if(!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("DELETE FROM community_cars WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $_SESSION['delete_message'] = "Đã xóa " . count($ids) . " bài đăng";
    }
    header("Location: approve_cars.php");
    exit();
}

// Lấy danh sách xe chờ duyệt
$pending = $conn->query("SELECT c.*, u.username, u.email, u.phone 
                         FROM community_cars c 
                         JOIN users u ON c.user_id = u.id 
                         WHERE c.status = 'pending' 
                         ORDER BY c.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách đã duyệt
$approved = $conn->query("SELECT c.*, u.username, u.email, u.phone 
                          FROM community_cars c 
                          JOIN users u ON c.user_id = u.id 
                          WHERE c.status = 'approved' 
                          ORDER BY c.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Kiểm tra thông báo
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$delete_message = isset($_SESSION['delete_message']) ? $_SESSION['delete_message'] : '';
unset($_SESSION['delete_message']);
?>

<?php require_once '../includes/header.php'; ?>

<div class="container mt-5">
    <h2>Quản lý tin đăng bán xe cũ</h2>
    
    <?php if($delete_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?php echo $delete_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link active" data-bs-toggle="tab" href="#pending">
                <i class="fas fa-clock"></i> Chờ duyệt (<?php echo count($pending); ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="tab" href="#approved">
                <i class="fas fa-check-circle"></i> Đã duyệt (<?php echo count($approved); ?>)
            </a>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Tab chờ duyệt -->
        <div class="tab-pane fade show active" id="pending">
            <div class="row">
                <?php if(empty($pending)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">Không có tin chờ duyệt</div>
                    </div>
                <?php else: ?>
                    <?php foreach($pending as $car): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card border-warning">
                            <div class="card-header bg-warning">
                                <strong>
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($car['username']); ?>
                                </strong>
                                <small class="float-end">
                                    <i class="fas fa-calendar"></i> <?php echo $car['created_at']; ?>
                                </small>
                            </div>
                            <div class="card-body">
                                <h5><?php echo htmlspecialchars($car['title']); ?></h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p>
                                            <strong><i class="fas fa-car"></i> Hãng:</strong> <?php echo $car['brand']; ?><br>
                                            <strong><i class="fas fa-calendar-alt"></i> Năm:</strong> <?php echo $car['year']; ?><br>
                                            <strong><i class="fas fa-dollar-sign"></i> Giá:</strong> <?php echo number_format($car['price']); ?> VND
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p>
                                            <strong><i class="fas fa-road"></i> Số km:</strong> <?php echo number_format($car['mileage']); ?> km<br>
                                            <strong><i class="fas fa-phone"></i> SĐT:</strong> <?php echo $car['phone']; ?>
                                        </p>
                                    </div>
                                </div>
                                <p><strong><i class="fas fa-align-left"></i> Mô tả:</strong> <?php echo substr($car['description'], 0, 150); ?>...</p>
                                
                                <?php 
                                $images = explode(',', $car['images']);
                                if(!empty($images[0]) && $images[0] != ''): 
                                ?>
                                <div class="mb-2">
                                    <img src="../uploads/cars/<?php echo $images[0]; ?>" width="100" height="80" style="object-fit: cover;" class="rounded">
                                    <?php if(count($images) > 1): ?>
                                        <span class="badge bg-secondary">+<?php echo count($images)-1; ?> ảnh</span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="mt-3">
                                    <a href="?approve=<?php echo $car['id']; ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-check"></i> Duyệt
                                    </a>
                                    <a href="?reject=<?php echo $car['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Từ chối và xóa tin này?')">
                                        <i class="fas fa-times"></i> Từ chối
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tab đã duyệt -->
        <div class="tab-pane fade" id="approved">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="POST" id="deleteMultipleForm">
                        <button type="button" class="btn btn-danger btn-sm mb-3" onclick="deleteSelected()">
                            <i class="fas fa-trash-alt"></i> Xóa bài đã chọn
                        </button>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="50">
                                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll()">
                                        </th>
                                        <th>ID</th>
                                        <th>Người đăng</th>
                                        <th>Tiêu đề</th>
                                        <th>Giá</th>
                                        <th>Ngày đăng</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($approved as $car): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_ids[]" value="<?php echo $car['id']; ?>" class="car-checkbox">
                                        </td>
                                        <td><?php echo $car['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($car['username']); ?></strong><br>
                                            <small class="text-muted"><?php echo $car['phone']; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($car['title']); ?></td>
                                        <td class="text-danger"><?php echo number_format($car['price']); ?> VND</td>
                                        <td><small><?php echo $car['created_at']; ?></small></td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="deletePost(<?php echo $car['id']; ?>, '<?php echo htmlspecialchars($car['title']); ?>')">
                                                <i class="fas fa-trash-alt"></i> Xóa
                                            </button>
                                            <button type="button" class="btn btn-info btn-sm" onclick="viewDetail(<?php echo $car['id']; ?>)">
                                                <i class="fas fa-eye"></i> Xem
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" name="delete_multiple" value="1">
                    </form>
                    
                    <?php if(empty($approved)): ?>
                        <div class="alert alert-info">Chưa có tin đăng nào được duyệt</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal xem chi tiết -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chi tiết bài đăng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                Đang tải...
            </div>
        </div>
    </div>
</div>

<!-- Modal xóa với lý do -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i> Xóa bài đăng
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn xóa bài đăng: <strong id="deleteTitle"></strong>?</p>
                <div class="mb-3">
                    <label>Lý do xóa (sẽ hiển thị cho người dùng):</label>
                    <select id="deleteReason" class="form-control">
                        <option value="Vi phạm quy định đăng tin">Vi phạm quy định đăng tin</option>
                        <option value="Nội dung không phù hợp">Nội dung không phù hợp</option>
                        <option value="Thông tin sai sự thật">Thông tin sai sự thật</option>
                        <option value="Đã bán xe">Đã bán xe</option>
                        <option value="Người dùng yêu cầu xóa">Người dùng yêu cầu xóa</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>
                <div class="mb-3" id="otherReasonDiv" style="display:none;">
                    <label>Ghi rõ lý do:</label>
                    <textarea id="otherReason" class="form-control" rows="2" placeholder="Nhập lý do chi tiết..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Xóa bài đăng</button>
            </div>
        </div>
    </div>
</div>

<script>
let deleteId = null;

// Hiển thị modal xóa
function deletePost(id, title) {
    deleteId = id;
    document.getElementById('deleteTitle').innerText = title;
    var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
}

// Xử lý xóa khi xác nhận
document.getElementById('confirmDeleteBtn').onclick = function() {
    if(deleteId) {
        let reason = document.getElementById('deleteReason').value;
        if(reason === 'Khác') {
            reason = document.getElementById('otherReason').value;
            if(reason.trim() === '') {
                alert('Vui lòng nhập lý do xóa');
                return;
            }
        }
        window.location.href = '?delete=' + deleteId + '&reason=' + encodeURIComponent(reason);
    }
};

// Hiện/ẩn ô nhập lý do khác
document.getElementById('deleteReason').onchange = function() {
    var otherDiv = document.getElementById('otherReasonDiv');
    if(this.value === 'Khác') {
        otherDiv.style.display = 'block';
    } else {
        otherDiv.style.display = 'none';
    }
};

// Xem chi tiết
function viewDetail(id) {
    fetch('get_car_detail.php?id=' + id)
        .then(response => response.text())
        .then(data => {
            document.getElementById('detailContent').innerHTML = data;
            var detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
            detailModal.show();
        })
        .catch(error => {
            document.getElementById('detailContent').innerHTML = '<div class="alert alert-danger">Lỗi tải dữ liệu</div>';
        });
}

// Chọn tất cả
function toggleSelectAll() {
    var selectAll = document.getElementById('selectAll');
    var checkboxes = document.getElementsByClassName('car-checkbox');
    for(var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = selectAll.checked;
    }
}

// Xóa các bài đã chọn
function deleteSelected() {
    var checkboxes = document.getElementsByClassName('car-checkbox');
    var selected = [];
    for(var i = 0; i < checkboxes.length; i++) {
        if(checkboxes[i].checked) {
            selected.push(checkboxes[i].value);
        }
    }
    
    if(selected.length === 0) {
        Swal.fire('Thông báo', 'Vui lòng chọn ít nhất một bài đăng', 'warning');
        return;
    }
    
    Swal.fire({
        title: 'Xác nhận xóa',
        text: 'Bạn có chắc chắn muốn xóa ' + selected.length + ' bài đăng?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            // Thêm input hidden vào form
            var form = document.getElementById('deleteMultipleForm');
            for(var i = 0; i < selected.length; i++) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_ids[]';
                input.value = selected[i];
                form.appendChild(input);
            }
            form.submit();
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>