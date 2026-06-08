<?php
// admin_API/alter_spots_pax.php
require_once 'db.php';

try {
    echo "Starting Spots System pax columns addition...\n";

    // Check if columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM merchant_spots LIKE 'min_pax'");
    $hasMin = $stmt->fetch();

    if (!$hasMin) {
        $pdo->exec("ALTER TABLE merchant_spots ADD COLUMN min_pax INT DEFAULT 2 AFTER spot_description");
        echo "✓ Added min_pax column to merchant_spots\n";
    } else {
        echo "✓ min_pax column already exists\n";
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM merchant_spots LIKE 'max_pax'");
    $hasMax = $stmt->fetch();

    if (!$hasMax) {
        $pdo->exec("ALTER TABLE merchant_spots ADD COLUMN max_pax INT DEFAULT 6 AFTER min_pax");
        echo "✓ Added max_pax column to merchant_spots\n";
    } else {
        echo "✓ max_pax column already exists\n";
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM merchant_spots LIKE 'pax_unit'");
    $hasUnit = $stmt->fetch();

    if (!$hasUnit) {
        $pdo->exec("ALTER TABLE merchant_spots ADD COLUMN pax_unit VARCHAR(50) DEFAULT 'table' AFTER max_pax");
        echo "✓ Added pax_unit column to merchant_spots\n";
    } else {
        echo "✓ pax_unit column already exists\n";
    }

    echo "Altering completed successfully!\n";
} catch (PDOException $e) {
    die("Alter failed: " . $e->getMessage() . "\n");
}
?>
