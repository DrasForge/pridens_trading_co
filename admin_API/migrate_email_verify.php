<?php
require_once 'db.php';
try {
    $pdo->exec("ALTER TABLE subscribers ADD COLUMN email_verification_code VARCHAR(6) DEFAULT NULL AFTER is_email_verified");
    echo "Column added successfully";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column already exists";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
