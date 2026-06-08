<?php
require_once 'db.php';

// Fix p_vouchers balance in subscribers table based on ledger
$stmt = $pdo->query("
    SELECT account_id, SUM(CASE WHEN type = 'Credit' THEN amount ELSE -amount END) as balance 
    FROM subscriber_pvoucher_ledger 
    GROUP BY account_id
");
$balances = $stmt->fetchAll();

foreach ($balances as $row) {
    $stmtUpdate = $pdo->prepare("UPDATE subscribers SET p_vouchers = ? WHERE account_id = ?");
    $stmtUpdate->execute([$row['balance'], $row['account_id']]);
    echo "Synced balance for {$row['account_id']} to {$row['balance']}\n";
}
?>
