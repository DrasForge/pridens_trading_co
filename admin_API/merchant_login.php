<?php
// admin_API/merchant_login.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
$identifier = $input['email'] ?? ''; // Can be email or merchant_code
$password = $input['password'] ?? '';

if (empty($identifier) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Identifier and password required']);
    exit();
}

try {
    // Search in merchant_users by email or merchant_code
    $stmt = $pdo->prepare("
        SELECT mu.*, m.store_name, m.merchant_code, m.status
        FROM merchant_users mu
        JOIN merchants m ON mu.merchant_id = m.id
        WHERE mu.email = ? OR m.merchant_code = ?
        LIMIT 1
    ");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        if ($user['status'] !== 'Active') {
            echo json_encode(['success' => false, 'message' => 'Merchant account is currently ' . $user['status']]);
            exit();
        }

        // Update last login
        $upd = $pdo->prepare("UPDATE merchant_users SET last_login = NOW() WHERE id = ?");
        $upd->execute([$user['id']]);

        echo json_encode([
            "success" => true,
            "user" => [
                "id" => $user['merchant_id'],
                "email" => $user['email'],
                "role" => "merchant",
                "full_name" => $user['store_name'],
                "merchant_code" => $user['merchant_code'],
                "status" => $user['status']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email/merchant code or password']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
