<?php
require_once 'db.php';

echo "--- Subscriber PR-0000002 ---\n";
$stmt = $pdo->prepare("SELECT s.account_id, s.plan_id, sp.plan_name, sp.monthly_pvoucher 
                       FROM subscribers s 
                       LEFT JOIN subscription_plans sp ON s.plan_id = sp.id 
                       WHERE s.account_id = 'PR-0000002'");
$stmt->execute();
print_r($stmt->fetch(PDO::FETCH_ASSOC));

echo "\n--- Recent Ledger Entries ---\n";
$stmt = $pdo->query("SELECT * FROM subscriber_pvoucher_ledger ORDER BY id DESC LIMIT 5");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
