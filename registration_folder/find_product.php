<?php
require_once 'config.php';
$stmt = $pdo->query("SELECT id, name FROM pos_products WHERE sku = 'APP-REG-01' LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo json_encode($row);
?>
