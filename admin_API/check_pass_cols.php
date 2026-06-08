<?php
require_once 'db.php';
echo "--- subscribers ---\n";
$stmt = $pdo->query("DESCRIBE subscribers");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { if(strpos($row['Field'], 'password') !== false) echo "{$row['Field']} ({$row['Type']})\n"; }
echo "\n--- subscriber_user ---\n";
$stmt = $pdo->query("DESCRIBE subscriber_user");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { if(strpos($row['Field'], 'password') !== false) echo "{$row['Field']} ({$row['Type']})\n"; }
?>
