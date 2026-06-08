<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db.php';

$accountId = $_GET['account_id'] ?? '';

if (empty($accountId)) {
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    // 1. Get the Agent ID for this subscriber
    $stmtAgent = $pdo->prepare("SELECT agent_id, referral_code FROM agents WHERE account_id = ?");
    $stmtAgent->execute([$accountId]);
    $agent = $stmtAgent->fetch(PDO::FETCH_ASSOC);

    if (!$agent) {
        echo json_encode(['success' => false, 'message' => 'Agent record not found']);
        exit();
    }

    $agentId = $agent['agent_id'];

    // 2. Count total referrals
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE referral_code = ?");
    $stmtTotal->execute([$agentId]);
    $totalReferrals = $stmtTotal->fetchColumn();

    // 3. Count active referrals
    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE referral_code = ? AND subscription_status = 'Active'");
    $stmtActive->execute([$agentId]);
    $activeReferrals = $stmtActive->fetchColumn();

    echo json_encode([
        'success' => true,
        'stats' => [
            'referral_code' => $agentId,
            'total_referrals' => (int)$totalReferrals,
            'active_referrals' => (int)$activeReferrals,
            'pending_commissions' => 0 // Placeholder for now
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
