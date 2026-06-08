<?php
// admin_API/update_merchant_order_status.php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) { 
    echo json_encode(['status'=>'error','message'=>'Unauthorized']); 
    exit; 
}

$data = json_decode(file_get_contents('php://input'), true);
$orderId = intval($data['order_id'] ?? 0);
$newStatus = $data['status'] ?? ''; // 'To Ship', 'Shipping', 'Completed', etc.

if (!$orderId || !$newStatus) {
    echo json_encode(['status'=>'error', 'message'=>'Missing required parameters']);
    exit;
}

try {
    $pdo->beginTransaction();
    $now = date('Y-m-d H:i:s');

    // Fetch old status to ensure points are only credited once
    $stmtOld = $pdo->prepare("SELECT status, subscriber_id, points_earned, order_sn FROM merchant_orders WHERE id = ? FOR UPDATE");
    $stmtOld->execute([$orderId]);
    $oldOrder = $stmtOld->fetch(PDO::FETCH_ASSOC);

    if (!$oldOrder) {
        $pdo->rollBack();
        echo json_encode(['status'=>'error', 'message'=>'Order not found']);
        exit;
    }

    $sql = "UPDATE merchant_orders SET status = ?, updated_at = NOW()";
    $params = [$newStatus];

    if ($newStatus === 'Shipping' && $oldOrder['status'] !== 'Shipping') {
        $sql .= ", shipped_at = ?";
        $params[] = $now;
    } elseif ($newStatus === 'Completed' && $oldOrder['status'] !== 'Completed') {
        $sql .= ", completed_at = ?";
        $params[] = $now;
    }

    $sql .= " WHERE id = ?";
    $params[] = $orderId;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Credit points if completed
    // If the order has points_earned and it's the first time being marked Completed
    if ($oldOrder['points_earned'] > 0 && $oldOrder['status'] !== 'Completed' && $newStatus === 'Completed') {
        $stmtPts = $pdo->prepare("UPDATE subscribers SET points = points + ? WHERE account_id = ?");
        $stmtPts->execute([$oldOrder['points_earned'], $oldOrder['subscriber_id']]);
    }

    $pdo->commit();
    echo json_encode(['status'=>'success', 'message'=>'Order status updated to ' . $newStatus]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status'=>'error', 'message'=>$e->getMessage()]);
}
?>
