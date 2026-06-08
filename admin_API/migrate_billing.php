<?php
require_once 'db.php';
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `subscriber_billing_history` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `account_id` VARCHAR(20) NOT NULL,
            `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
            `amount` DECIMAL(15, 2) NOT NULL,
            `billing_month` VARCHAR(20) NOT NULL,
            `payment_date` TIMESTAMP NULL DEFAULT NULL,
            `status` ENUM('Paid', 'Pending', 'Overdue') DEFAULT 'Pending',
            `payment_method` VARCHAR(50) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`account_id`) REFERENCES `subscribers`(`account_id`) ON DELETE CASCADE
        )
    ");
    echo "Table subscriber_billing_history created successfully\n";

    // Seed some data for existing subscribers
    $subscribers = $pdo->query("SELECT account_id FROM subscribers LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($subscribers as $accId) {
        $months = ['January 2026', 'February 2026', 'March 2026', 'April 2026'];
        foreach ($months as $i => $m) {
            $inv = "INV-" . $accId . "-" . ($i + 1);
            $date = date('Y-m-d H:i:s', strtotime("-$i months"));
            $stmt = $pdo->prepare("INSERT IGNORE INTO subscriber_billing_history (account_id, invoice_number, amount, billing_month, payment_date, status, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$accId, $inv, 1500.00, $m, $date, 'Paid', 'GCash']);
        }
    }
    echo "Mock billing data seeded successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
