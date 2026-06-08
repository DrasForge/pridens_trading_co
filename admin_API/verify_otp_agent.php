<?php
// admin_API/verify_otp_agent.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$agent_id = $input['agent_id'] ?? '';
$otp = $input['otp'] ?? '';

if (!$agent_id || !$otp) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID and OTP are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT email_verification_code FROM agents WHERE agent_id = ? LIMIT 1");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($agent && $agent['email_verification_code'] === $otp) {
        $update = $pdo->prepare("UPDATE agents SET is_email_verified = 1, email_verification_code = NULL WHERE agent_id = ?");
        $update->execute([$agent_id]);
        echo json_encode(['success' => true, 'message' => 'Email verified successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
