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
    // 1. Fetch Subscriber Details
    $stmt = $pdo->prepare("
        SELECT s.joined_date, s.billing_day, s.sales_invoice_number, p.monthly_product_id
        FROM subscribers s
        LEFT JOIN subscription_plans p ON s.plan_id = p.id
        WHERE s.account_id = ?
    ");
    $stmt->execute([$account_id]);
    $subscriber = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$subscriber || !$subscriber['joined_date'] || !$subscriber['billing_day']) {
        echo json_encode(['success' => false, 'message' => 'Incomplete billing data.']);
        exit();
    }

    // Default expected amount for basic plan
    $expectedAmount = 425.00;
    if ($subscriber['monthly_product_id']) {
        $stmtProd = $pdo->prepare("SELECT price FROM pos_products WHERE id = ?");
        $stmtProd->execute([$subscriber['monthly_product_id']]);
        $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);
        if ($prod) {
            $expectedAmount = (float)$prod['price'];
        }
    }

    // 2. Fetch Payment History (POS Transactions)
    $stmtTxns = $pdo->prepare("
        SELECT id, receipt_number, grand_total, created_at, status
        FROM pos_transactions
        WHERE subscriber_account_id = ? OR receipt_number = ?
        ORDER BY created_at ASC
    ");
    $stmtTxns->execute([$account_id, $subscriber['sales_invoice_number']]);
    $history = $stmtTxns->fetchAll(PDO::FETCH_ASSOC);

    // 3. Generate Schedule
    $schedule = [];
    $bday = (int)$subscriber['billing_day'];
    $joinedDate = new DateTime($subscriber['joined_date']);
    
    // Set time to 00:00:00 for accurate comparisons
    $now = new DateTime();
    $now->setTime(0, 0, 0);

    for ($i = 0; $i < 12; $i++) {
        $dueDate = clone $joinedDate;

        if ($i === 0) {
            // The first row is the registration itself
            // Keep it as the joinedDate
        } else {
            // Subsequent rows follow the billing day starting from the month AFTER joined_date
            for ($m = 0; $m < $i; $m++) {
                $dueDate->modify('+1 month');
            }
            
            $lastDayOfMonth = (int)$dueDate->format('t');
            $targetDay = $bday > $lastDayOfMonth ? $lastDayOfMonth : $bday;
            $dueDate->setDate((int)$dueDate->format('Y'), (int)$dueDate->format('m'), $targetDay);
        }
        
        $dueDate->setTime(0, 0, 0);

        // Find matching transaction
        $matchingTxn = null;
        foreach ($history as $tx) {
            $txDate = new DateTime($tx['created_at']);
            if ($txDate->format('Y-m') === $dueDate->format('Y-m')) {
                $matchingTxn = $tx;
                break;
            }
        }

        $status = 'Pending';
        $paidDate = '—';
        $refNum = '—';

        if ($matchingTxn) {
            $status = $i === 0 ? 'Paid (Initial)' : 'Paid';
            $paidDate = (new DateTime($matchingTxn['created_at']))->format('M j, Y');
            $refNum = $matchingTxn['receipt_number'];
        } else {
            // Add 1 day grace period for overdue check
            $graceDate = clone $dueDate;
            $graceDate->modify('+1 day');
            if ($now > $graceDate) {
                $status = 'Overdue';
            }
        }

        $schedule[] = [
            'due_date' => $dueDate->format('M j, Y'),
            'expected_amount' => $expectedAmount,
            'status' => $status,
            'paid_date' => $paidDate,
            'ref_num' => $refNum
        ];
    }

    echo json_encode([
        'success' => true,
        'schedule' => $schedule
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
