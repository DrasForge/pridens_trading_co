<?php
require_once 'db.php';
$stmt = $pdo->prepare('SELECT * FROM subscriber_pvoucher_ledger WHERE account_id = ?');
$stmt->execute(['PR-0000001']);
print_r($stmt->fetchAll());
?>
