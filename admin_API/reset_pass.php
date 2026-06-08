<?php
require_once 'db.php';
$hash = password_hash('password123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE subscriber_user SET password_hash = ? WHERE email = ?');
$stmt->execute([$hash, 'testing@gmail.com']);
echo 'Updated';
?>
