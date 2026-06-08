<?php
header('Content-Type: application/json');
require_once 'db.php';

// Enable error logging but suppress display in JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    // Select all forms and left join with subscribers to support unlinked blank forms
    $query = "
        SELECT 
            rf.id,
            rf.subscriber_id,
            rf.series_number,
            rf.file_path,
            rf.status,
            rf.created_at,
            s.first_name,
            s.last_name,
            s.middle_name
        FROM registration_forms rf
        LEFT JOIN subscribers s ON rf.subscriber_id = s.account_id
        ORDER BY rf.series_number DESC
    ";
    
    $stmt = $pdo->query($query);
    $history = $stmt->fetchAll();
    
    // Format download URLs and Names
    foreach ($history as &$row) {
        $row['download_url'] = str_replace('../', '', $row['file_path']);
        if ($row['subscriber_id'] === null) {
            $row['full_name'] = 'Blank Pre-printed Form';
            $row['subscriber_id'] = 'Unlinked';
        } else {
            $middle = $row['middle_name'] ? ' ' . substr($row['middle_name'], 0, 1) . '.' : '';
            $row['full_name'] = $row['first_name'] . $middle . ' ' . $row['last_name'];
        }
    }
    
    echo json_encode([
        'status' => 'success',
        'data' => $history
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to fetch registration history: ' . $e->getMessage()
    ]);
}
