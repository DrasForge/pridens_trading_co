<?php
require_once 'db.php';
$stmt = $pdo->query("
    SELECT l.account_id, l.amount 
    FROM subscriber_pvoucher_ledger l 
    WHERE NOT EXISTS (SELECT 1 FROM p_vouchers v WHERE v.account_id = l.account_id)
");
$missing = $stmt->fetchAll();
print_r($missing);

foreach ($missing as $row) {
    $voucherCode = 'PV-' . strtoupper(substr(uniqid(), -8));
    $stmtVoucher = $pdo->prepare("
        INSERT INTO p_vouchers (voucher_code, account_id, amount, status, expires_at)
        VALUES (?, ?, ?, 'Active', DATE_ADD(NOW(), INTERVAL 1 YEAR))
    ");
    $stmtVoucher->execute([$voucherCode, $row['account_id'], $row['amount']]);
    echo "Created voucher for {$row['account_id']} with amount {$row['amount']}\n";
}
?>
