<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);

$account_id = $input['account_id'] ?? '';
$first_name = $input['first_name'] ?? '';
$last_name = $input['last_name'] ?? '';
$email = $input['email'] ?? '';
$contact_number = $input['contact_number'] ?? '';
$address_house_street = $input['address_house_street'] ?? '';
$address_region = $input['address_region'] ?? '';
$address_city = $input['address_city'] ?? '';
$address_barangay = $input['address_barangay'] ?? '';

if (!$account_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Account ID is required']);
    exit();
}

try {
    $pdo->beginTransaction();

    // Check if subscriber exists
    $check = $pdo->prepare("SELECT account_id FROM subscribers WHERE account_id = ?");
    $check->execute([$account_id]);
    if (!$check->fetch()) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Subscriber not found']);
        exit();
    }

    // Check if new email is already taken by another user
    if ($email) {
        $emailCheck = $pdo->prepare("SELECT account_id FROM subscribers WHERE email = ? AND account_id != ?");
        $emailCheck->execute([$email, $account_id]);
        if ($emailCheck->fetch()) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email is already in use by another account']);
            exit();
        }
    }

    // 1. Update Subscribers Table
    $stmt = $pdo->prepare("
        UPDATE subscribers 
        SET 
            first_name = ?, 
            last_name = ?, 
            email = ?,
            contact_number = ?, 
            address_house_street = ?,
            address_region = ?,
            address_city = ?,
            address_barangay = ?
        WHERE account_id = ?
    ");
    
    $stmt->execute([
        $first_name, 
        $last_name, 
        $email,
        $contact_number, 
        $address_house_street,
        $address_region,
        $address_city,
        $address_barangay,
        $account_id
    ]);

    // 2. Update Subscriber User Table (Login credentials)
    if ($email) {
        $stmtUser = $pdo->prepare("UPDATE subscriber_user SET email = ? WHERE account_id = ?");
        $stmtUser->execute([$email, $account_id]);
    }

    $pdo->commit();

    // Fetch the updated user data
    $stmt = $pdo->prepare("
        SELECT s.*, sp.plan_name 
        FROM subscribers s
        LEFT JOIN subscription_plans sp ON s.plan_id = sp.id
        WHERE s.account_id = ?
    ");
    $stmt->execute([$account_id]);
    $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true, 
        'message' => 'Profile updated successfully',
        'user' => $updatedUser
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
