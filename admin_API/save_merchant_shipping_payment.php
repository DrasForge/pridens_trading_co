<?php
// admin_API/save_merchant_shipping_payment.php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) { 
    echo json_encode(['status'=>'error','message'=>'Unauthorized']); 
    exit; 
}

$data = json_decode(file_get_contents('php://input'), true);
$merchantId = intval($data['merchant_id'] ?? 0);
$delivery_option = $data['delivery_option'] ?? '';
$payment_method = $data['payment_method'] ?? '';
$enable_direct_payment = intval($data['enable_direct_payment'] ?? 0);

if (!$merchantId) {
    echo json_encode(['status'=>'error', 'message'=>'Merchant ID missing']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE merchants SET delivery_option = ?, payment_method = ?, enable_direct_payment = ? WHERE id = ?");
    $stmt->execute([$delivery_option, $payment_method, $enable_direct_payment, $merchantId]);

    echo json_encode(['status' => 'success', 'message' => 'Shipping & Payment settings updated successfully']);

} catch (PDOException $e) {
    echo json_encode(['status'=>'error', 'message'=>$e->getMessage()]);
}
?>
