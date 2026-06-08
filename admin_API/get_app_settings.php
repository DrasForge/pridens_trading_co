<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db.php';

$key = $_GET['key'] ?? '';

if (empty($key)) {
    echo json_encode(['success' => false, 'message' => 'Key is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'value' => $value ?: ''
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
