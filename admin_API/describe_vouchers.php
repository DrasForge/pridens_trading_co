<?php
require_once 'db.php';
$stmt = $pdo->query('DESCRIBE p_vouchers');
print_r($stmt->fetchAll());
?>
