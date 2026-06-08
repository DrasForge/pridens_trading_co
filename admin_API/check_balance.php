<?php
require_once 'db.php';
$stmt = $pdo->prepare('SELECT account_id, p_vouchers, points FROM subscribers WHERE account_id = ?');
$stmt->execute(['PR-0000002']);
print_r($stmt->fetch());
?>
