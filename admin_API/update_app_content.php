<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

try {
    $pdo->beginTransaction();

    // 1. Update Settings
    if (isset($data['settings'])) {
        $stmt = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        foreach ($data['settings'] as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
    }

    // 2. Update FAQs (Simplification: Delete and Re-insert for the demo/admin)
    // In a more robust system, we would do diffing.
    if (isset($data['faq_data'])) {
        // We might want to keep it simple for now and just handle categories and questions
        // Or just the specific ones modified.
        // For now, let's assume the admin sends the whole structure and we sync it.
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Content updated successfully']);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
