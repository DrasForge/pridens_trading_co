<?php
require_once 'db.php';
$stmt = $pdo->prepare("SELECT * FROM plan_insurance_benefits WHERE plan_id = 1");
$stmt->execute();
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Benefit: {$row['benefit_name']} | Amount: {$row['amount']}\n";
}
?>
