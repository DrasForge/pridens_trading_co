<?php
require_once 'db.php';

try {
    $benefitName = 'Murder/Intentional';
    $amount = 0.00;

    $stmtPlans = $pdo->query("SELECT id, plan_name FROM subscription_plans");
    $plans = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);

    foreach ($plans as $plan) {
        // Check if benefit already exists for this plan
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM plan_insurance_benefits WHERE plan_id = ? AND benefit_name = ?");
        $stmtCheck->execute([$plan['id'], $benefitName]);
        
        if ($stmtCheck->fetchColumn() == 0) {
            $stmtInsert = $pdo->prepare("INSERT INTO plan_insurance_benefits (plan_id, benefit_name, amount) VALUES (?, ?, ?)");
            $stmtInsert->execute([$plan['id'], $benefitName, $amount]);
            echo "Added '$benefitName' coverage to '{$plan['plan_name']}' plan.\n";
        } else {
            echo "'$benefitName' coverage already exists for '{$plan['plan_name']}' plan.\n";
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
