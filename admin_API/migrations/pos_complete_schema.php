<?php
/**
 * POS Complete Database Schema Migration
 * ==========================================
 * This file defines the complete, properly normalized POS database schema
 * 
 * Run: php pos_complete_schema.php
 * Or access via browser: http://localhost:8001/admin_API/migrations/pos_complete_schema.php
 */

require_once '../db.php';
header('Content-Type: text/plain; charset=utf-8');

echo "========================================\n";
echo "POS Database Schema Migration\n";
echo "========================================\n\n";

$tables_created = [];
$errors = [];

try {
    // ============================
    // 1. pos_products Table
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `sku` VARCHAR(50) UNIQUE NOT NULL COMMENT 'Stock Keeping Unit - unique product code',
        `name` VARCHAR(255) NOT NULL COMMENT 'Product name',
        `description` TEXT DEFAULT NULL COMMENT 'Product description',
        `category` VARCHAR(100) NOT NULL COMMENT 'Product category (Subscriptions, Applications, etc.)',
        `price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Current selling price',
        `base_price` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Cost price for margin calculation',
        `stock_quantity` INT NOT NULL DEFAULT 0 COMMENT 'Current available stock',
        `low_stock_threshold` INT NOT NULL DEFAULT 5 COMMENT 'Alert level for low inventory',
        `status` ENUM('Active', 'Inactive') DEFAULT 'Active' COMMENT 'Product availability',
        `reorder_point` INT DEFAULT 10 COMMENT 'Suggested reorder quantity',
        `supplier_id` INT DEFAULT NULL COMMENT 'FK to suppliers table (future)',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_sku` (`sku`),
        INDEX `idx_category` (`category`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_products";
    echo "[OK] pos_products\n";
} catch (Exception $e) {
    $errors[] = "pos_products: " . $e->getMessage();
    echo "[ERR] pos_products: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 2. pos_shifts Table
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_shifts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `admin_id` INT NOT NULL COMMENT 'FK to admins - cashier/operator',
        `shift_z_counter` INT NOT NULL COMMENT 'BIR Z-Reading counter (sequential)',
        `shift_x_counter` INT DEFAULT 0 COMMENT 'BIR X-Reading counter',
        `opening_balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Cash drawer opening amount',
        `opening_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'When shift started',
        `closing_time` TIMESTAMP NULL DEFAULT NULL COMMENT 'When shift ended',
        `total_sales` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Total sales amount for shift',
        `total_discounts` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Total discounts applied',
        `actual_cash_counted` DECIMAL(15, 2) DEFAULT NULL COMMENT 'Actual cash counted at close',
        `variance` DECIMAL(15, 2) DEFAULT NULL COMMENT 'Difference between expected and actual',
        `status` ENUM('Open', 'Closed') DEFAULT 'Open',
        `notes` TEXT DEFAULT NULL COMMENT 'Shift notes (over/short reasons)',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE RESTRICT,
        INDEX `idx_admin_status` (`admin_id`, `status`),
        INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_shifts";
    echo "[OK] pos_shifts\n";
} catch (Exception $e) {
    $errors[] = "pos_shifts: " . $e->getMessage();
    echo "[ERR] pos_shifts: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 3. pos_transactions Table
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `receipt_number` VARCHAR(50) UNIQUE NOT NULL COMMENT '6-digit sequential BIR receipt number',
        `shift_id` INT NOT NULL COMMENT 'FK to pos_shifts',
        `customer_last_name` VARCHAR(100) DEFAULT NULL,
        `customer_first_name` VARCHAR(100) DEFAULT NULL,
        `customer_middle_name` VARCHAR(100) DEFAULT NULL,
        `customer_email` VARCHAR(100) DEFAULT NULL,
        `customer_phone` VARCHAR(20) DEFAULT NULL,
        `agent_referral_code` VARCHAR(20) DEFAULT NULL COMMENT 'FK to agents via referral code',
        `subscriber_account_id` VARCHAR(20) DEFAULT NULL COMMENT 'FK to subscribers',
        `discount_type` ENUM('Regular', 'Senior', 'PWD') DEFAULT 'Regular' COMMENT 'Discount classification',
        `subtotal` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        `discount_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        `tax_amount` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'VAT if applicable',
        `grand_total` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        `payment_method` ENUM('Cash', 'Card', 'Check', 'Bank Transfer') DEFAULT 'Cash',
        `tendered_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        `change_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
        `status` ENUM('Completed', 'Voided', 'Refunded') DEFAULT 'Completed',
        `reprint_count` INT DEFAULT 0 COMMENT 'Number of times receipt was reprinted',
        `is_used` TINYINT(1) DEFAULT 0 COMMENT 'Flag for subscription processing',
        `void_reason` TEXT DEFAULT NULL COMMENT 'Reason if transaction was voided',
        `void_by_admin_id` INT DEFAULT NULL COMMENT 'Admin who voided the transaction',
        `void_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When transaction was voided',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`shift_id`) REFERENCES `pos_shifts`(`id`) ON DELETE RESTRICT,
        FOREIGN KEY (`void_by_admin_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL,
        INDEX `idx_receipt_number` (`receipt_number`),
        INDEX `idx_shift_id` (`shift_id`),
        INDEX `idx_subscriber` (`subscriber_account_id`),
        INDEX `idx_status` (`status`),
        INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_transactions";
    echo "[OK] pos_transactions\n";
} catch (Exception $e) {
    $errors[] = "pos_transactions: " . $e->getMessage();
    echo "[ERR] pos_transactions: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 4. pos_transaction_items Table
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_transaction_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `transaction_id` INT NOT NULL COMMENT 'FK to pos_transactions',
        `product_id` INT NOT NULL COMMENT 'FK to pos_products',
        `product_name_snapshot` VARCHAR(255) NOT NULL COMMENT 'Snapshot of product name at sale',
        `product_sku_snapshot` VARCHAR(50) DEFAULT NULL COMMENT 'Snapshot of SKU',
        `price_snapshot` DECIMAL(15, 2) NOT NULL COMMENT 'Unit price at time of sale',
        `cost_price_snapshot` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Cost price for margin calculation',
        `quantity` INT NOT NULL DEFAULT 1,
        `subtotal` DECIMAL(15, 2) NOT NULL COMMENT 'price_snapshot × quantity',
        `discount_applied` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Item-level discount if any',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`transaction_id`) REFERENCES `pos_transactions`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`product_id`) REFERENCES `pos_products`(`id`) ON DELETE RESTRICT,
        INDEX `idx_transaction_id` (`transaction_id`),
        INDEX `idx_product_id` (`product_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_transaction_items";
    echo "[OK] pos_transaction_items\n";
} catch (Exception $e) {
    $errors[] = "pos_transaction_items: " . $e->getMessage();
    echo "[ERR] pos_transaction_items: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 5. pos_system_settings Table (Singleton)
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_system_settings` (
        `id` INT PRIMARY KEY DEFAULT 1 COMMENT 'Always 1 - singleton table',
        `last_receipt_number` INT NOT NULL DEFAULT 0 COMMENT 'Last issued receipt number',
        `accumulated_grand_total` DECIMAL(20, 2) DEFAULT 0.00 COMMENT 'Running total for BIR Z-Reading',
        `reset_counter` INT DEFAULT 0 COMMENT 'Number of times counters reset',
        `daily_sales_total` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Daily accumulation (reset at EOD)',
        `daily_void_total` DECIMAL(15, 2) DEFAULT 0.00 COMMENT 'Daily void transactions',
        `currency_code` VARCHAR(3) DEFAULT 'PHP',
        `tax_rate` DECIMAL(5, 2) DEFAULT 12.00 COMMENT 'VAT rate percentage',
        `business_name` VARCHAR(255) DEFAULT NULL COMMENT 'For receipts',
        `business_address` TEXT DEFAULT NULL,
        `business_tin` VARCHAR(50) DEFAULT NULL COMMENT 'BIR TIN',
        `business_ptc` VARCHAR(50) DEFAULT NULL COMMENT 'Permit to Collect',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `singleton` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_system_settings";
    echo "[OK] pos_system_settings\n";

    // Initialize singleton row if not exists
    $check = $pdo->query("SELECT id FROM pos_system_settings WHERE id = 1");
    if (!$check->fetch()) {
        $pdo->exec("INSERT INTO pos_system_settings (id) VALUES (1)");
        echo "    └─ Initialized singleton row\n";
    }
} catch (Exception $e) {
    $errors[] = "pos_system_settings: " . $e->getMessage();
    echo "[ERR] pos_system_settings: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 6. pos_inventory_logs Table
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_inventory_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_id` INT NOT NULL COMMENT 'FK to pos_products',
        `change_amount` INT NOT NULL COMMENT 'Positive (restock) or negative (sale/adjustment)',
        `action_type` ENUM('Restock', 'Adjustment', 'Sale', 'Void Sale', 'Transfer', 'Damage') NOT NULL,
        `admin_id` INT DEFAULT NULL COMMENT 'Admin who performed the action',
        `reference_type` VARCHAR(50) DEFAULT NULL COMMENT 'Type of reference (transaction, receipt)',
        `reference_id` INT DEFAULT NULL COMMENT 'ID of the reference',
        `notes` TEXT DEFAULT NULL COMMENT 'Additional notes',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`product_id`) REFERENCES `pos_products`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL,
        INDEX `idx_product_id` (`product_id`),
        INDEX `idx_action_type` (`action_type`),
        INDEX `idx_created_at` (`created_at`),
        INDEX `idx_reference` (`reference_type`, `reference_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_inventory_logs";
    echo "[OK] pos_inventory_logs\n";
} catch (Exception $e) {
    $errors[] = "pos_inventory_logs: " . $e->getMessage();
    echo "[ERR] pos_inventory_logs: " . $e->getMessage() . "\n";
}

try {
    // ============================
    // 7. pos_audit_logs Table (BIR Compliance)
    // ============================
    $sql = "CREATE TABLE IF NOT EXISTS `pos_audit_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `admin_id` INT NOT NULL COMMENT 'FK to admins',
        `action_type` ENUM(
            'OPEN_SHIFT', 'CLOSE_SHIFT', 'X_READING', 'Z_READING_CLOSE',
            'CREATE_TRANSACTION', 'VOID', 'REFUND', 'REPRINTRECEIPT',
            'UPDATE_INVENTORY', 'DELETE_PRODUCT', 'LOGIN', 'LOGOUT',
            'SYSTEM_CONFIG_CHANGE'
        ) NOT NULL,
        `description` TEXT NOT NULL COMMENT 'Detailed description of action',
        `affected_record_type` VARCHAR(50) DEFAULT NULL COMMENT 'Table affected (pos_transactions)',
        `affected_record_id` INT DEFAULT NULL COMMENT 'ID of affected record',
        `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IPv4 or IPv6',
        `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Browser/client info',
        `status` ENUM('Success', 'Failed') DEFAULT 'Success',
        `error_message` TEXT DEFAULT NULL COMMENT 'If status = Failed',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE RESTRICT,
        INDEX `idx_admin_id` (`admin_id`),
        INDEX `idx_action_type` (`action_type`),
        INDEX `idx_created_at` (`created_at`),
        INDEX `idx_affected_record` (`affected_record_type`, `affected_record_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $tables_created[] = "pos_audit_logs";
    echo "[OK] pos_audit_logs\n";
} catch (Exception $e) {
    $errors[] = "pos_audit_logs: " . $e->getMessage();
    echo "[ERR] pos_audit_logs: " . $e->getMessage() . "\n";
}

// ============================
// Summary
// ============================
echo "\n========================================\n";
echo "Migration Summary\n";
echo "========================================\n";
echo "Tables Created: " . count($tables_created) . "\n";
if (count($tables_created) > 0) {
    echo "✓ " . implode("\n✓ ", $tables_created) . "\n";
}

if (count($errors) > 0) {
    echo "\nErrors (" . count($errors) . "):\n";
    foreach ($errors as $err) {
        echo "✗ " . $err . "\n";
    }
}

echo "\n========================================\n";
echo "POS Database Schema Ready!\n";
echo "========================================\n";
?>
