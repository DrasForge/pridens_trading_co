<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/db.php';

// Enable error logging but suppress display in JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$subscriberId = $_POST['subscriber_id'] ?? null;
$seriesNumberInput = $_POST['series_number'] ?? null;

if (!$subscriberId || !$seriesNumberInput) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Both Subscriber ID and Form Series Number are required.']);
    exit();
}

// Extract series number from possible formats (e.g. REG-100045, 100045)
$seriesNumber = intval(preg_replace('/[^0-9]/', '', $seriesNumberInput));

if ($seriesNumber <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid Form Series Number format.']);
    exit();
}

try {
    // 1. Verify that the form series number exists in the database
    $stmtForm = $pdo->prepare("SELECT * FROM registration_forms WHERE series_number = ?");
    $stmtForm->execute([$seriesNumber]);
    $form = $stmtForm->fetch();
    
    if (!$form) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => "Registration Form series number REG-{$seriesNumber} does not exist."]);
        exit();
    }
    
    // 2. Check if this specific form series is already used
    if ($form['status'] === 'Used' || !empty($form['subscriber_id'])) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => "Registration Form REG-{$seriesNumber} has already been used and linked."]);
        exit();
    }
    
    // 3. Verify that the subscriber exists in the database
    $stmtSub = $pdo->prepare("SELECT first_name, last_name FROM subscribers WHERE account_id = ?");
    $stmtSub->execute([$subscriberId]);
    $subscriber = $stmtSub->fetch();
    
    if (!$subscriber) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Subscriber not found in system registers.']);
        exit();
    }
    
    // 4. Check if this subscriber already has a form linked
    $stmtCheckLinked = $pdo->prepare("SELECT series_number FROM registration_forms WHERE subscriber_id = ?");
    $stmtCheckLinked->execute([$subscriberId]);
    $alreadyLinked = $stmtCheckLinked->fetch();
    
    if ($alreadyLinked) {
        http_response_code(409);
        echo json_encode([
            'status' => 'error', 
            'message' => "Subscriber already has a registration form linked: REG-{$alreadyLinked['series_number']}."
        ]);
        exit();
    }
    
    // 5. Perform the linkage under transaction
    $pdo->beginTransaction();
    
    $stmtUpdate = $pdo->prepare("UPDATE registration_forms SET subscriber_id = ?, status = 'Used' WHERE series_number = ?");
    $stmtUpdate->execute([$subscriberId, $seriesNumber]);
    
    $pdo->commit();
    
    echo json_encode([
        'status' => 'success',
        'message' => "Registration Form REG-{$seriesNumber} successfully linked to subscriber {$subscriber['first_name']} {$subscriber['last_name']}!"
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Linkage processing failed: ' . $e->getMessage()]);
}
