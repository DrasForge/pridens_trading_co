<?php
require_once 'db_config.php';

// Add points and p_vouchers columns to the subscribers table
$alter_sql = "ALTER TABLE subscribers 
              ADD COLUMN IF NOT EXISTS points INT(11) DEFAULT 0,
              ADD COLUMN IF NOT EXISTS p_vouchers INT(11) DEFAULT 0";

if ($conn->query($alter_sql) === TRUE) {
    echo "Successfully added 'points' and 'p_vouchers' columns.\n";
    
    // For testing, let's give jane.doe some points and vouchers!
    $update_sql = "UPDATE subscribers SET points = 25000, p_vouchers = 5 WHERE email = 'jane.doe@example.com'";
    if ($conn->query($update_sql) === TRUE) {
        echo "Successfully added test data to jane.doe.\n";
    }
} else {
    echo "Error altering table: " . $conn->error . "\n";
}

$conn->close();
?>
