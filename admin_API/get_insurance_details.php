<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'db.php';

$account_id = $_GET['account_id'] ?? '';

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    // 1. Fetch Basic Insurance Status
    $stmt = $pdo->prepare("
        SELECT 
            s.insurance_status, s.insurance_policy_number, s.insurance_document_path, s.insurance_approved_at,
            p.plan_name, p.card_theme, p.contestability_period_days
        FROM subscribers s
        LEFT JOIN subscription_plans p ON s.plan_id = p.id
        WHERE s.account_id = ?
    ");
    $stmt->execute([$account_id]);
    $insurance = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($insurance && $insurance['insurance_status'] === 'Active' && $insurance['insurance_approved_at']) {
        $approvedTime = strtotime($insurance['insurance_approved_at']);
        $contestabilityDays = (int)$insurance['contestability_period_days'];
        $contestabilityEnd = $approvedTime + ($contestabilityDays * 24 * 60 * 60);
        
        $insurance['is_incontestable'] = time() > $contestabilityEnd;
        $insurance['contestability_end_date'] = date('M d, Y', $contestabilityEnd);
    } else {
        $insurance['is_incontestable'] = false;
        $insurance['contestability_end_date'] = null;
    }

    if (!$insurance) {
        echo json_encode(['success' => false, 'message' => 'Subscriber not found']);
        exit();
    }

    // 2. Fetch Benefits
    $stmtBen = $pdo->prepare("
        SELECT benefit_name as name, amount 
        FROM plan_insurance_benefits 
        WHERE plan_id = (SELECT plan_id FROM subscribers WHERE account_id = ?)
    ");
    $stmtBen->execute([$account_id]);
    $insurance['benefits'] = $stmtBen->fetchAll(PDO::FETCH_ASSOC);

    // 3. Fetch Beneficiaries
    $stmtBf = $pdo->prepare("
        SELECT full_name, relation, date_of_birth, contact_number
        FROM subscriber_beneficiary 
        WHERE account_id = ?
    ");
    $stmtBf->execute([$account_id]);
    $insurance['beneficiaries'] = $stmtBf->fetchAll(PDO::FETCH_ASSOC);

    // 4. Fetch Claim Requirements
    $stmtReq = $pdo->prepare("
        SELECT document_name 
        FROM plan_claim_requirements 
        WHERE plan_id = (SELECT plan_id FROM subscribers WHERE account_id = ?)
    ");
    $stmtReq->execute([$account_id]);
    $reqs = $stmtReq->fetchAll(PDO::FETCH_COLUMN);

    if (count($reqs) > 0) {
        $instructions = "To file a claim, please prepare the following documents:\n";
        foreach ($reqs as $index => $req) {
            $instructions .= ($index + 1) . ". " . $req . "\n";
        }
        $instructions .= "\nSubmit these to support@pridens.com or visit our nearest office.";
        $insurance['claim_instructions'] = $instructions;
    } else {
        // Fallback default if admin hasn't configured any specific requirements for this plan yet
        $insurance['claim_instructions'] = "To file a claim, please prepare the following documents:\n1. Death Certificate (if applicable)\n2. Valid ID of the Claimant\n3. Proof of Relationship\n4. Police Report (for Accidental claims)\n\nSubmit these to support@pridens.com or visit our nearest office.";
    }

    echo json_encode([
        'success' => true,
        'insurance' => $insurance
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
