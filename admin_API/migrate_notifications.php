<?php
require_once 'db.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `subscriber_notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `account_id` VARCHAR(20) NOT NULL,
            `title` VARCHAR(255) NOT NULL,
            `message` TEXT NOT NULL,
            `type` ENUM('System', 'Transaction', 'Voucher', 'Security') DEFAULT 'System',
            `is_read` BOOLEAN DEFAULT FALSE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`account_id`) REFERENCES `subscribers`(`account_id`) ON DELETE CASCADE
        )
    ");
    echo "Table subscriber_notifications created successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
