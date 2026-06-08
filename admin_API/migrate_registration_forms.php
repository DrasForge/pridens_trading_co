<?php
header('Content-Type: application/json');
require_once 'db.php';

try {
    // Drop old table to clean up constraints
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("DROP TABLE IF EXISTS `registration_forms`;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    
    // Create modern table with status and nullable subscriber ID
    $sql = "CREATE TABLE `registration_forms` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `subscriber_id` VARCHAR(20) DEFAULT NULL,
        `series_number` INT NOT NULL UNIQUE,
        `file_path` VARCHAR(255) NOT NULL,
        `status` ENUM('Unused', 'Used') DEFAULT 'Unused',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `registration_forms_subscriber_fk` 
            FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers`(`account_id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $pdo->exec($sql);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Table registration_forms upgraded to nullable subscriber and status enum.'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Migration failed: ' . $e->getMessage()
    ]);
}
