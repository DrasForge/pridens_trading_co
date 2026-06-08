<?php
require_once 'db.php';
$accountId = 'PR-0000001';
$stmt = $pdo->prepare("SELECT account_id, card_theme, plan_id FROM subscribers WHERE account_id = ?");
$stmt->execute([$accountId]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Subscriber ID: " . $sub['account_id'] . "\n";
echo "Subscriber Theme: " . ($sub['card_theme'] ?: "NULL") . "\n";
echo "Plan ID: " . $sub['plan_id'] . "\n";

if ($sub['plan_id']) {
    $stmtPlan = $pdo->prepare("SELECT id, plan_name, card_theme FROM subscription_plans WHERE id = ?");
    $stmtPlan->execute([$sub['plan_id']]);
    $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
    echo "Plan Theme: " . ($plan['card_theme'] ?: "NULL") . "\n";
}
?>
