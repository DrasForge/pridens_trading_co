<?php
require_once 'db.php';
$stmt = $pdo->query('SELECT account_id, email FROM subscribers LIMIT 10');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
