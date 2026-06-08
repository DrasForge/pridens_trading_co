<?php
// admin_API/set_passkey_agent.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$agent_id = $data['agent_id'] ?? '';
$passkey = $data['passkey'] ?? '';

if (!$agent_id || !$passkey) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID and Passkey are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE agents SET passkey = ? WHERE agent_id = ?");
    $result = $stmt->execute([$passkey, $agent_id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Passkey saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save passkey']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
