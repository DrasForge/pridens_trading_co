<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT agent_id, account_id, referral_code FROM agents LIMIT 5");
print_r($stmt->fetchAll());
?>
