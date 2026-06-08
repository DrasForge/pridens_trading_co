<?php
require_once 'db.php';
try {
    $stmt = $pdo->prepare("INSERT INTO subscriber_notifications (account_id, title, message, type) VALUES (?, ?, ?, ?)");
    
    // Use account_id from a known user or get the first one
    $user = $pdo->query("SELECT account_id FROM subscribers LIMIT 1")->fetch();
    if (!$user) die("No subscribers found");
    $acc = $user['account_id'];

    $stmt->execute([$acc, 'Welcome to Pridens!', 'Thank you for choosing Pridens Trading Co. We are excited to have you with us.', 'System']);
    $stmt->execute([$acc, 'Email Verified', 'Great job! Your email has been successfully verified.', 'Security']);
    $stmt->execute([$acc, 'New Voucher Available', 'You have received a new P-Voucher. Check your wallet for details.', 'Voucher']);
    
    echo "Notifications seeded for $acc";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
