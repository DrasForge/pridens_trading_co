<?php
// c:\Pridens_trading_co\admin_API\create_xendit_invoice.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$account_id = $data['account_id'] ?? '';
$plan_name = $data['plan_name'] ?? '';

if (!$account_id || !$plan_name) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID and Plan Name are required']);
    exit();
}

// ==========================================
// XENDIT SECRET KEY (Updated by User)
// ==========================================
$xendit_secret_key = 'xnd_development_D6MYxBMrHuAjXfiEaBPGqvPZgNUyYaFExu1rJlKYNWJ7O59uTeGP3igSVfyF1o'; 

try {
    // 1. Get Plan Details (Join with pos_products for price)
    $stmt = $pdo->prepare("
        SELECT sp.id, pp.price 
        FROM subscription_plans sp
        JOIN pos_products pp ON sp.onboarding_product_id = pp.id
        WHERE sp.plan_name = ?
    ");
    $stmt->execute([$plan_name]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plan) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Plan not found: ' . $plan_name]);
        exit();
    }

    $plan_id = $plan['id'];
    $planPrice = $plan['price'];

    // 2. Build Invoice Data
    $external_id = $account_id . '_' . $plan_id . '_' . time(); 
    $amount = (int)$planPrice;

    $payload = [
        'external_id' => $external_id,
        'amount' => $amount,
        'description' => 'Pridens Subscription: ' . $plan_name,
        'customer' => [
            'given_names' => $account_id,
        ],
        'success_redirect_url' => 'pridens://payment-success',
        'failure_redirect_url' => 'pridens://payment-failed',
        'currency' => 'PHP',
        'items' => [
            [
                'name' => $plan_name,
                'quantity' => 1,
                'price' => $amount
            ]
        ]
    ];

    // 3. Call Xendit API
    $ch = curl_init('https://api.xendit.co/v2/invoices');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_USERPWD, $xendit_secret_key . ':');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $result = json_decode($response, true);
        echo json_encode([
            'success' => true,
            'invoice_url' => $result['invoice_url'],
            'external_id' => $external_id
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Xendit API error',
            'debug' => json_decode($response, true),
            'http_code' => $httpCode
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
