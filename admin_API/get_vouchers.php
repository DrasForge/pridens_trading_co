<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

require_once 'db_config.php';

$account_id = isset($_GET['account_id']) ? $conn->real_escape_string($_GET['account_id']) : null;

if (!$account_id) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "account_id is required."]);
    exit();
}

$query = "SELECT id, voucher_code, amount, status, created_at, expires_at 
          FROM p_vouchers 
          WHERE account_id = '$account_id'
          ORDER BY created_at DESC";

$result = $conn->query($query);

if ($result === false) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Query failed: " . $conn->error]);
    exit();
}

$vouchers = [];
while ($row = $result->fetch_assoc()) {
    $vouchers[] = [
        "id" => $row['id'],
        "voucher_code" => $row['voucher_code'],
        "amount" => (float)$row['amount'],
        "status" => $row['status'],
        "created_at" => $row['created_at'],
        "expires_at" => $row['expires_at']
    ];
}

echo json_encode([
    "success" => true,
    "vouchers" => $vouchers,
    "count" => count($vouchers)
]);

$conn->close();
?>
