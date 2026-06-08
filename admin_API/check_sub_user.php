<?php
require_once 'db.php';
$stmt = $pdo->query("SHOW TABLES LIKE 'subscriber_user'");
echo $stmt->fetchColumn() ? "Exists" : "None";
?>
