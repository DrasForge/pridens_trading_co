<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once 'db_config.php';

try {
    // Only fetch the marketplace toggle settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('marketplace_spots_enabled', 'marketplace_food_enabled', 'marketplace_services_enabled', 'marketplace_products_enabled')");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo json_encode([
        'success' => true,
        'availability' => [
            'spots' => ($settings['marketplace_spots_enabled'] ?? '1') === '1',
            'food' => ($settings['marketplace_food_enabled'] ?? '1') === '1',
            'services' => ($settings['marketplace_services_enabled'] ?? '1') === '1',
            'products' => ($settings['marketplace_products_enabled'] ?? '1') === '1',
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
