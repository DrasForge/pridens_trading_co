<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT id, plan_name, card_theme FROM subscription_plans WHERE card_theme IS NOT NULL");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: " . $row['id'] . "\n";
    echo "Plan: " . $row['plan_name'] . "\n";
    echo "Theme: " . $row['card_theme'] . "\n";
    echo "-------------------\n";
}
?>
