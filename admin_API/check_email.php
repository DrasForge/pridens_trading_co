<?php
// admin_API/check_email.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

if (!empty($email)) {
    try {
        // Check both subscribers and subscriber_user tables
        $stmt = $pdo->prepare("
            SELECT account_id FROM subscribers WHERE email = ? 
            UNION 
            SELECT account_id FROM subscriber_user WHERE email = ?
            LIMIT 1
        ");
        $stmt->execute([$email, $email]);
        
        if ($stmt->fetch()) {
            echo json_encode(["exists" => true, "message" => "Email is already taken."]);
        } else {
            echo json_encode(["exists" => false, "message" => "Email is available."]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Email is required."]);
}
?>
