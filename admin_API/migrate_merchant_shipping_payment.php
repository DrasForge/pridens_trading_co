<?php
// admin_API/migrate_merchant_shipping_payment.php
require_once 'db.php';
try {
    $pdo->query("ALTER TABLE merchants ADD COLUMN delivery_option VARCHAR(255) DEFAULT 'LOCAL DELIVERY, NATIONWIDE DELIVERY'");
    $pdo->query("ALTER TABLE merchants ADD COLUMN payment_method VARCHAR(255) DEFAULT 'CASH ON DELIVERY (COD), BANK TRANSFER, E-WALLET (GCASH/MAYA)'");
    $pdo->query("ALTER TABLE merchants ADD COLUMN enable_direct_payment TINYINT(1) DEFAULT 0");
    echo "Migration successful!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
