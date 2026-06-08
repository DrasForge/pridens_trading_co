<?php
require_once 'db.php';
$stmt = $pdo->query('DESCRIBE agents');
print_r($stmt->fetchAll());
?>
