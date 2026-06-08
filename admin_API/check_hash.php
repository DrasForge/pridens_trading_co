<?php
require_once 'db.php';
$stmt = $pdo->prepare('SELECT password_hash FROM subscriber_user WHERE account_id = ?');
$stmt->execute(['PR-0000001']);
echo $stmt->fetchColumn();
?>
