<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$account_id = $input['account_id'] ?? '';
$current_password = $input['current_password'] ?? '';
$new_password = $input['new_password'] ?? '';

if (!$account_id || !$current_password || !$new_password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // 1. Fetch user data including verification status and current password hash
    $stmt = $pdo->prepare("
        SELECT s.is_email_verified, u.password_hash 
        FROM subscribers s
        JOIN subscriber_user u ON s.account_id = u.account_id
        WHERE s.account_id = ?
        LIMIT 1
    ");
    $stmt->execute([$account_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }

    // 2. ENFORCE: Check if email is verified
    if ($user['is_email_verified'] != 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Please verify your email address before changing your password.']);
        exit();
    }

    // 3. Verify current password
    if (!password_verify($current_password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Incorrect current password']);
        exit();
    }

    // 4. Update password
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update = $pdo->prepare("UPDATE subscriber_user SET password_hash = ? WHERE account_id = ?");
    $result = $update->execute([$new_hash, $account_id]);

    if ($result) {
        // Log security event
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $logStmt = $pdo->prepare("INSERT INTO subscriber_security_logs (account_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $logStmt->execute([$account_id, 'Password Changed', 'Account password was updated successfully', $ip]);

        echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update password']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
