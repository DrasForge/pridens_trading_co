<?php
header('Content-Type: application/json');
require_once 'db.php';

try {
    $search = $_GET['search'] ?? '';
    
    $query = "SELECT account_id, first_name, last_name, middle_name, joined_date 
              FROM subscribers";
              
    $params = [];
    if ($search !== '') {
        $query .= " WHERE account_id LIKE :search OR first_name LIKE :search OR last_name LIKE :search";
        $params['search'] = "%$search%";
    }
    
    $query .= " ORDER BY created_at DESC LIMIT 50";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    
    foreach ($results as &$row) {
        $middle = $row['middle_name'] ? ' ' . substr($row['middle_name'], 0, 1) . '.' : '';
        $row['full_name'] = $row['first_name'] . $middle . ' ' . $row['last_name'];
    }
    
    echo json_encode([
        'status' => 'success',
        'data' => $results
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
