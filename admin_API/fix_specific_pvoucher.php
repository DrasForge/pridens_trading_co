<?php
require_once 'db.php';
try {
    $accountId = 'PR-0000002';
    $targetAmount = 200.00;
    
    $stmt = $pdo->prepare("UPDATE subscriber_pvoucher_ledger SET amount = ? WHERE account_id = ? AND description = 'Initial Approval Reward'");
    $stmt->execute([$targetAmount, $accountId]);
    
    echo "Corrected P-Voucher reward for $accountId to ₱$targetAmount.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
