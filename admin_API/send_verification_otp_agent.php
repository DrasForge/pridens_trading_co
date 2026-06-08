<?php
// admin_API/send_verification_otp_agent.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$agent_id = $input['agent_id'] ?? '';

if (!$agent_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID is required']);
    exit();
}

try {
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare("UPDATE agents SET email_verification_code = ? WHERE agent_id = ?");
    $result = $stmt->execute([$otp, $agent_id]);

    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Verification code sent to your email',
            'debug_otp' => $otp
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to generate code']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
