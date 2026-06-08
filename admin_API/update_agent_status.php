<?php
// admin_API/update_agent_status.php
header('Content-Type: application/json');
session_start();

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$agent_id = $data['agent_id'] ?? '';
$new_status = $data['status'] ?? '';

if (empty($agent_id) || !in_array($new_status, ['Active', 'Inactive'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input.']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("UPDATE agents SET status = ? WHERE agent_id = ?");
    $stmt->execute([$new_status, $agent_id]);
    
    // If status is Active, ensure agent_users entry exists
    if ($new_status === 'Active') {
        $check = $pdo->prepare("SELECT COUNT(*) FROM agent_users WHERE agent_id = ?");
        $check->execute([$agent_id]);
        if ($check->fetchColumn() == 0) {
            // Get email from agents
            $getAgent = $pdo->prepare("SELECT email, password_hash FROM agents WHERE agent_id = ?");
            $getAgent->execute([$agent_id]);
            $agent = $getAgent->fetch();
            
            if ($agent) {
                // If password_hash is empty in agents, set a default one
                $passHash = $agent['password_hash'] ?: password_hash('agent123', PASSWORD_DEFAULT);
                
                $create = $pdo->prepare("INSERT INTO agent_users (agent_id, email, password_hash) VALUES (?, ?, ?)");
                $create->execute([$agent_id, $agent['email'], $passHash]);
            }
        }
    }
    
    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => "Agent status updated to $new_status."]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
