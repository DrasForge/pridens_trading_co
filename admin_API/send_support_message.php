<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$accountId = $data['account_id'] ?? '';
$email = $data['email'] ?? '';
$subject = $data['subject'] ?? '';
$message = $data['message'] ?? '';

if (empty($subject) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Subject and message are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO subscriber_support_messages (account_id, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$accountId, $email, $subject, $message]);

    echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
