<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$accountId = $input['account_id'] ?? '';
$passkey = $input['passkey'] ?? '';

if (empty($accountId) || empty($passkey)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID and Passkey are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT passkey FROM subscriber_user WHERE account_id = ?");
    $stmt->execute([$accountId]);
    $user = $stmt->fetch();
    
    if ($user && !empty($user['passkey'])) {
        if (password_verify($passkey, $user['passkey'])) {
            echo json_encode(['success' => true, 'message' => 'Passkey verified']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Incorrect Passkey']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Passkey not set']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
