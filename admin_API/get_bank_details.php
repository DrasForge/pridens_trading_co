<?php
// admin_API/get_bank_details.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$agent_id = $_GET['agent_id'] ?? '';

if (empty($agent_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM agent_bank_details WHERE agent_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$agent_id]);
    $banks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "banks" => $banks
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
