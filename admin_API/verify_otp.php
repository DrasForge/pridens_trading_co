<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$account_id = $input['account_id'] ?? '';
$otp = $input['otp'] ?? '';

if (!$account_id || !$otp) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID and OTP are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT email_verification_code FROM subscribers WHERE account_id = ?");
    $stmt->execute([$account_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['email_verification_code'] === $otp) {
        // Mark as verified and clear code
        $update = $pdo->prepare("UPDATE subscribers SET is_email_verified = 1, email_verification_code = NULL WHERE account_id = ?");
        $update->execute([$account_id]);

        // Log security event
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $logStmt = $pdo->prepare("INSERT INTO subscriber_security_logs (account_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $logStmt->execute([$account_id, 'Email Verified', 'User successfully verified their email address', $ip]);

        echo json_encode([
            'success' => true, 
            'message' => 'Email verified successfully!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid verification code']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
