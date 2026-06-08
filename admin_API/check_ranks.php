<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT id, rank_name FROM ranks");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Rank: {$row['rank_name']}\n";
}
?>
