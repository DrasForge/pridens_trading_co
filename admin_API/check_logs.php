<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT * FROM subscriber_security_logs ORDER BY id DESC LIMIT 5");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
