<?php
// payment_callback.php
session_start();
require_once 'config.php';
require_once 'paymongo_api.php';

$status = $_GET['status'] ?? '';
$message = '';
$icon = '';
$color = '';

if ($status === 'success') {
    $tempTrxId = $_GET['trx'] ?? $_SESSION['temp_trx_id'] ?? '';
    
    if (!$tempTrxId) {
        $message = "Transaction ID missing.";
        $icon = "❓";
        $color = "#f39c12";
    } else {
        // Check if the webhook has already created the POS transaction
        $stmt = $pdo->prepare("SELECT receipt_number FROM pos_transactions WHERE xendit_external_id = ? LIMIT 1");
        $stmt->execute([$tempTrxId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // ... (keep existing success logic)
            $_SESSION['registration_access'] = true;
            $_SESSION['trx_id'] = $row['receipt_number'];
            $_SESSION['app_type'] = strpos($tempTrxId, 'PROM-') === 0 ? 'promotion' : 'new_agent';
            $_SESSION['payment_status'] = 'paid';
            $_SESSION['payment_ref'] = 'XENDIT-' . $tempTrxId;
            
            header("Location: form.php");
            exit();
        } else {
            // Webhook hasn't arrived (common on localhost). Let's check Xendit API directly.
            require_once 'xendit_config.php';
            
            // Note: Xendit Get Invoice by External ID requires a different endpoint or searching.
            // But usually, we can just wait. For LOCALHOST, we will provide a "Simulate Payment" button if in debug mode
            // OR we can try to fetch the invoice by external_id using Xendit's List Invoices.
            
            $ch = curl_init('https://api.xendit.co/v2/invoices?external_id=' . $tempTrxId);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, XENDIT_SECRET_KEY . ':');
            $response = curl_exec($ch);
            $result = json_decode($response, true);
            curl_close($ch);

            // If found and PAID, we manually trigger the webhook logic locally
            if (isset($result[0]['status']) && $result[0]['status'] === 'PAID') {
                // Redirect to a local processor that acts like the webhook
                $_SESSION['pending_xendit_payload'] = $result[0];
                header("Location: api/process_local_payment.php");
                exit();
            }

            $message = "Verifying your payment... please wait.";
            $icon = "⏳";
            $color = "#3498db";
            echo "<meta http-equiv='refresh' content='5'>";
        }
    }
} else {
    $message = "Payment Cancelled or Failed.";
    $icon = "❌";
    $color = "#e74c3c";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - Pridens</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="display:flex; justify-content:center; align-items:center; height:100vh; background:#f0f2f5;">
    <div style="text-align:center; background:white; padding:40px; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.1);">
        <h1 style="color:<?= $color ?>; font-size:50px; margin:0;"><?= $icon ?></h1>
        <h2 style="color:#333;"><?= $message ?></h2>
        <br>
        <a href="index.php" style="display:inline-block; margin-top:20px; text-decoration:none; color:#3498db;">Back to Home</a>
    </div>
</body>
</html>
