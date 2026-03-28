<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : 0;
$user_id = $_SESSION['user_id'];

$response = ['success' => false, 'conversations' => []];

if($car_id > 0) {
    // Lấy danh sách người đã nhắn tin về bài đăng này
    $stmt = $conn->prepare("SELECT DISTINCT 
                            CASE 
                                WHEN m.sender_id = ? THEN m.receiver_id 
                                ELSE m.sender_id 
                            END as other_id,
                            u.username as other_name,
                            (SELECT message FROM messages WHERE car_id = ? AND ((sender_id = ? AND receiver_id = other_id) OR (sender_id = other_id AND receiver_id = ?)) ORDER BY created_at DESC LIMIT 1) as last_message,
                            (SELECT COUNT(*) FROM messages WHERE car_id = ? AND receiver_id = ? AND sender_id = other_id AND is_read = 0) as unread_count
                            FROM messages m
                            JOIN users u ON u.id = CASE 
                                WHEN m.sender_id = ? THEN m.receiver_id 
                                ELSE m.sender_id 
                            END
                            WHERE m.car_id = ? AND (m.sender_id = ? OR m.receiver_id = ?)
                            GROUP BY other_id");
    $stmt->execute([$user_id, $car_id, $user_id, $user_id, $car_id, $user_id, $user_id, $car_id, $user_id, $user_id]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['success'] = true;
    $response['conversations'] = $conversations;
}

header('Content-Type: application/json');
echo json_encode($response);
?>