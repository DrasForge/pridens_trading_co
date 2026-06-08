<?php
require_once 'db.php';
try {
    // Check if column exists first
    $stmt = $pdo->query("SHOW COLUMNS FROM pos_transactions LIKE 'is_used'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE pos_transactions ADD COLUMN is_used TINYINT(1) DEFAULT 0 AFTER status");
        echo "Column 'is_used' added successfully.\n";
    } else {
        echo "Column 'is_used' already exists.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
