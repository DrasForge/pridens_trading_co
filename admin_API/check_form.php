<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/db.php'; // provides $pdo (PDO)

$formSeriesId = trim($_GET['form_series_id'] ?? '');

if (!$formSeriesId) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'form_series_id is required.']);
    exit();
}

// Accept PTCF-XX-XXXX format
if (!preg_match('/^PTCF-\d{2}-\d{4}$/', $formSeriesId)) {
    http_response_code(400);
    echo json_encode([
        'status'   => 'error',
        'message'  => 'Invalid QR code format. Expected PTCF-XX-XXXX.',
        'received' => $formSeriesId,
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT form_series_id, form_status, agent_id, account_id FROM subscriber_forms WHERE form_series_id = ?");
    $stmt->execute([$formSeriesId]);
    $form = $stmt->fetch();

    if (!$form) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => "Form {$formSeriesId} was not found in our records."]);
        exit();
    }

    if ($form['form_status'] !== 'unused' || !empty($form['account_id'])) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => "This form has already been used and cannot be registered again."]);
        exit();
    }

    echo json_encode([
        'status'         => 'success',
        'form_series_id' => $form['form_series_id'],
        'agent_id'       => $form['agent_id'] ?? null,
        'message'        => "Form {$formSeriesId} is valid and ready to use.",
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
