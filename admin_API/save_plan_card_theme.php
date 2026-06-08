<?php
/**
 * Save/update subscription plan card theme customization
 */

require_once 'db.php';
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['plan_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Plan ID is required']);
        exit;
    }
    
    $planId = $input['plan_id'];
    $theme = $input['theme'] ?? null;
    
    if (!$theme) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Theme data is required']);
        exit;
    }
    
    // Check if plan exists
    $checkStmt = $pdo->prepare("SELECT id FROM subscription_plans WHERE id = ?");
    $checkStmt->execute([$planId]);
    if (!$checkStmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Subscription plan not found']);
        exit;
    }
    
    // Update plan card theme
    $themeJson = json_encode($theme);
    $stmt = $pdo->prepare("UPDATE subscription_plans SET card_theme = ? WHERE id = ?");
    $stmt->execute([$themeJson, $planId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Plan card theme saved successfully',
        'theme' => $theme
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
