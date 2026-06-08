<?php
require_once 'db.php';

// Usage: reset_password.php?email=USER_EMAIL&pass=NEW_PASS
$email = $_GET['email'] ?? '';
$pass = $_GET['pass'] ?? 'password123';

if (!$email) {
    echo "Usage: reset_password.php?email=your@email.com&pass=newpassword";
    exit();
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE subscriber_user SET password_hash = ? WHERE email = ?");
    $stmt->execute([$hash, $email]);
    
    if ($stmt->rowCount() > 0) {
        echo "Password for $email has been reset to: $pass";
    } else {
        echo "No account found with email: $email";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
