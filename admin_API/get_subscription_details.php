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
    // Fetch subscriber and plan details
    $stmt = $pdo->prepare("
        SELECT 
            s.account_id, s.subscription_status, s.insurance_status, s.insurance_policy_number, 
            s.insurance_document_path, s.billing_day, s.joined_date,
            p.plan_name, p.payment_terms, p.subscription_term_months, 
            p.monthly_points_rewards, p.monthly_pvoucher, p.climbs_insurance_premium,
            p.card_theme
        FROM subscribers s
        LEFT JOIN subscription_plans p ON s.plan_id = p.id
        WHERE s.account_id = ?
    ");
    $stmt->execute([$account_id]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($subscription) {
        // Fetch specific insurance benefits for this plan
        $stmtBen = $pdo->prepare("SELECT benefit_name as name, amount FROM plan_insurance_benefits WHERE plan_id = (SELECT plan_id FROM subscribers WHERE account_id = ?)");
        $stmtBen->execute([$account_id]);
        $subscription['insurance_benefits'] = $stmtBen->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'subscription' => $subscription
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Subscription not found']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
