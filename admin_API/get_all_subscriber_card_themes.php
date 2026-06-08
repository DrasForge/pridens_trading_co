<?php
/**
 * Get all subscribers with their card themes
 * Returns a list of subscribers and their customized card themes
 */

require_once 'db.php';
header('Content-Type: application/json');

try {
    // Get subscribers with their card themes and basic info
    $sql = "SELECT 
            account_id,
            first_name,
            last_name,
            email_address,
            subscription_status,
            card_theme,
            joined_date
            FROM subscribers 
            ORDER BY joined_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $subscribers = $stmt->fetchAll();
    
    // Parse card themes
    foreach ($subscribers as &$subscriber) {
        if ($subscriber['card_theme']) {
            $subscriber['card_theme'] = json_decode($subscriber['card_theme'], true);
        } else {
            $subscriber['card_theme'] = [
                'bgColor' => '#6366f1',
                'txtColor' => '#ffffff',
                'pattern' => 'waves',
                'opacity' => 15
            ];
        }
        $subscriber['full_name'] = $subscriber['first_name'] . ' ' . $subscriber['last_name'];
    }
    
    echo json_encode([
        'success' => true,
        'total' => count($subscribers),
        'subscribers' => $subscribers
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
