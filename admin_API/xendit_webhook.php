<?php
// admin_API/xendit_webhook.php
header('Content-Type: application/json');

require_once 'db.php';
require_once 'commission_engine.php';

// ==========================================
// USER MUST UPDATE THIS: XENDIT CALLBACK TOKEN
// ==========================================
$xendit_callback_token = 'your_xendit_callback_token_here';

// 1. Verify Callback Token
$headers = getallheaders();
$provided_token = $headers['X-Callback-Token'] ?? $headers['x-callback-token'] ?? '';

// DEV NOTE: For testing purposes without Xendit, you can temporarily comment this out.
// But MUST be enabled in production!
if ($provided_token !== $xendit_callback_token) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid Callback Token']);
    exit();
}

// 2. Get JSON Payload
$payload = json_decode(file_get_contents('php://input'), true);

if (!$payload || !isset($payload['external_id']) || !isset($payload['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit();
}

if ($payload['status'] !== 'PAID') {
    echo json_encode(['success' => true, 'message' => 'Ignored, status not PAID']);
    exit();
}

// Extract account ID and plan ID (format: accountId_planId_timestamp)
$external_id = $payload['external_id'];
$parts = explode('_', $external_id);
$account_id = $parts[0];
$plan_id = $parts[1] ?? null;
$amount = (float)$payload['amount'];
$receipt_number = 'XND_' . $external_id;

try {
    $pdo->beginTransaction();

    // 3. Idempotency Check
    $stmtCheck = $pdo->prepare("SELECT id FROM pos_transactions WHERE receipt_number = ?");
    $stmtCheck->execute([$receipt_number]);
    if ($stmtCheck->fetchColumn()) {
        $pdo->rollBack();
        echo json_encode(['success' => true, 'message' => 'Already processed']);
        exit();
    }

    // 4. Get Subscriber and Plan Details
    $stmtSub = $pdo->prepare("SELECT referral_code, subscription_status FROM subscribers WHERE account_id = ? FOR UPDATE");
    $stmtSub->execute([$account_id]);
    $subscriber = $stmtSub->fetch(PDO::FETCH_ASSOC);

    if (!$subscriber) {
        throw new Exception("Subscriber not found");
    }

    $stmtPlan = $pdo->prepare("SELECT has_insurance FROM subscription_plans WHERE id = ?");
    $stmtPlan->execute([$plan_id]);
    $planData = $stmtPlan->fetch(PDO::FETCH_ASSOC);

    $insuranceStatus = ($planData && $planData['has_insurance'] == 1) ? 'Pending' : 'N/A';

    // Calculate Billing Day based on first bracket (simplified for webhook)
    $stmtBracket = $pdo->prepare("SELECT bill_on_day FROM plan_billing_brackets WHERE plan_id = ? LIMIT 1");
    $stmtBracket->execute([$plan_id]);
    $billingDay = $stmtBracket->fetchColumn() ?: 30;

    if ($subscriber['subscription_status'] === 'Active') {
        $pdo->rollBack();
        echo json_encode(['success' => true, 'message' => 'Subscriber already active']);
        exit();
    }

    // 5. Create POS Transaction
    $stmtInsertPos = $pdo->prepare("
        INSERT INTO pos_transactions 
        (receipt_number, shift_id, subscriber_account_id, agent_referral_code, subtotal, grand_total, payment_method, tendered_amount, status, is_used)
        VALUES (?, NULL, ?, ?, ?, ?, 'Card', ?, 'Completed', 1)
    ");
    $stmtInsertPos->execute([
        $receipt_number,
        $account_id,
        $subscriber['referral_code'],
        $amount,
        $amount,
        $amount
    ]);
    
    $pos_transaction_id = $pdo->lastInsertId();

    // 6. Update Subscriber Status and Plan
    $stmtUpdateSub = $pdo->prepare("
        UPDATE subscribers 
        SET subscription_status = 'Active', 
            plan_id = ?, 
            insurance_status = ?, 
            billing_day = ?,
            joined_date = CURDATE(),
            sales_invoice_number = ?
        WHERE account_id = ?
    ");
    $stmtUpdateSub->execute([$plan_id, $insuranceStatus, $billingDay, $receipt_number, $account_id]);

    // 7. Trigger Commission Engine
    $engine = new CommissionEngine($pdo);
    $engine->distributeOneTime($account_id, $amount, $pos_transaction_id);

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Payment processed and commission distributed']);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
