<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$account_id = $input['account_id'] ?? '';
$reason = $input['reason'] ?? 'Not specified';

if (!$account_id) {
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    // For safety and audit, we mark for deletion rather than immediate hard delete
    // Admin can then verify and wipe data manually or via cron
    $stmt = $pdo->prepare("UPDATE subscribers SET subscription_status = 'Rejected' WHERE account_id = ?");
    $stmt->execute([$account_id]);
    
    // Log the request
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $logStmt = $pdo->prepare("INSERT INTO subscriber_security_logs (account_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $logStmt->execute([$account_id, 'Account Deletion Requested', 'User requested account deletion. Reason: ' . $reason, $ip]);

    // In a real production app, you would also disable the login for this user
    $stmtUser = $pdo->prepare("UPDATE subscriber_user SET password_hash = 'DELETED' WHERE account_id = ?");
    $stmtUser->execute([$account_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Your account deletion request has been processed. You will be logged out immediately.'
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
