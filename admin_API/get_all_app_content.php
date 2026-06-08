<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';

try {
    // Get Settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Get FAQ Categories with their Questions
    $stmt = $pdo->query("SELECT * FROM app_faq_categories ORDER BY sort_order ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($categories as &$cat) {
        $stmtQ = $pdo->prepare("SELECT * FROM app_faqs WHERE category_id = ? ORDER BY sort_order ASC");
        $stmtQ->execute([$cat['id']]);
        $cat['questions'] = $stmtQ->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'settings' => $settings,
        'faq_data' => $categories
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
