<?php
// registration_folder/xendit_webhook.php
header('Content-Type: application/json');

require_once 'config.php';
require_once 'xendit_config.php';

$rawPayload = file_get_contents('php://input');
$headers = getallheaders();

file_put_contents('xendit_webhook_debug.log', "[" . date('Y-m-d H:i:s') . "] HEADERS: " . json_encode($headers) . "\n", FILE_APPEND);
file_put_contents('xendit_webhook_debug.log', "[" . date('Y-m-d H:i:s') . "] PAYLOAD: " . $rawPayload . "\n", FILE_APPEND);

if (!$rawPayload) {
    http_response_code(400);
    exit();
}

$payload = json_decode($rawPayload, true);

// 1. Verify Callback Token
$provided_token = $headers['X-Callback-Token'] ?? $headers['x-callback-token'] ?? '';
if ($provided_token !== XENDIT_CALLBACK_TOKEN) {
    file_put_contents('xendit_webhook_debug.log', "[" . date('Y-m-d H:i:s') . "] FORBIDDEN: Token mismatch.\n", FILE_APPEND);
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit();
}

$external_id = $payload['external_id'] ?? '';
$status = $payload['status'] ?? '';
$amount = $payload['amount'] ?? 0;

$is_reg = strpos($external_id, 'REG-') === 0;
$is_promo = strpos($external_id, 'PROM-') === 0;

if (($is_reg || $is_promo) && $status === 'PAID') {
    try {
        $pdo->beginTransaction();

        // 1. Check if already processed
        $stmt = $pdo->prepare("SELECT id FROM pos_transactions WHERE xendit_external_id = ?");
        $stmt->execute([$external_id]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            echo json_encode(['success' => true, 'message' => 'Already processed']);
            exit();
        }

        // SKU Mapping
        $product_id = $is_promo ? 1 : 5;
        $product_name = $is_promo ? 'Agent Promotion Application Fee' : 'New Agent Registration Fee';

        // 2. Get Next SI Number
        $stmt = $pdo->query("SELECT last_receipt_number FROM pos_system_settings FOR UPDATE");
        $last_si = (int)$stmt->fetchColumn();
        $next_si = $last_si + 1;
        $receipt_number = str_pad($next_si, 6, '0', STR_PAD_LEFT);

        // 3. Insert Transaction
        $stmt = $pdo->prepare("
            INSERT INTO pos_transactions (
                receipt_number, shift_id, grand_total, payment_method, 
                status, xendit_external_id, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $receipt_number,
            null, 
            $amount,
            'Online',
            'Completed',
            $external_id
        ]);
        $transaction_id = $pdo->lastInsertId();

        // 4. Insert Item
        $stmt = $pdo->prepare("
            INSERT INTO pos_transaction_items (
                transaction_id, product_id, product_name_snapshot, 
                price_snapshot, quantity, subtotal
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $transaction_id,
            $product_id,
            $product_name,
            $amount,
            1,
            $amount
        ]);

        // 5. Update System Settings
        $stmt = $pdo->prepare("UPDATE pos_system_settings SET last_receipt_number = ?");
        $stmt->execute([$next_si]);

        $pdo->commit();
        file_put_contents('xendit_webhook_debug.log', "[" . date('Y-m-d H:i:s') . "] SUCCESS: Created SI $receipt_number for $external_id ($product_name)\n", FILE_APPEND);
        echo json_encode(['success' => true, 'message' => 'Processed']);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        file_put_contents('xendit_webhook_debug.log', "[" . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => true, 'message' => 'Ignored']);
}
?>
