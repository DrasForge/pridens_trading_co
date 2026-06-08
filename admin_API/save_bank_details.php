<?php
// admin_API/save_bank_details.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['agent_id']) || empty($data['account_name']) || empty($data['account_number']) || empty($data['bank_code'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

try {
    // If setting as default, unset other defaults first
    if (!empty($data['is_default'])) {
        $stmt = $pdo->prepare("UPDATE agent_bank_details SET is_default = 0 WHERE agent_id = ?");
        $stmt->execute([$data['agent_id']]);
    }

    if (!empty($data['id'])) {
        // Update existing
        $stmt = $pdo->prepare("UPDATE agent_bank_details SET account_name = ?, account_number = ?, bank_code = ?, bank_name = ?, account_type = ?, is_default = ? WHERE id = ? AND agent_id = ?");
        $stmt->execute([
            $data['account_name'],
            $data['account_number'],
            $data['bank_code'],
            $data['bank_name'],
            $data['account_type'] ?? 'bank',
            !empty($data['is_default']) ? 1 : 0,
            $data['id'],
            $data['agent_id']
        ]);
        $message = "Bank account updated successfully";
    } else {
        // Insert new
        $stmt = $pdo->prepare("INSERT INTO agent_bank_details (agent_id, account_name, account_number, bank_code, bank_name, account_type, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['agent_id'],
            $data['account_name'],
            $data['account_number'],
            $data['bank_code'],
            $data['bank_name'],
            $data['account_type'] ?? 'bank',
            !empty($data['is_default']) ? 1 : 0
        ]);
        $message = "Bank account added successfully";
    }

    echo json_encode([
        "success" => true,
        "message" => $message
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
