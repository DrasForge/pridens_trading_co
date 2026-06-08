<?php
// admin_API/agent_login.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$debug_log = __DIR__ . '/login_debug.log';
$input_raw = file_get_contents('php://input');
file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Agent Login Attempt: " . $input_raw . "\n", FILE_APPEND);

$input = json_decode($input_raw, true);
$identifier = $input['email'] ?? ''; // Mobile app sends 'email' field, but it can be email or agent_id
$password = $input['password'] ?? '';

if (empty($identifier) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Identifier and password required']);
    exit();
}

try {
    // Search in agent_users by email or agent_id
    $stmt = $pdo->prepare("
        SELECT au.*, a.first_name, a.last_name, a.status, r.rank_name, r.card_theme
        FROM agent_users au
        JOIN agents a ON au.agent_id = a.agent_id
        LEFT JOIN ranks r ON a.rank_id = r.id
        WHERE au.email = ? OR au.agent_id = ?
        LIMIT 1
    ");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        if ($user['status'] !== 'Active') {
            echo json_encode(['success' => false, 'message' => 'Agent account is currently ' . $user['status']]);
            exit();
        }

        echo json_encode([
            "success" => true,
            "user" => [
                "id" => $user['agent_id'],
                "email" => $user['email'],
                "role" => "agent",
                "full_name" => $user['first_name'] . ' ' . $user['last_name'],
                "first_name" => $user['first_name'],
                "last_name" => $user['last_name'],
                "rank" => $user['rank_name'] ?? 'Agent',
                "card_theme" => $user['card_theme'],
                "status" => $user['status']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email/agent code or password']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
