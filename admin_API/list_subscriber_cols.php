<?php
require_once 'db.php';
$stmt = $pdo->query('DESCRIBE subscribers');
$cols = $stmt->fetchAll();
foreach ($cols as $col) {
    echo "Field: {$col['Field']}, Type: {$col['Type']}\n";
}
?>
