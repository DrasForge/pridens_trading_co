<?php
/**
 * Save/update subscriber card theme customization
 * Stores the card design preferences (colors, pattern, opacity) for a subscriber
 */

require_once 'db.php';
header('Content-Type: application/json');

try {
    // Parse request
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['account_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Account ID is required']);
        exit;
    }
    
    $accountId = $input['account_id'];
    
    // Validate theme data
    $theme = [
        'bgColor' => $input['bgColor'] ?? '#6366f1',
        'txtColor' => $input['txtColor'] ?? '#ffffff',
        'pattern' => $input['pattern'] ?? 'waves',
        'opacity' => intval($input['opacity'] ?? 15)
    ];
    
    // Validate colors (basic hex format check)
    if (!preg_match('/^#[0-9A-F]{6}$/i', $theme['bgColor'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid background color format']);
        exit;
    }
    if (!preg_match('/^#[0-9A-F]{6}$/i', $theme['txtColor'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid text color format']);
        exit;
    }
    
    // Validate pattern
    $validPatterns = ['waves', 'geometric', 'dots', 'stripes', 'diagonal', 'stars', 'none'];
    if (!in_array($theme['pattern'], $validPatterns)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid pattern selected']);
        exit;
    }
    
    // Validate opacity
    if ($theme['opacity'] < 0 || $theme['opacity'] > 100) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Opacity must be between 0 and 100']);
        exit;
    }
    
    // Check if subscriber exists
    $checkStmt = $pdo->prepare("SELECT account_id FROM subscribers WHERE account_id = ?");
    $checkStmt->execute([$accountId]);
    if (!$checkStmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Subscriber not found']);
        exit;
    }
    
    // Update or insert card theme
    $themeJson = json_encode($theme);
    $stmt = $pdo->prepare("UPDATE subscribers SET card_theme = ? WHERE account_id = ?");
    $stmt->execute([$themeJson, $accountId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Card theme saved successfully',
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
