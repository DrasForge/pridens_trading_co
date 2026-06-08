<?php
require_once 'config.php';
$stmt = $pdo->query('SELECT last_receipt_number FROM pos_system_settings LIMIT 1');
echo "Last SI: " . $stmt->fetchColumn() . "\n";
?>
