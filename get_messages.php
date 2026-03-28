<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$response = ['success' => false, 'messages' => []];

$user_id = $_SESSION['user_id'];
$other_id = isset($_GET['other_id']) ? (int)$_GET['other_id'] : 0;
$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : 0;

if($other_id > 0 && $car_id > 0) {
    try {
        // Lấy tin nhắn giữa 2 người về 1 bài đăng
        $stmt = $conn->prepare("SELECT m.*, u.username, u.avatar 
                                FROM messages m 
                                JOIN users u ON m.sender_id = u.id 
                                WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)) 
                                AND m.car_id = ? 
                                ORDER BY m.created_at ASC");
        $stmt->execute([$user_id, $other_id, $other_id, $user_id, $car_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Đánh dấu đã đọc
        $update = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND car_id = ?");
        $update->execute([$user_id, $other_id, $car_id]);
        
        $response['success'] = true;
        $response['messages'] = $messages;
    } catch(PDOException $e) {
        $response['message'] = $e->getMessage();
    }
}

echo json_encode($response);
?>