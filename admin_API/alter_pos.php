<?php
require_once 'db.php';
try {
    $pdo->exec("ALTER TABLE pos_transactions MODIFY shift_id INT NULL");
    echo "Success: pos_transactions.shift_id is now nullable.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
