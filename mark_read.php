<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$other_id = isset($_POST['other_id']) ? (int)$_POST['other_id'] : 0;
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : 0;
$user_id = $_SESSION['user_id'];

if($other_id > 0 && $car_id > 0) {
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 
                            WHERE receiver_id = ? AND sender_id = ? AND car_id = ?");
    $stmt->execute([$user_id, $other_id, $car_id]);
}

echo json_encode(['success' => true]);
?>