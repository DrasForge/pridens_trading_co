<?php
// registration_folder/api/process_local_payment.php
session_start();
require_once '../config.php';

if (!isset($_SESSION['pending_xendit_payload'])) {
    die("No pending payment found in session.");
}

$payload = $_SESSION['pending_xendit_payload'];
$external_id = $payload['external_id'];
$amount = $payload['amount'];
$status = $payload['status'];

if ($status === 'PAID') {
    try {
        $pdo->beginTransaction();

        // 1. Check if already processed
        $stmt = $pdo->prepare("SELECT id FROM pos_transactions WHERE xendit_external_id = ?");
        $stmt->execute([$external_id]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            header("Location: ../payment_callback.php?status=success&trx=" . $external_id);
            exit();
        }

        // SKU Mapping
        $is_promo = strpos($external_id, 'PROM-') === 0;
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
        
        unset($_SESSION['pending_xendit_payload']);
        header("Location: ../payment_callback.php?status=success&trx=" . $external_id);
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Local processing error: " . $e->getMessage());
    }
} else {
    die("Payment status is not PAID. Actual status: " . $status);
}
?>
