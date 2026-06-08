<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/db.php'; // provides $pdo (PDO)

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

try {
    // 1. Verify form exists and is unused
    $stmt = $pdo->prepare("SELECT form_series_id, form_status, account_id FROM subscriber_forms WHERE form_series_id = ?");
    $stmt->execute([$formSeriesId]);
    $form = $stmt->fetch();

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

    // 2. Verify subscriber exists
    $stmtSub = $pdo->prepare("SELECT account_id FROM subscribers WHERE account_id = ?");
    $stmtSub->execute([$accountId]);
    if (!$stmtSub->fetch()) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Subscriber account not found.']);
        exit();
    }

    // 3. Check subscriber doesn't already have a form linked
    $stmtCheck = $pdo->prepare("SELECT form_series_id FROM subscriber_forms WHERE account_id = ? LIMIT 1");
    $stmtCheck->execute([$accountId]);
    $existing = $stmtCheck->fetch();
    if ($existing) {
        http_response_code(409);
        echo json_encode([
            'status'  => 'error',
            'message' => "Your account already has a registration form linked: {$existing['form_series_id']}.",
        ]);
        exit();
    }

    // 4. Atomically link the form
    $update = $pdo->prepare("UPDATE subscriber_forms SET account_id = ?, form_status = 'used' WHERE form_series_id = ? AND form_status = 'unused'");
    $update->execute([$accountId, $formSeriesId]);

    if ($update->rowCount() === 0) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'Form was just claimed by another account. Please try a different form.']);
        exit();
    }

    echo json_encode([
        'status'  => 'success',
        'message' => "Registration form {$formSeriesId} successfully linked to your account.",
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
