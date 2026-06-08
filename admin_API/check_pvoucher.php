<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT id, plan_name, monthly_pvoucher FROM subscription_plans");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Plan: {$row['plan_name']} | P-Voucher: {$row['monthly_pvoucher']}\n";
}
?>
