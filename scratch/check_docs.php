<?php
require_once 'C:\pridens_trading_co\admin_API\db.php';
$stmt = $pdo->prepare("SELECT * FROM merchant_documents ORDER BY id DESC LIMIT 10");
$stmt->execute();
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($docs);
?>
