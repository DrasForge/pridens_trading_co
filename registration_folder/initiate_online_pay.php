<?php
// initiate_online_pay.php
session_start();
require_once 'xendit_config.php';

// Get Type: registration (100) or promotion (150)
$type = $_GET['type'] ?? 'registration';
$amount = ($type === 'promotion') ? 150.00 : 100.00;
$description = ($type === 'promotion') ? "Pridens Agent Promotion Fee" : "Pridens Agent Registration Fee";

// Prefix the external_id with the type
$tempTrxId = ($type === 'promotion' ? 'PROM-' : 'REG-') . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

// Store in Session
$_SESSION['temp_trx_id'] = $tempTrxId;
$_SESSION['app_type'] = ($type === 'promotion') ? 'promotion' : 'new_agent'; 

// 3. Call Xendit API
$payload = [
    'external_id' => $tempTrxId,
    'amount' => (int)$amount,
    'description' => $description . " - $tempTrxId",
    'success_redirect_url' => XENDIT_SUCCESS_URL . '&trx=' . $tempTrxId,
    'failure_redirect_url' => XENDIT_FAILED_URL,
    'currency' => 'PHP',
    'items' => [
        [
            'name' => $description,
            'quantity' => 1,
            'price' => (int)$amount
        ]
    ]
];

$ch = curl_init('https://api.xendit.co/v2/invoices');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_USERPWD, XENDIT_SECRET_KEY . ':');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($httpCode >= 200 && $httpCode < 300 && isset($result['invoice_url'])) {
    header("Location: " . $result['invoice_url']);
    exit();
} else {
    die("Error creating Xendit invoice: " . ($result['message'] ?? 'Unknown Error'));
}
?>
