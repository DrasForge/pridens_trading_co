<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['account_id']) || empty($data['si_number'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Account ID and SI Number are required."]);
    exit;
}

$accountId = $data['account_id'];
$siNumber = trim($data['si_number']);

try {
    $pdo->beginTransaction();

    // 1. Validate the SI number in POS
    $stmtPos = $pdo->prepare("SELECT id, subscriber_account_id FROM pos_transactions WHERE receipt_number = ?");
    $stmtPos->execute([$siNumber]);
    $posTransaction = $stmtPos->fetch(PDO::FETCH_ASSOC);

    if (!$posTransaction) {
        throw new Exception("Invalid Sales Invoice (SI) number. Not found in POS.");
    }

    // 2. Check if SI is already used
    $stmtCheckSI = $pdo->prepare("SELECT account_id FROM subscribers WHERE sales_invoice_number = ? AND subscription_status = 'Active'");
    $stmtCheckSI->execute([$siNumber]);
    if ($stmtCheckSI->fetchColumn()) {
        throw new Exception("This Sales Invoice has already been used to activate an account.");
    }

    if (!empty($posTransaction['subscriber_account_id']) && $posTransaction['subscriber_account_id'] !== $accountId) {
        throw new Exception("This Sales Invoice has already been assigned to another account.");
    }

    // 3. Detect Subscription Plan from POS
    $stmtPlan = $pdo->prepare("
        SELECT sp.id, sp.has_insurance
        FROM pos_transaction_items pti
        JOIN subscription_plans sp ON pti.product_id = sp.onboarding_product_id
        WHERE pti.transaction_id = ?
        AND sp.status = 'Active'
        LIMIT 1
    ");
    $stmtPlan->execute([$posTransaction['id']]);
    $planData = $stmtPlan->fetch(PDO::FETCH_ASSOC);

    if (!$planData) {
        throw new Exception("No valid subscription plan detected on this invoice.");
    }

    $planId = $planData['id'];
    $insuranceStatus = ($planData['has_insurance'] == 1) ? 'Pending' : 'N/A';

    // 4. Calculate Billing Bracket
    $currentDay = (int)date('j');
    $billingDay = null;
    $stmtBrackets = $pdo->prepare("SELECT approval_from_day, approval_to_day, bill_on_day FROM plan_billing_brackets WHERE plan_id = ?");
    $stmtBrackets->execute([$planId]);
    $brackets = $stmtBrackets->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($brackets as $bracket) {
        if ($currentDay >= $bracket['approval_from_day'] && $currentDay <= $bracket['approval_to_day']) {
            $billingDay = $bracket['bill_on_day'];
            break;
        }
    }

    // 5. KYC Duplicate Identity Check
    $stmtMe = $pdo->prepare("SELECT first_name, last_name, date_of_birth, contact_number, email FROM subscribers WHERE account_id = ?");
    $stmtMe->execute([$accountId]);
    $me = $stmtMe->fetch(PDO::FETCH_ASSOC);

    if ($me) {
        $stmtDup = $pdo->prepare("
            SELECT account_id 
            FROM subscribers 
            WHERE account_id != ? 
            AND (
                (first_name = ? AND last_name = ? AND date_of_birth = ?)
                OR contact_number = ?
            )
            AND subscription_status = 'Active'
            LIMIT 1
        ");
        $stmtDup->execute([$accountId, $me['first_name'], $me['last_name'], $me['date_of_birth'], $me['contact_number']]);
        if ($stmtDup->fetch()) {
            throw new Exception("KYC DISAPPROVED: A duplicate identity or contact number was found in our records. You may only have one active subscription.");
        }
    }

    // 6. Update Subscribers Table
    $stmtUpdateSub = $pdo->prepare("
        UPDATE subscribers 
        SET plan_id = ?, 
            sales_invoice_number = ?, 
            subscription_status = 'Active', 
            insurance_status = ?, 
            billing_day = ?,
            joined_date = CURDATE()
        WHERE account_id = ?
    ");
    $stmtUpdateSub->execute([$planId, $siNumber, $insuranceStatus, $billingDay, $accountId]);

    // 7. Link POS Transaction
    $stmtUpdatePos = $pdo->prepare("UPDATE pos_transactions SET subscriber_account_id = ? WHERE id = ?");
    $stmtUpdatePos->execute([$accountId, $posTransaction['id']]);

    // 8. Auto-Agent Enrollment (Affiliator)
    $stmtAgentCheck = $pdo->prepare("SELECT COUNT(*) FROM agents WHERE account_id = ?");
    $stmtAgentCheck->execute([$accountId]);
    if ($stmtAgentCheck->fetchColumn() == 0) {
        $stmtSubUser = $pdo->prepare("SELECT password_hash FROM subscriber_user WHERE account_id = ? LIMIT 1");
        $stmtSubUser->execute([$accountId]);
        $pwdHash = $stmtSubUser->fetchColumn() ?: password_hash('password123', PASSWORD_DEFAULT);

        $pdo->prepare("
            INSERT INTO agents (agent_id, account_id, first_name, last_name, email, phone, agent_position, rank_id, status, password_hash, birthdate, gender, address, city, province)
            SELECT account_id, account_id, first_name, last_name, email, contact_number, 'Affiliator', 1, 'Active', ?, date_of_birth, gender, address_house_street, address_city, address_region
            FROM subscribers WHERE account_id = ?
        ")->execute([$pwdHash, $accountId]);
    }

    // 10. Commissions
    require_once 'commission_engine.php';
    $engine = new CommissionEngine($pdo);
    
    $stmtRef = $pdo->prepare("SELECT referral_code FROM subscribers WHERE account_id = ?");
    $stmtRef->execute([$accountId]);
    $refCode = $stmtRef->fetchColumn();

    if ($refCode) {
        $engine->distributeOneTime($accountId, $planId, $refCode, $posTransaction['id']);
    }

    // Create Initial Billing History Entry
    $billingMonth = date('F Y');
    $stmtBilling = $pdo->prepare("
        INSERT INTO subscriber_billing_history (account_id, invoice_number, amount, billing_month, payment_date, status, payment_method) 
        VALUES (?, ?, 0, ?, NOW(), 'Paid', 'POS Cash')
    ");
    $stmtBilling->execute([$accountId, $siNumber, $billingMonth]);

    $pdo->commit();

    echo json_encode(["success" => true, "message" => "Subscription activated successfully!"]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
