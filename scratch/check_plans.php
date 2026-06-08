<?php
require_once 'admin_API/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM subscription_plans");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($plans, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
