<?php
// admin_API/verify_agent.php
session_start();
require_once 'db.php';

// Allow CORS for public access from mobile app
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$agent_id = trim($_GET['code'] ?? $_GET['id'] ?? '');

if (empty($agent_id)) {
    echo json_encode(['success' => false, 'error' => 'Agent ID/Code is required']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT first_name, last_name, status FROM agents WHERE agent_id = ? LIMIT 1");
    $stmt->execute([$agent_id]);
    $agent = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$agent) {
        echo json_encode(['success' => false, 'error' => 'Agent code not found.']);
        exit;
    }

    if ($agent['status'] !== 'Active') {
        echo json_encode(['success' => false, 'error' => 'This agent is currently inactive.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'agent_name' => $agent['first_name'] . ' ' . $agent['last_name'],
        'full_name' => $agent['first_name'] . ' ' . $agent['last_name']
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>
