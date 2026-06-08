<?php
/**
 * Get subscriber card theme customization
 * Returns the card_theme for a specific subscriber or default theme
 */

require_once 'db.php';
header('Content-Type: application/json');

try {
    if (!isset($_GET['account_id'])) {
        echo json_encode(['success' => false, 'message' => 'Account ID required']);
        exit;
    }
    
    $accountId = $_GET['account_id'];
    
    // Fetch subscriber's card theme
    $stmt = $pdo->prepare("SELECT card_theme FROM subscribers WHERE account_id = ?");
    $stmt->execute([$accountId]);
    $subscriber = $stmt->fetch();
    
    if (!$subscriber) {
        echo json_encode(['success' => false, 'message' => 'Subscriber not found']);
        exit;
    }
    
    // Decode theme or return default
    $theme = $subscriber['card_theme'] ? json_decode($subscriber['card_theme'], true) : null;
    
    if (!$theme) {
        $theme = [
            'bgColor' => '#6366f1',
            'txtColor' => '#ffffff',
            'pattern' => 'waves',
            'opacity' => 15
        ];
    }
    
    echo json_encode([
        'success' => true,
        'theme' => $theme
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
