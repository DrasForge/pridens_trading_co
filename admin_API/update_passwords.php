<?php
require_once 'db_config.php';

// 1. Add the column if it doesn't exist
$alter_sql = "ALTER TABLE subscribers ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) DEFAULT NULL";
if ($conn->query($alter_sql) === TRUE) {
    echo "Column password_hash ensured.\n";
} else {
    echo "Error altering table: " . $conn->error . "\n";
}

// 2. Set a default password 'password123' for all subscribers
$default_password = 'password123';
$hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

$update_sql = "UPDATE subscribers SET password_hash = '$hashed_password' WHERE password_hash IS NULL";
if ($conn->query($update_sql) === TRUE) {
    echo "Updated " . $conn->affected_rows . " subscribers with default password.\n";
} else {
    echo "Error updating passwords: " . $conn->error . "\n";
}

$conn->close();
?>
