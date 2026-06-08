<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'db.php';

try {
    $stmt = $pdo->query("
        SELECT sp.id, sp.plan_name, pp.price, sp.monthly_points_rewards, sp.monthly_pvoucher, sp.payment_terms 
        FROM subscription_plans sp
        JOIN pos_products pp ON sp.onboarding_product_id = pp.id
        WHERE sp.status = 'Active'
    ");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'plans' => $plans
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
