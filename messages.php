<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$db = new Database();
$conn = $db->getConnection();

// Lấy danh sách hội thoại
$stmt = $conn->prepare("SELECT c.*, 
                        u1.username as user1_name, u1.avatar as user1_avatar,
                        u2.username as user2_name, u2.avatar as user2_avatar,
                        car.title as car_title
                        FROM conversations c
                        JOIN users u1 ON c.user1_id = u1.id
                        JOIN users u2 ON c.user2_id = u2.id
                        JOIN community_cars car ON c.car_id = car.id
                        WHERE c.user1_id = ? OR c.user2_id = ?
                        ORDER BY c.last_message_time DESC");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once 'includes/header.php'; ?>

<div class="container mt-5">
    <h2 class="mb-4"><i class="fas fa-envelope"></i> Hộp thư tin nhắn</h2>
    
    <?php if(empty($conversations)): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-inbox fa-4x mb-3 text-muted"></i>
            <h5>Chưa có tin nhắn nào</h5>
            <p>Hãy gửi tin nhắn cho người bán để bắt đầu trò chuyện!</p>
            <a href="community.php" class="btn btn-primary">Xem các bài đăng</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-4">
                <div class="list-group">
                    <?php foreach($conversations as $conv): 
                        $other_user = ($conv['user1_id'] == $_SESSION['user_id']) ? $conv['user2_name'] : $conv['user1_name'];
                        $other_id = ($conv['user1_id'] == $_SESSION['user_id']) ? $conv['user2_id'] : $conv['user1_id'];
                        $active = (isset($_GET['other_id']) && $_GET['other_id'] == $other_id && isset($_GET['car_id']) && $_GET['car_id'] == $conv['car_id']) ? 'active' : '';
                    ?>
                    <a href="messages.php?other_id=<?php echo $other_id; ?>&car_id=<?php echo $conv['car_id']; ?>" 
                       class="list-group-item list-group-item-action <?php echo $active; ?>">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($other_user); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($conv['car_title']); ?></small>
                            </div>
                            <small><?php echo date('d/m', strtotime($conv['last_message_time'])); ?></small>
                        </div>
                        <div class="text-truncate small text-muted">
                            <?php echo htmlspecialchars(substr($conv['last_message'], 0, 50)); ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-8">
                <?php if(isset($_GET['other_id']) && isset($_GET['car_id'])): 
                    $other_id = (int)$_GET['other_id'];
                    $car_id = (int)$_GET['car_id'];
                    
                    // Lấy thông tin người nhận và bài đăng
                    $info = $conn->prepare("SELECT u.username, u.avatar, c.title 
                                            FROM users u 
                                            CROSS JOIN community_cars c 
                                            WHERE u.id = ? AND c.id = ?");
                    $info->execute([$other_id, $car_id]);
                    $chat_info = $info->fetch();
                ?>
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-comment-dots fa-2x me-2"></i>
                                <div>
                                    <strong><?php echo htmlspecialchars($chat_info['username']); ?></strong><br>
                                    <small>Xe: <?php echo htmlspecialchars($chat_info['title']); ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="chat-messages p-3" id="chatMessages" style="height: 400px; overflow-y: auto;">
                                <div class="text-center text-muted">
                                    <i class="fas fa-spinner fa-spin"></i> Đang tải...
                                </div>
                            </div>
                            <div class="p-3 border-top">
                                <form id="chatForm" class="d-flex gap-2">
                                    <input type="hidden" id="chatCarId" value="<?php echo $car_id; ?>">
                                    <input type="hidden" id="chatSellerId" value="<?php echo $other_id; ?>">
                                    <input type="text" id="chatMessage" class="form-control" placeholder="Nhập tin nhắn..." autocomplete="off">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane"></i> Gửi
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-envelope-open-text fa-4x mb-3 text-muted"></i>
                            <h5>Chọn một cuộc trò chuyện</h5>
                            <p>Chọn từ danh sách bên trái để xem tin nhắn</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
<?php if(isset($_GET['other_id']) && isset($_GET['car_id'])): ?>
let chatInterval = null;

function loadMessages() {
    const carId = document.getElementById('chatCarId').value;
    const sellerId = document.getElementById('chatSellerId').value;
    
    fetch(`get_messages.php?car_id=${carId}&other_id=${sellerId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success && data.messages) {
                renderMessages(data.messages);
            }
        });
}

function renderMessages(messages) {
    const container = document.getElementById('chatMessages');
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    
    if(messages.length === 0) {
        container.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-comment fa-3x mb-3"></i><br>Chưa có tin nhắn. Hãy gửi tin nhắn để bắt đầu!</div>';
        return;
    }
    
    let html = '';
    messages.forEach(msg => {
        const isSent = msg.sender_id == currentUserId;
        const time = new Date(msg.created_at).toLocaleString('vi-VN');
        
        html += `
            <div class="d-flex justify-content-${isSent ? 'end' : 'start'} mb-3">
                <div class="message-bubble ${isSent ? 'sent' : 'received'}">
                    <div class="message-text">${escapeHtml(msg.message)}</div>
                    <div class="message-time small text-muted mt-1">${time}</div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    container.scrollTop = container.scrollHeight;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.getElementById('chatForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const carId = document.getElementById('chatCarId').value;
    const sellerId = document.getElementById('chatSellerId').value;
    const message = document.getElementById('chatMessage').value.trim();
    
    if(!message) return;
    
    fetch('send_message.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `receiver_id=${sellerId}&car_id=${carId}&message=${encodeURIComponent(message)}`
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            document.getElementById('chatMessage').value = '';
            loadMessages();
        } else {
            Swal.fire('Lỗi', data.message, 'error');
        }
    });
});

// Load tin nhắn lần đầu
loadMessages();

// Polling mỗi 3 giây
chatInterval = setInterval(loadMessages, 3000);

// Dừng polling khi rời trang
window.addEventListener('beforeunload', function() {
    if(chatInterval) clearInterval(chatInterval);
});
<?php endif; ?>
</script>

<style>
.message-bubble {
    max-width: 70%;
    padding: 10px 15px;
    border-radius: 18px;
}
.message-bubble.sent {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom-right-radius: 5px;
}
.message-bubble.received {
    background: #f1f3f5;
    color: #333;
    border-bottom-left-radius: 5px;
}
.message-time {
    font-size: 10px;
}
</style>

<?php require_once 'includes/footer.php'; ?>