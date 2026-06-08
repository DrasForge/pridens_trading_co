<?php
require_once 'admin_API/db.php';
try {
    $stmt = $pdo->query("DESCRIBE subscribers");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($cols, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
