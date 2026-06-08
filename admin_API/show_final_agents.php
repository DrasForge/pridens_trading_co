<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT agent_id, first_name, last_name, rank_id FROM agents ORDER BY agent_id ASC");
echo "--- CURRENT AGENTS ---\n";
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['agent_id']} | Name: {$row['first_name']} {$row['last_name']} | Rank ID: {$row['rank_id']}\n";
}
?>
