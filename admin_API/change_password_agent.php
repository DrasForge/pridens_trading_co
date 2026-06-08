<?php
// admin_API/change_password_agent.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$agent_id = $input['agent_id'] ?? '';
$current_password = $input['current_password'] ?? '';
$new_password = $input['new_password'] ?? '';

if (!$agent_id || !$current_password || !$new_password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

try {
    // 1. Fetch agent data
    $stmt = $pdo->prepare("SELECT password_hash FROM agents WHERE agent_id = ? LIMIT 1");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$agent) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Agent not found']);
        exit();
    }

    // 2. Verify current password
    if (!password_verify($current_password, $agent['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Incorrect current password']);
        exit();
    }

    // 3. Update password
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    $update = $pdo->prepare("UPDATE agents SET password_hash = ? WHERE agent_id = ?");
    $result = $update->execute([$new_hash, $agent_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update password']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
