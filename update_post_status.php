<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$status = isset($_POST['status']) ? $_POST['status'] : '';

$response = ['success' => false, 'message' => ''];

if ($id > 0 && in_array($status, ['sold'])) {
    // Kiểm tra bài đăng thuộc user này
    $check = $conn->prepare("SELECT id FROM community_cars WHERE id = ? AND user_id = ? AND status = 'approved'");
    $check->execute([$id, $_SESSION['user_id']]);
    
    if ($check->rowCount() > 0) {
        $update = $conn->prepare("UPDATE community_cars SET status = ? WHERE id = ?");
        if ($update->execute([$status, $id])) {
            $response['success'] = true;
            $response['message'] = 'Đã cập nhật trạng thái!';
        } else {
            $response['message'] = 'Lỗi cập nhật!';
        }
    } else {
        $response['message'] = 'Không tìm thấy bài đăng hoặc bài đăng không thể cập nhật!';
    }
} else {
    $response['message'] = 'Dữ liệu không hợp lệ!';
}

header('Content-Type: application/json');
echo json_encode($response);
?>