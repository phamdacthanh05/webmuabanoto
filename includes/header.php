<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Định nghĩa đường dẫn gốc
$base_path = '';
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Xác định đường dẫn dựa vào thư mục hiện tại
if ($current_dir == 'admin') {
    // Nếu đang ở trong thư mục admin
    $base_path = '../';
} elseif ($current_dir == 'user') {
    // Nếu đang ở trong thư mục user
    $base_path = '../';
} else {
    // Nếu đang ở thư mục gốc
    $base_path = '';
}

// Lấy thông tin avatar từ database$avatar_html = '';
if(isset($_SESSION['user_id'])) {
    try {
        require_once $base_path . 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $avatar = $stmt->fetchColumn();
        
        if($avatar && file_exists($base_path . 'uploads/avatars/' . $avatar)) {
            $avatar_html = '<img id="navbarAvatar" src="' . $base_path . 'uploads/avatars/' . $avatar . '?t=' . time() . '" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 8px;">';
        } else {
            $avatar_html = '<div id="navbarAvatar" class="user-avatar">' . strtoupper(substr($_SESSION['username'], 0, 1)) . '</div>';
        }
    } catch(Exception $e) {
        $avatar_html = '<div id="navbarAvatar" class="user-avatar">' . strtoupper(substr($_SESSION['username'], 0, 1)) . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTO STORE - Website Bán Ô Tô</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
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

        /*login + register*/
        .btn-login-nav {
            background: white;
            color: #667eea !important;
            border-radius: 30px;
            padding: 8px 20px !important;
            margin: 0 5px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .btn-login-nav:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            border-color: transparent;
        }
        .btn-login-nav i {
            margin-right: 5px;
        }
        
        .btn-register-nav {
            background: white;
            color: #28a745 !important;
            border-radius: 30px;
            padding: 8px 20px !important;
            margin: 0 5px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .btn-register-nav:hover {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            border-color: transparent;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $base_path; ?>index.php">
            <i class="fas fa-car"></i> OTO STORE
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_path; ?>index.php">
                        <i class="fas fa-home"></i> Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $base_path; ?>community.php">
                        <i class="fas fa-users"></i> Cộng đồng
                    </a>
                </li>
                
                <?php if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                            </div>
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                <!-- Admin Menu - Sửa đường dẫn đúng -->
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>admin/index.php">
                                        <i class="fas fa-tachometer-alt"></i> Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_cars.php">
                                        <i class="fas fa-car"></i> Quản lý xe
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_users.php">
                                        <i class="fas fa-users"></i> Quản lý user
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item position-relative" href="<?php echo $base_path; ?>admin/approve_cars.php">
                                        <i class="fas fa-clock"></i> Duyệt tin đăng
                                        <?php 
                                        // Lấy số lượng tin chờ duyệt (chỉ khi ở trang chủ hoặc admin)
                                        $count_pending = 0;
                                        if(file_exists($base_path . 'config/database.php')) {
                                            try {
                                                require_once $base_path . 'config/database.php';
                                                $db = new Database();
                                                $conn = $db->getConnection();
                                                $stmt = $conn->query("SELECT COUNT(*) FROM community_cars WHERE status = 'pending'");
                                                $count_pending = $stmt->fetchColumn();
                                                if($count_pending > 0) {
                                                    echo '<span class="badge-notify">'.$count_pending.'</span>';
                                                }
                                            } catch(Exception $e) {}
                                        }
                                        ?>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_community.php">
                                        <i class="fas fa-handshake"></i> Quản lý cộng đồng
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <!-- User Menu -->
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>user/dashboard.php">
                                        <i class="fas fa-tachometer-alt"></i> Tài khoản của tôi
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>user/sell_car.php">
                                        <i class="fas fa-plus-circle"></i> Đăng bán xe
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo $base_path; ?>user/my_posts.php">
                                        <i class="fas fa-list"></i> Bài đăng của tôi
                                    </a>
                                </li>
                                <li><a class="dropdown-item" href="messages.php">
                                        <i class="fas fa-envelope"></i> Tin nhắn <span id="unreadBadge" class="badge bg-danger ms-1" style="display:none;">0</span></a></li>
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
                        <a class="nav-link btn-login-nav" href="<?php echo $base_path; ?>login.php">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn-register-nav" href="<?php echo $base_path; ?>register.php">
                            <i class="fas fa-user-plus"></i> Đăng ký
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script>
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
            // Hiển thị loading
            Swal.fire({
                title: 'Đang đăng xuất...',
                text: 'Vui lòng chờ trong giây lát',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Gửi request AJAX để logout
            $.ajax({
                url: '<?php echo $base_path; ?>logout.php',
                type: 'POST',
                data: { logout: true },
                success: function(response) {
                    window.location.href = '<?php echo $base_path; ?>index.php';
                },
                error: function(xhr, status, error) {
                    // Nếu AJAX lỗi, chuyển hướng trực tiếp
                    window.location.href = '<?php echo $base_path; ?>logout.php';
                }
            });
        }
    });
}

// Đóng dropdown khi click ra ngoài
$(document).ready(function() {
    // Đóng dropdown khi click bên ngoài
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.dropdown').length) {
            $('.dropdown-menu').removeClass('show');
        }
    });
    
    // Hiệu ứng hover cho dropdown
    $('.dropdown-item').hover(
        function() {
            $(this).css('transform', 'translateX(5px)');
        },
        function() {
            $(this).css('transform', 'translateX(0)');
        }
    );
});

// Hiển thị thông báo nếu có tin nhắn từ URL
$(document).ready(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const msg = urlParams.get('msg');
    if(msg === 'logout_success') {
        Swal.fire({
            title: 'Đã đăng xuất!',
            text: 'Bạn đã đăng xuất thành công.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
    }
});
function updateUnreadBadge() {
    <?php if(isset($_SESSION['user_id'])): ?>
    fetch('get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('unreadBadge');
            if(badge) {
                if(data.success && data.unread_count > 0) {
                    badge.style.display = 'inline-block';
                    badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(error => console.log('Error:', error));
    <?php endif; ?>
}

// Cập nhật badge lần đầu
updateUnreadBadge();

// Kiểm tra tin nhắn chưa đọc
let unreadInterval = null;

function checkUnreadMessages() {
    const currentUserId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0; ?>;
    if(!currentUserId) return;
    
    fetch('<?php echo $base_path; ?>get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                const newCount = data.unread_count;
                const oldCount = window.lastUnreadCount || 0;
                updateUnreadBadge(newCount);
                
                // Hiển thị thông báo nếu có tin nhắn mới
                if(newCount > oldCount && newCount > 0) {
                    // Phát âm thanh
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if(AudioContext) {
                            const audioCtx = new AudioContext();
                            const oscillator = audioCtx.createOscillator();
                            const gainNode = audioCtx.createGain();
                            oscillator.connect(gainNode);
                            gainNode.connect(audioCtx.destination);
                            oscillator.frequency.value = 800;
                            gainNode.gain.value = 0.2;
                            oscillator.start();
                            gainNode.gain.exponentialRampToValueAtTime(0.00001, audioCtx.currentTime + 0.3);
                            oscillator.stop(audioCtx.currentTime + 0.3);
                        }
                    } catch(e) {}
                    
                    // Hiển thị toast
                    const toast = document.createElement('div');
                    toast.className = 'position-fixed bottom-0 end-0 p-3';
                    toast.style.zIndex = '9999';
                    toast.innerHTML = `
                        <div class="toast show" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px;">
                            <div class="toast-header bg-transparent text-white border-0">
                                <i class="fas fa-comment-dots me-2"></i>
                                <strong class="me-auto">Tin nhắn mới</strong>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                            </div>
                            <div class="toast-body">
                                Bạn có ${newCount} tin nhắn chưa đọc
                            </div>
                        </div>
                    `;
                    document.body.appendChild(toast);
                    setTimeout(() => toast.remove(), 5000);
                }
                window.lastUnreadCount = newCount;
            }
        })
        .catch(error => console.error('Error:', error));
}

// Khởi động kiểm tra
$(document).ready(function() {
    if(<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>) {
        checkUnreadMessages();
        if(unreadInterval) clearInterval(unreadInterval);
        unreadInterval = setInterval(checkUnreadMessages, 10000);
    }
});
</script>