<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once 'db.php';

$account_id = $_GET['account_id'] ?? '';

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT s.*, sp.plan_name 
        FROM subscribers s
        LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
        WHERE s.account_id = ?
        LIMIT 1
    ");
    $stmt->execute([$account_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
