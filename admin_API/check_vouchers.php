<?php
require_once 'db.php';
echo "--- p_vouchers table ---\n";
$stmt = $pdo->prepare('SELECT * FROM p_vouchers WHERE account_id = ?');
$stmt->execute(['PR-0000002']);
print_r($stmt->fetchAll());

echo "\n--- subscriber_pvoucher_ledger table ---\n";
$stmt = $pdo->prepare('SELECT * FROM subscriber_pvoucher_ledger WHERE account_id = ?');
$stmt->execute(['PR-0000002']);
print_r($stmt->fetchAll());
?>
