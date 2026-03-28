<?php
session_start();
require_once 'config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    // Debug log
    error_log("send_message - sender: $sender_id, receiver: $receiver_id, car: $car_id");
    
    // Kiểm tra dữ liệu
    if($receiver_id == 0) {
        $response['message'] = 'Không tìm thấy người nhận';
        echo json_encode($response);
        exit();
    }
    
    if($car_id == 0) {
        $response['message'] = 'Không tìm thấy bài đăng';
        echo json_encode($response);
        exit();
    }
    
    if(empty($message)) {
        $response['message'] = 'Vui lòng nhập nội dung tin nhắn';
        echo json_encode($response);
        exit();
    }
    
    // Kiểm tra không gửi tin nhắn cho chính mình
    if($sender_id == $receiver_id) {
        $response['message'] = 'Không thể gửi tin nhắn cho chính mình';
        echo json_encode($response);
        exit();
    }
    
    // Kiểm tra bài đăng tồn tại
    $checkCar = $conn->prepare("SELECT id, user_id, title FROM community_cars WHERE id = ? AND status = 'approved'");
    $checkCar->execute([$car_id]);
    $car = $checkCar->fetch(PDO::FETCH_ASSOC);
    
    if(!$car) {
        $response['message'] = 'Bài đăng không tồn tại hoặc chưa được duyệt';
        echo json_encode($response);
        exit();
    }
    
    // QUAN TRỌNG: Cho phép gửi tin nhắn nếu:
    // 1. Người gửi là người mua (gửi cho chủ bài đăng) HOẶC
    // 2. Người gửi là chủ bài đăng (gửi lại cho người mua đã từng nhắn)
    
    // Kiểm tra xem có tồn tại cuộc trò chuyện giữa 2 người về bài đăng này không
    $checkConv = $conn->prepare("SELECT COUNT(*) FROM messages 
                                 WHERE car_id = ? 
                                 AND ((sender_id = ? AND receiver_id = ?) 
                                      OR (sender_id = ? AND receiver_id = ?))");
    $checkConv->execute([$car_id, $sender_id, $receiver_id, $receiver_id, $sender_id]);
    $hasConversation = $checkConv->fetchColumn() > 0;
    
    // Cho phép nếu:
    // - Người gửi là chủ bài đăng VÀ đã có cuộc trò chuyện với người nhận
    // - HOẶC người gửi không phải chủ bài đăng (người mua) gửi cho chủ bài đăng
    $isOwner = ($car['user_id'] == $sender_id);
    
    if($isOwner && !$hasConversation) {
        // Chủ bài đăng nhưng chưa có cuộc trò chuyện với người này -> không cho phép
        $response['message'] = 'Không thể gửi tin nhắn cho người này';
        echo json_encode($response);
        exit();
    }
    
    if(!$isOwner && $car['user_id'] != $receiver_id) {
        // Người mua nhưng không gửi cho chủ bài đăng
        $response['message'] = 'Người nhận không hợp lệ';
        echo json_encode($response);
        exit();
    }
    
    // Chống spam: 5 giây
    $checkSpam = $conn->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)");
    $checkSpam->execute([$sender_id]);
    if($checkSpam->fetchColumn() > 0) {
        $response['message'] = 'Vui lòng đợi 5 giây trước khi gửi tin nhắn tiếp theo';
        echo json_encode($response);
        exit();
    }
    
    try {
        // Lưu tin nhắn
        $insert = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, car_id, message) VALUES (?, ?, ?, ?)");
        if($insert->execute([$sender_id, $receiver_id, $car_id, $message])) {
            // Cập nhật conversation
            $user1 = min($sender_id, $receiver_id);
            $user2 = max($sender_id, $receiver_id);
            
            $conv = $conn->prepare("INSERT INTO conversations (user1_id, user2_id, car_id, last_message, last_message_time) 
                                    VALUES (?, ?, ?, ?, NOW()) 
                                    ON DUPLICATE KEY UPDATE 
                                    last_message = VALUES(last_message), 
                                    last_message_time = VALUES(last_message_time)");
            $conv->execute([$user1, $user2, $car_id, $message]);
            
            $response['success'] = true;
            $response['message'] = 'Đã gửi tin nhắn';
        } else {
            $response['message'] = 'Lỗi lưu tin nhắn';
        }
    } catch(PDOException $e) {
        $response['message'] = 'Lỗi database: ' . $e->getMessage();
        error_log("send_message error: " . $e->getMessage());
    }
}

echo json_encode($response);
?>