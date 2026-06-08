<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/db_config.php';
ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$input        = json_decode(file_get_contents('php://input'), true);
$formSeriesId = trim($input['form_series_id'] ?? '');
$accountId    = trim($input['account_id'] ?? '');

if (!$formSeriesId || !$accountId) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'form_series_id and account_id are required.']);
    exit();
}

if (!preg_match('/^PTCF-\d{2}-\d{4}$/', $formSeriesId)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid form series ID format.']);
    exit();
}

// 1. Verify the form exists and is still unused
$stmt = $conn->prepare("SELECT form_series_id, form_status, account_id FROM subscriber_forms WHERE form_series_id = ?");
$stmt->bind_param("s", $formSeriesId);
$stmt->execute();
$result = $stmt->get_result();
$form   = $result->fetch_assoc();
$stmt->close();

if (!$form) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => "Registration form {$formSeriesId} does not exist."]);
    exit();
}

if ($form['form_status'] !== 'unused' || !empty($form['account_id'])) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => "Registration form {$formSeriesId} has already been used."]);
    exit();
}

// 2. Verify the subscriber exists
$stmtSub = $conn->prepare("SELECT account_id FROM subscribers WHERE account_id = ?");
$stmtSub->bind_param("s", $accountId);
$stmtSub->execute();
$subRes     = $stmtSub->get_result();
$subscriber = $subRes->fetch_assoc();
$stmtSub->close();

if (!$subscriber) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Subscriber account not found.']);
    exit();
}

// 3. Check subscriber hasn't already claimed a different form
$stmtCheck = $conn->prepare("SELECT form_series_id FROM subscriber_forms WHERE account_id = ? LIMIT 1");
$stmtCheck->bind_param("s", $accountId);
$stmtCheck->execute();
$checkRes = $stmtCheck->get_result();
$existing = $checkRes->fetch_assoc();
$stmtCheck->close();

if ($existing) {
    http_response_code(409);
    echo json_encode([
        'status'  => 'error',
        'message' => "Your account already has a registration form linked: {$existing['form_series_id']}."
    ]);
    exit();
}

// 4. Link the form atomically
$update = $conn->prepare("UPDATE subscriber_forms SET account_id = ?, form_status = 'used' WHERE form_series_id = ? AND form_status = 'unused'");
$update->bind_param("ss", $accountId, $formSeriesId);
$update->execute();

if ($update->affected_rows === 0) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'Form was just claimed by another account. Please try a different form.']);
    $update->close();
    exit();
}

$update->close();
$conn->close();

echo json_encode([
    'status'  => 'success',
    'message' => "Registration form {$formSeriesId} successfully linked to your account."
]);
