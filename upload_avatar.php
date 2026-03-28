<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Lấy thông tin avatar cho menu
$avatar_display = '';
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

if(isset($_SESSION['user_id'])) {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $avatar = $stmt->fetchColumn();
        
        if($avatar && file_exists('uploads/avatars/' . $avatar)) {
            $avatar_display = '<img id="navbarAvatar" src="uploads/avatars/' . $avatar . '?t=' . time() . '" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 8px;">';
        } else {
            $avatar_display = '<div id="navbarAvatar" class="user-avatar">' . strtoupper(substr($username, 0, 1)) . '</div>';
        }
    } catch(Exception $e) {
        $avatar_display = '<div id="navbarAvatar" class="user-avatar">' . strtoupper(substr($username, 0, 1)) . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTO Store - Website Bán Ô Tô</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* Menu dropdown styles */
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .dropdown-menu {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            padding: 8px 0;
            margin-top: 8px;
            animation: fadeInDown 0.3s ease;
        }
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .dropdown-item {
            padding: 10px 20px;
            transition: all 0.3s;
            font-size: 14px;
        }
        .dropdown-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }
        .dropdown-item:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateX(5px);
        }
        .dropdown-item:hover i {
            color: white;
        }
        .dropdown-divider {
            margin: 5px 0;
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 8px;
        }
        .nav-link.dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .nav-link.dropdown-toggle::after {
            margin-left: 8px;
        }
        .badge-notify {
            position: absolute;
            top: -5px;
            right: -10px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: bold;
        }
        .position-relative {
            position: relative;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-car"></i> OTO Store
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home"></i> Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="community.php">
                        <i class="fas fa-users"></i> Cộng đồng
                    </a>
                </li>
                
                <?php if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php echo $avatar_display; ?>
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                <!-- Admin Menu -->
                                <li><a class="dropdown-item" href="admin/index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                                <li><a class="dropdown-item" href="admin/manage_cars.php"><i class="fas fa-car"></i> Quản lý xe</a></li>
                                <li><a class="dropdown-item" href="admin/manage_users.php"><i class="fas fa-users"></i> Quản lý user</a></li>
                                <li><a class="dropdown-item" href="admin/approve_cars.php"><i class="fas fa-clock"></i> Duyệt tin đăng</a></li>
                                <li><a class="dropdown-item" href="admin/manage_community.php"><i class="fas fa-handshake"></i> Quản lý cộng đồng</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <!-- User Menu -->
                                <li><a class="dropdown-item" href="user/dashboard.php"><i class="fas fa-tachometer-alt"></i> Tài khoản của tôi</a></li>
                                <li><a class="dropdown-item" href="user/sell_car.php"><i class="fas fa-plus-circle"></i> Đăng bán xe</a></li>
                                <li><a class="dropdown-item" href="user/edit_profile.php"><i class="fas fa-user-edit"></i> Chỉnh sửa thông tin</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item text-danger" href="#" onclick="logoutUser(event)">
                                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">
                            <i class="fas fa-user-plus"></i> Đăng ký
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script>
// Hàm cập nhật avatar trên navbar
function updateNavbarAvatar(avatarUrl) {
    const navbarAvatar = document.getElementById('navbarAvatar');
    if(navbarAvatar) {
        if(avatarUrl.includes('ui-avatars')) {
            // Nếu là avatar mặc định
            navbarAvatar.outerHTML = `<div id="navbarAvatar" class="user-avatar">${avatarUrl.split('name=')[1]?.charAt(0) || 'U'}</div>`;
        } else {
            // Nếu là avatar upload
            navbarAvatar.outerHTML = `<img id="navbarAvatar" src="${avatarUrl}?t=${Date.now()}" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 8px;">`;
        }
    }
}

// Logout với SweetAlert2
function logoutUser(event) {
    event.preventDefault();
    
    Swal.fire({
        title: 'Xác nhận đăng xuất',
        text: 'Bạn có chắc chắn muốn đăng xuất khỏi hệ thống?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '<i class="fas fa-sign-out-alt"></i> Đăng xuất',
        cancelButtonText: '<i class="fas fa-times"></i> Hủy',
        background: '#fff',
        backdrop: true,
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Đang đăng xuất...',
                text: 'Vui lòng chờ trong giây lát',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            $.ajax({
                url: 'logout.php',
                type: 'POST',
                data: { logout: true },
                success: function(response) {
                    window.location.href = 'index.php';
                },
                error: function(xhr, status, error) {
                    window.location.href = 'logout.php';
                }
            });
        }
    });
}

// Đóng dropdown khi click ra ngoài
$(document).ready(function() {
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.dropdown').length) {
            $('.dropdown-menu').removeClass('show');
        }
    });
});
</script>