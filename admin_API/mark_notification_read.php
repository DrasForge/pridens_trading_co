<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$notification_id = $input['id'] ?? '';

if (!$notification_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE subscriber_notifications SET is_read = 1 WHERE id = ?");
    $result = $stmt->execute([$notification_id]);

    echo json_encode(['success' => $result]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
