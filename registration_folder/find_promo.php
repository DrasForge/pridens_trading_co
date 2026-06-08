<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT id, name, price FROM pos_products WHERE sku = 'APP-PROM-01' LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode($row);
?>
