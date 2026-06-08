<?php
// Always suppress raw error output — must come before any require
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

try {
    require_once __DIR__ . '/db_config.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

if (!isset($conn) || $conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

$formSeriesId = trim($_GET['form_series_id'] ?? '');

if (!$formSeriesId) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'form_series_id is required.']);
    exit();
}

// Accept PTCF-XX-XXXX with flexible digit counts (e.g. PTCF-01-0001 to PTCF-01-9999)
if (!preg_match('/^PTCF-\d{2}-\d{4}$/', $formSeriesId)) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Invalid QR code format. Expected PTCF-XX-XXXX.',
        'received' => $formSeriesId
    ]);
    exit();
}

try {
    // Check form_status first (simpler — avoids issues if account_id col is missing)
    $stmt = $conn->prepare("SELECT form_series_id, form_status, agent_id FROM subscriber_forms WHERE form_series_id = ?");
    if (!$stmt) {
        throw new Exception('DB prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("s", $formSeriesId);
    $stmt->execute();
    $result = $stmt->get_result();
    $form   = $result->fetch_assoc();
    $stmt->close();

    if (!$form) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => "Form {$formSeriesId} was not found in our records."]);
        exit();
    }

    if ($form['form_status'] !== 'unused') {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => "This form has already been used and cannot be registered again."]);
        exit();
    }

    // Also check account_id column if it exists
    $cols = $conn->query("SHOW COLUMNS FROM subscriber_forms LIKE 'account_id'");
    if ($cols && $cols->num_rows > 0) {
        $stmt2 = $conn->prepare("SELECT account_id FROM subscriber_forms WHERE form_series_id = ?");
        if ($stmt2) {
            $stmt2->bind_param("s", $formSeriesId);
            $stmt2->execute();
            $r2  = $stmt2->get_result();
            $row = $r2->fetch_assoc();
            $stmt2->close();
            if (!empty($row['account_id'])) {
                http_response_code(409);
                echo json_encode(['status' => 'error', 'message' => "This form has already been used and cannot be registered again."]);
                exit();
            }
        }
    }

    echo json_encode([
        'status'         => 'success',
        'form_series_id' => $form['form_series_id'],
        'agent_id'       => $form['agent_id'] ?? null,
        'message'        => "Form {$formSeriesId} is valid and ready to use."
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
