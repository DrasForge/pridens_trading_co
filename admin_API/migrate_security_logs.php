<?php
require_once 'db.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `subscriber_security_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `account_id` VARCHAR(20) NOT NULL,
            `action` VARCHAR(100) NOT NULL,
            `details` TEXT DEFAULT NULL,
            `ip_address` VARCHAR(45) DEFAULT NULL,
            `device_info` TEXT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`account_id`) REFERENCES `subscribers`(`account_id`) ON DELETE CASCADE
        )
    ");
    echo "Table subscriber_security_logs created successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
