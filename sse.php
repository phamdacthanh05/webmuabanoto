<?php
// sse.php - Server-Sent Events cho thông báo tin nhắn
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Tắt buffering cho Nginx

session_start();
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo "event: error\n";
    echo "data: Chưa đăng nhập\n\n";
    ob_flush();
    flush();
    exit();
}

$user_id = $_SESSION['user_id'];
$last_count = 0;

// Vòng lặp vô hạn để kiểm tra tin nhắn mới
while (true) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Đếm tin nhắn chưa đọc
        $stmt = $conn->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $new_count = $stmt->fetchColumn();
        
        // Nếu có tin nhắn mới
        if ($new_count > $last_count) {
            // Lấy thông tin tin nhắn mới nhất
            $msgStmt = $conn->prepare("SELECT m.*, u.username, c.title as car_title 
                                       FROM messages m 
                                       JOIN users u ON m.sender_id = u.id 
                                       JOIN community_cars c ON m.car_id = c.id 
                                       WHERE m.receiver_id = ? AND m.is_read = 0 
                                       ORDER BY m.created_at DESC LIMIT 1");
            $msgStmt->execute([$user_id]);
            $new_message = $msgStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($new_message) {
                $data = [
                    'unread_count' => $new_count,
                    'message' => [
                        'id' => $new_message['id'],
                        'sender_name' => $new_message['username'],
                        'car_title' => $new_message['car_title'],
                        'message' => $new_message['message'],
                        'time' => date('H:i', strtotime($new_message['created_at']))
                    ]
                ];
                
                echo "event: new_message\n";
                echo "data: " . json_encode($data) . "\n\n";
                ob_flush();
                flush();
                
                $last_count = $new_count;
            }
        }
        
        $conn = null;
        
        // Đợi 2 giây trước khi kiểm tra lại
        sleep(2);
        
    } catch (Exception $e) {
        error_log("SSE Error: " . $e->getMessage());
        sleep(5);
    }
}
?>