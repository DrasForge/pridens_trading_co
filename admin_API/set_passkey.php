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
    // We store passkey as a hash for security, although for a 4-6 digit PIN it's still fast to crack, 
    // it's better than plain text.
    $hash = password_hash($passkey, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE subscriber_user SET passkey = ? WHERE account_id = ?");
    $stmt->execute([$hash, $accountId]);
    
    echo json_encode(['success' => true, 'message' => 'Passkey updated successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
