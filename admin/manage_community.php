<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Khởi tạo session an toàn
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ==================== XỬ LÝ CÁC SỰ KIỆN ====================

// 1. Gỡ bài đơn
if(isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $reason = isset($_GET['reason']) ? trim($_GET['reason']) : 'Vi phạm quy định cộng đồng';
    
    try {
        // Lấy thông tin bài đăng trước khi xóa
        $getCar = $conn->prepare("SELECT c.*, u.username, u.email FROM community_cars c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
        $getCar->execute([$id]);
        $car = $getCar->fetch(PDO::FETCH_ASSOC);
        
        if($car) {
            // Xóa bài đăng
            $delete = $conn->prepare("DELETE FROM community_cars WHERE id = ?");
            if($delete->execute([$id])) {
                // Ghi log
                $log = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_id, target_type, reason, details) VALUES (?, 'remove_post', ?, 'community_car', ?, ?)");
                $log->execute([
                    $_SESSION['user_id'],
                    $id,
                    $reason,
                    json_encode(['title' => $car['title'], 'username' => $car['username']])
                ]);
                
                $_SESSION['success_message'] = "✅ Đã gỡ bài đăng #{$id} của user '{$car['username']}'<br>📝 Lý do: " . htmlspecialchars($reason);
            } else {
                $_SESSION['error_message'] = "❌ Không thể xóa bài đăng!";
            }
        } else {
            $_SESSION['error_message'] = "❌ Không tìm thấy bài đăng!";
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "❌ Lỗi database: " . $e->getMessage();
    }
    
    header("Location: manage_community.php");
    exit();
}

// 2. Gỡ nhiều bài cùng lúc
if(isset($_POST['action']) && $_POST['action'] == 'bulk_remove') {
    $ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
    $reason = isset($_POST['bulk_reason']) ? trim($_POST['bulk_reason']) : 'Vi phạm quy định';
    
    if(!empty($ids)) {
        $success_count = 0;
        $failed_ids = [];
        
        foreach($ids as $id) {
            try {
                $delete = $conn->prepare("DELETE FROM community_cars WHERE id = ?");
                if($delete->execute([$id])) {
                    $success_count++;
                    // Ghi log cho từng bài
                    $log = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_id, target_type, reason) VALUES (?, 'bulk_remove', ?, 'community_car', ?)");
                    $log->execute([$_SESSION['user_id'], $id, $reason]);
                } else {
                    $failed_ids[] = $id;
                }
            } catch(PDOException $e) {
                $failed_ids[] = $id;
            }
        }
        
        if($success_count > 0) {
            $_SESSION['success_message'] = "✅ Đã gỡ {$success_count} bài đăng thành công!";
        }
        if(!empty($failed_ids)) {
            $_SESSION['error_message'] = "⚠️ Không thể gỡ các bài ID: " . implode(', ', $failed_ids);
        }
    } else {
        $_SESSION['error_message'] = "⚠️ Vui lòng chọn ít nhất một bài đăng!";
    }
    
    header("Location: manage_community.php");
    exit();
}

// 3. Khóa user (có xóa toàn bộ bài đăng)
if(isset($_GET['action']) && $_GET['action'] == 'ban_user' && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $reason = isset($_GET['reason']) ? trim($_GET['reason']) : 'Vi phạm quy định cộng đồng nhiều lần';
    $ban_duration = isset($_GET['duration']) ? (int)$_GET['duration'] : 0; // 0 = vĩnh viễn
    
    try {
        // Kiểm tra user tồn tại
        $checkUser = $conn->prepare("SELECT username, email FROM users WHERE id = ? AND role = 'user'");
        $checkUser->execute([$user_id]);
        $user = $checkUser->fetch();
        
        if($user) {
            // Cập nhật status user
            $ban_until = $ban_duration > 0 ? date('Y-m-d H:i:s', strtotime("+{$ban_duration} days")) : null;
            $update = $conn->prepare("UPDATE users SET status = 'banned', ban_reason = ?, banned_at = NOW(), ban_until = ? WHERE id = ?");
            $update->execute([$reason, $ban_until, $user_id]);
            
            // Xóa tất cả bài đăng của user bị khóa
            $deletePosts = $conn->prepare("DELETE FROM community_cars WHERE user_id = ?");
            $deleted_count = $deletePosts->execute([$user_id]) ? $deletePosts->rowCount() : 0;
            
            // Ghi log
            $log = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_id, target_type, reason, details) VALUES (?, 'ban_user', ?, 'user', ?, ?)");
            $log->execute([
                $_SESSION['user_id'],
                $user_id,
                $reason,
                json_encode(['username' => $user['username'], 'deleted_posts' => $deleted_count, 'duration' => $ban_duration])
            ]);
            
            $_SESSION['success_message'] = "🔒 Đã khóa tài khoản '{$user['username']}'<br>📝 Lý do: " . htmlspecialchars($reason) . "<br>🗑️ Đã xóa {$deleted_count} bài đăng của user này.";
        } else {
            $_SESSION['error_message'] = "❌ Không tìm thấy user hoặc user là Admin!";
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "❌ Lỗi database: " . $e->getMessage();
    }
    
    header("Location: manage_community.php");
    exit();
}

// 4. Mở khóa user
if(isset($_GET['action']) && $_GET['action'] == 'unban_user' && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    
    try {
        $update = $conn->prepare("UPDATE users SET status = 'active', ban_reason = NULL, banned_at = NULL, ban_until = NULL WHERE id = ? AND role = 'user'");
        $update->execute([$user_id]);
        
        // Ghi log
        $log = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_id, target_type, reason) VALUES (?, 'unban_user', ?, 'user', 'Mở khóa tài khoản')");
        $log->execute([$_SESSION['user_id'], $user_id]);
        
        $_SESSION['success_message'] = "🔓 Đã mở khóa tài khoản ID #{$user_id}";
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "❌ Lỗi database: " . $e->getMessage();
    }
    
    header("Location: manage_community.php");
    exit();
}

// 5. Xem chi tiết bài đăng (AJAX)
if(isset($_GET['ajax']) && $_GET['ajax'] == 'detail' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("SELECT c.*, u.username, u.email, u.phone, u.fullname, u.status as user_status 
                            FROM community_cars c 
                            JOIN users u ON c.user_id = u.id 
                            WHERE c.id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($post) {
        header('Content-Type: text/html; charset=utf-8');
        ?>
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <?php 
                    $images = explode(',', $post['images']);
                    if(!empty($images[0]) && $images[0] != ''): 
                    ?>
                    <div id="carDetailImages" class="carousel slide" data-bs-ride="carousel">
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
                        <button class="carousel-control-prev" type="button" data-bs-target="#carDetailImages" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#carDetailImages" data-bs-slide="next">
                            <span class="carousel-control-next-icon"></span>
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="bg-light text-center py-5 rounded">
                        <i class="fas fa-image fa-4x text-muted"></i>
                        <p class="mt-2 text-muted">Không có hình ảnh</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <h4><?php echo htmlspecialchars($post['title']); ?></h4>
                    <table class="table table-sm table-bordered">
                        <tr>
                            <th width="40%">Người đăng:</th>
                            <td>
                                <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                                <?php if($post['user_status'] == 'banned'): ?>
                                    <span class="badge bg-danger ms-2">Đã khóa</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr><th>Họ tên:</th><td><?php echo htmlspecialchars($post['fullname']); ?></td></tr>
                        <tr><th>Email:</th><td><?php echo $post['email']; ?></td></tr>
                        <tr><th>Số điện thoại:</th><td><?php echo $post['phone']; ?></td></tr>
                        <tr><th>Hãng xe:</th><td><?php echo $post['brand']; ?></td></tr>
                        <tr><th>Năm sản xuất:</th><td><?php echo $post['year']; ?></td></tr>
                        <tr><th>Số km:</th><td><?php echo number_format($post['mileage']); ?> km</td></tr>
                        <tr><th>Giá bán:</th><td class="text-danger fw-bold"><?php echo number_format($post['price']); ?> VND</td></tr>
                        <tr><th>Ngày đăng:</th><td><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></td></tr>
                    </table>
                    <div class="mt-3">
                        <h6>Mô tả chi tiết:</h6>
                        <div class="border p-2 rounded bg-light" style="max-height: 150px; overflow-y: auto;">
                            <?php echo nl2br(htmlspecialchars($post['description'])); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    } else {
        echo '<div class="alert alert-danger">Không tìm thấy bài đăng</div>';
    }
    exit();
}

// 6. Tìm kiếm bài đăng
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Xây dựng câu truy vấn
$where_conditions = ["c.status = 'approved'"];
$params = [];

if(!empty($search)) {
    $where_conditions[] = "(c.title LIKE ? OR c.brand LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if($status_filter == 'banned_users') {
    $where_conditions[] = "u.status = 'banned'";
} elseif($status_filter == 'active_users') {
    $where_conditions[] = "(u.status = 'active' OR u.status IS NULL)";
}

$where_clause = implode(' AND ', $where_conditions);

// Đếm tổng số bài
$countSql = "SELECT COUNT(*) FROM community_cars c 
             JOIN users u ON c.user_id = u.id 
             WHERE $where_clause";
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Lấy danh sách bài đăng
$sql = "SELECT c.*, u.username, u.email, u.phone, u.status as user_status 
        FROM community_cars c 
        JOIN users u ON c.user_id = u.id 
        WHERE $where_clause 
        ORDER BY c.created_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$community_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách user bị khóa (cho filter)
$banned_users = $conn->query("SELECT id, username, ban_reason, banned_at FROM users WHERE status = 'banned' ORDER BY banned_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Lấy thông báo
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Thống kê
$stats = [
    'total_posts' => $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'approved'")->fetchColumn(),
    'total_users' => $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND (status = 'active' OR status IS NULL)")->fetchColumn(),
    'total_banned' => $conn->query("SELECT COUNT(*) FROM users WHERE status = 'banned'")->fetchColumn(),
    'today_posts' => $conn->query("SELECT COUNT(*) FROM community_cars WHERE DATE(created_at) = CURDATE() AND status = 'approved'")->fetchColumn()
];
?>

<?php require_once '../includes/header.php'; ?>

<style>
.post-card { transition: transform 0.2s; margin-bottom: 20px; }
.post-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.status-badge { padding: 3px 8px; border-radius: 15px; font-size: 11px; font-weight: bold; }
.status-active { background-color: #28a745; color: white; }
.status-banned { background-color: #dc3545; color: white; }
.post-image { width: 100%; height: 180px; object-fit: cover; border-radius: 5px; }
.user-info { border-left: 3px solid #007bff; padding-left: 10px; margin: 10px 0; }
.filter-active { background-color: #007bff !important; color: white !important; }
</style>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Sidebar thống kê -->
        <div class="col-md-3">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line"></i> Thống kê cộng đồng</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted">Tổng số bài đăng</label>
                        <h3 class="mb-0"><?php echo $stats['total_posts']; ?></h3>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted">Bài đăng hôm nay</label>
                        <h3 class="mb-0 text-success"><?php echo $stats['today_posts']; ?></h3>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted">Thành viên hoạt động</label>
                        <h3 class="mb-0"><?php echo $stats['total_users']; ?></h3>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted">Thành viên bị khóa</label>
                        <h3 class="mb-0 text-danger"><?php echo $stats['total_banned']; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="fas fa-gavel"></i> Công cụ quản lý</h5>
                </div>
                <div class="card-body">
                    <button class="btn btn-danger w-100 mb-2" onclick="showBulkRemoveModal()">
                        <i class="fas fa-trash-alt"></i> Gỡ nhiều bài
                    </button>
                    <a href="manage_users.php?filter=banned" class="btn btn-info w-100 mb-2">
                        <i class="fas fa-users-slash"></i> Quản lý user bị khóa
                    </a>
                    <button class="btn btn-secondary w-100" onclick="viewAdminLogs()">
                        <i class="fas fa-history"></i> Xem lịch sử thao tác
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Danh sách bài đăng -->
        <div class="col-md-9">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i> Quản lý bài đăng cộng đồng
                        </h5>
                        <div class="d-flex mt-2 mt-md-0">
                            <form method="GET" class="d-flex me-2">
                                <input type="text" name="search" class="form-control form-control-sm me-2" 
                                       placeholder="Tìm kiếm..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-filter"></i> Lọc
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item <?php echo $status_filter == 'all' ? 'active' : ''; ?>" href="?status=all">Tất cả</a></li>
                                    <li><a class="dropdown-item <?php echo $status_filter == 'active_users' ? 'active' : ''; ?>" href="?status=active_users">User hoạt động</a></li>
                                    <li><a class="dropdown-item <?php echo $status_filter == 'banned_users' ? 'active' : ''; ?>" href="?status=banned_users">User bị khóa</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Thông báo -->
                    <?php if($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="bulkRemoveForm">
                        <input type="hidden" name="action" value="bulk_remove">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="40"><input type="checkbox" id="selectAll" onclick="toggleSelectAll()"></th>
                                        <th width="60">ID</th>
                                        <th width="100">Hình ảnh</th>
                                        <th>Thông tin xe</th>
                                        <th>Người đăng</th>
                                        <th>Giá</th>
                                        <th>Ngày đăng</th>
                                        <th width="120">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($community_posts)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">Không có bài đăng nào</p>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach($community_posts as $post): 
                                            $images = explode(',', $post['images']);
                                            $first_image = !empty($images[0]) ? $images[0] : null;
                                        ?>
                                        <tr>
                                            <td><input type="checkbox" name="selected_ids[]" value="<?php echo $post['id']; ?>" class="post-checkbox"></td>
                                            <td>#<?php echo $post['id']; ?></td>
                                            <td>
                                                <?php if($first_image): ?>
                                                    <img src="../uploads/cars/<?php echo $first_image; ?>" 
                                                         style="width: 80px; height: 60px; object-fit: cover; border-radius: 5px;">
                                                <?php else: ?>
                                                    <div class="bg-light text-center py-3" style="width: 80px;">
                                                        <i class="fas fa-car fa-2x text-secondary"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($post['title']); ?></strong><br>
                                                <small class="text-muted">
                                                    <i class="fas fa-tag"></i> <?php echo $post['brand']; ?> |
                                                    <i class="fas fa-calendar"></i> <?php echo $post['year']; ?> |
                                                    <i class="fas fa-road"></i> <?php echo number_format($post['mileage']); ?> km
                                                </small>
                                            </td>
                                            <td>
                                                <div class="user-info">
                                                    <strong><?php echo htmlspecialchars($post['username']); ?></strong><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-phone"></i> <?php echo $post['phone']; ?>
                                                    </small>
                                                    <div class="mt-1">
                                                        <?php if($post['user_status'] == 'banned'): ?>
                                                            <span class="status-badge status-banned">Đã khóa</span>
                                                        <?php else: ?>
                                                            <span class="status-badge status-active">Hoạt động</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-danger fw-bold">
                                                <?php echo number_format($post['price']); ?> VND
                                            </td>
                                            <td>
                                                <small><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></small><br>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($post['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-info mb-1 w-100" onclick="viewDetail(<?php echo $post['id']; ?>)">
                                                    <i class="fas fa-eye"></i> Xem
                                                </button>
                                                <button class="btn btn-sm btn-danger mb-1 w-100" onclick="removePost(<?php echo $post['id']; ?>, '<?php echo addslashes($post['title']); ?>', '<?php echo addslashes($post['username']); ?>')">
                                                    <i class="fas fa-trash-alt"></i> Gỡ
                                                </button>
                                                <?php if($post['user_status'] != 'banned'): ?>
                                                <button class="btn btn-sm btn-warning w-100" onclick="banUser(<?php echo $post['user_id']; ?>, '<?php echo addslashes($post['username']); ?>')">
                                                    <i class="fas fa-ban"></i> Khóa user
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                    
                    <!-- Phân trang -->
                    <?php if($totalPages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">«</a>
                            </li>
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for($i = $start; $i <= $end; $i++): 
                            ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>">»</a>
                            </li>
                        </ul>
                    </nav>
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
                <h5 class="modal-title"><i class="fas fa-car"></i> Chi tiết bài đăng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary"></div>
                    <p class="mt-2">Đang tải...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal gỡ bài với lý do -->
<div class="modal fade" id="removeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Gỡ bài đăng</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn gỡ bài đăng: <strong id="removeTitle"></strong>?</p>
                <p><strong>Người đăng:</strong> <span id="removeUsername"></span></p>
                <div class="mb-3">
                    <label>Lý do gỡ bài:</label>
                    <select id="removeReason" class="form-control">
                        <option value="Vi phạm quy định đăng tin">Vi phạm quy định đăng tin</option>
                        <option value="Nội dung không phù hợp">Nội dung không phù hợp</option>
                        <option value="Thông tin sai sự thật">Thông tin sai sự thật</option>
                        <option value="Hình ảnh không phù hợp">Hình ảnh không phù hợp</option>
                        <option value="Spam">Spam</option>
                        <option value="Đã bán xe">Đã bán xe</option>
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
                <button type="button" class="btn btn-danger" id="confirmRemoveBtn">Gỡ bài</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal gỡ nhiều bài -->
<div class="modal fade" id="bulkRemoveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-trash-alt"></i> Gỡ nhiều bài đăng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="bulk_remove">
                <div class="modal-body">
                    <p>Bạn đã chọn <span id="selectedCount">0</span> bài đăng để gỡ.</p>
                    <div class="mb-3">
                        <label>Lý do gỡ bài:</label>
                        <select name="bulk_reason" class="form-control" required>
                            <option value="Vi phạm quy định">Vi phạm quy định</option>
                            <option value="Spam">Spam</option>
                            <option value="Nội dung không phù hợp">Nội dung không phù hợp</option>
                            <option value="Khác">Khác</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger">Gỡ bài đã chọn</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal khóa user -->
<div class="modal fade" id="banUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-ban"></i> Khóa tài khoản</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn khóa tài khoản: <strong id="banUsername"></strong>?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> Lưu ý: Hành động này sẽ:
                    <ul class="mb-0 mt-2">
                        <li>Khóa tài khoản người dùng</li>
                        <li>Xóa toàn bộ bài đăng của user này</li>
                        <li>Không thể đăng nhập lại</li>
                    </ul>
                </div>
                <div class="mb-3">
                    <label>Lý do khóa:</label>
                    <input type="text" id="banReason" class="form-control" value="Vi phạm quy định cộng đồng nhiều lần">
                </div>
                <div class="mb-3">
                    <label>Thời gian khóa:</label>
                    <select id="banDuration" class="form-control">
                        <option value="0">Vĩnh viễn</option>
                        <option value="7">7 ngày</option>
                        <option value="30">30 ngày</option>
                        <option value="90">90 ngày</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmBanBtn">Khóa tài khoản</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let removeId = null;
let banUserId = null;

// Xem chi tiết
function viewDetail(id) {
    fetch('manage_community.php?ajax=detail&id=' + id)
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

// Gỡ bài
function removePost(id, title, username) {
    removeId = id;
    document.getElementById('removeTitle').innerText = title;
    document.getElementById('removeUsername').innerText = username;
    document.getElementById('removeReason').value = 'Vi phạm quy định đăng tin';
    document.getElementById('otherReasonDiv').style.display = 'none';
    var removeModal = new bootstrap.Modal(document.getElementById('removeModal'));
    removeModal.show();
}

// Xác nhận gỡ bài
document.getElementById('confirmRemoveBtn').onclick = function() {
    if(removeId) {
        let reason = document.getElementById('removeReason').value;
        if(reason === 'Khác') {
            reason = document.getElementById('otherReason').value;
            if(reason.trim() === '') {
                Swal.fire('Lỗi', 'Vui lòng nhập lý do', 'error');
                return;
            }
        }
        window.location.href = 'manage_community.php?action=remove&id=' + removeId + '&reason=' + encodeURIComponent(reason);
    }
};

// Hiển thị ô nhập lý do khác
document.getElementById('removeReason').onchange = function() {
    var otherDiv = document.getElementById('otherReasonDiv');
    otherDiv.style.display = this.value === 'Khác' ? 'block' : 'none';
};

// Khóa user
function banUser(userId, username) {
    banUserId = userId;
    document.getElementById('banUsername').innerText = username;
    document.getElementById('banReason').value = 'Vi phạm quy định cộng đồng nhiều lần';
    document.getElementById('banDuration').value = '0';
    var banModal = new bootstrap.Modal(document.getElementById('banUserModal'));
    banModal.show();
}

// Xác nhận khóa user
document.getElementById('confirmBanBtn').onclick = function() {
    if(banUserId) {
        let reason = document.getElementById('banReason').value;
        let duration = document.getElementById('banDuration').value;
        if(reason.trim() === '') {
            Swal.fire('Lỗi', 'Vui lòng nhập lý do khóa', 'error');
            return;
        }
        window.location.href = 'manage_community.php?action=ban_user&user_id=' + banUserId + '&reason=' + encodeURIComponent(reason) + '&duration=' + duration;
    }
};

// Chọn tất cả
function toggleSelectAll() {
    var selectAll = document.getElementById('selectAll');
    var checkboxes = document.getElementsByClassName('post-checkbox');
    for(var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = selectAll.checked;
    }
    updateSelectedCount();
}

// Cập nhật số lượng đã chọn
function updateSelectedCount() {
    var checkboxes = document.getElementsByClassName('post-checkbox');
    var count = 0;
    for(var i = 0; i < checkboxes.length; i++) {
        if(checkboxes[i].checked) count++;
    }
    var selectedCountSpan = document.getElementById('selectedCount');
    if(selectedCountSpan) selectedCountSpan.innerText = count;
}

// Hiển thị modal gỡ nhiều bài
function showBulkRemoveModal() {
    var checkboxes = document.getElementsByClassName('post-checkbox');
    var selected = [];
    for(var i = 0; i < checkboxes.length; i++) {
        if(checkboxes[i].checked) selected.push(checkboxes[i].value);
    }
    
    if(selected.length === 0) {
        Swal.fire('Thông báo', 'Vui lòng chọn ít nhất một bài đăng', 'warning');
        return;
    }
    
    document.getElementById('selectedCount').innerText = selected.length;
    var bulkModal = new bootstrap.Modal(document.getElementById('bulkRemoveModal'));
    bulkModal.show();
}

// Xem lịch sử admin logs
function viewAdminLogs() {
    Swal.fire({
        title: 'Lịch sử thao tác',
        html: '<div class="text-center"><div class="spinner-border"></div><br>Đang tải...</div>',
        width: '800px',
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: 'Đóng'
    });
    
    fetch('admin_logs.php')
        .then(response => response.text())
        .then(data => {
            Swal.fire({
                title: '📋 Lịch sử thao tác',
                html: '<div style="max-height: 500px; overflow-y: auto;">' + data + '</div>',
                width: '800px',
                confirmButtonText: 'Đóng'
            });
        })
        .catch(() => {
            Swal.fire('Lỗi', 'Không thể tải lịch sử', 'error');
        });
}

// Gán sự kiện cho checkboxes
document.querySelectorAll('.post-checkbox').forEach(cb => {
    cb.addEventListener('change', updateSelectedCount);
});

// Khởi tạo
updateSelectedCount();
</script>

<?php require_once '../includes/footer.php'; ?>