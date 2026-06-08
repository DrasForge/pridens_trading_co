<?php
/**
 * Migration: Add card_theme column to subscribers table
 * This enables per-subscriber card customization (background, text color, pattern)
 */

require_once 'db.php';

try {
    $statements = [
        "ALTER TABLE subscribers ADD COLUMN IF NOT EXISTS card_theme TEXT DEFAULT NULL AFTER subscription_status",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
        echo "✓ Executed: {$sql}\n";
    }

    echo "\n✓ Migration completed successfully!\n";
    echo "✓ Subscribers table now supports card theme customization.\n";

} catch (\PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>
