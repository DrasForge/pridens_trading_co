<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once 'db.php';

$account_id = $_GET['account_id'] ?? '';

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    // We combine manual billing history (seeded/migrated) 
    // with actual POS transactions linked to this subscriber
    
    $query = "
        (SELECT 
            invoice_number, 
            amount, 
            billing_month, 
            payment_date, 
            status, 
            payment_method,
            'Manual' as source
        FROM subscriber_billing_history 
        WHERE account_id = ?)
        
        UNION ALL
        
        (SELECT 
            t.receipt_number as invoice_number,
            t.grand_total as amount,
            (SELECT GROUP_CONCAT(product_name_snapshot SEPARATOR ', ') FROM pos_transaction_items WHERE transaction_id = t.id) as billing_month,
            t.created_at as payment_date,
            'Paid' as status,
            t.payment_method,
            'POS' as source
        FROM pos_transactions t
        WHERE t.subscriber_account_id = ? AND t.status = 'Completed')
        
        UNION ALL
        
        (SELECT 
            order_sn as invoice_number,
            total_amount as amount,
            'Merchant Purchase' as billing_month,
            created_at as payment_date,
            status,
            payment_method,
            'Merchant' as source
        FROM merchant_orders
        WHERE subscriber_id = ?)
        
        UNION ALL
        
        (SELECT 
            order_sn as invoice_number,
            total_amount as amount,
            'Merchant Food Order' as billing_month,
            created_at as payment_date,
            status,
            payment_method,
            'Food' as source
        FROM merchant_food_orders
        WHERE subscriber_id = ?)
        
        UNION ALL
        
        (SELECT 
            order_sn as invoice_number,
            total_amount as amount,
            'Merchant Service' as billing_month,
            created_at as payment_date,
            status,
            payment_method,
            'Service' as source
        FROM merchant_service_orders
        WHERE subscriber_id = ?)
        
        ORDER BY payment_date DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$account_id, $account_id, $account_id, $account_id, $account_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'history' => $history
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
