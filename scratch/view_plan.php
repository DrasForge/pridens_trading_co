<?php
require 'admin_API/db.php';
$stmt = $pdo->query('SELECT * FROM subscription_plans LIMIT 1');
print_r($stmt->fetch());
?>
