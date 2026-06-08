<?php
require_once 'db.php';
$stmt = $pdo->prepare('SELECT * FROM p_vouchers WHERE account_id = ?');
$stmt->execute(['PR-0000001']);
print_r($stmt->fetchAll());
?>
