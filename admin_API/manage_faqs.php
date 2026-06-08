<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';

try {
    switch ($action) {
        case 'add_category':
            $stmt = $pdo->prepare("INSERT INTO app_faq_categories (name) VALUES (?)");
            $stmt->execute([$data['name']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_category':
            $stmt = $pdo->prepare("DELETE FROM app_faq_categories WHERE id = ?");
            $stmt->execute([$data['id']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'add_question':
            $stmt = $pdo->prepare("INSERT INTO app_faqs (category_id, question, answer) VALUES (?, ?, ?)");
            $stmt->execute([$data['category_id'], $data['question'], $data['answer']]);
            echo json_encode(['success' => true]);
            break;
            
        case 'delete_question':
            $stmt = $pdo->prepare("DELETE FROM app_faqs WHERE id = ?");
            $stmt->execute([$data['id']]);
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
