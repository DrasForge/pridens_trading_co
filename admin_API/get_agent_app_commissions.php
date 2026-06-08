<?php
// admin_API/get_agent_app_commissions.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once 'db.php';

$agent_id = $_GET['agent_id'] ?? '';

if (empty($agent_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID required']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT commission_type, amount, status, created_at, transaction_id, level
        FROM agent_commissions
        WHERE agent_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$agent_id]);
    $commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $commissions
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
