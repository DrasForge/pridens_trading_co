<?php
// admin_API/get_agent_profile.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once 'db.php';

$agent_id = $_GET['agent_id'] ?? '';

if (empty($agent_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Agent ID required']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT a.agent_id as id, a.first_name, a.last_name, a.email, a.status, a.rank_id, a.created_at,
               a.is_email_verified,
               s.contact_number as sub_phone, 
               s.address_house_street as sub_address, 
               s.address_barangay as sub_barangay, 
               s.address_city as sub_city, 
               s.address_region as sub_region,
               r.rank_name as rank, r.card_theme
        FROM agents a
        LEFT JOIN ranks r ON a.rank_id = r.id
        LEFT JOIN subscribers s ON a.account_id = s.account_id
        WHERE a.agent_id = ?
        LIMIT 1
    ");
    $stmt->execute([$agent_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $user['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $user['role'] = 'agent';

        // Get Live Stats
        $stmtEarn = $pdo->prepare("SELECT SUM(amount) FROM agent_commissions WHERE agent_id = ?");
        $stmtEarn->execute([$agent_id]);
        $totalEarnings = (float)$stmtEarn->fetchColumn();

        $stmtPend = $pdo->prepare("SELECT SUM(amount) FROM agent_commissions WHERE agent_id = ? AND status IN ('Unpaid', 'Pending Encashment')");
        $stmtPend->execute([$agent_id]);
        $pendingPayout = (float)$stmtPend->fetchColumn();

        $stmtNet = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE referral_code = ?");
        $stmtNet->execute([$agent_id]);
        $networkSize = (int)$stmtNet->fetchColumn();

        // Select account_id to link security logs
        $account_id = $user['account_id'];

        $stmtAct = $pdo->prepare("
            SELECT action, details, created_at
            FROM subscriber_security_logs
            WHERE account_id = ? 
              AND action NOT LIKE '%commission%'
              AND action NOT LIKE '%payout%'
              AND action NOT LIKE '%withdrawn%'
              AND action NOT LIKE '%earned%'
            ORDER BY created_at DESC 
            LIMIT 20
        ");
        $stmtAct->execute([$account_id]);
        $recentSecurityLogs = $stmtAct->fetchAll(PDO::FETCH_ASSOC);

        $recentActivity = [];
        $idCounter = 1;
        foreach($recentSecurityLogs as $act) {
            $icon = 'information-circle-outline';
            $type = 'info';
            $actionUpper = strtoupper($act['action']);
            
            if (strpos($actionUpper, 'LOGIN') !== false) {
                $icon = 'log-in-outline';
                $type = 'login';
            } elseif (strpos($actionUpper, 'LOGOUT') !== false) {
                $icon = 'log-out-outline';
                $type = 'logout';
            } elseif (strpos($actionUpper, 'PASSWORD') !== false) {
                $icon = 'shield-checkmark-outline';
                $type = 'security';
            }

            $recentActivity[] = [
                'id' => $idCounter++,
                'type' => $type,
                'title' => $act['action'],
                'desc' => $act['details'],
                'time' => date('M d, g:i A', strtotime($act['created_at'])),
                'icon' => $icon
            ];
        }

        $user['stats'] = [
            'total_earnings' => $totalEarnings,
            'pending_payout' => $pendingPayout,
            'network_size' => $networkSize
        ];
        $user['recent_activity'] = $recentActivity;

        echo json_encode([
            "success" => true,
            "user" => $user
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Agent not found']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
