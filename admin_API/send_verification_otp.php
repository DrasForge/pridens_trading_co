<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$account_id = $input['account_id'] ?? '';

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    // Generate a 6-digit OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    $stmt = $pdo->prepare("UPDATE subscribers SET email_verification_code = ? WHERE account_id = ?");
    $result = $stmt->execute([$otp, $account_id]);

    if ($result) {
        // In a real app, you would send an actual email here.
        // For this demo, we'll return the OTP in the response so the user can "verify" it.
        echo json_encode([
            'success' => true, 
            'message' => 'Verification code sent to your email',
            'debug_otp' => $otp // REMOVE THIS IN PRODUCTION
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to generate code']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
